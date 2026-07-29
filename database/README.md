# Database setup

The application expects MySQL 8+ or MariaDB 10.5+ with `utf8mb4` and InnoDB.

1. Create a database named `car_rental_system`.
2. Import `schema.sql`.
3. Import `seed.sql` for baseline roles, permissions, settings, and payment methods.
4. Configure the `CAR_RENTAL_DB_*` environment variables described in `.env.example`.
5. Run `php tests/smoke.php` from the project root.
6. With sample data available, run `php tests/booking_persistence.php` to verify booking persistence and overlap detection (the test always rolls back).

For an existing database, enable email verification once:

`php database/add_email_verification.php`

Configure the `CAR_RENTAL_SMTP_*`, `CAR_RENTAL_MAIL_*`, and `CAR_RENTAL_APP_URL`
environment variables from `.env.example`. Never store the SMTP password in a
public PHP file or commit it to source control.

Create the first administrator without placing a password in SQL:

`php database/create_admin.php admin@example.com a-strong-12-character-password Admin User`

Never use the MySQL `root` account in production.
