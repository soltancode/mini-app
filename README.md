

# PHP + jQuery Mini‑App

Two‑page screening task implemented with **plain PHP 8**, **jQuery (AJAX)** and a minimal **Bootstrap 5** look.

> Pages:
> 1) `index.php` — Registration form (AJAX submit + email notification)
> 2) `list.php` — Login → server‑side DataTable + XLSX & PDF export

---

## Tech stack
- PHP 8.x, MySQL/MariaDB
- jQuery 3.x, Bootstrap 5 (via CDN)
- **PHPMailer** (mail), **PhpSpreadsheet** (XLSX), **DomPDF** (PDF)

---

## Features
- AJAX registration with server‑side validation
- Email uniqueness check (DB constraint + code)
- Admin email notification via PHPMailer
- Hardcoded login + session (`example@example.com` / `123456`)
- Server‑side **DataTables** endpoint (draw/start/length/order/search)
- Export to **XLSX** (CSV fallback) and **PDF**
- Security: prepared statements, CSRF token, XSS escape, column whitelist, numeric clamps

---

## Directory structure
```
/mini-app
├─ index.php                 # Registration page (form + AJAX)
├─ register.php              # AJAX endpoint (validates + inserts + sends mail)
├─ list.php                  # Login + DataTable view + export buttons
├─ api_registrations.php     # Server‑side DataTables endpoint (GET)
├─ export_xlsx.php           # XLSX export (PhpSpreadsheet) – CSV fallback
├─ export_pdf.php            # PDF export (DomPDF)
├─ db.php                    # PDO connection
├─ csrf.php                  # CSRF token helper
├─ helpers.php               # json_response(), filter_text(), escape()
├─ mail.php                  # PHPMailer helper (configure SMTP here)
└─ README.md
```

---

## Database
Create database & table:
```sql
CREATE DATABASE IF NOT EXISTS mini_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_app;

CREATE TABLE IF NOT EXISTS registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  company VARCHAR(120),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**DB config:** edit `db.php` (host/port/user/pass).  
> MAMP defaults: `host=127.0.0.1`, `port=8889`, `user=root`, `pass=root`.

---

## SMTP (mail notification)
Configure these constants in `mail.php`:
```php
const SMTP_HOST = '';
const SMTP_PORT = 587; // or 465
const SMTP_USER = '';
const SMTP_PASS = '';
const SMTP_ENCRYPTION = PHPMailer::ENCRYPTION_STARTTLS; // or ENCRYPTION_SMTPS
const MAIL_FROM = 'no-reply@example.com';
const MAIL_FROM_NAME = 'Mini App';
const ADMIN_EMAIL = 'admin@example.com';
```
If SMTP is not configured, registration still works — the mail step is skipped silently.

---

## Install dependencies
From the project root:
```bash
composer require phpmailer/phpmailer
composer require phpoffice/phpspreadsheet
composer require dompdf/dompdf
```

---

## Run locally
- **MAMP** (recommended):
  - Preferences → Ports: Apache `8888`, MySQL `8889`
  - Preferences → Web Server → Document root → this folder
  - Open: `http://localhost:8888/`
- **PHP built‑in server** (alternative):
  ```bash
  php -S localhost:8000
  ```
  Open: `http://localhost:8000/`

---

## Pages
- **Registration** → `/index.php`
  - Fields: `full_name` (required), `email` (required, unique), `company` (optional)
  - On success: DB insert + (optional) admin email
  - Response JSON: `{ status, message, fields }`
- **Admin list** → `/list.php`
  - Login (hardcoded): `example@example.com` / `123456`
  - DataTable is loaded via `api_registrations.php`
  - Export buttons: `export_xlsx.php`, `export_pdf.php`

---

## API details
### POST `/register.php`
**Body (x-www-form-urlencoded):**
```
full_name=...&email=...&company=...&_token=...
```
**Success**
```json
{
  "status": "ok",
  "message": "Registered successfully"
}
```
**Validation error**
```json
{
  "status": "error",
  "message": "Please fix the highlighted fields",
  "fields": { "email": "Email already exists" }
}
```

### GET `/api_registrations.php` (requires login)
Accepts DataTables params: `draw`, `start`, `length`, `order[0][column]`, `order[0][dir]`, `search[value]`.  
Returns DataTables JSON with `recordsTotal`, `recordsFiltered`, `data`.

### Export endpoints (require login)
- `/export_xlsx.php?q=...` → XLSX file (CSV fallback if PhpSpreadsheet missing)
- `/export_pdf.php?q=...` → PDF file (requires DomPDF)

---

## Security notes
- **CSRF** token for all POST requests
- **Prepared statements** for all queries
- **Output escaping** on the client (DataTables text renderer) and server
- **Ordering whitelist** and **numeric clamps** for `start`/`length`
- **Session guard** on API & export routes (401 when unauthenticated)