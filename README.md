# Queue Management System (QMS)

A web-based electronic queue management system for service centers. Visitors join a queue by scanning a QR code, track their position in real time, and receive notifications when called.

## Features

- QR-based ticket issuance and live queue tracking.
- Operator workspace with service-based FIFO ticket assignment.
- Public display with real-time call history.
- Administration panel with roles, service management, and daily statistics.
- Web Push notifications and automatic end-of-day ticket expiration (configurable `TICKET_TIMEZONE`).

## Engineering highlights

- **Concurrency control** — database transactions and row-level locks prevent duplicate ticket numbers and simultaneous assignment of the same ticket to multiple operators.
- **Idempotent ticket issuance** — confirmation tokens prevent duplicate tickets on repeated submissions.
- **Service layer** — `TicketService` and `QueueManager` encapsulate queue operations, keeping controllers and UI components focused on presentation.
- **Real-time synchronization** — Laravel Reverb and broadcast events update visitor, operator, and public displays.
- **Security** — role-based access control, rate limiting, CSRF protection, and optional Cloudflare Turnstile verification.
- **Automated testing** — Pest tests cover the ticket lifecycle, authorization, numbering, and concurrent requests using separate PHP processes.

## Tech stack

PHP 8.4 · Laravel 12 · Livewire 3 · Filament 3 · MySQL 8 · Redis · Laravel Reverb · Tailwind CSS · Vite · Pest · Docker Compose

## Quick start

Requires Docker and Docker Compose.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan db:seed
docker compose exec app php artisan webpush:vapid
```

| Interface | URL |
| --- | --- |
| Visitor | http://localhost:8000 |
| Public display | http://localhost:8000/display |
| Operator and admin panel | http://localhost:8000/admin |

Demo accounts (password `password` for both) are `admin@qms.local` and `operator1@qms.local`.

## Testing

Create a dedicated MySQL test database and run the test suite.

```bash
docker compose exec mysql mysql -uroot -p -e "CREATE DATABASE IF NOT EXISTS testing; GRANT ALL PRIVILEGES ON testing.* TO 'sail'@'%';"
docker compose exec app php artisan test
```

Use `DB_PASSWORD` from your `.env` when prompted.
