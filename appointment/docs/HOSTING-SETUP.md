# Tiparii appointment portal: hosting preparation

**Status: not yet approved as production-ready.** This document describes the intended deployment and the checks still required. Do not import the draft migration or turn on booking until the hosted schema, security, WhatsApp provider configuration and staging flow have been verified.

## Scope

The portal is designed to use Tiparii's existing MySQL database and its existing `brands`, `leads` and `admin_users` tables. The migration adds appointment-specific tables. The portal does not create a new production database. Google Calendar is outside the current scope.

## Private and public folders

The public URL is `https://tiparii.com/appointment/`. Hostinger's existing Git auto-deployment places the repository's `appointment/` directory in `public_html/appointment/`. Its `.htaccess` routes that URL to `public/` and denies direct web access to `app/`, `cron/`, `private/`, `docs/`, and `tests/`. The database directory is also denied. Apache must honor `.htaccess`, `mod_rewrite`, and `Require all denied`; verify the denial rules on the actual server after every deployment change. Never rely on the rules without testing them.

By default the public code looks for a sibling of `public_html` named `tiparii-appointment-private`. For example, if the main site's document root is `/home/USER/domains/tiparii.com/public_html`, use `/home/USER/domains/tiparii.com/tiparii-appointment-private` for the private parent. If your hosting layout differs, set the web PHP environment variable `TIPARII_APPOINTMENT_PRIVATE_ROOT` to the absolute path of the private parent. The portal will refuse to run if that path is inside the active document root or cannot be resolved.

The Git-deployed files and the separately created secret configuration have this layout:

```text
tiparii-appointment-private/       (outside public_html)
  private/config.php               (created privately; never committed)
public_html/appointment/           (deployed automatically from Git)
  .htaccess                        (routing and access restrictions)
  public/                          (only this folder is served)
  app/                             (web access denied)
  cron/                            (web access denied; CLI only)
  private/                         (example only; web access denied)
  docs/                            (web access denied)
```

Do not commit `local-booking.php`, local tests, test adapters, or `config.php` to the auto-deployed branch. Do not put live secrets anywhere under `public_html`. The existing main-site changes are `api/bootstrap.php`, `admin/index.php`, `admin/admin.css`, `admin/update-status.php`, `admin/appointments.php`, `admin/update-appointment.php` and `privacy-policy.html`. Back up the current versions first. These changes must be deployed together after the matching migration has been verified. Git deployment does not run the SQL migration or create the private configuration.

## Configuration

Copy `appointment/private/config.example.php` to `tiparii-appointment-private/private/config.php` outside `public_html`. Configure the PHP process environment using the hosting provider's supported mechanism, or edit that private configuration file directly if process environment variables are unavailable to both web and cron PHP. Never put credentials in browser JavaScript, public `.htaccess`, the public document root, or Git.

| Variable | Purpose |
| --- | --- |
| `TIPARII_BOOKING_ENABLED` | `true` only after the release checks pass. Default is off. |
| `TIPARII_DB_DSN` | Existing database PDO DSN, e.g. `mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4`. |
| `TIPARII_DB_USER` / `TIPARII_DB_PASSWORD` | Existing database user and private password. |
| `TIPARII_APPOINTMENT_PRIVATE_ROOT` | Optional absolute path to the private parent when the default sibling of `public_html` cannot be used. |
| `TIPARII_TURNSTILE_SITE_KEY` / `TIPARII_TURNSTILE_SECRET` | Cloudflare Turnstile keys for `tiparii.com`. |
| `TIPARII_RATE_LIMIT_SECRET` | A unique random secret, at least 32 bytes. |
| `TIPARII_WHATSAPP_ENABLED` | Keep unset/false until the verified provider adapter and templates are ready. |
| `TIPARII_WHATSAPP_TOKEN` | Private SpeedX token, only for the verified private adapter. |
| `TIPARII_WHATSAPP_API_VERSION` / `TIPARII_WHATSAPP_PHONE_NUMBER_ID` | SpeedX API version (for example `v1.0`) and the configured phone-number ID. |
| `TIPARII_WHATSAPP_IMAGE_URL` | Public HTTPS image URL approved for the confirmation template's header. |
| `TIPARII_WHATSAPP_TRANSPORT_FILE` | Absolute server path to the Git-deployed `appointment/app/tiparii-speedx.php`, or a private copy of it. Web access to the Git-deployed `app/` directory must be verified as denied. |
| `TIPARII_WHATSAPP_REMINDER_24H_TEMPLATE` / `TIPARII_WHATSAPP_REMINDER_2H_TEMPLATE` | Actual approved utility template names. |
| `TIPARII_WHATSAPP_REMINDERS_SAME_FORMAT` | Set to `true` only after both reminder templates are confirmed to use the same image header and five body parameters. |

`getenv()` reads the environment visible to the PHP process; creating an arbitrary `.env` file does not automatically make these variables available. Confirm both web PHP and CLI cron can read the intended configuration without displaying the values publicly.

## Database and first admin

1. Back up the existing database and files. Inspect the live `SHOW CREATE TABLE` output and MySQL/MariaDB version before applying `database/migrations/002-tiparii-appointments-draft.sql`. The draft assumes the existing column types in `database/schema.sql`.
2. Test the migration first against a fresh copy of the hosted schema. MySQL DDL may commit independently, so stop and investigate any error rather than rerunning blindly. Do not import `database/schema.sql` over an existing database.
3. Configure private credentials. Run `php /absolute/path/to/public_html/appointment/cron/tiparii-first-admin.php EXISTING_ADMIN_EMAIL` using a real existing active Tiparii CRM administrator's email. This grants only that existing account initial Tiparii appointment super-admin access. It does not create a new login. Confirm web access to `appointment/cron/` is denied; the script also refuses non-CLI execution.
4. The existing admin at `tiparii.com/admin/` gets an Appointments link. Appointment roles are brand-scoped; users with no assigned Tiparii appointment role receive no access. The initial role command cannot be run again after a Tiparii appointment super-admin exists.

## WhatsApp limitation

Bookings and three notification records are written in one transaction. The included private SpeedX transport follows the supplied confirmation script: an image header and five body parameters in the order customer name, booking ID, date, time range and office address. Until WhatsApp is enabled and its credentials, API version, phone-number ID and approved image URL are configured, no messages are sent. The confirmation request must be tested with an approved recipient before launch. Delivery webhook authentication and the approved reminder template formats have not been verified; reminders remain disabled by default.

The worker expects the included private transport file to return a callable. The callable accepts `(array $message, array $config)` and returns `['accepted' => true, 'message_id' => 'provider-id']` only when the provider confirms acceptance. It preserves the supplied confirmation template format and image header and never automatically retries an uncertain request. Provider acceptance is not delivery; delivery status requires a separately verified webhook. An interrupted or ambiguous send is marked for manual review. Appointment communication consent is separate from marketing consent.

Configure cron only after the transport and templates are tested. Run the private notification worker at the fastest supported safe interval and rate-limit cleanup daily. If an appointment is cancelled, pending queued notifications are skipped; an already in-flight external request cannot be recalled. The worker skips expired reminders.

## Verification and rollback

- Confirm HTTPS, exact Turnstile hostname/action, 10-seat capacity, 1–3 seat limit, Sunday closure, lunch break and double-booking behavior using the live-compatible staging environment.
- Confirm appointment access works for a granted administrator, is denied for an ungranted account, and is read-only for viewers. Test CSRF, expiry and login protections before launch.
- Submit a real Turnstile-verified staging booking and verify the existing lead and new appointment. Confirm the old enquiry form still works.
- Confirm each WhatsApp template and image header with approved recipients; verify webhooks and delivery separately. Missing reminder templates are not sent.
- Keep booking disabled if any check fails. Save the old website files and a database backup. For rollback, disable booking and cron, preserve new booking records, restore the previous website files, and reconcile records before retrying. Do not drop or overwrite existing tables.

The existing admin login still needs a production security review, including brute-force protection, session expiry and two-factor authentication. Role assignment management, full CRM reporting, follow-up workflows, booking settings UI and authenticated provider delivery webhooks are not yet implemented. The production endpoint has not yet been tested end to end against real Turnstile keys or the hosted schema.
