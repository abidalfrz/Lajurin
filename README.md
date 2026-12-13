# Lajurin

**Department:** Informatics Engineering  
**Course:** Framework-Based Programming  
**Class:** D

### Team Members

| No. | Name | Student ID (NRP) |
|---|---|---|
| 1 | Muhammad Abid Baihaqi Al Faridzi | 5025241133 |
| 2 | William Hans Chandra | 5025241138 |
| 3 | Yoseph Kevin Hendrata | 5025241146 |

## Description

Lajurin is a single-warehouse inventory management web application built with **Laravel 13**. It manages item catalogs and categories, records transactional stock-in and stock-out movements with concurrency safety, supports auditable movement reversals and physical stock counts (*stock opname*), and provides per-item stock cards and CSV reports. The default UI language is English, with an **EN / ID** language switcher available on both the sign-in screen and internal pages.

## Live Demo

- **Deployed URL:** [https://lajurin.munglabs.com](https://lajurin.munglabs.com/)

You can sign in to the hosted demo using any of the role-based accounts below:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@lajurin.example` | `test12345678` |
| Warehouse Staff | `warehouse_staff@lajurin.example` | `test12345678` |
| Manager | `manager@lajurin.example` | `test12345678` |

## Features & Access Control

Access control is enforced via Laravel Gates (`manage`, `move-stock`, and `reports`) based on each user's role and active status (`is_active`).

| Role | Permissions & Responsibilities |
|---|---|
| Admin | Manages item master records (including item photos), categories, and user accounts; records stock movements and reversals; submits and approves stock counts; accesses the dashboard, stock cards, and all reports with CSV export. |
| Warehouse Staff | Views the dashboard, item catalog, item details/stock cards, and categories; records stock-in/stock-out movements; submits physical stock counts for admin review. |
| Manager | Views the dashboard, item catalog, item details/stock cards, categories, and movement details; accesses all reports (current balances, movement history, stock cards) and downloads CSV exports. |

### Feature Details

- **Authentication & session security:** Email/password login with rate limiting (5 attempts per minute per email and IP). The `EnsureUserIsActive` middleware automatically signs out deactivated accounts on their next request.
- **Warehouse dashboard:** Summarizes active SKUs, out-of-stock items, low-stock items, movements recorded today, a 7-day movement activity bar chart, a stock-health ring breakdown, recent movements, and items needing attention.
- **Item catalog & photos:** Search by SKU or name, filter by category and stock status (`healthy`, `low`, `out`, `archived`), and paginate results. SKUs are automatically uppercased and enforced unique. Admins can upload item photos (JPG, PNG, or WebP up to 2 MB) stored in private storage.
- **Category management:** Manages item categories with unique names. Categories with active items cannot be deactivated, and categories linked to any items cannot be deleted.
- **Stock movements & reversals:** Records receipts (`in`) and issues (`out`) using database row locking (`lockForUpdate`) and a unique UUID `request_id` for idempotency. Balances cannot go negative, and an item's unit is locked once it has movement history. Admins can reverse an `in`/`out` movement once with a mandatory reason.
- **Physical stock counts:** Staff or admins submit physical counts with a reason while the system snapshots the current system stock and latest movement ID. On approval, the system verifies no newer movements occurred to prevent stale adjustments, then posts an `adjustment` movement if there is a variance.
- **Reports & CSV export:** Provides three report tabs — **Current Balances**, **Stock Movements**, and **Stock Card** (with opening and closing balances for the selected period) — with streamed CSV downloads sanitized against spreadsheet formula injection.
- **User management:** Admins can create accounts (minimum 12-character password) and update roles or active status. The system prevents demoting or deactivating the last active admin.

## Application Flow

1. An **Admin** signs in, sets up item categories, creates item records with minimum stock thresholds (and optional photos), and provisions accounts for warehouse staff or managers.
2. **Warehouse Staff** or **Admin** opens **Stock Movements** to record stock-in (`in`) or stock-out (`out`) transactions. The service locks the item row, validates available stock, records `stock_before` and `stock_after`, and updates `current_stock`.
3. If a recording error occurs, an **Admin** opens the movement detail page and executes **Reverse Movement** with a required reason, writing a compensating `reversal` entry while preserving the full audit trail.
4. Periodically, **Warehouse Staff** or **Admin** opens **Stock Counts** to submit physical count results. The system stores a snapshot of the system stock and the latest movement ID at submission time.
5. An **Admin** reviews pending stock counts and clicks **Approve**. Provided no intervening movements have been posted since the snapshot, the system records an `adjustment` movement for the difference.
6. **Admin** or **Manager** monitors warehouse health from the **Dashboard**, inspects per-item ledgers on the **Stock Card**, and uses **Reports** to filter by category, status, movement type, or date range and export CSV files.

## Application Views

### Authentication & Warehouse Operations

| Page | Route | Content & Interaction |
|---|---|---|
| Sign In | `/login` | Email and password form, password visibility toggle, and EN / ID language switcher. |
| Dashboard | `/` | KPI summary cards, 7-day movement chart, stock-health ring, recent movements, and attention list. |
| Items | `/items` | Item catalog with photo thumbnails, SKU/name search, category and status filters, and pagination. |
| Item Detail & Stock Card | `/items/{item}` | Full item details, large item photo, stock status KPIs, and per-item stock card ledger. |
| Create / Edit Item | `/items/create`, `/items/{item}/edit` | Item master form, minimum stock threshold, active/archived toggle, and photo upload (Admin only). |
| Stock Movements | `/movements` | Stock-in/stock-out entry form with live available stock preview and recent movement ledger. |
| Movement Detail | `/movements/{movement}` | Transaction details, counterparty, reference, reason, and **Reverse Movement** form (Admin only). |
| Stock Counts | `/counts` | Physical count submission form and history table with approval controls (Admin only). |

### Administration & Reporting

| Page | Route | Purpose |
|---|---|---|
| Categories | `/categories` | Category list with item counts, plus create, update, deactivate, and delete actions (Admin only). |
| Reports | `/reports` | Three report tabs (*Current Balances*, *Stock Movements*, *Stock Card*) with filters and CSV download (`/reports/csv`). |
| Users | `/users` | Account directory, user creation, and role/active-status management (Admin only). |

## Database Schema

Migrations create the following MySQL/InnoDB tables (alongside Laravel's standard `cache` and `jobs` tables). Foreign keys use `RESTRICT ON DELETE` to preserve ledger integrity, while unique indexes enforce unique SKUs, `request_id` idempotency, single reversals, and one-to-one stock count adjustments.

| Table | Purpose |
|---|---|
| `users` | Account credentials, hashed passwords, role (`admin`, `warehouse_staff`, `manager`), and `is_active` flag. |
| `categories` | Item categories with unique names and active status. |
| `items` | Item master records: `category_id`, unique `sku`, name, unit, `minimum_stock`, `current_stock`, `is_active`, and `image_path`. |
| `stock_movements` | Immutable ledger (`in`, `out`, `reversal`, `adjustment`), `delta_qty`, `stock_before`, `stock_after`, `posted_at` (microsecond precision), `counterparty`, `reason`, `reference`, unique UUID `request_id`, and unique `reversal_of_id`. |
| `stock_counts` | Stock count records: `system_stock`, `physical_stock`, `reason`, `snapshot_movement_id`, `approver_id`, unique `adjustment_id`, and `approved_at`. |

```mermaid
erDiagram
    categories ||--o{ items : groups
    items ||--o{ stock_movements : records
    users ||--o{ stock_movements : posts
    stock_movements |o--o| stock_movements : reverses
    items ||--o{ stock_counts : audited_by
    users ||--o{ stock_counts : submits
    users |o--o{ stock_counts : approves
    stock_movements |o--o{ stock_counts : snapshots
    stock_movements |o--o| stock_counts : adjusts
```

## Tech Stack

- **PHP 8.3+** with `pdo_mysql` and `intl` extensions (plus `pdo_sqlite` for the default test suite).
- **Laravel 13** application framework, **Composer** dependency manager, **PHPUnit 12.5** for testing, and **Laravel Pint** for code style enforcement.
- **MySQL 8.4 (InnoDB)** for transactional storage and row-level locking in production; in-memory SQLite for automated feature tests.
- **Blade, static CSS (`public/lajurin.css`), static JS (`public/lajurin.js`), and local Hotwire Turbo Drive (`public/vendor/turbo.es2017-umd.js`)** — zero Node/Vite build step. The **IBM Plex Sans** font is self-hosted in `public/fonts/`.
- Write permissions required on `storage/` (including `storage/app/private/item-photos`) and `bootstrap/cache/`.

Verify installed tools:

```bash
php -v
php -m
composer --version
mysql --version
```

## Getting Started (Local Setup)

The steps below use an Ubuntu WSL terminal with local MySQL (or Windows XAMPP MySQL) and Laravel's built-in development server.

### 1. Project setup

From the project directory containing `artisan`, install PHP dependencies and create your environment file:

```bash
composer install
cp -n .env.example .env
php artisan key:generate
```

`cp -n` preserves any existing `.env` file. Never commit `.env` to version control.

### 2. Prepare MySQL

#### Option A — MySQL on Ubuntu WSL

```bash
sudo apt update
sudo apt install mysql-server
sudo service mysql start
sudo service mysql status
sudo mysql
```

At the `mysql>` prompt, create a dedicated database and user (replace `CHANGE_THIS_PASSWORD` with your chosen password):

```sql
CREATE DATABASE lajurin
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
CREATE USER 'lajurin'@'127.0.0.1' IDENTIFIED BY 'CHANGE_THIS_PASSWORD';
GRANT ALL PRIVILEGES ON lajurin.* TO 'lajurin'@'127.0.0.1';
EXIT;
```

Test the connection from Ubuntu:

```bash
mysql -h 127.0.0.1 -P 3306 -u lajurin -p lajurin -e "SELECT DATABASE(), VERSION();"
```

#### Option B — XAMPP MySQL on Windows

Start the **MySQL** service in XAMPP, then create the `lajurin` database and user in phpMyAdmin. Use `127.0.0.1` as `DB_HOST` when WSL networking is in *mirrored* mode, or the Windows host IP from `ip route show default` in NAT mode (ensure the MySQL user allows connections from WSL).

### 3. Configure environment

Edit `.env` to match your database credentials and local server URL:

```dotenv
APP_NAME=Lajurin
APP_ENV=local
APP_URL=http://127.0.0.1:8010
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lajurin
DB_USERNAME=lajurin
DB_PASSWORD="CHANGE_THIS_PASSWORD"
```

### 4. Migrate, seed, and run

```bash
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8010
```

Keep the server terminal running and open **http://127.0.0.1:8010/login** in your browser. Press `Ctrl+C` to stop the server.

## Seeding

`DemoSeeder` only runs in `local` or `testing` environments and is idempotent (re-running it preserves existing accounts, passwords, items, and movements). It seeds **3 accounts**, **3 categories** (*Office supplies*, *IT accessories*, *Warehouse supplies*), **6 items** (`ATK-001`, `ATK-002`, `IT-001`, `IT-002`, `WH-001`, `WH-002`), and **12 initial movements** (receipts and issues).

| Role | Demo Email |
|---|---|
| Admin | `admin@lajurin.example` |
| Warehouse Staff | `warehouse_staff@lajurin.example` |
| Manager | `manager@lajurin.example` |

By default, `DemoSeeder` generates a random password and prints it in the terminal when creating new accounts. You can set a custom password (12–72 characters) via `LAJURIN_DEMO_PASSWORD`:

```bash
LAJURIN_DEMO_PASSWORD="your-demo-password-min-12-chars" php artisan db:seed
```

For a clean database without demo records, create an administrator account interactively:

```bash
php artisan lajurin:admin
```

## Project Structure & MVC Flow

```text
InventoryKu/
├── app/
│   ├── Http/
│   │   ├── Controllers/         # HTTP controllers (Dashboard, Item, Category, Movement, StockCount, Report, User, Session, Locale)
│   │   └── Middleware/          # EnsureUserIsActive and SetLocale
│   ├── Models/                  # User, Category, Item, StockMovement, StockCount
│   ├── Providers/               # RBAC Gate definitions (manage, move-stock, reports)
│   ├── Queries/                 # InventoryQueries (item/movement filters, 7-day trend, opening stock)
│   └── Services/                # StockMovementService (ledger transactions, lockForUpdate, idempotency)
├── bootstrap/                   # Application bootstrap and web middleware registration
├── config/                      # Laravel configuration and demo photo map (item-photos.php)
├── database/
│   ├── migrations/              # Schema for users, categories, items, stock_movements, stock_counts
│   └── seeders/                 # DatabaseSeeder and DemoSeeder
├── lang/                        # UI and validation translations (en and id)
├── public/                      # Document root, lajurin.css, lajurin.js, vendor/turbo.es2017-umd.js, SVG mark, local fonts
├── resources/views/             # Blade templates (lajurin/, components/, errors/)
├── routes/                      # web.php (HTTP routes) and console.php (lajurin:admin command)
├── storage/                     # Logs, framework cache, and private uploaded photos (storage/app/private/item-photos)
├── submission/                  # Course submission artifacts and application screenshots
├── tests/                       # Feature tests and MySQL InnoDB concurrency integration test
├── composer.json                # PHP dependencies and test scripts
└── artisan                      # Laravel CLI
```

Routes in `routes/web.php` dispatch incoming requests to controllers after running authentication, active-user, locale, and Gate authorization middleware. Controllers delegate read-heavy queries to `InventoryQueries` and all balance-changing writes to `StockMovementService` inside database transactions. Responses are rendered via Blade views styled with `public/lajurin.css` and enhanced with local Hotwire Turbo Drive for smooth page transitions.

## Storage, Security & Production Deployment

- **Authentication & RBAC:** Passwords are hashed, all forms are CSRF-protected, login attempts are rate-limited to 5 per minute, and deactivated users are signed out automatically. The last active admin cannot be demoted or deactivated.
- **Stock ledger integrity:** `current_stock` is prohibited from direct form edits; every stock change must go through `StockMovementService` inside `DB::transaction` with `lockForUpdate()`. Each movement requires a unique UUID `request_id` to prevent duplicate writes on retries.
- **Stock count & CSV safeguards:** Approving a stock count fails if any newer movement occurred after the snapshot was taken. CSV exports neutralize leading spreadsheet formula characters (`=`, `+`, `-`, `@`, tab, carriage return, newline) to prevent CSV formula injection.
- **Private item photos:** Uploaded photos (JPG, PNG, WebP up to 2 MB) are stored in `storage/app/private/item-photos` and served via the authenticated `/items/{item}/photo` endpoint with `Cache-Control: private, no-cache` and `X-Content-Type-Options: nosniff`. Include this directory in persistent volumes and backups.
- **Production deployment checklist:**
  - Point the web server document root to `public/` and serve exclusively over **HTTPS**.
  - Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to your public HTTPS domain, and `SESSION_SECURE_COOKIE=true`.
  - Use **MySQL 8.4 (InnoDB)** with **PHP OPcache** enabled on the host.
  - Install production dependencies and warm Laravel caches during release:
    ```bash
    composer install --no-dev --optimize-autoloader
    php artisan migrate --force
    php artisan optimize
    ```
  - After changing `.env` or deploying updates, refresh caches with `php artisan optimize:clear && php artisan optimize`.

### Demo Photo Credits

Demo item illustrations are loaded from Wikimedia Commons in the browser (falling back to an item icon when offline or unavailable):

| SKU | Photo | Credit & License |
|---|---|---|
| `ATK-001` | [A4 Paper](https://commons.wikimedia.org/wiki/File:80_GSM_A4_PAPER.jpg) | Nitol Paper, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `ATK-002` | [Black Ballpoint Pen](https://commons.wikimedia.org/wiki/File:Black_pen.jpg) | Petsamu19, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `IT-001` | [USB-C Cable](https://commons.wikimedia.org/wiki/File:USB_Type_C.jpg) | FarGah1, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| `IT-002` | [Wireless Mouse](https://commons.wikimedia.org/wiki/File:Microsoft-wireless-mouse.jpg) | Evan-Amos, Public Domain |
| `WH-001` | [Packing Tape](https://commons.wikimedia.org/wiki/File:Box_Sealing_Tape_Large_Roll.jpg) | Imsquare22, Public Domain |
| `WH-002` | [Shipping Box](https://commons.wikimedia.org/wiki/File:Cardbord_box_001.jpg) | Renmontom, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

## Testing

The default test suite runs against in-memory SQLite to verify HTTP flows, validation, RBAC, photo uploads, seeders, and ledger integrity:

```bash
composer test
vendor/bin/pint --test
```

To verify real parallel transaction locking against MySQL InnoDB (`tests/Integration/MySqlStockConcurrencyTest.php`), create a **separate** MySQL database ending in `_test` (e.g., `lajurin_test`), run migrations, and execute the `Integration` suite:

```bash
DB_DATABASE=lajurin_test php artisan migrate
LAJURIN_MYSQL_TEST_DATABASE=lajurin_test composer test -- --testsuite Integration
```

The integration suite reads `LAJURIN_MYSQL_TEST_HOST`, `LAJURIN_MYSQL_TEST_PORT`, `LAJURIN_MYSQL_TEST_USERNAME`, and `LAJURIN_MYSQL_TEST_PASSWORD` when overriding the defaults (`127.0.0.1:3306`, user `lajurin`). It asserts that two concurrent stock-outs of `8` from a balance of `10` result in exactly one success, one rejection, a final balance of `2`, and no duplicate write when the successful request is replayed.

### MVP Acceptance Checklist

- Responsive layout verified at 320 px, 768 px, and 1280 px viewports (Sign In, Items, Stock Movements) with full keyboard navigation.
- Issuing more than available stock displays a field-level error on quantity while preserving user input; references on the **Stock Card** match movement details and CSV exports for the same period.
- Staging performance targets p95 latency under 2 seconds for paginated item lists and movement reports with 5,000 SKUs and 50,000 movements.

## Screenshots

**Sign In**

![Lajurin sign-in page with EN and ID language switcher](submission/03_DOKUMENTASI/screenshots/01-login.png)

**Warehouse Dashboard**

![Lajurin dashboard showing SKU metrics, 7-day movement activity, stock health, and items needing attention](submission/03_DOKUMENTASI/screenshots/02-dashboard.png)

**Item Catalog**

![Item catalog with photo thumbnails, categories, stock levels, and status badges](submission/03_DOKUMENTASI/screenshots/03-daftar-barang.png)

**Low Stock Filter**

![Item catalog filtered by Low Stock status](submission/03_DOKUMENTASI/screenshots/04-filter-stok-menipis.png)

**Item Detail & Stock Card**

![SKU ATK-001 detail page with item photo, stock KPIs, and stock card ledger](submission/03_DOKUMENTASI/screenshots/05-detail-barang-kartu-stok.png)

**Add Item Form**

![Form for creating a new item with photo upload](submission/03_DOKUMENTASI/screenshots/06-tambah-barang.png)

**Category Management**

![Admin category management page](submission/03_DOKUMENTASI/screenshots/07-kategori.png)

**Stock Movements**

![Two-column stock movements page with stock-in/out toggle, live balance preview, and recent ledger](submission/03_DOKUMENTASI/screenshots/08-mutasi-stok.png)

**Movement Detail & Reversal**

![Stock movement detail page with the Reverse Movement form](submission/03_DOKUMENTASI/screenshots/09-detail-mutasi.png)

**Stock Counts**

![Physical stock count submission and admin approval list](submission/03_DOKUMENTASI/screenshots/10-stok-opname.png)

**Current Balances Report**

![Current stock balances report with category/status filters and CSV download button](submission/03_DOKUMENTASI/screenshots/11-laporan-saldo.png)

**Stock Card Report**

![Per-item stock card report showing opening balance, movement history, and closing balance](submission/03_DOKUMENTASI/screenshots/12-laporan-kartu-stok.png)

**User Management**

![Admin user management page for roles and active status](submission/03_DOKUMENTASI/screenshots/13-pengguna.png)

**Mobile Dashboard**

![Responsive Lajurin dashboard on a mobile viewport](submission/03_DOKUMENTASI/screenshots/14-dashboard-ponsel.png)
