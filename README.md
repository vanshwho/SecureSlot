# SecureSlot-PHP

Clinic appointment booking platform built with plain PHP 8.2+ and MySQL. This project uses a small hand-written MVC core; it does not use Laravel or Symfony.

## Requirements

- PHP 8.2+
- Composer
- MySQL 8.0+ or compatible MariaDB
- PHP extensions: PDO and PDO MySQL

## Local setup

1. Create a MySQL database named `secureslot`.
2. Copy `.env.example` to `.env` and update database credentials.
3. Install dependencies: `composer install`.
4. Run migrations: `php database/migrate.php`.
5. Seed demo data: `php database/seed.php`.
6. Start the development server: `php -S 127.0.0.1:8000 -t public`.
7. Visit `http://127.0.0.1:8000`.

The seed command creates `admin@secureslot.test` with a temporary password printed by the command. Change it before using the application outside local development.

## Current scope

Phase 0 provides Composer autoloading, environment configuration, a front controller, a small router, request/response helpers, a view renderer, PDO connection setup, centralized error handling, database migrations and demo seed data.

Authentication, authorization, booking workflows and API endpoints are implemented in later phases.

## Security notes

- `.env` is ignored by Git. Never commit real credentials.
- The web server document root must point to `public/`.
- Use prepared statements for all SQL that includes user input.
- Keep `APP_DEBUG=false` outside local development.
