# Testing and Limitations

## Environment
The build environment had **no PHP and no MySQL/MariaDB** and no network. **The application has never been executed.**

## Checks actually performed
1. **Static bracket/alt-syntax scan** of all 39 PHP files with a custom script: parentheses, brackets and braces balanced; four template-syntax warnings were inspected and are false positives of the script's regex.
2. **Include-path check:** every `ROOT_PATH . '/...'` include target exists; no undefined helper functions found by name.
3. **Schema + seed sanity check in SQLite** (schema converted by script, foreign keys and CHECK constraints on): all seed rows loaded; `PRAGMA foreign_key_check` returned no violations. Row counts: 3 employees, 18 visitors, 6 hotels, 24 room types, 4 vehicle types, 4 campaigns, 30 bookings, 24 room allocations, 9 transport assignments, 8 complaints; vehicle `available_count` consistent with assignments.
4. **Final-review scans (static, scripted):** every page under `admin/` and `visitor/` calls a role guard; every POST form contains `csrf_field()` and every POST-handling page calls `csrf_verify()`; no SQL is built by concatenating user input (all queries are prepared statements with `?` placeholders); no raw `$_GET/$_POST` is echoed; no secrets other than the documented demo password hashes are present.
5. **Seed cross-checks (SQLite):** peak room allocation never exceeds `total_rooms`; no allocations or vehicle assignments on cancelled/completed bookings; complaint owner = booking owner; booking phone = visitor phone; campaign type = booking type; `transport.total_count - available_count` equals assigned vehicles.
6. **Manual code review** of validation, CSRF use, ownership checks and role guards while writing.

SQLite is not MySQL: this proves data consistency of the seed, not MySQL syntax compatibility.

## Not performed (no runtime available)
PHP syntax lint (`php -l`); MySQL/MariaDB import of `database.sql` and `seed.sql`; database connectivity; registration and login; password hash verification of seed hashes in PHP; visitor and admin permission tests; booking CRUD; room allocation and availability; vehicle assignment/release transactions; complaint workflow; campaign and hotel CRUD; dashboard and report queries on MySQL (`FIELD`, `CURDATE`, `DATE_FORMAT`, `GROUP BY`); CSV export; CSRF rejection behaviour; responsive layout and RTL rendering in a browser; Chart.js rendering; screenshots; Mermaid ERD rendering.

## Manual test checklist (run after setup)
- [ ] Import both SQL files without errors (MySQL 8 and/or XAMPP MariaDB).
- [ ] Open `/SIFARTI/`; login pages load with CDN assets.
- [ ] Log in as admin, employee and visitor with demo credentials; wrong password is rejected; 5 failures lock for 60 s.
- [ ] Register a new visitor; duplicate phone is rejected; new user can log in.
- [ ] Visitor: create booking; edit while pending; cancel; cannot open another visitor's booking by changing `?id=`.
- [ ] Visitor cannot open `/admin/...` (expect 403); employee cannot open admin-only pages (hotel form, campaign form, employees).
- [ ] Staff: create/edit booking; change status; allocate rooms (over-allocation is refused); assign vehicles (over-assignment refused); cancel booking and confirm vehicles return to available.
- [ ] Hotels: add hotel, add/edit/delete room type; transportation fleet CRUD.
- [ ] Complaints: visitor submits; staff change status + reply; visitor sees reply.
- [ ] Campaigns: create/edit/delete; booked headcount updates.
- [ ] Dashboard figures match counts in phpMyAdmin; charts render; reports date filter and CSV open correctly in Excel.
- [ ] Layout is usable on a phone-width window; Arabic RTL renders correctly.
- [ ] Take real screenshots into `screenshots/`.

## Known limitations
- Untested code: expect a few first-run bugs; report them from `debug => true` output.
- Requires internet for CDN assets (no local vendor copies).
- Lists capped at 500 rows, no pagination.
- Room availability uses a conservative overlap sum and has no row locking (two staff allocating simultaneously could over-allocate); vehicle assignment uses a locked transaction.
- No password reset, email, payments, audit log, file uploads or multi-language support.
- Login throttling is stored in the PHP session, so it slows a casual guesser but a script that discards cookies bypasses it. A production system would throttle per IP/account in the database.
- Some column names in the source ERD figure were hard to read; see `ERD.md`.
- Demo credentials are public in the repo; do not use them in any real setting.
