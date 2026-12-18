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

## Phase 4 — JSON API and AJAX

The application exposes session-authenticated JSON booking endpoints. The browser sends the existing session cookie and CSRF token; no separate API key is required.

### Endpoints

| Method | Endpoint | Access | Success |
| --- | --- | --- | --- |
| `GET` | `/api/doctors` | Public | `200` with active doctors in `data` |
| `GET` | `/api/doctors/{id}/slots` | Public | `200` with the doctor's future slots in `data` |
| `POST` | `/api/bookings` | Logged-in patient | `201` with the new booking |
| `DELETE` | `/api/bookings/{id}` | Booking owner | `200` with cancelled status |

`POST /api/bookings` accepts JSON:

```json
{
  "slot_id": 12,
  "reason": "General consultation",
  "_token": "CSRF token rendered in the page"
}
```

The CSRF token may instead be sent in the `X-CSRF-Token` header. The request must include the normal SecureSlot session cookie (`credentials: same-origin` in browser fetch calls).

### Response and error codes

- `200` — request completed successfully.
- `201` — appointment created.
- `401` — user is not logged in.
- `403` — CSRF token is missing or invalid.
- `409` — slot is no longer available, or booking cannot be cancelled.
- `422` — invalid input.
- `500` — unexpected server error.

Errors use a consistent structure:

```json
{
  "error": {
    "code": "slot_unavailable",
    "message": "This appointment slot is no longer available."
  }
}
```

### AJAX behavior

Doctor appointment forms and the My Appointments cancellation forms progressively enhance to `fetch()` requests. If JavaScript is unavailable, their original form actions continue to work. Booking and cancellation continue to use database transactions and row locking from the existing booking workflow.

### Manual verification

1. Log in as a patient and open a doctor's profile.
2. Open browser DevTools → Network, book an open slot, and confirm `POST /api/bookings` returns `201` and the page does not reload.
3. Open My Appointments, cancel a future booking, and confirm `DELETE /api/bookings/{id}` returns `200` without a page reload.
4. Try booking the same slot from another session; the second request should return `409`.
5. Send an invalid/missing CSRF token and confirm `403`; send an invalid slot ID and confirm `422`.
6. Call the booking endpoint while logged out and confirm `401`.

These are manual test instructions; run them against your local MySQL database before marking the phase fully verified.
