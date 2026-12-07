# DCMS Network and Install Setup (LOCKED)

Status: locked by the project owner on 2026-11-26.
Scope: how DCMS is installed, how a Host and Clients connect on the institution's network, and where data is stored.
Instruction to the agent: treat everything below as decided. Do not change it without the owner's approval. Items under "Left for later" are intentionally out of scope for now. Record these as decisions in the decision register (assign the next free D-numbers) and add the work to PLAN.md.

---

## 1. Context

- The institution has **one existing network** for everyone. DCMS joins it as is. No VLANs or department networks need to be handled.
- Another system already runs on the same network. DCMS must work side by side with it on the same client PCs.
- DCMS may be installed on an **ordinary PC**, not a real server.
- IT installs DCMS. The PC's own network connection (Ethernet or Wi-Fi) is never changed by DCMS.

## 2. Installer

1. The installer asks: **"What do you want to install: Host or Client?"**
2. **Host** installs the server components (DCMS app, database, web server, all bundled) and the DCMS window app. It runs as a Windows service.
3. **Client** installs only the DCMS window app. No database, no server parts.
4. The role is fixed by what was installed. Changing a PC's role means running the installer again.
5. The Host installer **bundles PHP, MySQL and the web server**. IT installs one file and nothing else.
6. The installer asks nothing about the database location. That is done in the Host Setup Config.
7. Program files and data are separate. Updating or uninstalling the program never deletes the data folder.

## 3. Host Setup Config (runs after a Host install)

1. **Network**
   - Show this PC's own network connections (Ethernet or Wi-Fi), each with type, IP address and status.
   - The person picks one, or types the fixed private IP that IT reserved.
   - Check that the address belongs to this PC; refuse if it does not.
   - Warn if the connection is Wi-Fi (recommend Ethernet) or if the IP is dynamic (recommend a fixed or reserved IP).
   - This only decides which address DCMS listens on. It never changes the PC's network settings.
2. **Port**
   - Default **8800**, editable (IT may change it).
   - Check whether the port is already in use; if so, refuse it and suggest the next free one.
3. **Database location**
   - A **Browse** button with a folder picker that can create a new folder.
   - Check enough free space and write access.
   - Accept only internal local drives. Block network drives and removable/USB drives for the live database and explain why.
   - Warn if the system drive is chosen while another internal drive exists.
   - DCMS creates a `DCMS-Data` folder inside the chosen location, with `database`, `documents` and `backups` created automatically inside it. Show the final path.
   - Documents and backups have no Browse button in setup.
4. **First admin account** and institution name.
   - Note (amended by D-075): the installer and Host Setup Config ask nothing about the administrator or the institution name. IT signs in as `dcms.admin` with the forced password change at first sign-in, and the institution name is set only in the application's First-time institution setup screen, which is the single source.
5. **Make it permanent**
   - Create a firewall rule for the chosen port, private network only, on the Host only.
   - Auto-start the services with Windows.
   - Turn off sleep for the Host PC.
6. **Finish**
   - Run a self-test.
   - Show the address and port clients must use, with a copy button.
   - Show a short **"Give this to IT"** summary: address, port, and what must be reachable.
   - Note (amended by D-076): the summary states in plain words "The Host PC must stay on and must not sleep", and recommends a UPS and regular backups.
   - Show a note: "Backups are on the same drive as the database. Set another backup location in Admin Settings."
7. The Host PC's own user opens DCMS through the same DCMS window app.

## 4. Client connect screen (runs after a Client install)

1. Enter the **host address and port** (manual entry only for the first version).
2. **Test connection**: check that the host is reachable, that DCMS answers, and that the versions are compatible. Explain any failure in plain words (for example: the PC is not on the same network as the host).
   - Note (amended by D-076): when the Host cannot be reached, show a clear plain-words message that the Host PC may be switched off or asleep, separate from a wrong-address or version-mismatch failure.
3. Save, create the shortcut, and open DCMS.
4. The client remembers **one DCMS host**. Changing it needs an admin, and the new address is tested before the old one is replaced.
5. The client holds no data.

## 5. Network rules

- DCMS never changes network settings on any PC, never adds a VPN, never switches adapters.
- DCMS opens **no fixed local port** on client PCs.
- Firewall changes happen only on the Host.
- A user can run DCMS and the other system at the same time. Each opens in its own window.
- DCMS runs in its **own app window** and uses a **unique session cookie name**, so it cannot clash with the other system's login session.
- Plain HTTP on the LAN for now.

## 6. Admin Settings (Host, admin only)

- **Backup location**: move backups to another drive (internal, external or network). Warn if it is on the same drive as the database.
- **Port**: changing it must also update the firewall rule, restart the service, and show a clear message that every Client must now use the new port.
- Moving the database location after install is an admin-only maintenance action: stop the service, move the data, confirm. It is not a casual setting.
- On reinstall, if an existing `DCMS-Data` folder is found, ask whether to reuse it instead of creating an empty one.

## 7. Left for later (not part of this version)

- Automatic discovery of the host on the LAN (manual entry only for now).
- HTTPS and access from outside the institution (VPN, domain).
- Backup schedule and destination (deferred to deployment, as already decided).
- Sharing accounts or data with the other system on the network.

## 8. Acceptance checks

- [ ] Installer offers Host and Client; Client install contains no server components.
- [ ] Host setup lists network connections and verifies the chosen IP belongs to the PC.
- [ ] Port defaults to 8800, is editable, and a port in use is rejected with a suggestion.
- [ ] Database Browse rejects network and USB drives and warns on the system drive.
- [ ] `DCMS-Data` is created with `database`, `documents`, `backups`.
- [ ] Firewall rule is created on the Host only, private network only.
- [ ] Client Test connection reports reachable, DCMS responding, and version match, with plain-word errors.
- [ ] A client PC can use DCMS and the other system at the same time, each in its own window, without changing its network settings.
- [ ] Uninstalling or updating the program leaves `DCMS-Data` untouched; reinstall offers to reuse it.
- [ ] Changing the host on a Client requires an admin.
