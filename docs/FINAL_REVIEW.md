# Final Review (pre-publication)

Scope: confirmed problems only; no new features, no change of project scope.
**PHP and MySQL were not available, so no runtime test was executed.** See `TESTING_AND_LIMITATIONS.md`.

## Changes made
| # | Area | Change | Reason |
|---|---|---|---|
| 1 | `database/seed.sql` | Regenerated so a booking's `booking_type` always equals its campaign's `trip_type` | 8 of 30 seeded bookings pointed to a campaign of a different type (e.g. a Hajj booking in an Umrah campaign) |
| 2 | `admin/reports/export.php` | Pass the `$escape` argument to both `fputcsv()` calls | PHP 8.4 deprecates omitting it; with `debug=true` the notice would corrupt the CSV |
| 3 | `auth/login.php`, `config/config*.php` | Demo-credentials hint shown only when `demo_hints` is true | Avoid hard-coded demo passwords appearing on a real deployment |
| 4 | All `.php`/`.md` | Arabic brand spelled **سفرتي** consistently (SIFARTI in Latin) | Requested naming unification. The 4-page PDF has no legible Arabic title text, so please confirm this is the spelling used in the original report; it is a one-line search-and-replace if not |
| 5 | `docs/` | Updated seed counts, added limitation (session-based throttling), added this file | Accuracy |
| 6 | `assets/images/.gitkeep` | Added | Git does not track empty folders |

## Reviewed and found correct (static review only)
Role guards on every admin/visitor page; CSRF on all POST forms; ownership filters on visitor bookings/complaints; prepared statements everywhere; output escaping; session hardening; foreign-key types and delete rules; `.gitignore` excludes `config/config.local.php`; README and install steps present.

## Not verified
Everything that needs PHP/MySQL at runtime (see the checklist in `TESTING_AND_LIMITATIONS.md`).
