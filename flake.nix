{
  description = "cweide - PHP Development and Production Environment";

  inputs.nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";

  outputs = { self, nixpkgs }:
    let
      system = "x86_64-linux";

      pkgs = import nixpkgs {
        inherit system;
      };

      # PHP 8.4 mit den benötigten SQLite-Erweiterungen
      php = pkgs.php84.withExtensions ({ enabled, all }: enabled ++ [
        all.pdo_sqlite
        all.sqlite3
      ]);

      composer = pkgs.php84Packages.composer;

      # Lokaler Entwicklungsserver
      devServer = pkgs.writeShellScriptBin "cweide-dev" ''
        exec ${php}/bin/php -S 127.0.0.1:8000 -t "$PWD/public"
      '';

      # PHP-FPM für die lokale Entwicklung
      phpFpmDev = pkgs.writeShellScriptBin "cweide-php-fpm-dev" ''
        CONFIG="$PWD/deployment/php-fpm-dev.conf"

        if [ ! -f "$CONFIG" ]; then
          echo "PHP-FPM-Konfiguration nicht gefunden: $CONFIG" >&2
          exit 1
        fi

        exec ${php}/bin/php-fpm \
          --nodaemonize \
          --fpm-config "$CONFIG" \
          "$@"
      '';

      # PHP-FPM für den Produktivbetrieb
      phpFpmProduction = pkgs.writeShellScriptBin "cweide-php-fpm" ''
        CONFIG="/var/www/cweide/deployment/php-fpm.conf"

        if [ ! -r "$CONFIG" ]; then
          echo "PHP-FPM-Konfiguration nicht lesbar: $CONFIG" >&2
          exit 1
        fi

        exec ${php}/bin/php-fpm \
          --nodaemonize \
          --fpm-config "$CONFIG" \
          "$@"
      '';

    in {
      # Pakete
      packages.${system} = {
        inherit php composer;

        default = php;

        # Produktions-PHP-FPM inklusive PHP und Erweiterungen
        php-fpm-runtime = phpFpmProduction;
      };

      # Ausführbare Anwendungen
      apps.${system} = {
        dev = {
          type = "app";
          program = "${devServer}/bin/cweide-dev";
          meta = {
            description = "Lokaler cweide Entwicklungsserver";
          };
        };

        php-fpm = {
          type = "app";
          program = "${phpFpmDev}/bin/cweide-php-fpm-dev";
          meta = {
            description = "Lokaler cweide PHP-FPM Testserver";
          };
        };
      };

      # Entwicklungsumgebung
      devShells.${system}.default = pkgs.mkShell {
        packages = [
          php
          composer
          pkgs.sqlite
          pkgs.git
        ];

        shellHook = ''
          # Lokale Umgebungsvariablen laden
          if [ -f .env ]; then
            set -a
            source .env
            set +a
            echo "Konfiguration: .env geladen"
          else
            echo "WARNUNG: Keine .env-Datei gefunden!"
          fi

          alias cweide-start='nix run .#dev'
          alias cweide-stop='pkill -f "php -S 127.0.0.1:8000"'

          echo "PHP:      $(php --version | head -n 1)"
          echo "SQLite:   $(sqlite3 --version)"
          echo "Composer: $(composer --version)"
          echo ""
        '';
      };
    };
}