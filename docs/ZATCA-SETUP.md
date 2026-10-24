# Mash POS — ZATCA e-invoicing: installation and go-live guide

This guide is for the person who installs Mash POS for a client and connects it to ZATCA (FATOORA).
Every client gets its **own installation** (own domain, database, `.env`, keys and certificates).

---

## 1. What the software does

| Phase | What happens in Mash POS |
|---|---|
| Phase 1 (generation) | Draft → Issue; issued documents are locked; invoice / credit note / debit note; standard (B2B) and simplified (B2C); QR code on every issued document. |
| Phase 2 (integration) | Settings → ZATCA: key + CSR, Compliance CSID, compliance checks, Production CSID. On **Issue**: UBL 2.1 XML, ICV/PIH chain, digital signature, 9-field QR, then **clearance** (standard) or **reporting** (simplified). Status, warnings, errors and retries are recorded. |

Documents that ZATCA has not accepted yet are retried by `cron/zatca_retry.php`.

---

## 2. Server requirements

- PHP **8.1 or newer** with extensions: `openssl`, `curl`, `dom`, `mbstring`, `json`, `pdo_mysql`
- OpenSSL that supports the **secp256k1** curve (XAMPP and normal Linux builds do)
- MySQL / MariaDB
- Outbound HTTPS to `gw-fatoora.zatca.gov.sa`
- A scheduler for the retry job (Windows Task Scheduler or cron)
- Time zone **Asia/Riyadh** and a correct server clock
- HTTPS for the application in production

**Settings → ZATCA e-invoicing → System check** shows all of this for the running installation.

---

## 3. Installing for a new client

1. Copy the application to the client's server (web root, e.g. `htdocs/Pos`).
2. Create an empty database and a database user.
3. Copy `.env.example` to `.env` and fill in `APP_URL`, `DB_*`, mail settings.
4. **APP_KEY**: set a long random value (at least 32 characters). Example to generate one:
   ```
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
   - Every client gets a **different** APP_KEY.
   - **Never change it later**: the ZATCA private key and certificates are encrypted with it.
5. Keep `.env` **outside the public web folder** or blocked by the web server.
6. Open the application in the browser: migrations run automatically.
7. Sign up the company, then fill **Settings → Organization** completely:
   company name (English + Arabic), VAT number, CR number, building number (4 digits), street, district, city, postal code (5 digits).
8. Schedule the retry job (section 5).
9. Connect to ZATCA (section 6).

---

## 4. `.env` settings for ZATCA

| Key | Meaning |
|---|---|
| `APP_KEY` | Encryption key for stored secrets (required) |
| `ZATCA_URL_SANDBOX` | Optional override of the sandbox address |
| `ZATCA_URL_SIMULATION` | Optional override of the simulation address |
| `ZATCA_URL_PRODUCTION` | Optional override of the production address |

Defaults point to ZATCA's FATOORA gateway. Confirm them against ZATCA's current API documentation before going live.

---

## 5. Retry job (`cron/zatca_retry.php`)

Sends documents that are **Pending** or **Retry needed** (for example after an internet outage).
Simplified documents must reach ZATCA **within 24 hours** of issuing, so this job must always run.

### Windows (XAMPP) — Task Scheduler
1. Start menu → type **Task Scheduler** → open it.
2. Right panel: **Create Basic Task…**
3. Name: `Mash POS ZATCA retry` → **Next**.
4. Trigger: **Daily** → **Next** → start time now → **Next**.
5. Action: **Start a program** → **Next**.
6. Program/script: `C:\xampp\php\php.exe`
   Add arguments: `C:\xampp\htdocs\Pos\cron\zatca_retry.php`
   Start in: `C:\xampp\htdocs\Pos` → **Next** → tick **Open the Properties dialog** → **Finish**.
7. In Properties → **Triggers** → **Edit…** → tick **Repeat task every: 15 minutes**, for a duration of **Indefinitely** → **OK**.
8. **General** tab → **Run whether user is logged on or not** → **OK** (enter the Windows password).
9. Check: Settings → ZATCA → System check → **Background retry job** shows the last run time.

### Linux — cron
```
*/10 * * * * /usr/bin/php /var/www/pos/cron/zatca_retry.php >> /var/www/pos/storage/logs/zatca_retry.log 2>&1
```

The script only runs from the command line; it cannot be opened from a browser.

---

## 6. Connecting to ZATCA (onboarding)

Settings → **ZATCA e-invoicing**. The environment and device details are written into the certificate
request, so they are locked after connecting. To move to another environment use **Start over**
(a new device with new keys; the old one stays in the history).

### 6.1 Sandbox (Developer Portal) — for testing
1. Environment **Sandbox**, device name (e.g. `Mash-POS-01`), branch, location, industry, invoice types → **Save settings**.
2. OTP: the sandbox test OTP published in ZATCA's Developer Portal documentation → **Connect to ZATCA**.
3. **Run compliance checks & get production certificate** → all four steps ✓, status **Connected**.
4. Issue test invoices, credit notes, debit notes (standard and simplified). All should be **Cleared / Reported**.

Note: the Developer Portal sandbox gives everyone the same sample production certificate. In sandbox,
Mash POS therefore checks documents through ZATCA's compliance endpoint with the device's own certificate.

### 6.2 Simulation — client's real data, not real records
1. Settings → Organization: the client's **real** VAT number, CR and address.
2. The client logs in to the FATOORA portal (with ERAD credentials), opens the **simulation** environment,
   and generates an OTP for a new solution unit/device (valid for 1 hour).
3. Settings → ZATCA → **Start over** → environment **Simulation** → save → enter the OTP → **Connect** → **Run compliance checks**.
4. Issue a few documents of each type and check they are Cleared / Reported.

### 6.3 Production — live
1. The client generates an OTP in the **production** FATOORA portal (Onboard new solution unit/device).
2. Settings → ZATCA → **Start over** → **Production** → save → OTP → **Connect** → **Run compliance checks**.
3. The orange "TEST MODE" bar disappears. From now on every issued document goes to ZATCA.
4. Keep an eye on Settings → ZATCA → **Activity** and the invoice list badges on the first day.

Each EGS unit (device) has its own key, certificate, invoice counter (ICV) and hash chain (PIH).
Never copy a database or `.env` from one client to another.

---

## 7. Daily use: ZATCA statuses

| Status | Meaning | Action |
|---|---|---|
| Cleared / Reported | Accepted by ZATCA (warnings, if any, are shown) | None |
| Pending | Never reached ZATCA (no connection) | Sent automatically by the retry job |
| Retry needed | Sent but no clear answer (timeout, ZATCA error) | Retry job, or **Send to ZATCA again** on the invoice |
| Rejected | ZATCA refused it; errors are listed on the invoice page | Fix the cause, issue a credit note and a new document |
| Failed | The XML could not be built (no counter used) | Fix the cause (usually organization data), then Send again |

A retry always sends the **same** signed XML (same UUID, hash and counter), so the chain stays correct.
A standard invoice that is not Cleared prints with a **NOT CLEARED** watermark and must not be given to the customer.

---

## 8. Backups and keys

- Back up the **database** and the **`.env` file** together, every day. Without APP_KEY the stored ZATCA key and certificates cannot be opened.
- Store backups encrypted and off the server.
- Never share `.env`, database dumps, private keys or CSID secrets by e-mail or chat.
- If a server or key is compromised: revoke the device in the FATOORA portal, then **Start over** and onboard again.
- Certificates expire; System check warns 30 days before expiry. Onboard again with a new OTP before that date.

---

## 9. Testing checklist (before handing over)

1. System check: no red items.
2. Sandbox connected; 6 compliance checks passed.
3. Standard invoice → Cleared; simplified invoice → Reported; credit and debit notes → Cleared/Reported.
4. Download **ZATCA XML** of an issued document and validate it with ZATCA's SDK:
   `fatoora -validate -invoice "<file>.xml"` → GLOBAL VALIDATION RESULT = PASSED
   (the SDK's `Data/Certificates/cert.pem` must hold the same certificate as the XML).
5. Disconnect the internet, issue a simplified invoice → Pending/Retry; reconnect → retry job or Send again → Reported.
6. Two users issuing at the same time → different invoice numbers and ICVs.
7. Print / PDF: Arabic and English, QR scans in the ZATCA app.
8. Simulation with the client's real data and OTP, then Production.

---

## 10. Troubleshooting

| Message | Cause | Fix |
|---|---|---|
| `This server cannot create secp256k1 keys` / `openssl.cnf ... no such file` | OpenSSL configuration not found | Fixed in the software (own config file). If still shown: PHP's OpenSSL lacks secp256k1 — use another PHP build. |
| `APP_KEY is missing or too short` | `.env` APP_KEY empty | Set a 32+ character value (section 3). |
| `Invalid-OTP` | Wrong or expired OTP (1 hour) | Generate a new OTP and connect again (key and CSR are kept). |
| `BR-KSA-04` (date in the future) | Date of issue after today | Mash POS blocks issuing future dates; correct the date. |
| `BR-KSA-F-13` warning | CR / other ID format | Enter the client's real CR number in Settings → Organization. |
| `BR-KSA-98` warning | Simplified document reported late | Make sure the retry job runs. |
| `wrong X509SerialNumber` in the SDK | SDK has another certificate in `cert.pem` | Put the XML's certificate into the SDK `cert.pem`. |
| 401 from ZATCA | Certificate secret wrong or revoked | Start over and onboard again. |

---

## 11. Security summary

- Private key, CSID tokens and secrets: encrypted (AES-256-GCM) with APP_KEY; never shown, logged or downloadable.
- OTPs are never stored or logged.
- Issued documents cannot be edited or deleted; corrections use credit/debit notes.
- Counter (ICV) and previous hash (PIH) are taken under a database row lock, so concurrent issuing cannot break the chain.
- The retry job runs only from the command line.
