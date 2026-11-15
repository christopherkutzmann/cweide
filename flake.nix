{
  description = "cweide - PHP Development and Production Environment";

  inputs.nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";

  outputs = { self, nixpkgs }:
    let
      system = "x86_64-linux";

      pkgs = import nixpkgs {
        inherit system;
      };

      php = pkgs.php84.withExtensions ({ enabled, all }: enabled ++ [
        all.pdo_sqlite
        all.sqlite3
      ]);

      composer = php.packages.composer;

      devServer = pkgs.writeShellScriptBin "cweide-dev" ''
        cd "$PROJECT_ROOT"
        exec ${php}/bin/php -S 127.0.0.1:8000 -t public
      '';

    in {
      # PHP-Laufzeit für Produktion und andere Tools
      packages.${system} = {
        inherit php composer;
      };

      # Direkt ausführbare Programme
      apps.${system} = {
        dev = {
          type = "app";
          program = "${devServer}/bin/cweide-dev";
        };

        php-fpm = {
          type = "app";
          program = "${php}/bin/php-fpm";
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
          export PROJECT_ROOT="$PWD"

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
