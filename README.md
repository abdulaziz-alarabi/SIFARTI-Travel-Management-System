# SIFARTI — Travel & Visitor Services Management System

**سفرتي** — a PHP/MySQL web application for a travel and tourism office serving Hajj, Umrah and visitors in
Madinah, Saudi Arabia. It centralises visitor records, bookings, hotels and rooms, transportation, complaints,
campaigns and operational reporting, with an Arabic RTL interface.

> **Academic attribution.** SIFARTI originated as an MIS capstone **team project at Taibah University**
> (College of Business Administration, Management Information Systems). This repository is a *reconstruction* of
> the system as documented in the team report, prepared for a portfolio by project member Abdulaziz Alarabi.
> It is a **prototype**: it has not been deployed, is not used by any real business, and the sample data is fictional.
> The original work was a team effort; this repo does not claim sole authorship of the original project.

> **Status.** All code was written without access to PHP or MySQL, so **it has not been run yet**. Read
> [`docs/TESTING_AND_LIMITATIONS.md`](docs/TESTING_AND_LIMITATIONS.md) and run the checklist there before relying on it.

## Objectives
- Replace scattered calls/messages/files with one connected record system.
- Let visitors request and track bookings and submit complaints.
- Give office staff structured tools for bookings, accommodation, transport, campaigns and reports.

## Features
- **Visitor portal:** register/login, profile and password change, create/edit/cancel pending bookings, booking history with assigned rooms/transport, submit and follow complaints.
- **Admin / employee dashboard:** live statistics (all from SQL), Chart.js charts (monthly bookings, status, type), latest bookings, hotel occupancy, fleet availability, complaint counts.
- **Modules:** visitors, bookings (status workflow, room allocation with availability check, vehicle assignment), hotels & rooms, transportation fleet, complaints (status + reply), campaigns, reports (date range, CSV export), employees.
- **Roles:** Administrator, Employee, Visitor (see matrix in `docs/SYSTEM_OVERVIEW.md`).
- **Security:** PDO prepared statements, `password_hash()`/`password_verify()`, CSRF tokens on every POST form, output escaping, session hardening (HttpOnly, SameSite, ID regeneration on login, idle timeout), login throttling, server-side validation, Apache deny rules for non-public folders, credentials kept out of Git.

## Technology
PHP 8.0+, MySQL 8 / MariaDB 10.4+ (XAMPP), PDO, HTML5/CSS3/JavaScript, Bootstrap 5.3 RTL, Bootstrap Icons, Chart.js 4, IBM Plex Sans Arabic. Bootstrap, icons, Chart.js and the font load from CDNs, so the browser needs internet access.

## Requirements
XAMPP with PHP 8.0 or newer and MySQL/MariaDB, a modern browser, internet access (for CDN assets).

## Installation with XAMPP
1. Copy the project folder so the path is `C:\xampp\htdocs\SIFARTI` (keep the folder name `SIFARTI`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin> → **Import** → choose `database/database.sql` → **Go** (creates `sifarti_db`).
4. Import `database/seed.sql` the same way (select the `sifarti_db` database first, or it selects it itself via `USE`).
5. (Optional) If your MySQL user/password or URL path differ from the defaults (`root`, empty password, `/SIFARTI`), copy `config/config.local.example.php` to `config/config.local.php` and edit it. This file is Git-ignored.
6. Open <http://localhost/SIFARTI/>.

If the app shows a database connection message, check that MySQL is running, both SQL files were imported, and `config.local.php` matches your setup. Set `'debug' => true` there to see detailed errors during development.

## Demo credentials (fictional, for demonstration only)
Password for **all** demo accounts: `Demo@1234`

| Role | Login type (on the login page) | Phone |
|---|---|---|
| Administrator | موظف / مدير | `0500000001` |
| Employee | موظف / مدير | `0500000002` |
| Visitor | زائر / مستفيد | `0555000001` (also `0555000002` … `0555000018`) |

The login page shows this hint only while `'demo_hints' => true` (the default). For any real use, set it to `false` in `config/config.local.php`, delete the demo accounts, and never reuse the demo password. The password is stored only as a bcrypt hash in `database/seed.sql`; no plain-text password exists in the PHP code other than the hint text above.

**Naming:** the product name is written **SIFARTI** in Latin text and **سفرتي** in Arabic throughout the interface and documentation.

## Project structure
```
SIFARTI/
├── index.php                 entry: redirects by role
├── auth/                     login, register, logout
├── visitor/                  dashboard, booking_new, bookings, complaints, profile
├── admin/
│   ├── dashboard.php
│   ├── visitors/  bookings/  hotels/  transportation/
│   ├── complaints/  campaigns/  reports/  employees/
├── includes/                 bootstrap, helpers, auth, services, header/sidebar/footer, booking_fields
├── config/                   config.php, database.php, config.local.example.php
├── assets/                   css/, js/, images/
├── database/                 database.sql (schema), seed.sql (demo data)
├── docs/                     ERD, system overview, scope, testing & limitations
├── screenshots/              (empty - see README inside)
└── .gitignore
```

## Documentation
- [`docs/SYSTEM_OVERVIEW.md`](docs/SYSTEM_OVERVIEW.md) — modules, roles, workflows
- [`docs/ERD.md`](docs/ERD.md) — Mermaid ERD, comparison with the source figure, assumptions
- [`docs/ORIGINAL_SCOPE_VS_ADDITIONS.md`](docs/ORIGINAL_SCOPE_VS_ADDITIONS.md) — what the report documents vs. what was added
- [`docs/FINAL_REVIEW.md`](docs/FINAL_REVIEW.md) — changes made in the pre-publication review
- [`docs/TESTING_AND_LIMITATIONS.md`](docs/TESTING_AND_LIMITATIONS.md) — checks done, tests not done, manual test checklist

## Scope and limitations
Academic prototype. Not production-hardened (no email, payments, audit log, password reset, pagination beyond a 500-row cap, or concurrency control beyond the transport transaction). No screenshots are included yet because the app could not be run in the build environment. Details in the testing document.

## GitHub
Suggested repository name: `sifarti-travel-management-system`. `config/config.local.php` is already in `.gitignore`.
