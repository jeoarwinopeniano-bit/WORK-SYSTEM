# Workspace · PHP work management system

A responsive PHP and MySQL work management app with registration, 6-digit email verification, login/logout, task assignment, an overdue-aware calendar, announcements, notifications, records, and profile settings.

## Setup

1. Start MySQL or MariaDB and import `database/schema.sql` in phpMyAdmin.
2. If your MySQL login differs from the default XAMPP login, edit the clearly labeled values in `config/database.php`.
3. To send verification email, enter your SMTP username and password in `config/mail.php`. For Gmail, use your full Gmail address and a Google App Password. The sender address defaults to your Gmail address.
4. Start Apache and MySQL in the XAMPP Control Panel, open `http://localhost/WORK-SYSTEM/`, and register. Enter the code emailed to you to verify the account. Each later sign-in also requires a code.

Codes expire after 10 minutes. Five incorrect attempts require a new code. For Gmail, enable 2-Step Verification and create an App Password. Use SMTP host `smtp.gmail.com`, port `587`, and encryption `tls`; your normal Gmail password will not work. If PHPMailer cannot send, check your settings in `config/mail.php` and the latest XAMPP `php_error_log` entry, then use **Send a new code** on the verification page.

The first account in the database becomes the admin. Admins can create tasks for any account and see the team calendar; regular accounts see and manage their own tasks. An unfinished task is labeled **Overdue** after its due date and stays open until someone marks it complete.

For an existing database, the app adds any missing verification fields automatically when you register, sign in, or submit the verification form. If your MySQL account cannot change table columns, select `work_management` in phpMyAdmin and run `database/migrations/002_email_verification_codes.sql`. If the `users` table does not exist yet, import `database/schema.sql` first. The standalone schema is for a fresh database.

## Project layout

- `app/` — shared helpers, email delivery, and page layouts
- `config/database.php` — PDO MySQL connection
- `database/` — fresh-install schema and existing-database migration
- `public/` — document root, feature folders, and browser assets
- `vendor/phpmailer/phpmailer/src/` — the seven PHPMailer source files supplied for this project
- `config/mail.php` — SMTP settings for sending verification codes

Codes are generated with a cryptographically secure random number generator, stored only as password hashes, expire after 10 minutes, and are cleared after successful verification.
