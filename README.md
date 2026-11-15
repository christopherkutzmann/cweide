# cweide

A lightweight web application for managing pastures, livestock and grazing assignments.

## Features

- **Pastures** – Create, edit and archive pastures
- **Livestock** – Manage animals and their details
- **Assignments** – Manage grazing periods and pasture allocations
- **Analysis** – Evaluate grazing periods and livestock data
- **Database management** – SQLite backups and schema migrations

## Technology

- PHP 8.4
- SQLite
- Nginx and PHP-FPM
- Nix for development and runtime environments
- Debian for production deployment

## Development

Enter the development environment:

```bash
nix develop
```

Start the local development server:

```bash
cweide-start
```

Open http://127.0.0.1:8000 in your browser.

Stop the server with `cweide-stop` or `Ctrl+C`.

## Deployment

The application includes an installation script for Debian-based servers.

```bash
sudo ./deployment/install.sh check
sudo ./deployment/install.sh install
```

The installer checks system requirements and guides you through the setup.

## License

This project is licensed under the [WTFPL](LICENSE).