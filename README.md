# SecureSlot PHP

A clinic appointment booking application built with PHP 8.2+, MySQL 8, PDO and a small hand-written MVC structure.

## Features

- Patient registration, login, logout and CSRF protection
- Password hashing and failed-login throttling
- Admin dashboard with doctor CRUD (deactivation preserves appointment history)
- Specialty directory and doctor discovery
- Admin appointment-slot generation with duplicate prevention
- Patient appointment booking, listing and cancellation
- Transactional slot locking (`SELECT ... FOR UPDATE`) and a unique active-booking constraint to prevent double booking

## Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`
- MySQL 8+ or compatible MariaDB
- Composer

## Local setup (Laragon / Windows)

1. Create a MySQL database named `secureslot` using `utf8mb4`.
2. Copy `.env.example` to `.env` and update database credentials.
3. Install dependencies: `composer install`.
4. Run migrations: `php database/migrate.php`.
5. Seed demo data: `php database/seed.php`.
6. Start the app from the project root: `php -S 127.0.0.1:8000 -t public`.
7. Open `http://127.0.0.1:8000`.

The seeder creates an admin account using `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` from `.env`. Change the seeded password before using this application outside local development.

## Main routes

- `/` — home
- `/register`, `/login`, `/logout` — patient authentication
- `/doctors` — public doctor directory
- `/doctors/{id}` — doctor profile and available slots
- `/my-bookings` — signed-in patient's appointments
- `/admin` — admin dashboard
- `/admin/doctors` — doctor management
- `/admin/slots` — slot management
- `/health` — health check

## Booking concurrency

The booking handler starts a database transaction, locks the selected slot row with `SELECT ... FOR UPDATE`, confirms the slot is open, inserts the booking, and marks the slot booked. The generated `active_slot_id` column and unique index in the bookings migration provide a second database-level guard against two active bookings for the same slot.

## Notes

This is a learning/MVP project. Before production use, add automated integration tests, HTTPS, mail verification, password reset, stronger operational logging, backups and a formal privacy/security review. Do not commit `.env` or production credentials.
