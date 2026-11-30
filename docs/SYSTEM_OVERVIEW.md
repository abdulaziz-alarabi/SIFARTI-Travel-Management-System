# SIFARTI — System Overview

## Purpose
A centralised system for a travel office serving Hajj, Umrah and Madinah visitors. It connects visitor records,
bookings, accommodation, transportation, complaints and campaigns, and provides operational reporting.

## Interfaces
1. **Visitor portal** (`/visitor`): home with three actions (new booking, my bookings, submit complaint), profile.
2. **Admin / employee dashboard** (`/admin`): RTL enterprise layout with sidebar, KPI cards, charts and tables.

## Roles and permissions
| Capability | Visitor | Employee | Administrator |
|---|:-:|:-:|:-:|
| Own profile, bookings (create/edit/cancel while pending), complaints | ✔ | | |
| View/add/edit visitors | | ✔ | ✔ |
| Delete visitors | | | ✔ |
| View/create/edit bookings, change status, allocate rooms, assign vehicles | | ✔ | ✔ |
| Delete bookings | | | ✔ |
| View hotels, rooms, fleet, campaigns | | ✔ | ✔ |
| Add/edit/delete hotels, rooms, vehicles, campaigns | | | ✔ |
| Review complaints, set status, reply | | ✔ | ✔ |
| Reports and CSV export | | ✔ | ✔ |
| Manage employees | | | ✔ |

Enforced server-side by `require_role()` (`includes/auth.php`); visitor queries always filter by the session user id.

## Modules
- **Visitors** — search, add, edit, view profile with their bookings and complaints, delete (blocked if bookings exist).
- **Bookings** — filters by text/status/type; form shared with the visitor portal (`includes/booking_fields.php`); detail page with status change, **room allocation** (checks availability for the date range) and **vehicle assignment**.
- **Hotels & rooms** — hotels by city (Madinah/Makkah); room types per hotel with quantity; occupancy today.
- **Transportation** — fleet inventory (type, seats, total, available); assign/unassign vehicles to bookings. Availability is updated in a transaction and restored when a booking is cancelled, completed or deleted.
- **Complaints** — visitors submit (optionally linked to a booking) and see replies; staff filter, set status (new / in review / resolved / rejected) and reply.
- **Campaigns** — code, name, type, capacity, dates, responsible employee, Madinah/Makkah hotels, status; booked headcount shown per campaign.
- **Reports** — date-range totals, charts, breakdowns by type/nationality/campaign/complaint type, fleet usage, CSV export, print.
- **Employees** — create/edit staff, activate/deactivate.

## Typical workflow
1. Visitor registers and submits a booking (status *pending*).
2. Staff open it, adjust data, allocate rooms and vehicles, set status *confirmed* → *in progress* → *completed*.
3. Cancelling or completing releases vehicles automatically.
4. Visitor follows status and assigned services; may file a complaint; staff reply and resolve.

## Technical notes
PHP procedural pages with shared includes; PDO singleton (`config/database.php`); no framework. Dashboard figures come from SQL queries on each load. Layout is RTL Arabic using Bootstrap 5.3 RTL.
