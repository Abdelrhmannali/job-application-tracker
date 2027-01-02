# Job Application Tracker API

[![CI](https://github.com/Abdelrhmannali/job-application-tracker/actions/workflows/ci.yml/badge.svg)](https://github.com/Abdelrhmannali/job-application-tracker/actions/workflows/ci.yml)

A REST API for keeping a job search organised: the companies you are talking to, the roles you applied for, where each application stands, and the interviews you have scheduled.

Built with Laravel, token authentication through Sanctum, and a test suite that runs on every push.

## Features

- **Token authentication** - register, log in, log out and fetch the current user. Each login issues its own Sanctum token, and logging out revokes only that token.
- **Companies** - one record per company, unique per user, with website, location and notes.
- **Applications** - role, status, source, job URL, location, salary range, application date, follow-up date and notes. Deleting a company deletes its applications.
- **Status pipeline** - `applied` → `screening` → `interview` → `offer`, or `rejected` / `withdrawn` when an application leaves the pipeline.
- **Interviews** - scheduled per application with a type (phone, technical, on-site, HR, other), duration, location and a `completed` flag.
- **Filtering and sorting** - filter applications by status or company, spot follow-ups due today or already overdue with `follow_up=due|overdue`, search across role and company name, sort by date, follow-up, role, status or salary; companies sort by name, recency or application count. Everything paginates with a configurable page size. A filter value, sort column or direction outside the accepted set is rejected with a `422` instead of being ignored, and an empty value such as `?follow_up=` means no filter.
- **Saved filters** - store a named set of application filters once, then re-run it against `/api/saved-filters/{id}/applications` instead of rebuilding the query string.
- **Status timeline** - every application keeps a history of the statuses it has been through, written automatically on create and on each status change.
- **Interview reminders** - an `interviews:remind` command emails the owner about interviews coming up, once per interview, so a date does not slip past unnoticed.
- **CSV export** - `GET /api/applications/export` streams the same filtered list as a CSV file, with formula-looking cells neutralised so a spreadsheet cannot be tricked into running them.
- **Soft deletes** - deleting a company, application or interview keeps the row and hides it from every listing, lookup and export. Deleting a company or application also deletes its active children. Restore only brings back children deleted by that cascade, so separately deleted records stay in the trash. `?trashed=only` and `?trashed=with` on the application and company lists show what is in there before you restore anything.
- **Rate limiting** - 10 attempts per minute per IP on registration and login, 60 requests per minute per user on every authenticated endpoint; the answer is a JSON `429`.
- **Ownership** - one policy per model (`ApplicationPolicy`, `CompanyPolicy`, `InterviewPolicy`, `SavedFilterPolicy`) decides who may view, update, delete or restore a record, and controllers ask the policy rather than filtering queries by hand. A refusal is rendered as `404`, not `403`, so ids are never confirmed.
- **Validation** - dedicated form requests with per-field messages, including "salary_min must not be greater than salary_max". Every query input is validated the same way: the application list and CSV export share one form request, the company list has its own, a shared rule checks the page size on every paginated list, and the interview lists validate their completion, date and day-window filters. Nothing is silently ignored or clamped.
- **Tests** - 160 feature tests covering auth, CRUD, validation, filtering and filter validation, literal search, trash listing, pagination limits, query indexes and migration rollback, OpenAPI and README parity, follow-ups, saved filters, status history, reminders, soft deletes, rate limiting, docs coverage and cross-user isolation, plus unit tests for the status enum.
- **CI** - GitHub Actions runs the test suite on PHP 8.4, checks code style with Pint, and builds the Docker image.
- **Docker** - a `Dockerfile` for the app and a `docker-compose.yml` with MySQL 8.4.

## Tech stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 |
| Language | PHP 8.4+ |
| Auth | Laravel Sanctum (bearer tokens) |
| Database | SQLite by default, MySQL in Docker |
| Tests | PHPUnit feature tests, in-memory SQLite |
| Style | Laravel Pint |
| CI | GitHub Actions |

## Getting started

Requirements: PHP 8.4 or newer, Composer.

```bash
git clone https://github.com/Abdelrhmannali/job-application-tracker.git
cd job-application-tracker

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # --seed loads a demo account with a few applications
php artisan serve
```

The API is then available at `http://localhost:8000/api`. The demo account from the seeder is `demo@example.com` with the password `password`.

## Running with Docker

The compose file starts the app on port 8000 and a MySQL 8.4 database behind it.

```bash
cp .env.example .env
php artisan key:generate --show   # copy the printed key into APP_KEY in .env
docker compose up --build
```

The container waits for the database, runs `php artisan migrate --force`, then serves the API. Set `RUN_MIGRATIONS=false` to skip migrations on restart.

## API endpoints

All endpoints are prefixed with `/api`. Authenticated endpoints expect `Authorization: Bearer <token>` and `Accept: application/json`.

| Method | Endpoint | Description | Auth |
| --- | --- | --- | --- |
| GET | `/api` | Service name, version and status | No |
| GET | `/api/ready` | Check that the app can query the database | No |
| POST | `/api/register` | Create an account and receive a token | No |
| POST | `/api/login` | Exchange credentials for a token | No |
| GET | `/api/user` | The authenticated user | Yes |
| POST | `/api/logout` | Revoke the current token | Yes |
| GET | `/api/stats` | Totals, counts per status, response and interview rates, upcoming interviews | Yes |
| GET | `/api/companies` | List companies with application counts (search, sort, paginate, `trashed=only\|with`) | Yes |
| POST | `/api/companies` | Create a company | Yes |
| GET | `/api/companies/{id}` | Show a company | Yes |
| PATCH | `/api/companies/{id}` | Update a company | Yes |
| PUT | `/api/companies/{id}` | Update a company (same body as PATCH) | Yes |
| DELETE | `/api/companies/{id}` | Soft delete a company with its applications | Yes |
| POST | `/api/companies/{id}/restore` | Restore a soft-deleted company with its applications | Yes |
| GET | `/api/applications` | List applications (filter by status, company, `applied_from`/`applied_to` dates, `follow_up=due\|overdue` or `trashed=only\|with`; search, sort, paginate) | Yes |
| POST | `/api/applications` | Track a new application | Yes |
| GET | `/api/applications/{id}` | Show an application with its interviews | Yes |
| PATCH | `/api/applications/{id}` | Update an application | Yes |
| PUT | `/api/applications/{id}` | Update an application (same body as PATCH) | Yes |
| DELETE | `/api/applications/{id}` | Soft delete an application with its interviews | Yes |
| POST | `/api/applications/{id}/restore` | Restore a soft-deleted application with its interviews | Yes |
| GET | `/api/applications/{id}/interviews` | List the interviews of an application (filter by completion and scheduled date) | Yes |
| POST | `/api/applications/{id}/interviews` | Schedule an interview | Yes |
| GET | `/api/applications/export` | Download the filtered applications as a CSV file | Yes |
| GET | `/api/applications/{id}/history` | Status timeline of an application, oldest first | Yes |
| GET | `/api/interviews/upcoming` | Upcoming incomplete interviews across all applications, soonest first (optional `?days=N` window, 1-365) | Yes |
| GET | `/api/interviews/{id}` | Show an interview | Yes |
| PATCH | `/api/interviews/{id}` | Update or complete an interview | Yes |
| PUT | `/api/interviews/{id}` | Update or complete an interview (same body as PATCH) | Yes |
| DELETE | `/api/interviews/{id}` | Soft delete an interview | Yes |
| GET | `/api/saved-filters` | List the saved filters of the current user | Yes |
| POST | `/api/saved-filters` | Save a named set of application filters | Yes |
| GET | `/api/saved-filters/{id}` | Show a saved filter | Yes |
| PATCH | `/api/saved-filters/{id}` | Rename a saved filter or change its filters | Yes |
| PUT | `/api/saved-filters/{id}` | Rename a saved filter or change its filters (same body as PATCH) | Yes |
| DELETE | `/api/saved-filters/{id}` | Delete a saved filter | Yes |
| GET | `/api/saved-filters/{id}/applications` | List the applications that match a saved filter | Yes |

The table above is checked against the router by a test, which also checks that each row says correctly whether the endpoint needs a token, so a new route cannot be added without a row here.

The full spec is in [docs/openapi.yaml](docs/openapi.yaml), ready for Swagger UI, Postman or Insomnia, with response examples captured from the running API. A test parses it with the YAML parser and checks that every API route and method appears in it and that it documents nothing the router does not serve, so the spec cannot drift from the code. The spec documents both PATCH and PUT for updates. A ready-to-import Postman collection lives at [docs/postman_collection.json](docs/postman_collection.json): import it, set the `base_url` variable, and the Register and Login requests store the returned token for every other request automatically. The collection includes both PATCH and PUT for updates, and a test checks every API method and path except HEAD. Optional query examples are disabled until you turn them on.

### Restoring deleted records

When creating or moving an application, `company_id` must point to one of your active companies. A deleted company is rejected with a `422` validation error until it is restored.

Restore a company before restoring an individual application under it. An application restore returns `409` while its company is deleted. If you upgrade from an older version, already-deleted records have no cascade marker and will not be restored automatically. You can restore those applications individually after restoring their company. There is no standalone interview restore endpoint.

Deleted records stay out of every listing, lookup and export until you ask for them: `GET /api/applications?trashed=only` lists just the trash, `?trashed=with` lists the trash alongside everything else, and leaving the parameter out keeps the default of active records only. The company list takes the same filter, and the CSV export follows it too, so the trash can be reviewed before anything is restored.

### Health checks

Use `/up` for liveness (whether Laravel can serve requests) and `/api/ready` for database readiness. The readiness check runs a read-only query on the configured write connection. It returns `200` with `{"status":"ready"}` when the query succeeds, or `503` with `{"status":"unavailable"}` without database details when it fails. Responses are not cached. The probe does not check migrations or mail delivery.

### Authentication

`/api/register` and `/api/login` are rate limited to 10 requests per minute per IP, and every authenticated endpoint allows 60 requests per minute per user; extra requests get `429 Too Many Requests`. Unauthenticated calls do not consume the limit.

```bash
# Register
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Abdelrhman Ali","email":"you@example.com","password":"password123","password_confirmation":"password123","device_name":"laptop"}'

# Log in
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"you@example.com","password":"password123","device_name":"laptop"}'
```

Both respond with:

```json
{
  "data": {
    "user": { "id": 1, "name": "Abdelrhman Ali", "email": "you@example.com", "created_at": "2026-11-29T17:00:00+00:00" },
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}
```

### Tracking an application

```bash
TOKEN="1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"

curl -X POST http://localhost:8000/api/applications \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
        "company_id": 1,
        "role": "Backend Engineer",
        "source": "linkedin",
        "job_url": "https://acme.example.com/jobs/42",
        "location": "Remote",
        "salary_min": 60000,
        "salary_max": 85000,
        "currency": "USD",
        "applied_at": "2026-11-20",
        "notes": "Referred by a former colleague."
      }'
```

An application is returned as:

```json
{
  "data": {
    "id": 1,
    "role": "Backend Engineer",
    "status": "applied",
    "status_label": "Applied",
    "source": "linkedin",
    "job_url": "https://acme.example.com/jobs/42",
    "location": "Remote",
    "salary": { "min": 60000, "max": 85000, "currency": "USD" },
    "applied_at": "2026-11-20",
    "notes": "Referred by a former colleague.",
    "company": { "id": 1, "name": "Acme Corp", "website": "https://acme.example.com", "location": "Remote" },
    "interviews_count": 0,
    "created_at": "2026-11-29T17:00:00+00:00",
    "updated_at": "2026-11-29T17:00:00+00:00"
  }
}
```

To update an application, send only the fields you want to change. For example, `PATCH /api/applications/1` with `{"status":"interview"}` leaves the company and role unchanged. Send `null` to clear nullable fields such as `follow_up_date`. Creating an application still requires both `company_id` and `role`. If you change only one salary bound, it is checked against the saved bound. Either bound can be cleared with `null`.

### Exporting to CSV

The export takes the same query parameters as the list, so whatever you have narrowed down is what you get:

```bash
curl -OJ "http://localhost:8000/api/applications/export?status=interview" \
  -H "Authorization: Bearer $TOKEN"
```

The file is named `applications-YYYY-MM-DD.csv` and holds one row per application: company, role, status, source, job URL, location, salary range, applied date, interview count, notes and timestamps. Cells that start with `=`, `+`, `-` or `@` are prefixed with an apostrophe so spreadsheet software treats them as text rather than a formula.

### Status timeline

Each application records its own history. The first entry is written when the application is created, and one more is appended every time the status changes, so the show response carries a `status_history` array:

```bash
curl http://localhost:8000/api/applications/1/history \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

```json
{
  "data": [
    { "id": 1, "from_status": null, "from_status_label": null, "to_status": "applied", "to_status_label": "Applied", "changed_at": "2026-11-20T09:00:00+00:00" },
    { "id": 2, "from_status": "applied", "from_status_label": "Applied", "to_status": "screening", "to_status_label": "Screening", "changed_at": "2026-11-24T11:30:00+00:00" }
  ]
}
```

Editing notes or other fields does not add an entry; only a status change does.

### Scheduling an interview

```bash
curl -X POST http://localhost:8000/api/applications/1/interviews \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"type":"technical","scheduled_at":"2026-12-08 14:00:00","duration_minutes":60,"location":"Google Meet","notes":"Live coding exercise."}'
```

Interview types are `phone`, `technical`, `onsite`, `hr` and `other`. Mark one as done with `PATCH /api/interviews/{id}` and `{"completed": true}`.

Use `GET /api/applications/{id}/interviews?completed=0&scheduled_from=2026-12-01&scheduled_to=2026-12-31` to list incomplete interviews in a date range. Use `completed=1` for completed interviews. Either date is optional; both boundaries are inclusive in the app's timezone. Dates use `YYYY-MM-DD`, `scheduled_to` must not precede `scheduled_from`, and an empty value such as `?scheduled_from=` means no filter. The upcoming list takes `?days=N`, a whole number from 1 to 365; anything else answers `422` instead of being clamped to the nearest bound.

### Filtering, sorting and pagination

| Query parameter | Applies to | Example |
| --- | --- | --- |
| `status` | applications | `?status=interview` |
| `company_id` | applications | `?company_id=3` |
| `applied_from`, `applied_to` | applications | `?applied_from=2026-12-01&applied_to=2026-12-31` (`YYYY-MM-DD`, both inclusive) |
| `follow_up` | applications | `?follow_up=overdue` (`due` or `overdue`) |
| `trashed` | applications, companies | `?trashed=only` (`only` or `with`; leave it out for active records) |
| `search` | applications, companies | `?search=platform` |
| `sort`, `direction` | applications (`applied_at`, `follow_up_date`, `created_at`, `role`, `status`, `salary_min`, `salary_max`), companies (`name`, `created_at`, `applications_count`) | `?sort=applied_at&direction=asc` |
| `per_page` | all lists | `?per_page=50` (1-100; anything else answers `422`) |
| `page` | all lists | `?page=2` (1 or more; anything else answers `422`) |

Paginated responses carry `data`, `links` and `meta` (`current_page`, `last_page`, `per_page`, `total`).

The date filters compare ranges rather than wrapping the column in a date function, so they can use the indexes the API ships with: applications on `(user_id, follow_up_date)` and `(user_id, created_at)`, companies on `(user_id, created_at)`, and interviews on `(completed, scheduled_at)` next to the existing `(application_id, scheduled_at)`. `applied_from`, `applied_to` and the interview dates take `YYYY-MM-DD`.

`search` matches anywhere inside the role or company name, and the term is matched literally: `%` and `_` are ordinary characters, so `?search=50%` finds the roles that contain `50%` and `?search=%` finds nothing rather than everything.

The application list, the CSV export and the company list validate their filters instead of ignoring what they do not understand. An unknown `status`, a non-numeric `company_id`, an unparsable date, a `follow_up` other than `due` or `overdue`, an unknown `sort` column, a `direction` other than `asc` or `desc`, or a search term over 255 characters answers `422` with the offending field in `errors`. An empty value such as `?follow_up=` counts as no filter. The company list used to fall back to sorting by name when it was given a column it did not know; it now answers `422` like the rest.

The page size is validated the same way on every paginated list - applications, companies and a saved filter's applications. `per_page` must be a whole number from 1 to 100; a value outside that range used to be clamped to the nearest bound and now answers `422`. `page` must be a whole number from 1 upwards; a value below that used to be read as page 1 and now answers `422`. Leaving either out, or sending it empty, keeps the default of 15 rows and page 1.

### Saved filters

A saved filter is a name plus the same filters `/api/applications` accepts: `status`, `company_id`, `search`, `applied_from`, `applied_to` and `follow_up`. Names are unique per user, and an unknown filter key is rejected.

```bash
# Save the filter once
curl -X POST http://localhost:8000/api/saved-filters \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Backend roles in Cairo","filters":{"status":"interview","search":"backend","applied_from":"2026-11-01"}}'

# Run it whenever you want the list back
curl "http://localhost:8000/api/saved-filters/1/applications?per_page=25" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

The run endpoint returns the usual paginated application list, scoped to the current user.

### Status codes

| Code | When |
| --- | --- |
| 200 | Successful read or update |
| 201 | Resource created |
| 204 | Deleted, or logged out |
| 401 | Missing or revoked token |
| 404 | Record not found, or owned by another user (a policy refusal is reported the same way) |
| 422 | Validation failed, with an `errors` object per field |

## Interview reminders

`interviews:remind` looks for interviews in the next 24 hours that are not completed and have not been reminded about yet, emails the owner of the application, and marks the interview as reminded so the same one is never sent twice.

```bash
php artisan interviews:remind              # next 24 hours
php artisan interviews:remind --hours=72   # a wider window
```

The scheduler runs it every day at 08:00 app time (UTC by default), so `php artisan schedule:work` in development or the cron entry in production is enough to keep it going:

```bash
php artisan schedule:work
```

Reminders go out on the `mail` channel, so set `MAIL_MAILER` and the mail settings in `.env` for real delivery. With the default `log` driver they are written to `storage/logs/laravel.log`.

## Testing

```bash
php artisan test          # 160 feature tests and 4 unit tests
vendor/bin/pint --test    # code style
```

The suite runs against an in-memory SQLite database, so it needs no setup.

## Project structure

```
app/
├── Console/Commands/       SendInterviewReminders
├── Enums/                  ApplicationStatus, InterviewType
├── Http/
│   ├── Controllers/Api/    Auth, Company, Application, Interview, SavedFilter
│   ├── Requests/           one form request per write endpoint
│   └── Resources/          API resources for every model
├── Models/                 User, Company, Application, Interview, SavedFilter, ApplicationStatusChange
├── Policies/               one per owned model
└── Notifications/          InterviewReminder (mail)
database/
├── factories/              model factories used by the tests and seeder
├── migrations/             companies, applications, interviews, saved filters, status changes
└── seeders/                demo account with a small pipeline
routes/api.php              every endpoint
routes/console.php          the daily reminder schedule
tests/Feature/              auth, companies, applications, interviews, saved filters, status history, reminders, authorization, health
```

## Roadmap

- [x] Token auth, companies, applications, interviews, validation, tests, Docker, CI
- [x] Stats endpoint: applications per status, response rate, interview conversion
- [x] Upcoming interviews endpoint across all applications
- [x] Saved filters: save a named filter set and re-run it
- [x] Application status timeline
- [x] Interview reminders: a scheduled command emails the owner about upcoming interviews
- [x] CSV export of the filtered application list
- [x] Authorization policies for every owned model
- [x] OpenAPI specification (docs/openapi.yaml)

## License

MIT. See [LICENSE](LICENSE).
