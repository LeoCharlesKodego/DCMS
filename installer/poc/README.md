# DCMS Host runtime proof-of-concept (Phase 8.9 stage 1)

Stage 1 validates the **item 2** tool pick recorded in D-040 on the owner's PC:
Apache 2.4 (Apache Lounge) + `mod_fcgid` + PHP 8.5 NTS serving the built client and
the Laravel API on one origin, with MySQL 8.4 as its own server. It does not build
the Inno Setup installer (item 1), the Host Setup Config, the Client window shell
(item 3, still Open), or any Windows service registration by itself.

Nothing here installs system-wide. Downloaded binaries and all mutable state live
outside the repository in `C:\dcms-poc`; this folder holds only scripts and config
templates. Binaries are never committed.

## Ports used by the proof-of-concept

| Component | Port | Notes |
|---|---|---|
| DCMS web server (Apache) | 8800 | one origin: `/` serves `frontend/dist`, `/api` reaches Laravel |
| DCMS MySQL | 3307 | its own data directory under `C:\dcms-poc\mysql-data` |

The developer machine already runs XAMPP on 80 and MySQL on 3306. This
proof-of-concept does not touch either of them and does not reuse their ports.

## Versions and download sources

| Component | Version | Source |
|---|---|---|
| PHP 8.5 NTS x64 | 8.5.13 (build 2026-11-18, VS17) | `https://downloads.php.net/~windows/releases/php-8.5.13-nts-Win32-vs17-x64.zip` |
| Apache HTTP Server (Apache Lounge) | 2.4.71, build 261112, Win64 VS18 | `https://www.apachelounge.com/download/VS18/binaries/httpd-2.4.71-261112-Win64-VS18.zip` |
| `mod_fcgid` (Apache Lounge) | 2.3.10, Win64 VS18 | `https://www.apachelounge.com/download/VS18/modules/mod_fcgid-2.3.10-win64-VS18.zip` |
| MySQL Community Server | 8.4.13 LTS winx64 | `https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-8.4.13-winx64.zip` |

Record the SHA-256 of each downloaded zip when the media is produced; the script
`Get-FileHash <zip> -Algorithm SHA256` prints it.

## Files

- `bootstrap.ps1` — creates `C:\dcms-poc\{conf,logs}`, expands the templates into
  `C:\dcms-poc\conf`, generates the `APP_KEY` and the database password when they
  are missing, and initializes an empty MySQL data directory.
- `httpd.conf.template` — Apache config: `Listen 8800`, `DocumentRoot` holding
  the built client plus the front-controller loader, `/api/*` rewritten to that
  loader through `mod_fcgid`, and the Laravel environment passed with `SetEnv`.
- `php.ini.template` — the PHP used by FastCGI (`PHPRC`).
- `my.ini.template` — MySQL on 3307 with `basedir`/`datadir` in the scratch folder.
- `install-services.ps1` — the elevated part: registers Apache and MySQL as
  services with auto-start and restart-on-failure. Run only in an elevated
  PowerShell; the exact commands are printed by the script and repeated in the
  stage-1 report.
- `start-console.ps1` — starts MySQL and Apache in the foreground/console for a
  machine where service registration has not been approved yet.
- `check-host.ps1` — verifies `http://127.0.0.1:8800/api/health` and the sign-in
  page response.
- `host-network.ps1` — Host network choice logic (8.9.2): lists this PC's Up
  adapters with IPv4/type/status (wired/Wi-Fi, static vs DHCP) plus loopback,
  validates a chosen address belongs to this PC, checks the port is free
  (default 8800, next-free suggestion), and warns on Wi-Fi/DHCP/loopback.
  `-ListOnly`, `-ChosenAddress`/`-Port`, `-Json`; exit 0 ok / 1 not-on-PC /
  2 port busy. Never changes Windows network settings; no elevation needed.
- `host-setup-config.ps1` — POC WinForms screen over `host-network.ps1`
  (address dropdown, port box, Check button, plain-word warnings, copyable
  "Give this to IT" summary). Run
  `powershell -STA -File host-setup-config.ps1`; `-SelfTest` builds the form
  without showing it. The final GUI shell still depends on D-077 and the
  installer (8.9.1). Owner flow clarification 2026-12-10: in the final installer the choice happens *inside DCMS*, after the default-admin sign-in, as a step of institution setup (LAN / Wi-Fi SSID dropdown fed by `host-network.ps1` logic through a backend endpoint); this standalone screen is only the logic proof.
- `manual-checklist.md` — what the owner tests by hand on the second desktop.

## Result on 2026-12-09 (this PC)

- PHP 8.5.13, Apache 2.4.71 + `mod_fcgid` 2.3.10 and MySQL 8.4.13 ran from this
  folder; the client and the API were served together on 8800.
- `/api/health` returned `{"status":"ok","application":"ONP DCMS","version":"1.0.0","api_version":"1"}`
  from the MySQL-backed API.
- Sign-in as `admin@dcms.local` worked, the forced password change appeared and
  applied, and the first-run administration screens ran on MySQL.
- A Process Owner account registered a document, uploaded a PDF and previewed it;
  `/api/document-files/1/preview` answered `200 application/pdf`.
- `php artisan migrate:fresh --seed --force` completed on MySQL 8.4 with no
  manual SQL, and the full backend feature suite passed on MySQL:
  140 tests, 807 assertions. SQLite stays green at the same 140 tests.

## MySQL support fixed on 2026-12-09

The first run exposed four portability defects. They are fixed in the existing
migrations (nothing is deployed yet); no column definitions changed, and SQLite
behaviour is unchanged.

1. Six generated index/unique names exceeded MySQL's 64-character identifier
   limit. They now have explicit short names:
   - `doc_code_comp_type_active_conflict_idx`
   - `doc_code_comp_parent_type_active_idx`
   - `master_code_reg_assignee_assigned_idx`
   - `doc_migration_items_batch_verif_idx`
   - `workflow_template_version_no_unique`
   - `workflow_template_stage_key_unique`
2. `000018` now drops `documents.registered_by_user_id`'s foreign key before
   renaming the column (MySQL keeps a foreign key's old name after a rename), then
   re-adds the key on `code_assigned_by_user_id`. `down()` reverses it the same
   way. Both steps are MySQL-only; SQLite keeps foreign keys inline.
3. `institutions.id` is now an explicit `AUTO_INCREMENT` (`unsignedTinyInteger('id', true)`).
   SQLite's `INTEGER PRIMARY KEY` assigned ids implicitly, so tests that create the
   institution row without an id failed on MySQL strict mode (`1364`).
4. PHP on Windows has no writable upload temp folder for a service account by
   default; this proof-of-concept pins `upload_tmp_dir` and `sys_temp_dir` to
   `<PocHome>/tmp` in `php.ini`. Without it every upload fails as
   "The files.0 failed to upload."

## Running the backend suite against MySQL

The default test run stays on SQLite (`backend/phpunit.xml`). To run the same
suite against MySQL, set the environment variables in the shell that starts the
run; PHPUnit keeps them because the `phpunit.xml` entries are not forced. Create
the test database once (the suite wipes it on every run):

```powershell
mysql -h127.0.0.1 -P3307 -uroot -e "CREATE DATABASE IF NOT EXISTS dcms_poc_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; GRANT ALL PRIVILEGES ON dcms_poc_test.* TO 'dcms'@'127.0.0.1';"
$env:PHPRC = 'C:\dcms-poc\conf\php.ini'
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3307'
$env:DB_DATABASE = 'dcms_poc_test'
$env:DB_USERNAME = 'dcms'
$env:DB_PASSWORD = (Get-Content C:\dcms-poc\conf\db-password.txt -Raw).Trim()
cd backend
C:\dcms-poc\php\php.exe artisan test --testsuite=Feature
```

`RefreshDatabase` runs `migrate:fresh` on `dcms_poc_test`, so never point
`DB_DATABASE` at `dcms_poc`.

## Remaining differences to watch

- MySQL's default collation is case-insensitive and its `ORDER BY` ordering differs
  from SQLite for punctuation and accents. The suite passes on both, but no test
  covers collation-sensitive search or sort order.
- SQLite has no strict typing; MySQL 8.4 strict mode now rejects a missing value
  for any column without a default. New schema must keep ids and timestamps
  explicit.
- `DatabaseSeeder` intentionally seeds a demo user only in local/testing, so a
  production `migrate --seed` creates the schema and no sign-in account;
  `db:seed --class=ReferenceDataSeeder` creates the administrator.

## Typical order

1. Download the four zips above into `C:\dcms-poc\downloads`.
2. Extract them to `C:\dcms-poc\php`, `C:\dcms-poc\apache` (the zip's `Apache24`
   contents), `C:\dcms-poc\mysql`, and copy `mod_fcgid.so` into
   `C:\dcms-poc\apache\modules`.
3. `powershell -File installer\poc\bootstrap.ps1` from the repository root.
4. Build the client once: `npm ci; npm run build` in `frontend/`.
5. `php artisan migrate --seed` from `backend/` with the environment printed by
   `bootstrap.ps1` (MySQL on 3307), then `php artisan db:seed --class=ReferenceDataSeeder`
   for the roles, code lists and the default administrator. `DatabaseSeeder` is
   intentionally empty outside local/testing.
6. Start the servers (`start-console.ps1`, or `install-services.ps1` elevated) and
   open `http://127.0.0.1:8800`.

The templates are tokens, not final installer files. The installer will replace
the tokens with the chosen program-files and `DCMS-Data` locations (D-036).

`bootstrap.ps1` also copies the built client into `<PocHome>/www` and writes a
one-line `index.php` that requires `backend/public/index.php`. Serving Laravel
behind an `/api` alias does not work: Symfony treats the alias as a base URL and
strips `/api` from every route. The loader keeps one origin and the full path.

## Service registration (elevated PowerShell)

Registration needs elevation; the proof-of-concept session did not have it.
In an elevated PowerShell, stop the console instances first (only the ones on the
proof-of-concept ports, never XAMPP's Apache on port 80):

```powershell
Get-NetTCPConnection -LocalPort 8800 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }
Get-NetTCPConnection -LocalPort 3307 -State Listen | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }
powershell -ExecutionPolicy Bypass -File installer\poc\install-services.ps1
```

That registers `DCMSMySQL` and `DCMSApache` with auto-start, restart-on-failure
(5 s, 10 s, 30 s), the private-profile firewall rule for 8800, and starts both.
MySQL's own service receives `--defaults-file=C:\dcms-poc\conf\my.ini`.
