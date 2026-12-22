# University Attendance Management System (UAMS) — Laravel + Vue + PostgreSQL

Full-stack rebuild of the legacy Google Apps Script / Google Sheets UAMS.

- **Backend:** Laravel 13 (PHP 8.4) with session-cookie auth and JSON API
- **Frontend:** Inertia.js v3 + Vue 3 SFCs + Vite + Tailwind/legacy UAMS CSS
- **Database:** PostgreSQL 17 (normalized schema: 14 Eloquent models, 5 domain migrations)
- **Legacy files** (`../apps-script`, `../docs`, `../local-dev`) are kept untouched.

## Features

- Role-based access: **Admin / Lecturer / Student**
- Login throttling (5 failed attempts → 10-minute lock per lowercase username)
- Attendance sheet with cascading Major → Academic Year → Semester → Class → Subject filters
- Statuses **Present / Absent / Late / Excused**, duplicate-proof upserts
- Inline corrections with required reason and full audit log
- QR / short-code self check-in with lecturer approval, expiry, scan-window change and early close
- Evening-session rules (5:30 PM start, 15-minute grace, 8:30 PM close, late minutes since 5:30 PM)
- History & reports: 22 records/page, filters, CSV export, printable Khmer report/PDF
- Dashboard aggregation with role scoping and student read-only self-service portal
- Metadata-driven admin CRUD for majors, generations (academic years), semesters, classes,
  students, lecturers, subjects, subject assignments and users
- Database backup to JSON (`storage/app/backups`) with history and download
- Change password invalidates other sessions; deactivating a user invalidates their sessions

## Requirements (standard setup)

- PHP **8.3+** with `pdo_pgsql`, `mbstring`, `openssl`, `zip` extensions
- Composer 2
- Node.js 20+ and npm
- PostgreSQL 14+

## Setup & run (standard environment)

```bash
cd uams
composer install
cp .env.example .env
php artisan key:generate

# Create the database first, e.g.:
#   createdb -U postgres uams
# Adjust DB_* in .env if needed (defaults: 127.0.0.1:5432 / postgres / postgres).

php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>.

For frontend hot reload during development run `npm run dev` in a second terminal.

## Tests

The feature tests use PostgreSQL test database `uams_test` (configured in `phpunit.xml`):

```bash
createdb -U postgres uams_test   # once
php artisan test --compact
```

Tests cover authentication, throttling, password change/session handling, attendance
save/upsert/reports/history/corrections, QR check-in incl. evening late rules, admin
CRUD and backup.

## Docker deployment (Ubuntu server)

The project uses **PostgreSQL**, so `docker-compose.yml` includes its own
PostgreSQL 17 container (MySQL is not used). It runs:

- `app` — PHP 8.4 FPM with the Laravel application (entrypoint waits for the DB,
  runs migrations, caches config/routes/views, and only seeds demo data when
  `SEED_DEMO_DATA=true`)
- `web` — Nginx serving `public/` and forwarding PHP requests to `app:9000`
- `db` — PostgreSQL 17 with persistent volume `uams_pgdata`

Build assets happen inside Docker, so no PHP/Node/Composer is needed on the Ubuntu host —
only Docker Engine with the Compose plugin (`docker compose version`).

### Transfer the project from Windows

The `uams/` folder is not committed to git, so upload it as an archive from this machine
(run in `D:\share\attendance`):

```powershell
tar --exclude=uams/node_modules --exclude=uams/vendor --exclude=uams/public/build `
    --exclude=uams/.env --exclude=uams/storage/logs --exclude=uams/storage/framework/views `
    -czf uams-deploy.tar.gz uams
scp uams-deploy.tar.gz USER@SERVER_IP:~/
```

On the Ubuntu server:

```bash
ssh USER@SERVER_IP
sudo mkdir -p /opt/uams && sudo chown "$USER":"$USER" /opt/uams
tar -xzf ~/uams-deploy.tar.gz -C /opt/uams --strip-components=1
cd /opt/uams
```

### Deploy on Ubuntu

```bash
# from the project directory on the Ubuntu server
cp .env.docker.example .env

# generate and insert a Laravel application key
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env

# edit APP_URL (server IP/domain + port), DB_PASSWORD, APP_PORT as needed
nano .env

docker compose up -d --build
docker compose ps
docker compose logs -f app
```

Open `http://SERVER_IP:8000` (or the `APP_URL` / `APP_PORT` you configured).
If port 8000 is already used, set `APP_PORT=80` (and update `APP_URL`) in `.env`.
Make sure the chosen port is allowed in the Ubuntu firewall (`sudo ufw allow 8000/tcp`
when ufw is enabled).

> Set `DB_PASSWORD` **before** the first start. PostgreSQL only uses that password when
> the `uams_pgdata` volume is first created; changing it later requires altering the
> database user or removing the volume (which deletes data).
>
> After the first login, change the demo admin password (`admin / Admin@123`) from the
> Profile page. Demo seeding is disabled by default (`SEED_DEMO_DATA=false`). Set
> `SEED_DEMO_DATA=true` in `.env` only if you want the demo data created on startup.

Typical startup takes 20–60 seconds on first build (it waits for PostgreSQL, runs
migrations and caches config/routes/views). `docker compose ps` shows all
three services as `healthy` when ready.

### Useful Docker commands

```bash
# stop without deleting data
docker compose down

# update after code changes
docker compose up -d --build

# view logs
docker compose logs -f app web db

# check service status / health
docker compose ps

# run artisan inside the app container
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status

# run demo seeding manually (only when you want the demo data)
docker compose exec app php artisan db:seed --force

# back up the PostgreSQL database from the container
docker compose exec db sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > uams.sql

# restore that SQL dump into the database
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" "$POSTGRES_DB"' < uams.sql
```

> `docker compose down -v` deletes the `uams_pgdata` and `uams_storage` volumes, including
> all database data and saved backups. Avoid it unless you intend a full reset.

The `uams_pgdata` volume stores database data and `uams_storage` stores uploaded/backup
files (`storage/app/backups`) and logs. Demo seeding is off by default; set
`SEED_DEMO_DATA=true` in `.env` to run the idempotent demo seeder on startup.

> If you deploy into an existing folder that already contains a Laravel `.env`,
> replace it with `.env.docker.example` so Compose picks up the Docker settings.
> The app container never receives a `.env` file; all configuration comes from the
> `environment` block in `docker-compose.yml` / variables in the Compose `.env`.

## Demo accounts (from `DatabaseSeeder`)

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `Admin@123` |
| Lecturer | `kann.sambath`, `thai.menghak`, `chea.lida`, `chan.sokheang`, `mao.da` | `Lecturer@123` |
| Student | `g20-02`, `g20-03`, … (also student codes such as `npic25573`, `npic25533`) | `Student@123` |

Demo data: major **Network Engineering (NE)**, generation **2025-2026**, Semesters 1 & 2,
classes **NE Year 2 - Group A** and **NE Year 3 - Group A**, 5 lecturers, subjects
**NE301–NE305** with assignments, and 24 seeded students.

## Portable workspace notes

This workspace was developed without system-wide PHP/Composer/PostgreSQL:

- PHP: `C:\Users\USER\AppData\Local\Temp\opencode\tools\php\php.exe`
- Composer: `C:\Users\USER\AppData\Local\Temp\opencode\tools\composer.phar`
- PostgreSQL binaries: `C:\Users\USER\AppData\Local\Temp\opencode\tools\pgsql\pgsql\bin`
- PostgreSQL data directory: `C:\Users\USER\AppData\Local\Temp\opencode\pgdata`
  (database `uams`, user `postgres` / password `postgres`, port `5432`)

If the PostgreSQL server or `php artisan serve` is not running, start them with:

```powershell
$pg = 'C:\Users\USER\AppData\Local\Temp\opencode\tools\pgsql\pgsql\bin'
& "$pg\pg_ctl.exe" -D 'C:\Users\USER\AppData\Local\Temp\opencode\pgdata' -l 'C:\Users\USER\AppData\Local\Temp\opencode\pgdata\server.log' start

cd D:\share\attendance\uams
$env:PATH = 'C:\Users\USER\AppData\Local\Temp\opencode\tools\php;' + $env:PATH
php artisan serve --host=127.0.0.1 --port=8000
```

`uams/public/build` is already built; run `npm run build` again after frontend changes.
