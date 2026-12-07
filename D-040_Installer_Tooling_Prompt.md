# SAVED PROMPT: D-040 Installer and Shell Tooling Decision

**Status: SAVED, NOT RUN. Do not give this to the agent until the owner says so.**

---

## Prompt (copy from here when told to run it)

You are working on DCMS. Your task is to prepare **decision D-040 as a proposal only**. Do not build anything.

### Goal

The network and install setup is already locked (D-034 to D-039, PLAN.md Phase 8.9). Phase 8.9 cannot start because the repository has no installer tooling and no desktop shell. D-040 chooses that tooling so Phase 8.9 can begin.

### Read first

1. `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`: D-007 and D-034 to D-039 (locked, do not change).
2. `PLAN.md`: Phase 8.9 and Phase 8.3.
3. The Host/Client network-installation section of `SETUP.md` and `README.md`.
4. The backend stack as it is now (Laravel 13, PHP 8.3+, MySQL 8.4 for production, React 19 + TypeScript + Vite frontend).

### What the locked spec requires of the tooling

- One installer that asks **Host or Client**. Host installs the server components (DCMS app, database, web server, bundled PHP/MySQL/web server) plus the DCMS window app. Client installs only the DCMS window app.
- The Host runs as **Windows services** that start with Windows.
- The Host installer creates the firewall rule (private network only, Host only) and turns off sleep.
- The program folder and the `DCMS-Data` folder are separate. Updating or uninstalling must never delete `DCMS-Data`. Reinstall must offer to reuse an existing data folder.
- The Client window app opens DCMS in **its own window** with its own storage, holds no data, opens no fixed local port, and never changes network settings.
- Target is an **ordinary Windows PC** (D-007), installed by institution IT, ideally with an option for silent/unattended install.
- Free or open-source tooling is preferred. The project is built with AI coding agents, so choose tooling that is well documented and simple to maintain.

### Decide these four items

For each item, give 2 to 3 realistic options, a short comparison, **one recommendation**, the reason, the main risk, and what it changes in the repository structure.

1. **Installer tool** (for example Inno Setup, WiX, or another). Consider scripting effort, wizard pages for Host/Client, silent install, uninstall behavior that keeps data, and code signing.
2. **Windows service wrapper and web server stack** for PHP, MySQL, and the web server (for example WinSW, NSSM, or native service install; and which web server and how PHP is run on Windows). Consider restart on failure, logs, start at boot, and ease of updating.
3. **Client window shell** (for example a WebView2-based shell, Tauri, Electron, or another). Consider size, WebView2 runtime availability on Windows 10/11, separate storage per app window, shortcut creation, and how the host address and port are stored.
4. **MySQL bundling.** Compare redistributing MySQL inside the Host installer against silently installing the official MySQL package. State the licensing consequence (MySQL Community is GPL) in plain words, and state the owner decision needed, if any.

### Output

1. Add **D-040** to `OPEN_DECISIONS.md` with status **Proposed (not approved)**, containing the four items above.
2. In your reply to the owner, give a short report: the recommendation for each item in one line, the biggest risk, and what the Phase 8.9 task list would look like after approval.
3. End with a list of **questions the owner must answer**. Do not assume the answers.

### Rules

- **Do not** write installer scripts, shell code, or service scripts. **Do not** add dependencies. **Do not** download or commit any binaries.
- **Do not** edit PLAN.md tasks. Propose task changes only in your reply.
- **Do not** change D-007 or D-034 to D-039. If a recommendation conflicts with any of them, say so clearly and stop on that point.
- **Do not** mark D-040 as approved. **Do not** commit.
- Keep Windows as the only target. Do not design for Linux or macOS.
- If something in the repository contradicts this prompt, report it instead of guessing.

---

## Notes for the owner (not part of the prompt)

- The agent proposes. You approve. Only after approval should Phase 8.9 tasks be updated and built.
- Leanings to compare against what the agent recommends: Inno Setup or WiX for the installer; WinSW or NSSM for services; a WebView2-based shell or Tauri for the Client window; installing MySQL silently from the official package if the licensing question matters to the institution.

5. Preview dependency. The Host also needs LibreOffice (headless, offline)
   for DOCX/XLSX preview. Compare bundling it in the Host installer vs
   requiring it as a prerequisite vs silent-installing the official package.
   State its licensing consequence in plain words. The optional editor module
   (ONLYOFFICE or other) stays outside the installer.