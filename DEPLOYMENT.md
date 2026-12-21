# Hostinger deployment

## Requirements

- Hostinger shared hosting with PHP 8.1 or later.
- MySQL with the PDO MySQL and `mbstring` extensions enabled.
- An HTTPS-enabled domain.

## Deploy the application

1. In hPanel, create a MySQL database and database user. Grant that user access to the database.
2. Upload the contents of this project (including `index.php`, `backend/`, `frontend/`, and the root `.htaccess`) into `public_html`. Do not upload `.git` or your local `backend/database/config.local.php`.
3. Copy `backend/database/config.local.php.example` to `backend/database/config.local.php` on the server. Fill in the database host, database name, username, password, and port from hPanel. This config file is excluded from Git and its directory is blocked from direct web access.
4. Export the existing `final_nooma` database from local phpMyAdmin and import it into the Hostinger database. Database exports are not included in this repository; keep exports and real customer data out of Git.
5. Enable HTTPS for the domain in hPanel, then test login, reservations, table management, and user management.

## Database migrations

Apply each SQL file in `backend/database/migrations/` to the target database before deploying code that depends on it. For a database that does not yet have the inventory `stock` column, import `20261216_add_inventory_stock.sql` once using phpMyAdmin or the MySQL command line. Skip it if the database export already includes that column. Existing rows get an unset stock count; enter the actual number of items on hand in the inventory page. Do not infer this count from `quantity`, which is the content amount per item. Then apply `20261217_storehub_sync.sql`; it creates the StoreHub sync ledger and allows fractional package counts in `inventory.stock`.

## StoreHub sales sync

For local XAMPP, copy `.env.example` to `.env` in the project root and fill in `STOREHUB_BASE_URL`, `STOREHUB_USERNAME`, and `STOREHUB_PASSWORD`. The root `.env` is ignored by Git and blocked from direct web access. Production servers can use environment variables with the same names instead. Apply the inventory stock migration and `20261217_storehub_sync.sql` before using the endpoint. An authenticated user can send a JSON `POST` to `backend/InventoryManagement/StoreHubSync.php` with `{"date":"YYYY-MM-DD"}` and the session CSRF token in the `X-CSRF-Token` header. The endpoint syncs products present in that date's transactions into `menu`, skips existing product IDs, and deducts recipe ingredient usage from the linked Bar or Kitchen inventory stock. Ingredient recipe units are converted to the inventory item's unit and divided by its content-per-item quantity; therefore, `stock` can contain fractional package counts. Re-syncing a date adjusts only the difference from the previous sync.

The application detects whether it is installed at the domain root or in a subdirectory and builds internal URLs accordingly. If automatic detection does not match your setup, set `APP_BASE_PATH` to the URL path (for example, `/restaurant`); use an empty value when installed directly in `public_html`.

For deployments that use environment variables instead of `config.local.php`, configure `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and optionally `DB_PORT` (defaults to `3306`). Environment variables take precedence over the local config file.

## Before going live

- Use a unique, strong database password and never commit `config.local.php` or database exports.
- Create or verify an active administrator account before removing access to the local database.
- Confirm PHP error display is disabled in production and review the hosting error log if the site returns an error.
- Keep a private backup of the database and application files before updates.
- For local XAMPP, create `backend/database/config.local.php` with your local database settings; keep this machine-specific file out of Git and do not upload it to production.
