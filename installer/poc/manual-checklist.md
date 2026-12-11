# Stage-1 Host runtime proof-of-concept — owner's manual checklist

Host PC (this one) runs Apache on 8800 and MySQL on 3307. The client is the built
`frontend/dist` served by Apache. Nothing is installed system-wide yet, so this
checklist assumes the console scripts (`start-console.ps1`) or the elevated
service registration (`install-services.ps1`) has been run.

## 1. From the second test desktop

1. Find the Host's LAN address on the Host: `ipconfig` → the IPv4 address of the
   wired connection (for example `192.168.1.20`).
2. On the second desktop, open a browser and go to `http://<host-ip>:8800`.
3. Confirm the DCMS sign-in screen appears and shows no certificate or "site not
   reachable" warning.
4. Sign in as `admin` with the temporary password printed by
   `php artisan migrate --seed` (or rotated with `php artisan dcms:reset-admin-password`).
5. Confirm the forced password change appears, set a new password, and complete
   the First-time institution setup screen.
6. Open Document registry, add a register entry, and confirm it appears in the
   register.
7. Sign out and sign back in with the new password.

Expected: one address, one port, no extra software on the second desktop.

## 2. Reboot the Host

1. Reboot the Host PC and **do not sign in to Windows**.
2. Wait about two minutes, then from the second desktop reload
   `http://<host-ip>:8800` and sign in.
3. Confirm both services are running on the Host (elevated PowerShell):
   `Get-Service DCMSMySQL, DCMSApache`.

Expected: the login screen and sign-in work with nobody logged in to Windows.
If either service is stopped, check `C:\dcms-poc\logs\` first.

## 3. Stop a service and confirm restart-on-failure

1. In an elevated PowerShell on the Host, stop Apache:
   `Stop-Service DCMSApache -Force` (or `Stop-Service DCMSMySQL -Force`).
2. Wait 30–60 seconds.
3. `Get-Service DCMSApache` should show **Running** again (SCM restart actions:
   5 s, 10 s, 30 s).
4. From the second desktop reload `http://<host-ip>:8800` and confirm it responds.
5. If the service stays stopped, capture the event: `Get-EventLog -LogName System
   -Source 'Service Control Manager' -Newest 20`.

Note: Windows only applies restart-on-failure for an unexpected service exit, not
for a deliberate `Stop-Service` that exits cleanly. If the deliberate stop stays
stopped, that is expected; force an unexpected exit instead, for example
`Stop-Process -Name httpd -Force` while the service is running, and confirm the
service comes back.

## 4. Things to report back

- The exact URL that worked from the second desktop.
- Whether the browser warned about the site or the certificate.
- Whether sign-in, the forced password change, and the institution setup completed.
- Whether both services returned after the reboot without a Windows sign-in.
- Whether the stopped/crashed service restarted, and the approximate delay.
- Anything that looked different from the current single-PC development setup.
