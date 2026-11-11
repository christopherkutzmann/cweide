{
  description = "CWeide - PHP Development Environment";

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

    in {
      devShells.${system}.default = pkgs.mkShell {
        packages = [
            php
            pkgs.sqlite
            pkgs.git
            pkgs.php84Packages.composer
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

            alias cweide-start='php -S 127.0.0.1:8000 -t public'
            alias cweide-stop='pkill -f "php -S 127.0.0.1:8000"'

            echo "PHP:      $(php --version | head -n 1)"
            echo "SQLite:   $(sqlite3 --version)"
            echo "Composer: $(composer --version)"
            echo ""
        '';
        };
    };
}