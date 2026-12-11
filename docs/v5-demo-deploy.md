# Saf ERP — V5 demo & live release guide

Major release: money UX, income-statement redesign, payment instruments, WAC+BOM costing cleanup, and removal of classic manufacturing-account leftovers.

| Release | Branch | Notes |
|---|---|---|
| 4.2.0 | `v4.2` | Opening balances, auto SKU, BOM WAC, MRP on master |
| 5.0.0 | `v5` | IS redesign, payment instruments, advances liability, drop unused manufacturing reports/COA |
| **5.1.0** | **`v5`** | HR, CRM, clients, sales/agent/logistics/manufacturing masters, production documents, material check on run save |

---

## 0. Golden rules

1. **Demo and live are different folders and different MySQL databases.** Never reseed live.
2. Deploying / reseeding as `root` breaks file ownership. Apache/PHP-FPM runs as `www-data`. Always heal after.
3. Never open the site until heal checklist passes `curl -I` with **HTTP 200**.
4. Leave secrets in `.env` only — never commit passwords.

| Host | Path (typical) | Database action |
|---|---|---|
| `demo.amarsaf.com` | `/var/www/demo.amarsaf.com` | `migrate:fresh --seed` OK |
| `erp.amarsaf.com` | live app folder | `migrate --force` **only** — never fresh/seed |

---

## 1. Before you start

```bash
cd /var/www/demo.amarsaf.com   # or the live path — confirm first
pwd
grep -E '^(APP_URL|DB_DATABASE|APP_VERSION)=' .env
```

Confirm `DB_DATABASE` is the intended DB before any migrate/seed.

Backup (recommended on live):

```bash
php artisan down --retry=60 || true
mkdir -p storage/app/backups/database
php artisan db:backup \
  || mysqldump -u"$DB_USER" -p "$DB_NAME" > "storage/app/backups/database/before-v5-$(date +%F-%H%M).sql"
```

---

## 2. Pull V5

```bash
cd /var/www/demo.amarsaf.com   # or live path

git fetch --prune origin
git checkout v5
git pull --ff-only origin v5

composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev
npm ci
npm run build
```

Set version in `.env`:

```bash
APP_VERSION=5.1.0
```

### Migrations included in 5.1.0

These run with `php artisan migrate --force` after the 5.0.0 migrations. Live: migrate only.

- `2026_12_07_200000_add_hr_master_and_supplier_items`
- `2026_12_07_210000_add_contract_extra_splits`
- `2026_12_07_220000_add_employee_code_blood_and_schedules`
- `2026_12_07_230000_add_leave_types_to_hr_master`
- `2026_12_07_240000_add_crm_channel_district_and_complaints`
- `2026_12_07_250000_add_clients_and_order_buyer`
- `2026_12_07_260000_add_client_company_details`
- `2026_12_08_010000_add_sales_master_and_order_totals`
- `2026_12_08_020000_add_agent_master`
- `2026_12_11_140000_add_logistics_master`
- `2026_12_11_150000_add_contract_templates`
- `2026_12_11_160000_add_manufacturing_master`
- `2026_12_11_170000_add_batch_code_pattern`
- `2026_12_11_180000_add_qc_decisions_to_manufacturing_master`

Do not run `PermissionsSeeder` on a normal 5.1 update. It rewrites role mappings.

### Migrations included in 5.0.0

Run these on **both** demo and live (live: migrate only):

- `2026_12_01_100000_add_payment_instrument_to_receipts_table`
- `2026_12_01_101000_add_payment_instrument_to_agent_advances_table`
- `2026_12_01_102000_add_payment_instruments_to_money_out_tables`
- `2026_12_01_120000_reclassify_agent_advances_as_liability`
- `2026_12_01_130000_drop_bom_material_unit_cost_override`
- `2026_12_01_130100_deactivate_unused_manufacturing_coa_leaves`

---

## 3. Database step

### Demo only — clean sandbox reseed

```bash
php artisan migrate:fresh --seed --force
php artisan storage:link
```

Default local/demo login after seed (when seed password envs are unset locally):

- Email: `super@saferpv.local`
- Password: `password`

### Live company — migrate only

```bash
php artisan migrate --force
php artisan storage:link
```

**Never** run `migrate:fresh`, full `--seed`, or `erp:reset-for-production` on live unless you intentionally wipe the company books.

---

## 4. Role logins on **erp.amarsaf.com** only

Demo already has working users — **do not reseed demo for this.**  
Only live (`erp.amarsaf.com`) needs the same `*@saferpv.local` role accounts as local.

This seeds **users only** (`updateOrCreate` by email). It does **not** wipe invoices, stock, or journals.

### 4a. On the live app folder

```bash
cd /var/www/erp.amarsaf.com   # confirm path if different
pwd
grep -E '^(APP_URL|DB_DATABASE)=' .env
# APP_URL must be https://erp.amarsaf.com — not demo
```

### 4b. Put passwords in **live** `.env` (never commit)

```bash
SEED_USER_PASSWORD=ChooseAStrongPassword   # super@saferpv.local

SEED_PASSWORD_ADMIN=...
SEED_PASSWORD_ACCOUNTS=...
SEED_PASSWORD_PURCHASE=...
SEED_PASSWORD_WAREHOUSE=...
SEED_PASSWORD_PRODUCTION=...
SEED_PASSWORD_SALES=...
SEED_PASSWORD_DELIVERY=...
SEED_PASSWORD_LOGISTICS=...
SEED_PASSWORD_QC=...
```

Leave a `SEED_PASSWORD_*` empty to skip that role. Then:

```bash
sudo -u www-data php artisan config:clear
```

### 4c. Seed users only

```bash
sudo -u www-data php artisan db:seed --class=Database\\Seeders\\Users\\ProductionUsersSeeder --force
```

| Email | Role |
|---|---|
| `super@saferpv.local` | Super admin |
| `admin@saferpv.local` | Admin |
| `accounts@saferpv.local` | Accounts officer |
| `purchase@saferpv.local` | Purchase executive |
| `warehouse@saferpv.local` | Warehouse officer |
| `production@saferpv.local` | Production officer |
| `employee@saferpv.local` | Sales officer |
| `sales.manager@saferpv.local` | Delivery coordinator |
| `logistics@saferpv.local` | Logistics coordinator |
| `qc@saferpv.local` | QC officer |

### 4d. If login works but menus/permissions look empty

```bash
sudo -u www-data php artisan db:seed --class=Database\\Seeders\\RolesSeeder --force
sudo -u www-data php artisan db:seed --class=Database\\Seeders\\Users\\PermissionsSeeder --force
sudo -u www-data php artisan config:clear
```

Log in at https://erp.amarsaf.com with `super@saferpv.local` + `SEED_USER_PASSWORD`.

---

## 5. HEAL (mandatory after every root deploy / reseed)

### 5a. Ownership & permissions

```bash
cd /var/www/demo.amarsaf.com   # or live path

chown -R www-data:www-data .
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

chmod 640 .env
chown www-data:www-data .env
```

Proof:

```bash
ls -la config/database.php config/app.php .env
sudo -u www-data test -r config/database.php && echo CONFIG_READ_OK || echo CONFIG_READ_FAIL
sudo -u www-data test -r .env && echo ENV_READ_OK || echo ENV_READ_FAIL
```

### 5b. Rebuild Laravel bootstrap caches

```bash
rm -f bootstrap/cache/config.php \
      bootstrap/cache/packages.php \
      bootstrap/cache/services.php \
      bootstrap/cache/routes-v7.php \
      bootstrap/cache/routes.php

composer dump-autoload -o
sudo -u www-data php artisan package:discover --ansi
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
sudo -u www-data php artisan up
```

---

## 6. Verify before you leave SSH

```bash
curl -I https://demo.amarsaf.com   # or live URL
# expect: HTTP/2 200

sudo -u www-data php artisan about | head -30
sudo -u www-data php artisan migrate:status | tail -20
tail -n 30 storage/logs/laravel.log
```

Smoke-check in browser:

1. Login as `super@saferpv.local`
2. Income statement — tree with codes, print/PDF shows Code / Line / Type / Amount / %
3. Chart of accounts — COGS root (was Manufacturing Account); no DL/OH/opening-closing noise
4. Receipt / agent advance / bill payment — payment instrument select works
5. Reports menu — no Manufacturing schedule, no Production variance
6. Low stock — `/admin/reports/low-stock`

---

## 7. What V5 removed (so support knows)

| Removed | Replacement |
|---|---|
| Manufacturing schedule report | Production reports + P&L COGS |
| Production variance report | Not needed under locked WAC BOM |
| Dead `/admin/inventory/low-stock` page | `/admin/reports/low-stock` (old URL 301s) |
| BOM `material_unit_cost` override column | Computed from WAC BOM lines; run cost still stored on production |
| COA leaves 51002 / 52xx / 53xx / 54xx | Deactivated; root renamed **Cost of Goods Sold** |

---

## 8. Rollback note

If V5 must be rolled back on live: restore DB backup from §1, then `git checkout v4.2 && git pull --ff-only origin v4.2`, rebuild assets, heal. Do not partially reverse only some of the December 2026 migrations without a DB restore.
