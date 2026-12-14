# ONP DCMS — Setup Guide

This file is for the person installing the system on a Windows PC. Testers use
`USER_TEST_GUIDE.md`; the project team uses `PROJECT_TEAM_NOTES.md`.

The system is the Ospital ng Palawan Document Control Management System (ONP DCMS).
It has a Laravel API in `backend/` and a React + TypeScript client in `frontend/`.

> **Keep this file free of secrets.** It has no passwords, tokens, or `APP_KEY`.
> Sign-in details are in `USER.md` (see the role names and emails below).
> `USER.md`, `backend/.env`, `backend/.env.dev-local`, `backend/.env.ngrok` and
> `backend/database/database.sqlite` are gitignored on purpose. They are not in
> the repository and must not be committed.

---

# Network installation (Host and Client)

This is the locked production model (`DCMS_Network_Install_Setup.md`; decisions
D-034 to D-039). The development setup below is for building and testing; ONP
installs the product with the DCMS installer.

| | Host | Client |
|---|---|---|
| Who | The one PC that stores the data | Every other PC that opens DCMS |
| Installs | DCMS app, MySQL, web server, and the DCMS window app | The DCMS window app only |
| Runs as | Windows service, started with Windows | A window on the user's desktop |
| Data | In `DCMS-Data` on an internal local drive | None |

- One installer asks **Host** or **Client**. The role is fixed at install; changing
  it means running the installer again. The Host installer bundles PHP, MySQL, and
  the web server, so IT installs one file.
- The Host listens on port **8800** by default. Host setup shows the PC's own
  Ethernet/Wi-Fi connections, verifies the chosen address belongs to the PC,
  refuses a port already in use, and never changes the PC's network settings.
  It adds one firewall rule for that port, private network only, on the Host.
- Host data lives in `DCMS-Data/` with `database`, `documents`, and `backups`
  inside. Setup accepts internal local drives only; network and USB drives are
  refused for the live database. Program files and data are separate, so updating
  or uninstalling never deletes `DCMS-Data`. A reinstall offers to reuse it. The
  application reads private files from `LOCAL_PRIVATE_STORAGE_PATH`, which the Host
  installer points at `DCMS-Data\documents`.
- The Client enters the host address and port once, tests that the Host is
  reachable, that DCMS answers, and that both versions match, then saves one host.
  Changing it requires an admin and is tested before the old address is replaced.
- DCMS never changes network settings, adds a VPN, or switches adapters. Clients
  open no fixed local port. DCMS uses its own window and the session cookie
  `dcms_session`, so it can run beside the other system on the same PC.
- LAN traffic is plain HTTP for now. Automatic host discovery, HTTPS/external
  access, and backup scheduling are not part of this version.
- In Host **Admin Settings**, an admin can move backups to another internal,
  external, or network drive, change the port (which updates the firewall rule,
  restarts the service, and requires every Client to use the new port), and perform
  the stop-move-confirm database move. There is no casual database-path field.

`GET /api/health` returns `application`, `version`, and `api_version` so the
Client can run its compatibility test. The Host and all Clients must be installed
from the same DCMS release.

---

# Install on a fresh Windows PC

You will install four tools, prepare one configuration file, build the database,
and start two local servers.

The order matters. Do the steps in order.

## A1. Check the requirements

| Tool | Minimum | How to check | Version seen on the build machine |
|---|---|---|---|
| Windows | 10 or 11, 64-bit | `winver` | Windows 10/11 |
| PHP | 8.4.1 or newer | `php -v` | 8.5.12 ZTS x64, installed with WinGet |
| Composer | 2.x | `composer -V` | 2.11.2 |
| Node.js | Current LTS is fine | `node -v` | 24.16.0 |
| npm | Comes with Node.js | `npm -v` | 11.13.0 |

Why PHP 8.4.1: the local helper script `backend/scripts/dev-local.sh` refuses
anything older. The Composer file `backend/composer.json` accepts PHP `^8.3`,
but the project target is 8.4.1 or newer.

> **XAMPP is not enough.** XAMPP ships PHP 8.2, and this machine's XAMPP reports
> `PHP 8.2.12`. That is too old. Use the PHP 8.5 folder from WinGet, as described
> in A3. Do not edit XAMPP's PHP to run this project.

Windows-specific note: run the commands below in **Git Bash** (installed with Git
for Windows). PowerShell also works for the `php artisan` commands, but the path
syntax in A3 differs.

## A2. Set up PHP

First run `php -v`. If it reports 8.2 (XAMPP), stop and do **A3** now, then come
back here. Editing the XAMPP `php.ini` will not help this project.

### Find the correct `php.ini`

Run:

```bash
php --ini
```

Look at the line **Loaded Configuration File**. That is the file you edit. On this
machine it is:

```
C:\Users\Admin\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe\php.ini
```

Open that file in Notepad. If the file does not exist, copy `php.ini-development`
in the same folder to `php.ini`.

### Enable the required extensions

Find the `extension_dir` line and point it at the PHP `ext` folder. The default
`"ext"` is correct when `php.ini` sits next to `php.exe`:

```ini
extension_dir = "ext"
```

Then make sure these lines are present and are **not** commented out (no `;` at
the start):

```ini
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=sqlite3
extension=zip
```

Why each one:

- `curl` and `openssl` — HTTPS and Composer downloads.
- `fileinfo` — detects the real type of an uploaded file.
- `gd` — image handling (institution logo).
- `intl` — date, number, and locale formatting.
- `mbstring` — text handling for names and document titles.
- `pdo_mysql` — the approved production database (D-006). Local setup uses SQLite.
- `pdo_sqlite` and `sqlite3` — the local database.
- `zip` — reads DOCX and XLSX uploads.

### Set the time zone

Add this line:

```ini
date.timezone = Asia/Manila
```

This makes displayed dates and audit timestamps match Philippine time. The PHP 8.5
install on this machine currently reports `date.timezone = UTC`, so this line is
needed.

### Set the upload limits

Add or change these lines:

```ini
upload_max_filesize = 50M
post_max_size = 55M
max_execution_time = 300
```

Why: the app accepts PDF, DOCX, XLSX, JPEG, and PNG files up to **50 MiB each**
(`backend/config/app.php`, key `upload_max_kb`). `post_max_size` must be larger
than one file so the multipart form overhead fits. On this machine the two size
values already read `50M` and `55M`; `max_execution_time` is `0` (no limit).

### Verify

```bash
php -m | grep -E '^(curl|fileinfo|gd|intl|mbstring|openssl|pdo_mysql|pdo_sqlite|sqlite3|zip)$'
php -r "echo ini_get('date.timezone'), PHP_EOL;"
php -r "echo ini_get('upload_max_filesize'), ' / ', ini_get('post_max_size'), PHP_EOL;"
```

You should see all ten extension names, `Asia/Manila`, and `50M / 55M`.

Restart any open terminal after editing `php.ini`. A running `php artisan serve`
does not pick up the change until it is restarted.

## A3. Use the right PHP when XAMPP is also installed

This machine has two PHP installations. In a normal Git Bash window, `php` points
to XAMPP 8.2, which is too old:

```
$ php -v
PHP 8.2.12 (cli) ... ZTS Visual C++ 2019 x64
```

Check which one you get:

```bash
where.exe php
```

The first line is the one that runs. Windows uses the first match in `PATH`.

### For one terminal only

Put the PHP 8.5 folder first for this window:

```bash
export PATH="/c/Users/Admin/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe:$PATH"
php -v
```

Now `php -v` must report `PHP 8.5.12`. Replace `Admin` with your Windows user name.
To find the folder:

```bash
ls /c/Users/*/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe/php.exe
```

### Permanently

1. Press Start, type **environment variables**, and open **Edit the system
   environment variables**.
2. Click **Environment Variables…**.
3. Under **User variables**, select **Path**, then **Edit…**.
4. Click **New** and paste the PHP 8.5 folder:
   `C:\Users\<you>\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe`
5. Click **Move Up** until it is above `C:\xampp\php`.
6. Click **OK** three times. Close and reopen every terminal.
7. Run `php -v` and `php --ini` again. Both must show the 8.5 install.

> Do **not** use `setx PATH ...` for this. It can truncate a long `PATH` and break
> other tools. Use the dialog.

If you prefer to avoid changing `PATH`, the repository's script accepts a fixed
path:

```bash
PHP_BIN="/c/Users/Admin/AppData/Local/Microsoft/WinGet/Packages/PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe/php.exe" \
  bash backend/scripts/dev-local.sh --prepare-only
```

That script is an alternative to A4. It uses a **different** database file,
`backend/database/local-dev.sqlite`, and creates its own account. Do not mix it
with the `.env` setup below unless you intend to have two demo databases.

## A4. Set up the backend

Open a terminal where `php -v` shows 8.5.

### Install the PHP packages

```bash
cd backend
composer install
```

This reads `backend/composer.lock` and fills `backend/vendor/`. `vendor/` is
gitignored.

If Composer is not on `PATH`, install it from <https://getcomposer.org/download/>
(the Windows installer), then reopen the terminal.

### Create the environment file

The repository has one template, `backend/.env.example`. It contains **one
switchable `.env`** with five labeled blocks:

| Block | State on a new checkout | What it does |
|---|---|---|
| `COMMON` | Active | App name, key, locale, cache, mail, logging |
| `DATABASE A - SQLite` | **Active** | `DB_CONNECTION=sqlite` |
| `DATABASE B - MySQL` | All lines commented | The approved production engine, off locally |
| `NGROK / public demo` | All lines commented | Public demo settings, off |
| `LOCAL URLS` | **Active** | `APP_URL=http://127.0.0.1:8000` and session settings |

A line is active only when it has no leading `#`. Each block's header says which
block it conflicts with. Only one of `DATABASE A` or `DATABASE B` may be active.
Only one of `LOCAL URLS` or `NGROK` may be active.

Create your file:

```bash
cp .env.example .env
```

Leave SQLite active. Leave MySQL and ngrok commented out. Do not paste secrets
into chat, email, or screenshots.

### Create the SQLite database file

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

The file is gitignored. `DB_DATABASE` is not set in the SQLite block, so Laravel
uses this default file.

### Generate the application key and apply the schema

```bash
php artisan key:generate
php artisan config:clear
php artisan migrate --seed
```

`key:generate` writes a private `APP_KEY` into `.env`. Keep it out of Git.

`migrate --seed` creates the tables and runs `DatabaseSeeder`. In a local
environment that seeder creates one throwaway account, `test@example.com`.

### Load roles and permissions

```bash
php artisan db:seed --class=OnpRolePermissionSeeder
```

This creates the 13 ONP roles and their source-defined permissions. It does **not**
run automatically with `migrate --seed`.

### Load the official code lists

```bash
php artisan db:seed --class=OnpCodeListSeeder
```

This reads `DCMS_AI_Development_Pack/reference/ONP_CODE_LISTS.md` and preserves
every source row, including flagged duplicates. You need it to test official code
assignment and code checks. It is not required just to sign in.

### Create your administrator account

Choose your own strong password (12 characters or more). Do not reuse a password
from `USER.md`.

Git Bash:

```bash
DCMS_DEV_PASSWORD='choose-a-strong-password' \
  php artisan dcms:dev-account --email=admin@dcms.local --name="DCMS Administrator" --no-interaction
```

PowerShell:

```powershell
$env:DCMS_DEV_PASSWORD='choose-a-strong-password'
php artisan dcms:dev-account --email=admin@dcms.local --name="DCMS Administrator" --no-interaction
```

Notes:

- `dcms:dev-account` refuses to run in production and refuses any database that is
  not SQLite.
- It **always** sets `is_system_admin = 1` on the account it creates or refreshes.
- If you omit `DCMS_DEV_PASSWORD`, it asks for the password twice without showing it.
- The password is stored as a hash in the database, never in `.env`.

### Create the fictional sample documents

```bash
php artisan dcms:dev-sample-documents
```

This creates four fictional documents and the demo accounts listed in `USER.md`
section 2:

| Document | Code | Status |
|---|---|---|
| Sample — Awaiting official code | Awaiting code | `pending_code` |
| Sample — Draft procedure | `DEMO-TRN-OPS-PROC-001` | `draft` |
| Sample — Returned procedure | `DEMO-TRN-OPS-PROC-002` | `returned_for_revision` |
| Sample — Released procedure | `DEMO-TRN-OPS-PROC-003` | `released` |

> This command also renames the institution profile to **Sample Training Facility**
> (`DEMO`). That is intentional demo data. Reset it in **Institution setup** if you
> want the ONP name.

Both `dcms:dev-account` and `dcms:dev-sample-documents` refuse to run in production
and refuse MySQL.

Run PHPUnit with the repository-root PHP and `php-test.ini` (from `backend/`: `PHPRC="../.local-tools/php-8.5.12/php-test.ini" ../.local-tools/php-8.5.12/php.exe artisan test`); the `backend/.local-tools` copy has no `fileinfo` configuration.

## A5. Set up the frontend

Open a second terminal. Node and npm are enough here; PHP is not used.

```bash
cd frontend
npm install
```

`npm install` fills `frontend/node_modules/`, which is gitignored. The start
command is `npm run dev`; use it in A6 so you do not start Vite twice.

Vite reads `frontend/vite.config.ts`. It forwards every `/api` request to
`http://127.0.0.1:8000`. That is how the browser reaches Laravel without a second
host name or a CORS exception. Do not change this unless you also change the API
port.

The client has no runtime internet dependency. Fonts are self-hosted. Do not add a
CDN link.

## A6. Run it

Keep **two** terminals open.

Terminal 1 — API:

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Success looks like:

```
INFO  Server running on [http://127.0.0.1:8000].
```

Terminal 2 — client:

```bash
cd frontend
npm run dev -- --host 127.0.0.1 --port 5173
```

Success looks like a Vite banner with:

```
Local:   http://127.0.0.1:5173/
```

Open `http://localhost:5173` in a browser. You should see the DCMS sign-in card
with **Email**, **Password**, a **Show** button, and a **Sign in** button.

### Check that each port has exactly one server

```bash
netstat -ano | grep -E ':(8000|5173).*LISTENING'
```

Expected: one line for `127.0.0.1:8000` and one line for `127.0.0.1:5173`.

If there are two lines for one port, stop the stale one. Take the PID from the
last column and run:

```bash
taskkill //PID <pid> //F
```

Why this matters: a stale API server on port 8000 can answer with a **different
database**, so a correct password is rejected. See A9.

Quick health checks:

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/api/health
curl -s -H "Accept: application/json" -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/api/auth/user
```

The first prints `200`. The second prints `401`, which is correct when you are not
signed in.

## A7. Sign in

1. Open `http://localhost:5173`.
2. Use an account from `USER.md`. That file lists the role names and emails, and
   the passwords. It is gitignored because it contains passwords.
3. Press **Sign in**.

There are three groups of accounts in `USER.md`:

| Group | Emails | Created by |
|---|---|---|
| One account per ONP role (13) | `mcc@role.test`, `qmr@role.test`, `kmt@role.test`, `process.owner@role.test`, `division.head@role.test`, `department.head@role.test`, `service.chief@role.test`, `quality.management.committee@role.test`, `management.committee@role.test`, `forms.committee@role.test`, `rmic@role.test`, `authorized.person@role.test`, `supervisor.unit.section.head@role.test` | Created by hand on the original machine (commands in `USER.md` section 4) |
| Sample-document demo accounts (8) | `process.owner@example.test`, `kmt@example.test`, `kmt.release@example.test`, `division.head@example.test`, `mcc@example.test`, `rmic@example.test`, `system.admin@example.test`, `staff.recipient@example.test` | `php artisan dcms:dev-sample-documents` |
| Administrator | `admin@dcms.local` | `php artisan dcms:dev-account`, with the password you chose |

> **After a fresh setup, only the demo accounts and your `admin@dcms.local` exist.**
> The 13 `@role.test` accounts are not created by the setup commands. If you reset
> the database, their old passwords in `USER.md` no longer apply. To recreate them,
> run `dcms:dev-account --role=<CODE> --email=<address>` once per role with a
> password you choose, then follow the `is_system_admin` reset command in `USER.md`
> section 4.

### First-time institution setup

Sign in as `admin@dcms.local` (or `system.admin@example.test`). The Overview page
shows a **Set up ONP** card with three steps and a `0 / 3` label:

1. **Configure Ospital ng Palawan** — institution profile and organizational units.
2. **Set up roles and access** — user accounts and role assignments.
3. **Set up document types and categories** — type labels and categories. The approval chain itself is fixed and has no configuration screen.

The left sidebar also shows an **INSTITUTION** block with the name and the words
**Setup required**. Both the **Setup required** badge and the **0 / 3** figure are
fixed text in the current interface; they do not change after setup. Keep your own
note of which of the three steps are done.

In **Institution setup**:

- Fill in **Institution name**, **Short name**, **Facility type**, **Timezone**
  (for example `Asia/Manila`), **Contact details**, and **Institution status**.
- Optionally upload a **Logo** (PNG, JPG, or WebP, up to 2 MB).
- Press **Save institution**.
- Add units under **Add organizational unit**. Choose a parent and a unit type.
- Units appear under **Organizational structure**; use **Edit** to rename or
  deactivate one.

Then open **Users & access** to create individual accounts, and **Document types &
categories** to add the document types and categories your unit will use.

## A8. Optional: ngrok for demos

> Do this only for a demo with fictional documents. Never expose real hospital
> documents through a public tunnel.

Requirements:

- The API and client already run locally (A6).
- An ngrok account and the ngrok agent installed.
- A Vite host allowance for the tunnel host name. `frontend/vite.config.ts` does
  **not** contain `allowedHosts` today, so you must add it.

Steps:

1. Pick the tunnel host name ngrok gives you, for example
   `YOUR-SUBDOMAIN.ngrok-free.app`.
2. Switch `backend/.env` to the ngrok block. Comment out the whole `LOCAL URLS`
   block, comment `DB_CONNECTION` in `DATABASE A`, comment the `COMMON` lines named
   in the block header (`APP_ENV`, `APP_DEBUG`, `LOG_*`, `CACHE_STORE`,
   `QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `MAIL_MAILER`), then uncomment the whole
   `NGROK` block. Set `APP_URL` and `APP_ALLOWED_HOST_PATTERN` to the assigned
   host. The block header lists the exact lines.
3. Prepare the isolated demo database. The ngrok block uses
   `backend/local-demo/ngrok/database.sqlite`, **not** your normal
   `backend/database/database.sqlite`:

   ```bash
   cd backend
   mkdir -p local-demo/ngrok
   php -r "file_exists('local-demo/ngrok/database.sqlite') || touch('local-demo/ngrok/database.sqlite');"
   php artisan config:clear
   php artisan migrate --force
   php artisan dcms:dev-sample-documents
   ```

   `dcms:dev-sample-documents` runs `LocalPhase8DemoSeeder` first, so it creates
   the seven fictional demo accounts, the sample units, and the four sample documents.
   Approval uses the fixed five-step chain; no workflow template is seeded.
4. Run the password rotation **before** starting the tunnel:

   ```bash
   php artisan demo:change-ngrok-passwords
   ```

   This command refuses unless `APP_ENV=ngrok` and the isolated SQLite file is
   active. It changes all seven demo passwords and writes them to the gitignored
   file `.local-private/dcms-demo-logins.txt`. The passwords in `USER.md` must not
   be used for a public demo.
5. Restart the API so it picks up the new environment:

   ```bash
   php artisan config:clear
   ```

   Then stop and restart `php artisan serve`.
6. Add the tunnel host to Vite. In `frontend/vite.config.ts`, inside `server`,
   add:

   ```ts
   allowedHosts: ['YOUR-SUBDOMAIN.ngrok-free.app'],
   ```

   Restart `npm run dev`.
7. Start the tunnel against **port 5173 only**. Vite proxies `/api` to 8000:

   ```bash
   ngrok http 5173
   ```

   Do not tunnel port 8000. The browser must stay on one origin so the session
   cookie works.
8. When the demo is over, stop the tunnel and reverse steps 2 and 6. Run
   `php artisan config:clear` and restart both servers.

The repository also has PowerShell helpers in `backend/scripts/`
(`Set-NgrokDomain.ps1`, `Prepare-NgrokDemo.ps1`, `Start-NgrokApp.ps1`) that drive a
separate `backend/.env.ngrok` file. They expect the ignored `.local-tools/php-8.5.12`
runtime and a pre-share backup file, so they have not been verified on a fresh
machine. The manual `.env` switch above is the portable path.

## A9. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| **502** on `/api/auth/user`, or "Could not reach the DCMS sign-in service" on the page | The Laravel API is not running on port 8000 | Start `php artisan serve --host=127.0.0.1 --port=8000` in `backend/`. Check port 8000 with the netstat command in A6. |
| Composer says `laravel/framework requires php (^8.3)` and stops | `php` is the XAMPP 8.2 build | Run `where.exe php`. Put the 8.5 folder first (A3). Then `composer install` again. |
| **Route [login] not defined** | A request without `Accept: application/json` was treated as a browser page request, and Laravel tried to redirect to a login route that this API-only app does not define | Add the header: `curl -H "Accept: application/json" ...`. In the browser this does not happen; the client always sends JSON. |
| **419** on sign-in | The CSRF cookie was not fetched first, or the token was not echoed back | Fetch `GET /api/auth/csrf-cookie` first, then send the URL-decoded `XSRF-TOKEN` cookie as the `X-XSRF-TOKEN` header. In the browser, reload the page and sign in again. |
| **Table users already exists** during `php artisan migrate` | The app is still pointed at MySQL, or at a SQLite file that already has the schema | Run `php artisan config:clear`, then check `.env`: `DB_CONNECTION=sqlite` must be the only active connection line. Never run `migrate:fresh` against MySQL. |
| **Two servers on port 8000**, and a correct password is rejected | A stale `php artisan serve` is serving another database | Find the PID with netstat, then `taskkill //PID <pid> //F`. Start one server only. |
| **PHP extension not loading** (warning such as `Unable to load dynamic library`) | Wrong `extension_dir`, a missing DLL, or a duplicated `extension=` line | Run `php --ini` and open the listed file. Set `extension_dir` to the full path of PHP's `ext` folder. Run `php -m` and fix the first warning. Restart the terminal. |
| **Upload fails over 2 MB** | Two different limits can cause this: the ngrok demo build labels files as **2 MiB**, and PHP's own limits apply to every upload | Locally, the app accepts 50 MiB, so raise `upload_max_filesize` and `post_max_size` in `php.ini` (A2) and restart the API. In an ngrok demo, 2 MiB is intentional; use a smaller file. |
| **10/10 Host install fails: Apache starts but health probe returns 500** | The mod_fcgid PHP-FCGI process crashes or terminates before responding; the installer loop times out after ~78 s and reports "DCMS health endpoint did not answer after starting Apache" without showing the real error | Check `C:\DCMS-Data\logs\apache-error.log` for `(OS 109)The pipe has been ended` and `End of script output before headers: index.php`. Re-run the Host installer (administrator PowerShell) which now prints the last 20 lines of the Apache error log and the HTTP status into `setup-host.log` so the user sees the real reason. **Do not lengthen the timeout to hide the problem.** |
| **database is locked** on SQLite | Two writers at once: a second `artisan` command, a stale server, or a database file on a network drive | Close other terminal jobs. Keep the database on the local disk. Retry. Do not switch to MySQL just to hide the error. |

## A10. Reset the demo data

> **Warning.** This deletes **all** local accounts, documents, versions, workflow
> decisions, distributions, notifications, and audit events. It cannot be undone.
> Use it only on a local demo database. Never run it against MySQL.

```bash
cd backend
php artisan migrate:fresh --force
php artisan db:seed --class=OnpRolePermissionSeeder
php artisan db:seed --class=OnpCodeListSeeder
DCMS_DEV_PASSWORD='choose-a-strong-password' \
  php artisan dcms:dev-account --email=admin@dcms.local --name="DCMS Administrator" --no-interaction
php artisan dcms:dev-sample-documents
```

`migrate:fresh` drops every table. The commands after it rebuild the same starting
point as A4.

Uploaded files are **not** in the database. They live under
`backend/storage/app/private/documents/`. To remove them too, on a local demo
machine only:

```bash
rm -rf storage/app/private/documents/*
```

If you only want fresh sample documents, keep the accounts:

```bash
php artisan dcms:dev-sample-documents
```

That command deletes its own previous samples and rebuilds them. It also resets the
institution name to **Sample Training Facility**.

## A11. Hand over to the testers

When the system is running and you have created the accounts, give the testers
three things and nothing more:

1. **A printed account list.** One line per tester: role, email, password. Do not
   send the list in a chat message or leave it on screen. The tester guide never
   prints passwords; it says "use the account list the installer gave you".
2. **`USER_TEST_GUIDE.md`.** The hospital-user test guide. It is written for
   non-technical staff.
3. **The `test-files/` folder.** Six fictional files and a `README.txt` that says
   which file belongs to which scenario. Copy the folder to the tester's desktop
   or share it on the LAN; do not rename the files.

Tell the testers the web address, for example `http://localhost:5173`. If they
test from another computer on the LAN, see the note below.

> **Testing from another computer.** Vite and the API both bind to `127.0.0.1` in
> A6, so another computer cannot reach them. For LAN testing, start the API with
> `--host=0.0.0.0` and Vite with `--host 0.0.0.0`, then open
> `http://<installer-PC-address>:5173`. This changes only the start commands, not
> the files.

## A12. Installer payload build and recovery
The installer asks for a database/data folder in **Host** mode only (default
`C:\DCMS-Data`). Browse to a folder on a fixed local drive on the Host PC.
Client installs skip this page. Institution setup displays the selected Host
folder. Setup preserves an existing database location on repair/update; it
does not move a live MySQL data directory.

The installer build now requires a complete offline source tree before it changes `installer/staging`:

```text
C:\dcms-poc\apache\bin\httpd.exe
C:\dcms-poc\apache\bin\libhttpd.dll
C:\dcms-poc\apache\modules\mod_fcgid.so
C:\dcms-poc\php\php.exe
C:\dcms-poc\php\php-cgi.exe
C:\dcms-poc\php\ext\php_pdo_mysql.dll
C:\dcms-poc\php\ext\php_mbstring.dll
C:\dcms-poc\php\ext\php_openssl.dll
C:\dcms-poc\mysql\bin\mysqld.exe
C:\dcms-poc\mysql\bin\mysql.exe
C:\dcms-poc\mysql\bin\mysqladmin.exe
C:\dcms-poc\mysql\share\english\errmsg.sys
```

Download these approved Windows x64 archives from their vendor download pages:

- Apache Lounge: `httpd-2.4.72-261209-Win64-VS18.zip` and `mod_fcgid-2.3.10-win64-VS18.zip` ([Apache Lounge downloads](https://www.apachelounge.com/download/)). Extract Apache under `C:\dcms-poc\apache`; copy `mod_fcgid.so` from the module archive into `C:\dcms-poc\apache\modules\`.
- PHP for Windows: `php-8.5.13-nts-Win32-vs17-x64.zip` ([PHP Windows releases](https://www.php.net/~windows/releases/)). Extract under `C:\dcms-poc\php`.
- MySQL Community Server: `mysql-8.4.13.1-winx64.zip` ([MySQL 8.4 downloads](https://dev.mysql.com/downloads/mysql/8.4.html?os=3)). Extract under `C:\dcms-poc\mysql`.

Extract each package into the exact folder shown; do not copy from `C:\DCMS`, `C:\DCMS-Test-App`, or an IT backup. Apache must contain at least 150 files and MySQL at least 200. Put the matching `LibreOffice_*.msi` in `installer\`, then build the client assets with `cd frontend; npm run build`.

Run `powershell -NoProfile -ExecutionPolicy Bypass -File installer\build-payload.ps1`. A missing or incomplete source stops with a file list and leaves the existing staging and output untouched. A successful stage is audited for secrets, SQLite/log/database folders, institution-specific text, unresolved Apache tokens, and PowerShell parse errors. Host and Client manifests record relative paths, sizes, and SHA-256 hashes. Inno Setup 7 compilation uses:

```powershell
& "C:\Program Files\Inno Setup 7\ISCC.exe" installer\dcms.iss
```

Do not distribute an installer smaller than 500 MB; the existing 426,064,290-byte output is below that threshold and is not approved for installation.

### Host setup errors

The Host setup log is `{app}\logs\setup-host.log`; if that location is not writable, use `%ProgramData%\DCMS\logs\setup-host.log`. The script reports the last failing step, reason, and log path. Step 0 verifies the installed Host manifest; a mismatch means the package is incomplete or damaged, so download a fresh installer. Step 0b checks `php-cgi.exe -v/-m`, `mysqld.exe --version`, and `httpd.exe -t` using the service environment before service registration. If Apache health fails, inspect `C:\DCMS-Data\logs\apache-error.log` and the reported HTTP status.

After a partial Host setup, rerun `install-host.ps1` as Administrator after correcting the reported cause. The setup reuses the database, credentials and secrets.

### Client setup errors

Client mode installs only `client\dcms-client.ps1` and its manifest; it does not bundle Apache, PHP, MySQL, LibreOffice, or the backend. The wizard reports whether the Host is unreachable/firewall-blocked, the port is refusing connections, or the responding server is not DCMS. The installer saves a Host address only after a successful health check or explicit confirmation to continue while unreachable. Client logs are `{app}\logs\setup-client.log` or `%ProgramData%\DCMS\logs\setup-client.log`.

### Uninstall data prompt

Uninstall removes DCMS services, firewall rules, scheduled tasks, program files and Client configuration after validating every path under the corresponding DCMS root. It asks whether to delete database/data; the default is No. Even when Yes is selected, directories named `backups` and their contents are preserved. Dry-run scripts under `installer\tests` validate Host payload, Client config persistence and the backup-safe cleanup plan without starting Windows services.

**Verification status:** the temporary-folder Host/Client and cleanup dry runs passed. Inno Setup 7 compiled `installer\dcms.iss` successfully; `installer\Output\dcms-setup-v1.exe` is 586,796,119 bytes and the only `.exe` in `Output`. Host/Client installation, the Host data folder picker, uninstall and live service checks remain UNVERIFIED. After installing, run `installer\tests\verify-installer.ps1` as Administrator; it writes `C:\dcms-verify.txt`.
