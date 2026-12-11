# DCMS installer (Phase 8.9)

All-in-one Windows installer built with Inno Setup (D-040 item 1). One
setup file asks **Host or Client** first (8.9.1); the role is fixed at
install and changing it means rerunning setup.

## Build

```powershell
# 1. Build the frontend (installer bundles frontend/dist)
cd frontend; npm run build; cd ..
# 2. Stage payloads (backend, runtimes from C:\dcms-poc, client)
powershell -File installer\build-payload.ps1
# 3. Compile
& "$env:LOCALAPPDATA\..\Temp\opencode\tools\InnoSetup6\ISCC.exe" installer\dcms.iss
# (or wherever Inno Setup 6 is installed)
```

Output: `installer/Output/dcms-setup.exe` (plus `staging/` build output).

## Layout after a Host install

| Path | Contents |
|---|---|
| `{app}` (default `C:\DCMS`, chosen without spaces — see dcms.iss) | `backend`, `www` (built client + loader), `php`, `apache`, `mysql`, `host` (install scripts + templates), `installer\poc\host-network.ps1` (runtime helper for the in-app network step) |
| `C:\DCMS-Data` | `conf` (generated httpd/php/my.ini, app key, DB password), `logs`, `tmp`, `database` (MySQL data), `documents`, `backups` |

The data-location *chooser* (8.9.3: browse/internal-drive checks) is not
built yet; the skeleton defaults to `C:\DCMS-Data`. Program/data separation
and "update/uninstall never deletes data" already hold.

## Host install steps (install-host.ps1)

Config generation from the POC templates with per-path tokens, MySQL
initialization when missing, `DCMSMySQL`/`DCMSApache` services (auto-start,
restart-on-failure), private-profile firewall rule for the chosen port
(default 8800), silent LibreOffice install when missing (skipped if
`soffice.exe` already exists; path written to the preview config),
migrations + reference seed on first install only (secrets and the seeded
marker are preserved on update), services started, `/api/health` probed.
Sign in as `admin` with initial password `1234` and change it immediately
(D-078); institution setup (including the network choice step) happens
inside DCMS afterwards.

## Client install

Installs only the launcher in `{app}\client`: first run asks for the Host
address/port, remembers them in `host-config.json`, and opens DCMS in the
browser. The full Client connect screen/window app is 8.9.5 (not built).

## Not yet built (remaining 8.9 items)

Host Setup Config screens beyond the in-app network step (8.9.2 GUI shell —
D-077 still open; POC logic proven in `poc/host-network.ps1`), data-location
chooser (8.9.3), remaining setup steps/sleep/self-test wiring (8.9.4),
Client window app (8.9.5), Host Admin Settings (8.9.6), MySQL GPL texts +
legal review (8.9.8), real-PC verification (8.9.9), composer PHP constraint
fix (8.9.10). LibreOffice bundling (8.9.7) is wired in this skeleton: the
MSI in this folder is embedded and installed silently, skipped when present.
