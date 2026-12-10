# Krishna Wedding Studio

A bilingual wedding photography website and studio management application written in PHP, with a relational MySQL database accessed through PDO. The public site has seven pages. The owner area manages content, enquiries, bookings, and manual payment records.

## Run locally with XAMPP

1. Install XAMPP with PHP 8.1 or later. PHP needs PDO MySQL, Fileinfo, Ctype, and sessions. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the project into `C:\xampp\htdocs\krishna-wedding-studio`. Include the hidden `.htaccess` files and the `uploads` directory.
3. Open `http://localhost/phpmyadmin/`. Create `krishna_wedding_studio` using the `utf8mb4_unicode_ci` collation. Select that database and import these files in order. Each file is applied once.
   - [database/krishna_studio.sql](database/krishna_studio.sql) creates the 13 tables and baseline studio data.
   - [database/002_site_content.sql](database/002_site_content.sql) adds site settings and labeled examples.
   - [database/003_booking_and_payments.sql](database/003_booking_and_payments.sql) adds booking-specific contact details, payment replay protection, and the editable homepage image.
4. Under **User accounts**, create a database user for the application. Grant SELECT, INSERT, UPDATE, and DELETE on the studio database. Use the administrative phpMyAdmin account for importing migrations.
5. Copy [config/local.example.php](config/local.example.php) to `config/local.php`. Fill in the database username and password and confirm that the host, port, and database name match your setup. `config/local.php` is ignored by Git and blocked by the server. Keep it outside any shared archive.
6. Open `http://localhost/krishna-wedding-studio/`. The homepage should render the studio tagline, the labeled gallery samples, and contact information.
7. Create a private setup token of at least 32 characters and put it in the `setup_token` entry in `config/local.php`. Visit `http://localhost/krishna-wedding-studio/admin/`, enter the token and owner email, and choose a password of at least 12 characters. Remove the token from the config once the owner exists. A second owner account cannot be created through the application.

On an existing Phase 1 database, take a backup and apply migrations 002 and 003 only. A fresh import needs all three files. The app reads `KRISHNA_DB_HOST`, `KRISHNA_DB_PORT`, `KRISHNA_DB_SOCKET`, `KRISHNA_DB_NAME`, `KRISHNA_DB_USER`, `KRISHNA_DB_PASSWORD`, `KRISHNA_SETUP_TOKEN`, and `KRISHNA_MAIL_FROM` if the corresponding keys are absent from the local config.

For machine-local testing without Apache, run `php -S 127.0.0.1:3000 config/dev-router.php` from the project root with the above PHP extensions and an accessible database. If the shell PHP installation has no working session directory, create a writable private directory and supply `-d session.save_path=/path/to/private/sessions` before `-S`.

## Deploy to InfinityFree

1. Enable HTTPS for the domain. Create a MySQL database in the hosting control panel and use its assigned host, database name, user, and password.
2. Import the three SQL files, in order, into the selected database through the hosting phpMyAdmin. The scripts operate on the selected database and do not require CREATE DATABASE access.
3. Upload the PHP routes, `assets`, `admin`, `config`, `includes`, `uploads`, `robots.txt`, and their `.htaccess` files to the domain’s `htdocs`. Configure `config/local.php` there. The SQL files and documentation can stay on your computer.
4. Open the HTTPS site. Confirm direct requests to `config/config.php`, `config/local.php`, `includes/functions.php`, and `uploads/` return 403 or 404 before recording customer data. The PHP process needs write access to `uploads`.
5. Create the owner over HTTPS, remove the setup token, then enter the production URL in **Settings**. Submit the resulting `sitemap.php` URL to your search console. Verify a booking and enquiry in the owner dashboard with temporary test data and remove the test data before launch.
6. Replace the homepage photograph and publish approved work. Unpublish the sample albums, replace or hide the sample packages, and enter the verified Facebook URL when available. For clips, add the approved HTTPS film or reel link to an album.

### Messages and payments

Bookings and enquiries are always stored first. Click-to-chat opens WhatsApp with a prepared message, which the sender reviews and sends. The dashboard shows pending bookings and unread enquiries. The owner can open a booking confirmation draft in WhatsApp or their email app.

Optional email acknowledgements use PHP `mail()` only when a validated `mail_from` is configured and the host supports mail. InfinityFree may restrict this function. Keep it disabled if hosting mail is unavailable, and use the dashboard and click-to-chat or email links. Local tests exercised saving and drafts without sending real messages.

Payment records describe cash, UPI, bank transfers, or other payments the studio has already received. Recorded revenue comes from the payment table. Enter a booking-specific quoted total to calculate the balance. The site does not collect card or payment credentials.

## File map

| File or directory | Responsibility |
| --- | --- |
| `index.php`, `about.php`, `services.php`, `portfolio.php`, `packages.php` | Public studio, services, portfolio, and packages |
| `booking.php`, `contact.php` | Validate and save public submissions; show booking references |
| `includes/bootstrap.php`, `includes/site.php` | Connect the database, initialize sessions and language, and render the shared site |
| `includes/functions.php`, `includes/forms.php` | Queries, escaping, CSRF, form inputs, validation, and idempotency |
| `admin/index.php`, `includes/admin-*.php` | Owner setup, sign-in, management modules, and reports |
| `media.php`, `uploads/` | Publish validated images through PHP based on gallery and service visibility |
| `config/database.php`, `database/` | PDO configuration and versioned SQL |
| `assets/` | Local styles, accessible menus and gallery controls, fonts, and labeled example photographs |

[Diagrams, demonstration steps, and testing notes](docs/project-guide.md)
