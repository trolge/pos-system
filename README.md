# POS System

A lightweight PHP 8.1+ and MySQL point-of-sale starter for a small convenience store. It includes administrator and clerk accounts, role-based access, email password recovery, product and stock management, and cash checkout with an automatic change calculator.

## Requirements

- PHP 8.1 or later with `pdo_mysql` and `mbstring` enabled
- MySQL 8.0+ (or a compatible MySQL/MariaDB release)
- Composer

## Install

1. Create a MySQL database and import [`schema.sql`](./schema.sql).
2. Run `composer install` from this folder to install the mailer dependency.
3. Configure these environment variables in the PHP/web-server environment:

   | Variable | Required | Description |
   | --- | --- | --- |
   | `DB_HOST` | No | MySQL host (defaults to `127.0.0.1`) |
   | `DB_PORT` | No | MySQL port (defaults to `3306`) |
   | `DB_NAME` | Yes | Database name |
   | `DB_USER` | Yes | Database user |
   | `DB_PASS` | Yes | Database password |
   | `APP_BASE_URL` | For password resets | Absolute HTTPS URL of the application (HTTP is allowed for localhost only) |
   | `SMTP_HOST` | For password resets | SMTP server hostname |
   | `SMTP_PORT` | For password resets | SMTP port (commonly `587` for TLS or `465` for SSL) |
   | `SMTP_USERNAME` | Optional | SMTP username; configure with `SMTP_PASSWORD` |
   | `SMTP_PASSWORD` | Optional | SMTP password; configure with `SMTP_USERNAME` |
   | `SMTP_ENCRYPTION` | For password resets | `tls` (default) or `ssl` |
   | `MAIL_FROM_ADDRESS` | For password resets | Valid sender email address |
   | `MAIL_FROM_NAME` | No | Sender display name (defaults to `POS System`) |

4. Point your PHP web root at this folder and open `index.php`. The first visit lets you create the first administrator account. Use a valid email address and a password of at least 12 characters. There is no built-in/default login.

   For a local-only quick start, configure the variables in your PHP server's environment, import the schema, then run `php -S 127.0.0.1:8000` from this folder and open `http://127.0.0.1:8000`. Or use XAMPP controller and set the DocumentRoot value to the folder of this file.

After the first administrator is created, the sign-in page offers public clerk registration; new accounts are always assigned the clerk role and cannot manage inventory. Administrators can also create clerk accounts from User accounts. Only administrators can access catalog/stock, clerk management, and receipts/history. Clerks can use the POS and their own Account settings page to change their password. Administrators can also change their own password and update account email addresses; setting an email is required for password recovery on existing accounts that were migrated without one.

Page actions use dedicated PHP handlers in `handlers/`, so the page files focus on rendering and POS workflows do not require JavaScript. The shared PDO connection is defined in `database.php` and loaded by `config.php`.

## Checkout behavior

- Checkout accepts cash only. Entering the amount received calculates the change immediately; checkout is blocked until the cash covers the total.
- Calculate and apply a discount to the final total without entering cash; cash is only needed to calculate change or complete checkout.
- Add multiple fixed rupiah and percentage discounts to one sale. Percentages are calculated from the original subtotal first (combined percentage is limited to 100%), then fixed discounts are subtracted. Remove individual discounts or clear them all before checkout. Discount details, cash received, and change due are stored with each sale.
- The browser never supplies trusted prices or totals: checkout re-reads current product prices and locks stock rows in a database transaction.
- Password reset links are single-use, expire after 60 minutes, and are stored as hashes. Reset requests return the same response whether or not an email address is registered. Configure SMTP before relying on password recovery; delivery errors are written to the PHP server log.

This is a small-store starter, not a complete accounting, tax, refund, or multi-register system. Add backups, HTTPS, operational monitoring, and store-specific processes before using it for live sales.
