# Booking App

A booking tool for solo service businesses: set your hours and meeting length, share a
booking link, and each booking creates a Google Calendar event with a Meet link, a
confirmation email, and one reminder.

Laravel 13 · PHP 8.4 · MySQL/MariaDB · Sanctum · Google Calendar API

## Setup

1. Install dependencies:
   ```sh
   composer install
   npm install
   ```
2. Copy the env file and generate a key:
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```
3. Start MySQL. On XAMPP:
   ```sh
   sudo /Applications/XAMPP/xamppfiles/xampp startmysql
   ```
4. Create the database (in phpMyAdmin, or from the shell):
   ```sh
   /Applications/XAMPP/xamppfiles/bin/mysql -u root -e 'create database booking_app'
   ```
5. Run the migrations:
   ```sh
   php artisan migrate
   ```
6. Serve the app:
   ```sh
   composer run dev
   ```

The health check at `/up` is the quickest way to confirm the app boots.

## Tests

```sh
php artisan test
```

Tests run against an in-memory SQLite database, so they need no MySQL server.

## Configuration

`.env` keys beyond the Laravel defaults:

| Key | Purpose |
| --- | --- |
| `APP_TIMEZONE` | Always `UTC`. Every stored time is UTC and converted for display. |
| `GOOGLE_CLIENT_ID` | Google Cloud OAuth client, used from phase 3. |
| `GOOGLE_CLIENT_SECRET` | Same client's secret. |
| `GOOGLE_REDIRECT_URI` | OAuth callback; must match the Google Cloud console entry. |

Sessions, cache, and queues all use the `database` driver, so MySQL must be running for
the app to serve requests.

## What is built

- The five core tables: `users`, `google_accounts`, `event_types`, `availability_rules`,
  `bookings`, plus Laravel's `sessions`, `cache`, and `jobs` tables.
- Eloquent models with relationships and factories.
- Double-booking protection: a unique index on `(user_id, active_start_at)`, where
  `active_start_at` is a generated column that is `start_at` for confirmed bookings and
  `NULL` for cancelled ones. Covered by `tests/Feature/BookingSchemaTest.php`.
- Google OAuth tokens encrypted at rest via model casts.

## Not yet built

Controllers, auth scaffolding, the dashboard, slot generation, the public booking page,
the Google OAuth flow, the reminder job, and billing. See the project plan for the phase
order.
