# Namaa (نماء)

**ZATCA e-invoicing and business software for fire alarm and fire fighting companies in Saudi Arabia.**

Namaa replaces Word, Excel and paper registers with one bilingual (Arabic / English) web application:
quotations, ZATCA tax invoices, maintenance contracts, fire extinguisher refills, memo books, vouchers,
reports and a full Super Admin panel to run it as a multi-company SaaS.

| | |
|---|---|
| **Type** | Multi-tenant SaaS web application |
| **Market** | Kingdom of Saudi Arabia (fire safety companies) |
| **Languages** | Arabic (RTL) and English, switchable at any time |
| **Compliance** | ZATCA e-invoicing Phase 1 (Generation) and Phase 2 (Integration / FATOORA) |
| **Stack** | PHP 8.2+ (custom MVC, no framework), MySQL / MariaDB, vanilla JavaScript, HTML5 / CSS3 |
| **Hosting** | Any PHP + MySQL host (developed on XAMPP, deployed on Hostinger) |

---

## Table of contents

1. [Features](#1-features)
2. [Packages and feature control](#2-packages-and-feature-control)
3. [Super Admin panel](#3-super-admin-panel)
4. [Tech stack](#4-tech-stack)
5. [Project structure](#5-project-structure)
6. [Requirements](#6-requirements)
7. [Installation (local, XAMPP)](#7-installation-local-xampp)
8. [Configuration (.env)](#8-configuration-env)
9. [Deployment (Hostinger / live server)](#9-deployment-hostinger--live-server)
10. [Company subdomains](#10-company-subdomains)
11. [Scheduled jobs (cron)](#11-scheduled-jobs-cron)
12. [Database and migrations](#12-database-and-migrations)
13. [ZATCA e-invoicing](#13-zatca-e-invoicing)
14. [Security](#14-security)
15. [Updating the software](#15-updating-the-software)
16. [Backups](#16-backups)
17. [Troubleshooting](#17-troubleshooting)

---

## 1. Features

### Dashboard
- Colourful dashboard with **Today / Week / Month / Year / Custom dates**.
- Quotations, invoices and contracts made in the period; invoice total, VAT, contract value and expected earnings.
- Paid / unpaid invoices of the period with amounts.
- **Salesmen who worked** in the period (quotations, contracts, invoices each), with the top salesman highlighted.
- Contracts ending soon and fire extinguisher refills due soon.
- Performance chart (invoice value, last 12 months).
- **Dashboard for each salesman**: pick a salesman to see only his numbers.
- Dates shown in Gregorian, Arabic and Hijri (Umm al-Qura).

### Quotations
- **Mode 1:** standard quotation with quantity, price, VAT and totals.
- **Mode 2:** quantity, price and VAT optional per line, with a typed subtotal.
- **Mode 3:** options / price list with no totals (not convertible).
- Discount before VAT ("Amount after discount" shown).
- Make a copy, edit, drag and drop lines, translate a line English ↔ Arabic (free).
- Convert Mode 1 quotations to **Purchase Order**, **Proforma Invoice** or **Tax Invoice**.
- Live preview while typing, print / PDF, share link, WhatsApp to the salesman.

### Invoices (ZATCA)
- Tax invoice (B2B, standard) and simplified tax invoice (B2C), credit notes and debit notes.
- Draft → Issue: issued documents are locked; QR code on every issued document.
- Phase 2: UBL 2.1 XML, invoice hash chain (ICV / PIH), digital signature, clearance / reporting, automatic retry.
- Payment status **Paid / Unpaid** with payment date and method (Cash / Bank transfer).
- Invoice limit per package (e.g. Basic: 100 invoices per month).
- Imported invoices from Wafeq / Zoho (Excel).
- Salesman invoice rules and invoice ledger (rule changes apply only to invoices made after the change).

### Refill tracking
- Fire extinguisher refill every 6 months: a countdown starts on every refill invoice.
- List of refills due soon, with reminders.

### Contracts
- Contract contents (templates) and contract papers, with renewal in one click.
- Two contract paper designs, own stamp, footer and payment record.
- Contract price list, contract ledger and contract report.
- Alerts before a contract ends.

### Memo books
- Issue memo books to salesmen (the starting page number is typed by the user).
- Track who has which book: type a page number to find the book and the salesman.
- **Memo Book Issue Voucher** (Letter size) with QR code and own stamp.

### Other documents
- **Delivery notes** (with amounts, or only items and quantity).
- **Cash vouchers** with the amount in words (English and Arabic) and the salesman's Iqama.
- **Open letters** (A4, company header).
- **Statement of account** for customers, contracts and invoices.

### Purchase invoices (free reading, no paid AI)
- Read supplier invoices from **PDF text**, **ZATCA QR code** and **OCR** (Arabic and English) right in the browser.
- Scan with a phone camera through a one-time link.

### Customers, salesmen and items
- Customers: business or person, VAT number, Arabic / English address (optional).
- Salesmen: automatic 4-digit code, Iqama number, WhatsApp number, **Active / Deactivated**
  (a salesman with records cannot be deleted, so his ledger is kept).
- Items: products and services used in quotations and invoices.

### Reports
- **Salesman reporting** (documents and sales per salesman).
- **VAT report by quarter**, Excel download and Print / PDF.

### General
- Full **Arabic (RTL) and English** interface; region and city names always in Arabic.
- All dates in **dd-mm-yyyy** (Hijri too).
- Fully **responsive**: phone, tablet and desktop (tables turn into cards on phones).
- Stay signed in on a device until **Sign out**.
- Centered confirmation dialogs, WhatsApp support button.
- Landing page (`site/`) connected to the app: Login button, language switch, WhatsApp lead form.

---

## 2. Packages and feature control

Every company is on a package. The Super Admin decides which features each package has and can give
**extra features to one client** without changing his package.

| Package | Included |
|---|---|
| **Basic** | Core: dashboard, customers, salesmen, items, Mode 1 quotations, invoices (100 invoices per month), unlimited quotations and salesmen |
| **Premium** | About half of the extra features (chosen by the Super Admin) |
| **Advanced** | All features |

Feature keys (`app/Services/Features.php`):

| Key | Feature |
|---|---|
| `quote_modes` | Quotation Mode 2 and 3 |
| `delivery_notes` | Delivery notes |
| `po_proforma` | Purchase orders and proforma invoices |
| `contracts` | Contracts (content, contract paper, report) |
| `refills` | Refill tracking |
| `reporting` | Reporting (salesman and VAT) |
| `open_letters` | Open letters |
| `salesman_ledger` | Salesman invoice rules and ledger |
| `contract_ledger` | Contract price list and ledger |
| `memo_books` | Memo books |
| `cash_vouchers` | Cash vouchers |
| `imported_invoices` | Imported invoices (Wafeq / Zoho) |
| `salesman_dashboard` | Salesman dashboards |

A feature that is off disappears from the menu and its pages are blocked.

---

## 3. Super Admin panel

Available only on the main domain at `/<ADMIN_PATH>` (secret path set in `.env`).

- **Dashboard:** clients, revenue, subscriptions and a client payments summary.
- **Clients:** create a client, approve sign-ups, block / activate, change the package and extra features,
  edit sign-in details (e-mail, username, password), back up data, **clear all data** (keeps the company
  settings and the ZATCA chain), **delete a client**.
- **All documents** and **ZATCA** status of every client.
- **Subscriptions** and **Plans & payments** (Moyasar card payments with auto renewal).
- **Client payments:** what every client has to pay and what he paid (Cash / Bank / Card),
  **automatic monthly (or yearly) charge** per client, Paid / Unpaid / Overdue, and **payment reminders by e-mail**.
- **Emails:** send to a client or to **any e-mail address**, with ready templates
  (Welcome, Invoice / payment, Payment reminder, Sign-in details, Custom). SMTP settings and test e-mail.
- **Email ledger:** every e-mail sent, with filters (dates, client, client / other person, template, sent / failed, search),
  open any e-mail as it was sent, and send it again.
- **Website:** landing page settings and WhatsApp number.
- **Settings:** company subdomains on / off, and more.

---

## 4. Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+ with a small custom MVC core (Router, View, Auth, Session, CSRF, Validator, Mailer) |
| Database | MySQL 5.7+ / MariaDB 10.4+ (utf8mb4), PDO with prepared statements |
| Frontend | Server-rendered PHP views, vanilla JavaScript, CSS (no build step) |
| PDF / print | Browser print, html2pdf.js |
| QR codes | qrcode.js (output), jsQR (reading) |
| Rich text | TinyMCE (contract contents) |
| Document reading | pdf.js 3.11, Tesseract.js 5 with local Arabic and English data |
| ZATCA | OpenSSL (secp256k1 keys, CSR, signing), UBL 2.1 XML (DOM), cURL to FATOORA |
| Payments | Moyasar (mada, Visa, Mastercard) |
| E-mail | Built-in SMTP client (SSL 465 / TLS 587), HTML templates |

All JavaScript libraries are stored locally in `assets/vendor/`: no CDN is needed at run time.

---

## 5. Project structure

```
Pos/
├── index.php                 Front controller: every request comes here (routes are listed here)
├── .env                      Settings and secrets (never share, never commit)
├── .env.example              Template for .env
├── app/
│   ├── bootstrap.php         Loads .env, autoloader, session, time zone, runs migrations
│   ├── helpers.php           url(), e(), fmt_money(), csrf_field(), wa_number() …
│   ├── Core/                 Router, View, Database, Auth, AdminAuth, Session, Csrf, I18n,
│   │                         DateFormat, Mailer, Crypto, Uploader, Validator, RateLimiter …
│   ├── Controllers/          One controller per module (Quotation, Invoice, Contract, MemoBook,
│   │                         CashVoucher, Letter, Purchase, Report, Admin, AdminEmail, AdminPayment …)
│   ├── Models/               Database access per table (Quotation, Invoice, Customer, Salesman,
│   │                         ClientBilling, MemoBook, ZatcaDocument …)
│   ├── Services/             Business logic (QuotationService, InvoiceService, Features, Tenancy,
│   │                         DashboardStats, VatReport, EmailTemplates, Zatca* …)
│   └── Views/                PHP templates (layouts/, dashboard/, quotations/, invoices/, admin/ …)
├── assets/
│   ├── css/                  theme.css (app), mobile.css (phones), admin.css (Super Admin)
│   ├── js/                   app.js, live-preview.js, quotation-form.js, invoice-form.js,
│   │                         purchase-reader.js …
│   ├── icons/ fonts/         Menu icons and fonts
│   └── vendor/               pdf.js, Tesseract OCR data, html2pdf, qrcode, TinyMCE
├── database/
│   ├── migrations/           001 … 054 SQL files (run automatically)
│   └── migrate.php           Run migrations from the command line
├── lang/ar.php               Arabic translations
├── site/                     Landing page (index.html, terms, privacy, refund, images)
├── cron/                     zatca_retry.php, billing_renew.php
├── docs/ZATCA-SETUP.md       ZATCA installation and go-live guide
├── storage/                  uploads/, logs/, imports/ (must be writable)
└── tools/set_superadmin.php  Create or reset the Super Admin login
```

### How a request works

1. `index.php` loads `app/bootstrap.php` (settings, session, migrations).
2. The subdomain gate finds the company from the address (when subdomains are on).
3. The package gate blocks features the company does not have.
4. The `Router` calls the controller method; the controller uses models / services.
5. `View::render()` prints the page inside a layout, translates it to Arabic when needed and
   writes every date as dd-mm-yyyy.

---

## 6. Requirements

- **PHP 8.2 or newer** with extensions: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `dom`, `json`, `zip`, `gd`
- OpenSSL with the **secp256k1** curve (normal XAMPP and Linux builds have it)
- **MySQL 5.7+** or **MariaDB 10.4+**
- Apache with `mod_rewrite` (or any server that sends every request to `index.php`)
- HTTPS on the live server
- Time zone **Asia/Riyadh** and a correct server clock
- Outbound HTTPS to `gw-fatoora.zatca.gov.sa` (ZATCA) and `api.moyasar.com` (payments)
- A scheduler for the cron jobs (cron on Linux, Task Scheduler on Windows)

---

## 7. Installation (local, XAMPP)

1. Install **XAMPP** (PHP 8.2+) and start **Apache** and **MySQL**.
2. Copy the `Pos` folder to `C:\xampp\htdocs\Pos`.
3. Create the database in phpMyAdmin (`http://localhost/phpmyadmin`) or with SQL:

   ```sql
   CREATE DATABASE pos_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Copy `.env.example` to `.env` and fill in:

   ```ini
   APP_URL=http://localhost/Pos
   APP_KEY=<64 random hex characters>
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pos_saas
   DB_USERNAME=root
   DB_PASSWORD=
   ADMIN_PATH=sa-<random letters>
   ```

   Make an `APP_KEY` with: `C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"`

5. Open `http://localhost/Pos/`. All tables are created automatically on the first visit.
6. Create the Super Admin login:

   ```
   C:\xampp\php\php.exe tools\set_superadmin.php admin@yourdomain.com "StrongPassword123"
   ```

7. Open:
   - Landing page: `http://localhost/Pos/`
   - Company sign-in: `http://localhost/Pos/login`
   - Company sign-up: `http://localhost/Pos/register`
   - Super Admin: `http://localhost/Pos/<ADMIN_PATH>/login`

If logo uploads fail at 2 MB, raise `upload_max_filesize` and `post_max_size` in `php.ini`
(the app itself allows up to 5 MB).

---

## 8. Configuration (.env)

| Key | What it does |
|---|---|
| `APP_NAME` | Name shown in the app (Namaa) |
| `APP_ENV` / `APP_DEBUG` | `production` and `false` on the live server |
| `APP_URL` | Full address of the app, without a trailing slash |
| `APP_KEY` | Secret key: encrypts ZATCA private keys and SMTP password, signs share links. **Set once, never change it.** |
| `DB_*` | Database host, port, name, user, password |
| `ADMIN_PATH` | Secret path of the Super Admin panel (empty = panel off) |
| `ADMIN_ALLOWED_IPS` | Optional: only these IPs may open the panel |
| `SESSION_LIFETIME` | Session length in minutes |
| `LOGIN_MAX_ATTEMPTS` / `LOGIN_DECAY_MINUTES` | Sign-in rate limit |
| `MAIL_*` | Fallback e-mail settings (the Super Admin → Emails settings are used first) |
| `ZATCA_URL_*` | Optional FATOORA gateway overrides |
| `TRIAL_DAYS` / `SUBSCRIPTION_GRACE_DAYS` | Free trial and grace period |
| `MOYASAR_*` | Moyasar keys for card payments and the webhook secret |

> ⚠️ **Never change or lose `APP_KEY`.** Saved ZATCA keys, the SMTP password and share links depend on it.
> Keep a safe copy of `.env`.

---

## 9. Deployment (Hostinger / live server)

1. **hPanel → Databases → MySQL:** create a database and user; note the name, user and password.
2. **hPanel → File Manager:** upload the project zip to the domain folder (e.g. `public_html`) and extract it.
3. Create `.env` from `.env.example` with `APP_ENV=production`, `APP_DEBUG=false`,
   `APP_URL=https://yourdomain.com`, a new `APP_KEY`, the database details and a secret `ADMIN_PATH`.
4. Make `storage/` writable (755 or 775).
5. **hPanel → Security → SSL:** turn on SSL (HTTPS).
6. Open the site once: migrations run automatically.
7. Create the Super Admin with `tools/set_superadmin.php` (hPanel → Advanced → SSH, or a one-time PHP run).
8. **Super Admin → Emails → E-mail settings:** `smtp.hostinger.com`, port `465`, `SSL`,
   full mailbox address as username and its password. Send a test e-mail.
9. Add the **cron jobs** (section 11).
10. For ZATCA Phase 2, follow `docs/ZATCA-SETUP.md`.

The domain is detected automatically from the address, so the same files work on any domain.

---

## 10. Company subdomains

Each company can work on its own address, e.g. `https://mandili.yourdomain.com`.

- The **username** typed at sign-up becomes the company's subdomain. It **never changes**.
- One folder and one database serve all companies (data is separated by `organization_id`).
- The Super Admin panel works **only on the main domain**.
- A user can only sign in on his own company's subdomain; signing in on the main domain sends him there.

**To turn it on:**
1. In hPanel add a **wildcard subdomain** `*.yourdomain.com` pointing to the same folder.
2. Add a **wildcard SSL** certificate for `*.yourdomain.com`.
3. **Super Admin → Settings → Client addresses:** press **Check**, then **Switch on**.

Subdomains are **off** by default; everything works on the main domain until you switch them on.

---

## 11. Scheduled jobs (cron)

| Job | How often | Purpose |
|---|---|---|
| `cron/zatca_retry.php` | Every 10–15 minutes | Sends ZATCA documents that are pending or failed (e.g. internet down). Simplified invoices must reach ZATCA within 24 hours. |
| `cron/billing_renew.php` | Once a day | Renews subscriptions with the saved card (Moyasar). |

Linux / Hostinger (hPanel → Advanced → Cron Jobs):

```
*/10 * * * * php /home/<user>/public_html/cron/zatca_retry.php
0 3 * * *    php /home/<user>/public_html/cron/billing_renew.php
```

Windows (Task Scheduler): `C:\xampp\php\php.exe C:\xampp\htdocs\Pos\cron\zatca_retry.php`

The automatic monthly charges of **Client payments** need no cron job: they are added when the
Super Admin opens the panel (missed months are caught up, each month only once).

---

## 12. Database and migrations

- SQL files in `database/migrations/` (`001` … `054`) run **automatically** on page load, in order,
  each one only once (recorded in the `migrations` table).
- To run them by hand: `php database/migrate.php`
- New changes are always added as a **new numbered file**; old files are never edited.

Main tables:

| Area | Tables |
|---|---|
| Companies and users | `organizations`, `users`, `organization_users`, `remember_tokens`, `password_resets`, `login_attempts`, `login_handoffs`, `organization_audit_logs` |
| Sales documents | `quotations`, `quotation_items`, `invoices`, `invoice_items`, `delivery_notes`, `delivery_note_items`, `organization_counters` |
| ZATCA | `zatca_devices`, `zatca_documents`, `zatca_events` |
| Contracts | `contract_contents`, `contracts` |
| Operations | `customers`, `salesmen`, `salesman_rule_history`, `salesman_price_history`, `items`, `memo_books`, `cash_vouchers`, `letters` |
| Purchases and imports | `purchase_invoices`, `purchase_invoice_items`, `purchase_scans`, `imported_invoices`, `import_batches` |
| SaaS and Super Admin | `subscription_plans`, `payments`, `client_billing`, `email_log`, `site_settings`, `app_settings`, `super_admins`, `super_admin_audit` |

---

## 13. ZATCA e-invoicing

| Phase | In Namaa |
|---|---|
| **Phase 1 (Generation)** | Draft → Issue, locked issued documents, invoice / credit note / debit note, standard (B2B) and simplified (B2C), QR code on every issued document |
| **Phase 2 (Integration)** | Settings → ZATCA: private key + CSR, Compliance CSID, compliance checks, Production CSID. On Issue: UBL 2.1 XML, ICV / PIH hash chain, digital signature, 9-field QR, then **clearance** (standard) or **reporting** (simplified). Status, warnings, errors and retries are saved. |

- **Settings → ZATCA e-invoicing → System check** shows whether the server is ready.
- The ZATCA invoice chain (counter and previous hash) is **never reset**, also not by "Clear all data".
- Full guide: **`docs/ZATCA-SETUP.md`**.

---

## 14. Security

- Passwords hashed with `password_hash()`; at least 8 characters with a letter and a number.
- CSRF token on every form; prepared statements everywhere (no SQL injection).
- Sign-in rate limit; Super Admin on a secret path with optional IP allow-list.
- ZATCA private keys and the SMTP password are **encrypted** with `APP_KEY`.
- Public document links are signed (HMAC), so they cannot be guessed.
- Every company only sees its own data (`organization_id` on every query).
- Uploads are checked by type and size and stored outside the public code.
- Super Admin actions are written to an audit log.

Keep `.env` private, use HTTPS, and set `APP_DEBUG=false` on the live server.

---

## 15. Updating the software

1. Take a backup (section 16).
2. Upload the update zip and **replace** the files. **Do not replace or delete `.env`.**
3. Open any page: new migrations run automatically.
4. Press **Ctrl + F5** in the browser to load the new CSS / JS.

---

## 16. Backups

- **Database:** hPanel → Databases → phpMyAdmin → Export (or the automatic Hostinger backups).
- **Files:** `storage/uploads/` (logos, stamps, attachments) and `.env`.
- **One client:** Super Admin → Clients → the client → **Data & delete → Back up**.

---

## 17. Troubleshooting

| Problem | Fix |
|---|---|
| Blank page or error 500 | Set `APP_DEBUG=true` for a moment and check `storage/logs/`; check PHP version (8.2+) |
| "Database connection failed" | Check `DB_HOST`, `DB_PORT`, `DB_DATABASE`, user and password in `.env` |
| Logo / stamp upload fails | Raise `upload_max_filesize` and `post_max_size`; make `storage/` writable |
| E-mails not sent | Super Admin → Emails → check SMTP settings → Send test e-mail; see the Email ledger for the error |
| Old design after an update | Ctrl + F5 (hard refresh) |
| Subdomain shows "not found" | Wildcard DNS and SSL must exist; turn subdomains on only after **Check** passes |
| ZATCA document stays Pending | Check internet / ZATCA status; make sure `cron/zatca_retry.php` runs |
| Dashboard "Today" looks wrong | Check the server time zone (Asia/Riyadh) and clock |

---

© Namaa. All rights reserved.
