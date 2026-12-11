# Changelog

All notable Saf ERP changes are recorded here.

Format based on [Keep a Changelog](https://keepachangelog.com/).  
Version tags follow [Semantic Versioning](https://semver.org/).

---

## [5.1.0] - 2026-12-11

Operational masters and manufacturing paperwork on top of 5.0.0. Same `v5` branch.

### Added

- HR master (departments, designations, leave types, payroll components), employee codes, and one-page hire with contract and allowance.
- Contract templates and printable contract paper.
- CRM hub, channels, districts, and customer complaints.
- Clients as order buyers, with company details and MRP pricing.
- Sales, agent, logistics, and manufacturing masters (lines, shifts, batch-code pattern, QC decision labels).
- Automatic batch codes from the manufacturing-master pattern.
- Production order document lines: material, SKU, quantity, WAC, line cost, unit cost, run cost, and total.
- Material availability check when a production run is saved. The form shows how many finished units the warehouse can cover.

### Changed

- Dashboard, manufacturing, BOM, batch, and production screens use the shared KPI cards and the dark theme.
- Production list filters (waiting for QC, confirm stock, in stock) and output-by-line cards with the period calendar.
- Warehouse confirmation still refuses to post finished goods the components cannot cover. The shortage is shown on the order before that step.

### Notes for deploy

- Branch: **`v5`**. Set `APP_VERSION=5.1.0`. See [`docs/v5-demo-deploy.md`](docs/v5-demo-deploy.md).
- Live: `migrate --force` only. Do not fresh-seed, and do not run `PermissionsSeeder` on a normal update.
- After pull: `npm run build`, then the heal checklist.

## [5.0.0] - 2026-12-01

Major money / accounting UX release. Income statement redesigned for WAC+BOM operations, payment instruments on money flows, agent advances as liability, and classic manufacturing-account leftovers removed.

### Added

- Income statement tree UI (COA-style): real account codes, sentence-case labels, prior-period / last-year compare pills, print expand-all, print-friendly layout.
- Richer income-statement PDF/CSV export columns: **Code · Line item · Type · Amount · % of income**.
- Payment instrument select on receipts, agent advances, purchase/logistics bill payments, salary distributions, gifts, and campaigns (shared form component).
- Migrations wiring `payment_instrument_id` onto receipts, agent advances, and money-out payment tables.
- Agent advances reclassified as **liability** (migration + posting/UI copy).
- Learning hub: money-setup deep content and path updates for payment methods / instruments.
- User access screen polish for role/permission review.

### Changed

- Chart of accounts manufacturing root renamed **Cost of Goods Sold**; statement trees skip inactive leaves.
- COA / balance-sheet hierarchical rows show account **codes** without a full IS-style redesign.
- Low-stock navigation and KPIs point at `/admin/reports/low-stock` (inventory page removed).
- BOM cost is WAC-computed only; override column dropped from `bill_of_materials`.
- P&L COGS section expects material cost group (`5100`) only under WAC+BOM.
- Production reports remain the ops drill-down for manufacturing/COGS drivers.

### Removed

- Manufacturing schedule report (route, view, menu, catalog).
- Production variance report/service/export/menu/dashboard shortcut (not meaningful under locked WAC BOM).
- Dead inventory low-stock page (`InventoryController::lowStock` + view).
- Duplicate export slug `low-stock` (keep `low-stock-report`).
- Unused classic manufacturing COA leaves deactivated: packing consumption (`51002`), direct labor (`52xx`), manufacturing overhead (`53xx`), opening/closing stock (`54xx`).
- Config map for `packing_material_consumption`.

### Notes for deploy

- Branch: **`v5`**. Set `APP_VERSION=5.0.0`. See [`docs/v5-demo-deploy.md`](docs/v5-demo-deploy.md).
- Run new December 2026 migrations (`migrate --force` on live; demo may `migrate:fresh --seed`).
- After pull: `npm run build` (BOM + P&L JS/CSS), then heal checklist.
- Dummy role users on live: set `SEED_USER_PASSWORD` / `SEED_PASSWORD_*` in `.env`, then seed `ProductionUsersSeeder` only — details in the V5 deploy guide.

## [4.2.0] - 2026-11-28

Client-driven master-data and costing rules, COA opening balances, journal UX polish, and learning hub sync.

### Added

- Chart of accounts opening balances: amount-only entry, chart-wide sheet, reverse-for-history, and show-page history.
- Journal voucher PDF download button on journal screens.
- Journal form auto-fill opposite debit/credit side with the opposite field locked.
- Product catalog MRP column with inline edit; MRP field on finished-goods create/edit.
- Packaging type codes auto-generated from name and locked after create.
- BOM help tip for WAC (weighted average cost) next to Components.
- Account opening balance service and dedicated opening-balances screen.

### Changed

- Finished goods, materials, and packaging codes are auto-generated and locked (no manual SKU/code entry).
- BOM component unit cost is filled from inventory WAC (standard cost fallback) and is not editable; material cost override removed.
- Retail MRP is maintained on product master and catalog (price list still supports trade price + MRP).
- Learning hub courses, glossaries, screen maps, enrichments, and quizzes updated for auto SKU, WAC BOM costing, MRP, and Agent = distributor.
- COA edit/show UX simplified (opening balance, type-to-confirm delete, clearer notices).

### Notes for deploy

- Branch: `v4.2`. Set `APP_VERSION=4.2.0`. See [`docs/v4-demo-deploy.md`](docs/v4-demo-deploy.md).
- No new migrations required for these features if prior 4.1 schema is present.
- After pull: `npm run build` (BOM form JS) then usual heal checklist on demo.

## [4.0.0] - 2026-11-09

V4 accounting and reports. Payment methods, clearer finance screens, ledger gaps, and redesigned operational reports.

### Added

- Payment methods (Bank / Mobile / Cash) with auto-created ledger accounts and richer bank detail fields.
- Ledger gaps workspace and accounting activity views for unposted operational rows.
- Purchase bill show/print path and agent advance show page.
- Collapsible Quick tips on the accounting dashboard so period profit, Today, sales, outstanding, and collected are easier to tell apart.
- Visual as-of calendar for snapshot reports (inventory valuation, AR/AP-style as-of filters).
- Inventory valuation fallback from available stock when costing rows are empty.

### Changed

- Accounting menu: **Payment methods** (was Banks & payment methods). Expense category mapping moved under Expenses.
- Salary distributions, purchase bills, agent advances, and many finance list pages use a cleaner KPI + table layout.
- Sales and operations reports redesigned: delivery performance, low stock, manufacturing schedule, batch trace, sales register, outstanding invoices, sales targets, commissions.
- Commissions and other period reports use the shared right-side period calendar.
- Lifetime range supported on dashboard period filters where appropriate; as-of calendars stay single-date.
- P&L quick-guide title no longer double-escapes “profit & loss”.

### Notes for deploy

- Branch: `v4`. See [`docs/v4-demo-deploy.md`](docs/v4-demo-deploy.md).
- Demo may be fully reseeded. Live company: `migrate --force` only — never `migrate:fresh`.

## [3.0.0] - 2026-11-02

V3 commercial documents. Invoices, purchase orders, sales orders, delivery challans, and the other printable sheets share one purple A4 layout.

### Added

- Shared SAF sheet for customer invoices, purchase orders, sales orders, delivery challans (customer, office, and transport copies), goods receipts, production orders, and the other commercial documents.
- Two-line titles (for example PURCHASE / ORDER), larger company and table type, and a full A4 page even when the order has only one or two lines.
- Totals sit on the right under the Amount column, with a gap under the product table. Sub Total, Discount (-), VAT (+), Shipping & handling, Invoice Total, and Paid Advance (-) stay on one line each.
- Date-based numbers: invoices `SFIN` and delivery challans `SGC`.
- Printable sample seeder (`PrintableDocumentSampleSeeder`) so a fresh demo has documents to open.
- Login page uses the purple SAF logo.

### Changed

- Screen preview, browser print, and PDF download use the same sheet. Finance invoice pages and PDF downloads use this sheet.
- Payment note is “Payment is due within 7 days of invoice date.”
- v2.2.0 security stays in place: PDF files stay inside the application directory, remote loading and PHP execution stay off, and the API token guard rejects non-string credentials.
- Dompdf 3.1.6, with the same locked-down PDF options as v2.2.0.

### Notes for demo.amarsaf.com

- This release is meant to be deployed and fully reseeded on the demo host. Do not run `migrate:fresh` on the company database at erp.amarsaf.com.

## [2.3.0] - 2026-10-25

Sales invoice sheet. v2.2.0 did not include this layout.

### Changed

- Screen, print, and PDF invoices use the SAF sheet: logo, invoice-to block, line columns, totals, payment block, signature, and footer.
- Discount is withholding plus credit notes. Paid advance is receipts plus advances. Total due is the outstanding amount.
- Dompdf still uses the v2.2.0 security settings: files stay inside the application directory, and remote loading and PHP execution stay off.

## [2.2.0] - 2026-10-25

Security update for the October 2026 PHP bugs and the Composer packages those bugs sat next to.

### Security

- Deploy stops when PHP is missing the fixes for CVE-2026-109618 and CVE-2026-109619 (PHP2Shell). On Ubuntu it installs USN-8948-1 and restarts php-fpm and Apache. `php -v` can still print 8.3.6 or 8.1.2 after the Ubuntu package update.
- Guzzle 7.16.0, Symfony 6.4.46, CommonMark 2.10.4, PHPUnit 10.5.66, and Dompdf 3.1.6.
- PDF rendering stays inside the application directory. Remote file loading and PHP execution inside PDFs stay off.
- The API `token` guard rejects non-string credentials (CVE-2026-114509). Sign-in uses the session and Sanctum.
- Production session cookies are marked Secure when `APP_ENV=production`.

Laravel 10 still has advisories that are only fixed in Laravel 12 and 13: the email-rule header bug, signed-URL path confusion, and a debug-page issue that applies when `APP_DEBUG` is true.

## [2.0.0] - 2026-06-08

Major release on branch [`v2`](https://github.com/bitraveneth/Saf_Erp/tree/v2).  
Full before/after notes vs [v1.0.0](https://github.com/bitraveneth/Saf_Erp/releases/tag/v1.0.0): see [`docs/RELEASE-v2.md`](docs/RELEASE-v2.md).

### Added

- Centered brand login page at `/` with light/dark theme toggle (`layouts/auth.blade.php`).
- EN | BD locale toggle for guests and authenticated users (`LocaleController`, `SetLocale` middleware, `lang/bn/`).
- Export Center Phase 2: balance sheet, cash flow, outstanding invoices/bills, sales register exports.
- Month-end ZIP export pack with optional Tally XML (`MonthEndExportPackService`).
- Export preview polish and export buttons on finance report pages.
- Configurable top-bar notice strip (Settings → Brand) with info/warning/urgent types.
- Learning Hub with in-app lessons, context bar, and assistant integration.
- Client documentation system: whole-system guide + 10 module manuals under `docs/modules/`.
- Warehouse dashboard, procurement inbox, and fulfillment inbox UI strips.
- GRN approval workflow and PO line pricing fields (migrations).
- Order item fulfillment quantity tracking (migration).
- ERP Assistant improvements: intent router, insights, FAQ/data catalogs.
- Accounting services expansion: fiscal periods, journal entries, inventory accounting, aging, bank import.
- PDF document builder and improved company document templates.
- Transparent brand logo treatment across UI, PDFs, and order views.
- `auth-panel-hero.svg` brand illustration asset.

### Changed

- Root route `/` serves login; `/login` redirects to `/`.
- Dashboard KPIs, ops alerts, delivery progress, and order workflow UI refreshed.
- Purchase order, goods receipt, and inventory screens reworked.
- `FinanceController`, `ModuleExportRegistry`, and `TabularExport` extended for new exports.
- Sidebar menu structure and permissions seeders updated.
- Forgot-password and reset-password views aligned to new auth layout.

### Fixed

- Outstanding invoice export paid-total calculation (no `paid_total` on Invoice model).
- Month-end pack URL routing in `specialExportsForUser`.
- Black background wrapper removed from transparent SAF logo.
- System calculation regression coverage expanded.

### Known issues

- Month-end ZIP requires PHP `zip` extension; returns HTTP 503 with message when missing.

---

## [1.1.0] - 2026-04-07

### Inventory

- Added consistent `stock_movements` logging for goods receipts, production confirmation, stock reservations, deliveries, customer returns, and transfers.
- Fixed customer returns so they reuse a compatible batch-linked available stock entry when possible instead of creating a stray unbatched balance row.
- Improved stock movement and batch timeline UI so newer movement types render with readable labels and correct inbound/outbound summaries.

### Operations

- Added or exposed a clearer Stock Movements entry in the inventory menu fallback structure.
- Improved transfer notes to show warehouse and location names instead of raw IDs.
- Added GRN reversal handling that preserves movement history instead of silently deleting stock history.

### Verification

- Added regression coverage for GRN posting, production posting, reservation and delivery movement creation, customer return batch reuse, and transfer movement logging.

---

## [1.0.0] - 2026-04-08

First tagged stable release ([GitHub release](https://github.com/bitraveneth/Saf_Erp/releases/tag/v1.0.0)).

- Core Saf ERP modules: master data, procurement, manufacturing, inventory, sales, delivery, invoicing.
- TailAdmin-based admin UI and role-based navigation.
- Invoice design and system calculation fixes merged from hotfix `v1.0.1`.
- Basic export center and Tally export foundations.
- `client-user-guide.md` for end-user onboarding.
