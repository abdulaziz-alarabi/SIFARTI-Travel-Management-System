# SIFARTI — Entity Relationship Diagram & Database Documentation

The data model starts from the relational figure in the team's academic report (reproduced for reference in
[`source_report_erd.png`](source_report_erd.png)) and extends it only where the working application needs more
information. Every addition is marked **[ADDED]** below.

## Mermaid ERD

```mermaid
erDiagram
    EMPLOYEES ||--o{ BOOKINGS : "handles"
    EMPLOYEES ||--o{ CAMPAIGNS : "responsible for"
    EMPLOYEES ||--o{ COMPLAINTS : "handles"
    EMPLOYEES ||--o{ TRANSPORT_ASSIGNMENTS : "assigns"
    USERS ||--o{ BOOKINGS : "makes"
    USERS ||--o{ COMPLAINTS : "submits"
    HOTELS ||--o{ ROOMS : "has"
    HOTELS ||--o{ BOOKINGS : "requested hotel"
    HOTELS ||--o{ CAMPAIGNS : "madinah / makkah hotel"
    CAMPAIGNS ||--o{ BOOKINGS : "campaign_code"
    BOOKINGS ||--o{ ROOMS_BOOKING : "allocates"
    ROOMS ||--o{ ROOMS_BOOKING : "allocated in"
    BOOKINGS ||--o{ TRANSPORT_ASSIGNMENTS : "uses"
    TRANSPORT ||--o{ TRANSPORT_ASSIGNMENTS : "assigned as"
    BOOKINGS ||--o{ COMPLAINTS : "related to (optional)"

    EMPLOYEES { int employee_id PK
      string name
      enum role "admin|employee"
      string phone UK
      string password "bcrypt hash"
      bool is_active "ADDED" }
    USERS { int user_id PK
      string name
      string nationality
      string phone UK
      string group_number
      string password "bcrypt hash" }
    HOTELS { int hotel_id PK
      string name
      string location
      enum city "ADDED"
      int stars "ADDED"
      string contact_phone "ADDED" }
    ROOMS { int room_id PK
      int hotel_id FK
      enum room_type
      int beds
      int capacity
      int total_rooms "ADDED" }
    TRANSPORT { int transport_id PK
      enum type
      string name "ADDED"
      int capacity
      int total_count "ADDED"
      int available_count }
    CAMPAIGNS { int id PK
      string campaign_code UK
      string campaign_name
      enum trip_type
      int capacity
      int employee_id FK
      text notes
      int madinah_hotel_id FK
      int makkah_hotel_id FK
      date start_date
      date end_date
      enum status "ADDED" }
    BOOKINGS { int booking_id PK
      int user_id FK
      int num_people
      date start_date
      date end_date
      enum status
      int employee_id FK
      enum booking_type
      enum trip_type
      string campaign_code FK
      text extra_services
      string phone
      enum room_type
      enum transport_type
      int hotel_id FK }
    ROOMS_BOOKING { int room_booking_id PK
      int booking_id FK
      int room_id FK
      int rooms_count
      date start_date
      date end_date "ADDED" }
    TRANSPORT_ASSIGNMENTS { int assignment_id PK "ADDED table"
      int booking_id FK
      int transport_id FK
      int vehicles_count
      int assigned_by FK
      string notes }
    COMPLAINTS { int complaint_id PK
      int user_id FK
      int booking_id FK "ADDED"
      enum complaint_type
      text notes
      enum status
      text admin_response "ADDED"
      int handled_by FK "ADDED"
      datetime created_at }
```

## Comparison with the source report figure

| Source figure | This implementation |
|---|---|
| `users` (user_id, name, nationality, phone, group_number, password) | Same columns. Visitors. |
| `employees` (employee_id, name, role, phone, password) | Same + `is_active`. Staff login. |
| `hotels` (hotel_id, name, location) | Same + `city`, `stars`, `contact_phone`. |
| `rooms` (room_id, hotel_id, room_type, beds, capacity) | Same + `total_rooms` (quantity of that room type). |
| `transport` (transport_id, type, capacity, available_count) | Same + `name`, `total_count`. |
| `campaigns` (id, campaign_code, campaign_name, trip_type, capacity, employee_id, notes, madinah_hotel_id, makkah_hotel_id, start_date, end_date) | Same + `status`. |
| `bookings` (booking_id, user_id, num_people, start_date, end_date, status, employee_id, booking_type, campaign_code, extra_services, phone, room_type, transport_type, trip_type, user_name, hotel_id) | Same, **except `user_name`**, which is not stored (it duplicates `users.name`; normalisation). |
| `rooms_booking` (room_booking_id, booking_id, room_id, rooms_count, start_date) | Same + `end_date`. |
| `complaints` (complaint_id, user_id, status, notes, created_at, complaint_type; some columns are hard to read in the figure) | Same, + `booking_id`, `admin_response`, `handled_by`, `updated_at`. |
| — (no assignment table visible) | **New** `transport_assignments`. |

> The figure in the PDF is low resolution; a few column names (especially in `complaints`) were read as best as
> possible. Please compare with the original report if exact naming matters.

## Design assumptions (not specified in the source)

1. **Two account stores.** Visitors live in `users`; staff in `employees` (`role` = admin | employee). Login is by phone + password.
2. **Booking → rooms.** `bookings.room_type` / `transport_type` hold what the visitor *requested*; staff then create real allocations in `rooms_booking` and `transport_assignments`.
3. **`transport_assignments` added** so “assign vehicles to bookings” is stored as a relationship. Assigning decrements `transport.available_count`; unassigning (or cancelling/completing/deleting the booking) restores it, inside DB transactions.
4. **Room availability** = `rooms.total_rooms` − allocations that overlap the date range on non-cancelled bookings. The overlap sum is conservative.
5. **`bookings.campaign_code`** is a foreign key to the unique `campaigns.campaign_code`, as the figure implies.
6. **Delete rules.** Deleting a visitor with bookings is blocked (`RESTRICT`); deleting a hotel removes its room types unless they are allocated; deleting a campaign nulls `bookings.campaign_code`.
7. **Statuses** (booking: pending/confirmed/in_progress/completed/cancelled; complaint: new/in_review/resolved/rejected; campaign: planned/active/closed) are design choices; the source gives a `status` column but no value list.
8. Charset `utf8mb4`; passwords stored with `password_hash()` (bcrypt).

## Notes on this document

- The Mermaid source above renders natively on GitHub. A pre-rendered `ERD.png` was **not** generated: the headless
  Chrome/Puppeteer renderer failed to launch in the build environment, so the Mermaid syntax was not machine-validated
  here either. If it fails to render, paste the block into <https://mermaid.live> and adjust.
- Referential rules are in `database/database.sql` (`ON DELETE` / `ON UPDATE` clauses on every foreign key).
- The schema and seed were loaded into SQLite with foreign keys enforced as a sanity check (no violations). This is
  **not** a MySQL test; see `TESTING_AND_LIMITATIONS.md`.
