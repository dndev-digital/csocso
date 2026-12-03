# Csocsó Bajnokság

A foosball championship tracker built with Laravel 13, MySQL-compatible storage, Vue 3, TypeScript, Vue Router, Bootstrap 5 and Vite.

The project includes the frontend shell, an API connectivity check and database migrations for players, teams, championships, participation and matches. Tournament workflows, result entry, standings and sample domain seeders are planned.

## Requirements

- PHP 8.4 with Composer and the extensions required by Laravel and the MySQL driver
- Node.js 22.12 or later and npm
- A MySQL-compatible database (SQLite is not supported)

## Installation

Run commands from the project root using your local tools or existing containers:

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Create an application database and a user with access to it. Update `APP_URL` and the `DB_*` values in `.env` for your environment. Keep credentials out of version control.

```sh
php artisan migrate
npm run build
php artisan serve
```

The default development URL is `http://localhost:8000`. Configure an existing web server to serve the `public/` directory if preferred. No Docker containers are provisioned by this repository.

## Development

```sh
npm run dev
```

Run the Vite development server alongside the application server, or use `npm run build -- --watch` to rebuild assets for an existing web server.

`GET /api/health` returns `{"status":"ok"}` to verify API connectivity. It does not check database health.

## Tests and quality checks

Tests require a separate database. Copy `.env.testing.example` to `.env.testing`, create the dedicated test database and user, and set its password. Check the forced connection, database and username in `phpunit.xml` before running tests; these must refer to the dedicated test database. Tests may reset its contents.

```sh
php artisan key:generate --env=testing
composer quality
npm run quality
```

Backend checks run Pint, Larastan and PHPUnit. Frontend checks run Prettier and TypeScript validation. Apply formatting with `composer format` and `npm run format`.

For an existing Docker environment, the optional `quality` wrapper runs backend checks in `fpm84` and frontend checks in `fpm85`. Set the absolute project path inside those containers:

```sh
QUALITY_PROJECT_PATH=/path/to/project/in/container ./quality
```

The wrapper uses the existing containers and creates none. The path must be valid in both containers.
