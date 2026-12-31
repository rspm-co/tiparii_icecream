# Tiparii integration plan

The Tiparii portal integrates with the existing Tiparii database and `/admin/` login. It is not ready to deploy.

## Existing records

The repository schema uses `brands.id` as `INT UNSIGNED`, `leads.id` as `BIGINT UNSIGNED`, and `admin_users.id` as `INT UNSIGNED`. Existing leads use `mobile`, `preferred_location`, `created_at`, and `assigned_to`; Ladachi uses different columns (`phone`, `location`, `created`, and `owner`). The Ladachi SQL must not be imported into this database.

## Integration approach

- Preserve existing `brands`, `leads`, `admin_users`, and `lead_notes`; appointments link to existing lead IDs and brand IDs.
- New appointment-only tables must use a distinct `tiparii_booking_` prefix and foreign keys matching the verified live schema.
- The booking transaction must normalize the mobile number, find or create the existing Tiparii lead, reserve a unique slot, create the appointment, and record consent atomically. Extra booking fields belong in the new appointment tables.
- Add appointment management to the existing `/admin/` panel, reusing its session and authentication; do not use the copied Ladachi admin login or its `users` table.
- Before exposing appointment data in admin, add appropriate CSRF protection, authorization, session safeguards, and audit logging to the relevant endpoints.
- Queue external notifications after committing the database transaction. Leave integrations disabled until their configuration and approved templates are available.
- Run migrations and concurrency tests on a disposable database matching production before seeking approval for any production migration or deployment.

## Open work

Verify the live schema before finalizing foreign keys. Complete security review, provider integration, role restrictions, and production end-to-end testing before enabling bookings. Appointment management uses the existing Tiparii admin session rather than a separate login.
