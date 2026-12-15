# DCMS installer (Phase 8.9)

All-in-one Windows installer built with Inno Setup (D-040 item 1). One
setup file asks **Host or Client** first (8.9.1); the role is fixed at
install and changing it means rerunning setup.

## Build

```powershell
# 1. Build the frontend (installer bundles frontend/dist)
cd frontend; npm run build; cd ..
# 2. Stage payloads and compile (guarded; requires runtimes from C:\dcms-poc)
powershell -NoProfile -ExecutionPolicy Bypass -File installer\build-payload.ps1
```

Output: `installer/Output/dcms-setup-v1.exe` (plus `staging/` build output).
`installer/Output` must contain only that file; older builds are not shipped.

## Diagnostics

Setup always keeps an Inno Setup log (`%TEMP%\Setup Log *.txt`, `SetupLogging=yes`).
The setup scripts add timestamped step logs:

| File | Contents |
|---|---|
| `{app}\logs\setup-host.log` | Every Host step, the failing step and reason, the rerun command |
| `{app}\logs\setup-client.log` | Client address test/save and launch failures |
| `C:\DCMS-Data\logs\install-host.log` | Full Host console transcript, including native tool output |
| `C:\DCMS-Data\logs\mysql-error.log`, `apache-error.log` | Server errors |

Host setup is idempotent. The supported recovery path is to fix the reported
cause and run the printed command again as Administrator; data, secrets and the
database are reused, services are recreated, and roles/permissions plus the
default administrator are seeded only when they are missing.

## Layout after a Host install

| Path | Contents |
|---|---|
| `{app}` (default `C:\DCMS`, chosen without spaces — see dcms.iss) | `backend`, `www` (built client + loader), `php`, `apache`, `mysql`, `host` (install scripts + templates), `installer\poc\host-network.ps1` (runtime helper for the in-app network step) |
| Host-selected data folder (default `C:\DCMS-Data`) | `conf` (generated httpd/php/my.ini, app key, DB password), `logs`, `tmp`, `database` (MySQL data), `documents`, `backups` |

The Host installer provides a folder browse page for the database and mutable
data. It accepts a folder on a fixed local drive, keeps the program and data
folders separate, and remembers the selected path for repair runs and
uninstall. Client installs skip this page. Institution setup displays the
selected Host data folder. Changing a folder on an existing installation is
blocked because setup does not move a live MySQL database.

## Host install steps (install-host.ps1)

Config generation from the POC templates with per-path tokens, MySQL
initialization when missing, `DCMSMySQL`/`DCMSApache` services (auto-start,
restart-on-failure), private-profile firewall rule for the chosen port
(default 8800), silent LibreOffice install when missing (detected in both
Program Files trees and from the uninstall registry), migrations + reference
seed, services started, `/api/health` probed, then a read-only final
verification of both services, both ports (matched by service process ID) and
the web server.

The reference seed runs on a first install. On a rerun the `.seeded` marker is
reused, but the seed runs again if the roles table or the default administrator
is missing. An existing default administrator is never changed. Sign in as
`admin` with initial password `1234` and change it immediately (D-078);
institution setup (including the network choice step) happens inside DCMS
afterwards.

`install-host.ps1 -VerifyOnly` checks an installed Host without changing
anything and does not require elevation.

## Client install

Installs only the launcher in `{app}\client`. Setup asks for the Host address
and port, tests `GET /api/health`, and refuses to finish with an unreachable
Host unless the person installing confirms the warning. The address is saved
for all accounts in `C:\ProgramData\DCMS\host-config.json`; the launcher
re-tests it and asks before opening an unreachable Host. The Client installs
no Apache, PHP, MySQL, database, or institution data. The full Client connect
window app is 8.9.5 (not built).

## Not yet built (remaining 8.9 items)

Host Setup Config screens beyond the in-app network step (8.9.2 GUI shell —
D-077 still open; POC logic proven in `poc/host-network.ps1`), data-location
chooser (8.9.3), remaining setup steps/sleep/self-test wiring (8.9.4),
Client window app (8.9.5), Host Admin Settings (8.9.6), MySQL GPL texts +
legal review (8.9.8), real-PC verification (8.9.9), composer PHP constraint
fix (8.9.10). LibreOffice bundling (8.9.7) is wired in this skeleton: the
MSI in this folder is embedded and installed silently, skipped when present.

## Guarded build and current status

`build-payload.ps1 -PocRoot C:\dcms-poc` now checks source contents before deleting or replacing `staging`. Required archives and folder placement are listed in the repository `SETUP.md`. It also requires `backend\vendor\autoload.php`, `frontend\dist\index.html`, and `installer\LibreOffice_*.msi`. The script reports file counts and MB, rejects forbidden staging files and institution-specific text, parses source and staged PowerShell scripts, checks rendered Apache placeholders, and generates Host/Client payload manifests with relative paths, sizes and SHA-256. When the source gate passes, it invokes Inno Setup 7 automatically and rejects an output below 500 MB.

The Client manifest covers only the Client launcher. The Client installer entries are guarded by `Check: IsClient`; Apache, PHP, MySQL, backend and LibreOffice remain `Check: IsHost`.

Host setup creates its log before configuration and uses `%ProgramData%\DCMS\logs\setup-host.log` if `{app}\logs` cannot be written. It verifies the installed Host manifest before service setup, then checks php-cgi, mysqld and Apache under the service environment. Client setup verifies its separate manifest and reads back the saved `host-config.json`. Health failures include the last Apache error-log lines and HTTP status.

Uninstall runs the Host-only `uninstall-dcms.ps1` installed at the app root; it does not extract a temporary file during uninstall. It removes DCMS Host/Test services, DCMS firewall rules and scheduled tasks, stops only processes whose executable path is inside `{app}`, removes installed program directories and ProgramData configuration, and offers data deletion with default No. All deletion targets are root-checked; a directory named `backups` is excluded at every depth.

Temporary-folder checks (no Windows services):

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File installer\tests\dry-run-host.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File installer\tests\dry-run-client.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File installer\tests\test-cleanup-paths.ps1
```

The elevated post-install self-test is `installer\tests\verify-installer.ps1`; it writes `C:\dcms-verify.txt`.

**Current build succeeded and opened successfully:** Inno Setup 7 compiled the installer after moving the Host data page behind the install-folder page and removing the startup-time uninstaller icon constant. The working `Output\dcms-setup-v1.exe` is 586,796,140 bytes (about 559.6 MiB), dated 2026-12-15 9:19:48 AM. Earlier recovery builds may also be present in `Output`.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File installer\build-payload.ps1 -PocRoot C:\dcms-poc
```

**UNVERIFIED:** installing Host/Client on Windows and exercising the Host-only data folder picker or uninstall. No installer was run or elevated.
