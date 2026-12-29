# AGENTS.md

## Project shape
- Plain PHP 8.4+ app: no framework, no build step, no test suite. `attendance_system/` maps to the root of the GitHub repo (`main`); the workspace folder itself is not a git repo.
- The app must be served under the **`/attendance_system/`** URL path. `teacher_dashboard.php` hardcodes `${location.origin}/attendance_system/generate_qr.php`. For local dev run `php -S localhost:8000` from the workspace root and open `http://localhost:8000/attendance_system/login.php`.
- `vendor/`, `qr_cache/`, and `db.php` are gitignored. After cloning: run `composer install` (endroid/qr-code ^6.1, requires PHP >= 8.4 and `ext-gd`) and create `db.php` defining `Database::getConnection()` (PDO MySQL, DB `attendance_system`, sets `SET time_zone = '+08:00'`). `Auth`, `Attendance`, and `LocationManager` all instantiate `Database` directly.
- Timezone is `Asia/Shanghai` in PHP and `+08:00` in the MySQL session.

## Database
- Import `attendance_system.sql` (schema + demo data; includes `teacher_locations` and the `position_source`/`beacon_*` columns). The SQL has no `CREATE DATABASE`; create DB `attendance_system` first.
- `database.sql` is stale: it lacks `teacher_locations` and the extra `attendance_records` columns, so current code fails against it. `db_migrations/001_add_attendance_fields.sql` only adds the three record columns for pre-existing DBs.
- Seeded teacher: `username = 'teacher'`, `class_id = 1`; plaintext password is unknown (bcrypt hash only). Reset with `php -r "echo password_hash('new', PASSWORD_DEFAULT);"` + `UPDATE users`.

## Request flow / gotchas
- Entrypoints: `login.php` redirects by role to `teacher_dashboard.php` / `student_dashboard.php`; `logout.php`.
- `attendance.php` defines both `Attendance` (Haversine distance in meters, session CRUD, check-in, stats) and `LocationManager` (`teacher_locations` CRUD). No separate model layer.
- Teacher session creation rejects `start_time <= now` or `start_time >= end_time` (`teacher_dashboard.php` POST handler). Tests must use a future start time.
- QR flow: `generate_qr.php?session_id=` returns JSON `{success, base64}` → student opens `checkin_qr.php?session_id=` → unauthenticated visitor gets an auto-created `studentN` account (random 8-hex password shown once) and must submit a real name → browser geolocation POSTs `session_id`, `latitude`, `longitude`, `accuracy` to `checkin_ajax.php`.
- `checkin_ajax.php` only accepts logged-in students over POST, requires `accuracy`, and rejects accuracy > 50 m; `Attendance::checkIn()` rejects after `end_time`, outside radius, or duplicate check-in. It only persists `position_source`; the accepted `beacon_id`/`beacon_rssi` params are never written.
- `generate_qr.php` hardcodes the QR target to `https://stirlessly-feetless-rasheeda.ngrok-free.dev/attendance_system/checkin_qr.php?session_id=...`. Change it to the real HTTPS deployment URL or scanned QR codes point at the old ngrok host. Phone geolocation requires HTTPS.
- `QRService.php` and `lib/phpqrcode/` are not referenced by the current flow. `tools/cleanup_qr_cache.php` only deletes `qr_cache/session_<id>_<end_ts>.png`; no current code writes QR cache files.
- No tests/linter/build pipeline: verify edits with `php -l <file>` and, for behavior changes, a running PHP server + MySQL + browser.

## Git
- Remote: `https://github.com/wsinna987-commits/Graduation-project.git`, branch `main`. Never commit `db.php` (DB credentials), `vendor/`, or `qr_cache/`; `.gitignore` excludes them.
- Local `vendor/`, `qr_cache/`, and `db.php` exist even though they are not in the remote tree — keep them intact when syncing.
