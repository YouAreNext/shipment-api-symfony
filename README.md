# Shipment API — Symfony 7.4 LTS Training

A progressive training course for building a REST API with **Symfony 7.4 LTS** and **PHP 8.2+**.

Each lab builds on the previous one, introducing new concepts and best practices for building production-ready REST APIs.

## Prerequisites

- **PHP 8.2+** with extensions: `pdo_pgsql`, `intl`, `mbstring`, `curl`, `openssl`, `zip`
- **Composer** (https://getcomposer.org)
- **Docker Desktop** (Engine + CLI + Compose V2)
- **IDE**: PhpStorm or VS Code with PHP extensions

## Quick Start

```bash
# Clone the repository
git clone <repo-url>
cd shipment-api-symfony

# Switch to the lab you want to work on
git checkout lab1-start

# Start the database and external API mock
docker compose up -d training-database external-legacy-api

# Install PHP dependencies
composer install

# Run the application
php -S localhost:8080 -t public

# Run tests
php bin/phpunit
```

## Labs

| Lab | Branch | Topic |
|-----|--------|-------|
| 1 | `lab1-start` | Basic CRUD — Entity, Repository, Controller, DTO, Tests |
| 2 | `lab2-start` | JSON Serialization — Symfony Serializer, field mapping, enums |
| 3 | `lab3-start` | Validation & API Docs — Symfony Validator, NelmioApiDocBundle |
| 4 | `lab4-start` | External API Integration — Symfony HttpClient, WireMock |
| 5 | `lab5-start` | Advanced Topics — Doctrine Migrations, Monolog, Health Checks |

## Docker Services

| Service | Port | Description |
|---------|------|-------------|
| `training-database` | 5432 | PostgreSQL 14 (DB: `trainingdb`, user: `user`, password: `password`) |
| `external-legacy-api` | 8081 | WireMock mock server for legacy API |
| `shipment-api-service` | 8080 | The application (containerized) |

## Troubleshooting

- **Port 5432 connection refused** — Docker containers are not running. Run `docker compose up -d training-database`
- **"relation does not exist"** — Run `php bin/console doctrine:schema:update --force` to create the database schema
- **Composer install fails** — Make sure required PHP extensions are enabled in `php.ini`
