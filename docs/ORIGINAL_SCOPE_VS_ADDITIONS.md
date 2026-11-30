# Original Scope vs. Implementation Additions

Source: the portfolio PDF summarising the team report (Taibah University, MIS capstone). The PDF is a 4-page overview,
not the full report, so some details below are inferred and labelled.

## A. Documented in the source (original scope)
- Purpose: centralised system for a travel and tourism office (Hajj, Umrah, Madinah visitors).
- Problem/solution: disconnected operations → one organised flow for bookings, stay and transport, complaints, reporting.
- Modules shown: visitor records, booking management, hotels & rooms, transportation, complaints, campaigns & reports.
- Visitor portal: new booking, my bookings, submit a complaint. Reporting view: booking totals, distribution charts, operational tables. Arabic UI.
- Analysis artefacts: requirements analysis, DFD and use-case modelling, database design, Waterfall model.
- Tools: MySQL/phpMyAdmin, XAMPP, Visual Studio Code, Draw.io, GitHub.
- Data model (figure): users, employees, hotels, rooms, transport, campaigns, bookings, rooms_booking, complaints, with the columns listed in `ERD.md`.

## B. Implemented in this reconstruction (from the documented scope)
Every module above has working code: visitor portal pages, admin dashboard with charts, CRUD for the entities, booking tracking, complaints workflow, campaign management and reporting views. The schema follows the figure.

## C. Additions / assumptions introduced during this reconstruction
- **Schema:** `transport_assignments` table; extra columns `employees.is_active`, `hotels.city/stars/contact_phone`, `rooms.total_rooms`, `transport.name/total_count`, `campaigns.status`, `rooms_booking.end_date`, `complaints.booking_id/admin_response/handled_by`, timestamps; `bookings.user_name` omitted (redundant).
- **Roles:** Administrator / Employee / Visitor permission split (the PDF mentions "clearly defined user roles" but not the matrix).
- **Business rules:** room availability by date overlap; vehicle availability decrement/restore; status value lists; delete restrictions; visitors may edit/cancel only pending bookings.
- **Extras not in the PDF:** reports date filter, CSV export, print view, employee management page, login throttling, CSRF and session hardening, Apache deny rules, demo seed data (fictional names, hotels, campaigns).
- **Interface:** layout is guided by the small screenshots in the PDF (dark sidebar, KPI cards, bar + doughnut charts, tables) but is a fresh implementation; exact original screens could not be reproduced from low-resolution images.

## D. Not documented, not claimed
Original team contributions, real business results, production use and the DFD/use-case diagrams' content are not stated in the source and are not reproduced or claimed here.
