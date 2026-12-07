# VaxiCare — Vaccination Management System

A complete **PHP + MySQL** e-Vaccination platform built exactly against the project
specification: three role-based modules (Administrator, Parent, Hospital), full CRUD,
an approval workflow, date-wise reporting — with a modern, professional UI.

> UI: **no emoji anywhere** — every icon is hand-built inline SVG.
> Design: premium indigo theme with **light/dark toggle**, animated counters,
> scroll-reveal effects and a fully responsive layout (mobile sidebar, stacking
> grids, touch-friendly tables).

---

## 1. Requirements (from the specification)

| Layer     | Requirement                          |
|-----------|--------------------------------------|
| Server    | Apache (works with PHP built-in server too) |
| Language  | PHP 8.x                              |
| Database  | MySQL / MariaDB                      |
| OS        | Windows / Linux                      |

## 2. Installation in XAMPP (recommended)

**Option A — import the ready-made SQL file (fastest):**

1. Copy the `vaccination-system` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` → tab **Import** →
   Choose File → select **`vaccination-system/database/vaccination_db_import.sql`**
   → press **Go**.
   - The file creates the `vaccination_db` database, all 6 tables **and** the demo
     data (3 users, 10 vaccines, children, hospitals, records) in one shot.
4. **No config change needed** — `config/config.php` already ships with the stock
   XAMPP credentials (`DB_USER = root`, `DB_PASS = ''`). Only edit it if your
   MySQL uses a different account.
5. Visit **`http://localhost/vaccination-system/public/index.php`** and sign in.

**Option B — automatic installer (instead of the SQL import):**

1. Copy the folder into `htdocs/` and create an empty `vaccination_db` database
   (phpMyAdmin → New). Credentials already match XAMPP defaults.
2. Open **`http://localhost/vaccination-system/database/install.php`** once —
   it creates the tables and seeds the demo data.
3. Visit **`http://localhost/vaccination-system/public/index.php`**.

**Command line / non-XAMPP:**

```bash
mysql -u root -p < database/vaccination_db_import.sql   # full import
php database/install.php                                # or the installer
php -S 0.0.0.0:8080 router.php                          # dev server
```

## 3. Demo credentials

| Role      | Email               | Password     |
|-----------|---------------------|--------------|
| Admin     | `admin@vms.local`   | `Admin@123`  |
| Parent    | `parent@vms.local`  | `Parent@123` |
| Hospital  | `hospital@vms.local`| `Hospital@123` |

New parents and hospitals can self-register from the website.

## 4. Module coverage vs. specification

### Administrator
- All child details (profile, guardian, age, dose progress, upcoming date)
- Date-wise vaccination report with filters (date range, status, vaccine, hospital) + print
- Vaccine list — available / unavailable toggle, add, edit, delete
- Parent requests — approve (creates the scheduled dose) or reject with remark
- Hospitals — add / update / delete / list
- Booking details — every approved & completed appointment

### Parent
- Register & login (self-service)
- Details of child — create, update, delete
- Vaccination dates — upcoming notifications + full history, per-child filter
- Book hospital — search hospitals, pick vaccine + date, submit request
- Report of vaccination taken — printable dose history
- My profile — account details + password change

### Hospital
- Register & login (hospital name, address, location details)
- Receive approved appointments
- Update vaccine status — **Vaccinated** (completes the booking, stamps the given date)
  or **Not Vaccinated** (flags the record as missed and returns it to the admin)
- My profile — hospital details + password change

## 5. Workflow

```
Parent books hospital  →  Request (pending)
        ↓
Admin approves         →  Vaccination record (scheduled) + booking confirmed
        ↓
Hospital administers   →  Status: Vaccinated → request completed, given_date stamped
        ↓
Parent/Admin report    →  Date-wise report reflects the dose
```

## 6. Project structure

```
vaccination-system/
├── config/config.php          # DB credentials & app settings
├── src/
│   ├── db.php                 # PDO connection + query helpers
│   ├── helpers.php            # escape, flash, CSRF, date/age helpers
│   ├── auth.php               # login, registration, role guards
│   └── layout.php             # public pages, dashboard shell, SVG icon set
├── database/
│   ├── schema.sql             # MySQL schema (importable via phpMyAdmin)
│   └── install.php            # one-time installer (tables + demo seed)
├── public/
│   ├── index.php              # website home
│   ├── login.php / register.php / logout.php
│   ├── assets/css/style.css   # design system (no external dependencies)
│   ├── assets/js/app.js       # sidebar, tabs, modals, live search
│   ├── admin/                 # 7 admin pages
│   ├── parent/                # 6 parent pages
│   └── hospital/              # 3 hospital pages
├── router.php                 # dev server router (blocks config/ & src/)
├── .htaccess                  # Apache protection for private folders
└── README.md
```

## 7. Security notes

- All SQL uses prepared statements (no string concatenation of user input)
- All output is HTML-escaped (`e()` helper) — XSS safe
- CSRF token on every state-changing form
- Passwords hashed with `password_hash()` (bcrypt)
- Session fixation guarded (`session_regenerate_id` on login), HttpOnly cookies
- Role guards on every dashboard page (admin pages reject parents/hospitals, etc.)

## 8. Submission notes (eProject)

- Source code: this complete folder
- Database: `database/schema.sql` (or run `database/install.php`)
- Login credentials: see section 3
- Documentation: keep this README alongside your synopsis, E-R diagram and screenshots
