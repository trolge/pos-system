# POS System

A lightweight PHP 8.1+ and MySQL point-of-sale starter for a small convenience store. It includes a protected owner account, product and stock management, and cash checkout with an automatic change calculator.

## Requirements

- PHP 8.1 or later with `pdo_mysql` and `mbstring` enabled
- MySQL 8.0+ (or a compatible MySQL/MariaDB release)

## Install

1. Create a MySQL database and import [`schema.sql`](./schema.sql).
2. Configure these environment variables in the PHP/web-server environment:

   | Variable | Required | Description |
   | --- | --- | --- |
   | `DB_HOST` | No | MySQL host (defaults to `127.0.0.1`) |
   | `DB_PORT` | No | MySQL port (defaults to `3306`) |
   | `DB_NAME` | Yes | Database name |
   | `DB_USER` | Yes | Database user |
   | `DB_PASS` | Yes | Database password |

3. Point your PHP web root at this folder and open `index.php`. The first visit lets you create the owner username and password. The password must be at least 12 characters. There is no built-in/default login.

   For a local-only quick start, configure the variables in your PHP server's environment, import the schema, then run `php -S 127.0.0.1:8000` from this folder and open `http://127.0.0.1:8000`. Or use XAMPP controller and set the DocumentRoot value to the folder of this file.

After signing in, use the sidebar to switch between Point of sale, Store catalog & stock, and Receipts & history. In the catalog, set a product's price or stock to an exact value, or use the separate restock action to add units.
Page actions use dedicated PHP handlers in `handlers/` (`index-handler.php`, `catalog-handler.php`, and `history-handler.php`), so the page files focus on rendering and the POS workflows do not require JavaScript. The shared PDO connection is defined in `database.php` and loaded by `config.php`.

## Checkout behavior

- Checkout accepts cash only. Entering the amount received calculates the change immediately; checkout is blocked until the cash covers the total.
- Calculate and apply a discount to the final total without entering cash; cash is only needed to calculate change or complete checkout.
- Add multiple fixed rupiah and percentage discounts to one sale. Percentages are calculated from the original subtotal first (combined percentage is limited to 100%), then fixed discounts are subtracted. Remove individual discounts or clear them all before checkout. Discount details, cash received, and change due are stored with each sale.
- The browser never supplies trusted prices or totals: checkout re-reads current product prices and locks stock rows in a database transaction.

This is a small-store starter, not a complete accounting, tax, refund, or multi-register system. Add backups, HTTPS, operational monitoring, and store-specific processes before using it for live sales.
