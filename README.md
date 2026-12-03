# Computer Sales Management System

## Computer Sales Management System

The business modules use the existing `computer_sales_db` tables. Optional
authentication features add only the email and revocation data needed for
registration approval, persistent sessions, and password recovery.

### Local database configuration

The local credentials are in `config/database.local.php`, which is excluded by
`.gitignore`. Keep that file local. The committed example is
`config/database.local.example.php`.

The project has been configured for the supplied XAMPP settings:

- Host: `localhost`
- Port: `3306`
- Database: `computer_sales_db`
- Username: `root`
- Password: empty

### First administrator

With Apache and MySQL running in XAMPP, open `setup-admin.php` from this
computer and create the first administrator with a unique username and a
password of at least 12 characters. The setup page is restricted to localhost
and is disabled as soon as an admin account exists. Passwords are stored with
PHP `password_hash()`. After creating the account, delete `setup-admin.php`
from the server immediately.

Sign in at `login.php`. Authentication uses the existing user roles
(`admin`, `manager`, and `staff`) and active-account flag. Use the sign-out
button to end the session.

### CAPTCHA, registration, and password recovery setup

The authentication forms support Cloudflare Turnstile. Copy
`config/app.local.example.php` to `config/app.local.php` and set your Turnstile
site and secret keys there. Keep `app.local.php` private and untracked. Do not
put secret keys in PHP pages or JavaScript. Login remains available without
CAPTCHA when keys are not configured; registration and password-reset requests
remain blocked until CAPTCHA is configured. Once configured, each flow requires
a valid Turnstile response.

Configure `base_url` to the canonical application URL and `mail_from` to an
address on your mail domain. Password recovery uses PHP `mail()`; configure a
local SMTP relay in the XAMPP PHP configuration and test mail delivery before
relying on recovery. Reset links also require working mail delivery.

Run the following once from PowerShell to add the minimal auth columns/tables:

```powershell
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\computer-sales-system\database\migrate-auth-enhancements.php'
```

The migration is restricted to `computer_sales_db` and safe to rerun. It adds
nullable `users.email`, `users.auth_version`, and the `remember_tokens` and
`password_reset_tokens` tables; existing users and business tables are
preserved. Existing accounts can add an email address under **Settings**.
Public registration creates inactive staff accounts that an administrator must
activate in **User Management**. Remember-me cookies use random tokens stored
as hashes and expire after 30 days. Password reset links are single-use,
expire after 30 minutes, and are rate-limited per account.

## Dashboard

The authenticated `dashboard.php` retrieves its figures from
`api/dashboard.php` using the existing sales, product, category, brand, branch,
salesperson, and payment-method tables. The year selector filters the KPIs and
breakdown charts; the yearly revenue chart compares 2022 through 2026.
Chart.js is loaded from jsDelivr, so the browser needs access to that CDN to
render charts.

## Product management

The authenticated `pages/products.php` page and `api/products.php` manage the
existing products, categories, and brands tables. Product writes validate
category/brand references, use prepared statements and CSRF protection, and
preserve products with sales history by preventing their deletion. Low stock
is defined as stock quantity at or below the product's reorder level.

## Reference management

The authenticated `pages/references.php` page manages existing categories,
brands, branches, salespersons, and payment methods. The module does not create
tables. It blocks deletion when a record is referenced by products, sales, or
salesperson assignments; branches and salespersons can be deactivated to
preserve historical records.

## Sales and point of sale

The authenticated `pages/sales.php` page records sales in the existing `sales`
table and displays up to 300 matching history rows. Checkout uses the current
product price from MySQL, locks the product row while verifying stock, and
commits the sale and stock decrement in one transaction. Transaction IDs use
the `PC-YYYY-XXXXXX` format and continue after any existing numeric IDs for the
current year. Receipts are available from the history list and are printable.
No database tables are created by this module.

## Sales reports

The authenticated `pages/reports.php` page reads live sales and related product,
category, brand, branch, salesperson, and payment-method records through
`api/reports.php`. It supports daily, monthly, yearly, and performance reports,
2022–2026 year selection, optional date ranges, revenue/transaction/unit
totals, revenue charts, CSV export, and print-friendly output. It does not
create or alter database tables.

## Access control and security

Authenticated pages and APIs validate the session and role from the existing
`users` table. Admins can access all management areas; managers can access the
dashboard, products, sales, and reports; staff can access sales and receipts.
Reference-data and user management are admin-only. Settings are available to
all signed-in roles. APIs return `401` for unauthenticated requests and `403`
when an authenticated user lacks permission. State-changing requests require
a session CSRF token. Password changes and administrative role/status changes
invalidate existing sessions.

Session cookies are HTTP-only, SameSite=Lax, and Secure when served over HTTPS;
remember-me cookies are HTTP-only and use the same path/security policy.
Authenticated responses are not cached. `config/.htaccess` blocks direct HTTP
access to local configuration files on Apache/XAMPP. Keep both
`config/database.local.php` and `config/app.local.php` untracked and do not
expose them in backups or logs.

## Visual system

Authenticated pages share reusable PHP header/sidebar/footer includes and a
global visual system in `assets/css/style.css`, with Bootstrap layout styles
and Lucide icons. Page-specific behavior and styles remain in their own files.
The dashboard adds a database-backed monthly trend and recent transaction
table alongside its existing yearly and performance charts.

### Smoke test

From PowerShell, check the connection through the local PHP CLI:

```powershell
$probe = @'
<?php
$pdo = require 'C:\xampp\htdocs\computer-sales-system\config\database.php';
echo $pdo->query('SELECT DATABASE()')->fetchColumn(), PHP_EOL;
'@
$probe | & 'C:\xampp\php\php.exe'
```
