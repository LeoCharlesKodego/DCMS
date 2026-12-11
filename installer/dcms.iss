; DCMS all-in-one installer, v1 (PLAN 8.9.1, D-040 item 1: Inno Setup).
;
; First question: Host or Client (fixed at install; changing it reruns setup).
;   Host   - full server on this PC: Apache + PHP 8.5 NTS + MySQL 8.4 as native
;            Windows services, built client, LibreOffice silent install.
;            Program files under {app}; mutable state under C:\DCMS-Data.
;   Client - only the connector launcher.
;
; Build:  powershell -File installer\build-payload.ps1
;         ISCC.exe installer\dcms.iss
; Output: installer\Output\dcms-setup-v1.exe
;
; Institution-neutral payload (2026-12-11): current frontend dist (app/www),
; backend with all migrations, and current seeders. A fresh install seeds only
; the configurable roles/permissions and the default administrator; the empty
; institution is completed by the administrator in Institution setup. Tests,
; local-demo data, private uploads, .env files, SQLite databases, backups and
; ONP source reference documents are excluded by build-payload.ps1.
;
; Files that must exist next to this script before compiling:
;   assets\dcms.ico
;   vc_redist.x64.exe                      (https://aka.ms/vs/17/release/vc_redist.x64.exe)
;   LibreOffice_26.8.3_Win_x86-64.msi
;   staging\...                            (created by build-payload.ps1)

#define MyAppName "DCMS"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "DCMS"

[Setup]
AppId={{B7E4C2A1-5D3F-4E8B-9A6C-1F2D3E4B5A60}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
; Install root has no spaces on purpose: Apache mod_fcgid cannot start the
; PHP handler from a spaced path (AH00526).
DefaultDirName=C:\DCMS
DefaultGroupName=DCMS
DisableProgramGroupPage=yes
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
OutputDir=Output
OutputBaseFilename=dcms-setup-v1
SetupIconFile=assets\dcms.ico
UninstallDisplayIcon={app}\dcms.ico
UninstallDisplayName=DCMS
Compression=lzma2/ultra
SolidCompression=yes
WizardStyle=modern

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Files]
; Icon (both Host and Client; does not depend on the backend folder).
Source: "assets\dcms.ico"; DestDir: "{app}"; Flags: ignoreversion
; VC++ runtime, extracted to {tmp} and run before install-host.ps1.
Source: "vc_redist.x64.exe"; DestDir: "{tmp}"; Flags: ignoreversion; Check: IsHost
; Host program payload (staged by build-payload.ps1).
Source: "staging\app\*"; DestDir: "{app}"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsHost
Source: "staging\php\*"; DestDir: "{app}\php"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsHost
Source: "staging\apache\*"; DestDir: "{app}\apache"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsHost
Source: "staging\mysql\*"; DestDir: "{app}\mysql"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsHost
; LibreOffice MSI, installed silently by install-host.ps1 (skipped if present).
Source: "LibreOffice_26.8.3_Win_x86-64.msi"; DestDir: "{app}\host"; Flags: ignoreversion; Check: IsHost
; Client payload: launcher only.
Source: "staging\client\*"; DestDir: "{app}\client"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsClient
; Pre-install teardown helper, extracted to {tmp} and run from [Code] at ssInstall
; before any program file is replaced. Referenced from host\ (not staging) so it
; does not land in {app}.
Source: "host\stop-dcms.ps1"; DestDir: "{tmp}"; Flags: dontcopy

[Icons]
Name: "{group}\DCMS (this Host)"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\host\open-dcms.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\dcms.ico"; Check: IsHost
Name: "{commondesktop}\DCMS"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\host\open-dcms.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\dcms.ico"; Check: IsHost
Name: "{group}\DCMS Client"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\client\dcms-client.ps1"""; WorkingDir: "{app}\client"; IconFilename: "{app}\dcms.ico"; Check: IsClient
Name: "{commondesktop}\DCMS Client"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\client\dcms-client.ps1"""; WorkingDir: "{app}\client"; IconFilename: "{app}\dcms.ico"; Check: IsClient

[Run]
; Host configuration runs from [Code] CurStepChanged (ssPostInstall) so a
; failure cannot roll back the installed program files. See
; C:\DCMS-Data\logs\install-host.log and rerun {app}\host\install-host.ps1.

[UninstallRun]
Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -Command ""Stop-Service DCMSApache, DCMSMySQL -Force -ErrorAction SilentlyContinue"""; Flags: runhidden; RunOnceId: "StopServices"
Filename: "sc.exe"; Parameters: "delete DCMSApache"; Flags: runhidden; RunOnceId: "DeleteApacheService"
Filename: "sc.exe"; Parameters: "delete DCMSMySQL"; Flags: runhidden; RunOnceId: "DeleteMySQLService"
Filename: "netsh.exe"; Parameters: "advfirewall firewall delete rule name=""DCMS Host"""; Flags: runhidden; RunOnceId: "DeleteFirewallRule"

[Code]
var
  RolePage: TInputOptionWizardPage;

function IsHost(): Boolean;
begin
  Result := (RolePage = nil) or RolePage.Values[0];
end;

function IsClient(): Boolean;
begin
  Result := (RolePage <> nil) and (not RolePage.Values[0]);
end;

procedure InitializeWizard();
begin
  RolePage := CreateInputOptionPage(wpWelcome,
    'Installation type',
    'Is this the DCMS Host or a Client?',
    'Choose Host to install the full DCMS server (web server, PHP, MySQL and LibreOffice) on this PC.' + #13#10 +
    'Choose Client to install only the connector that opens DCMS from an existing Host.',
    True, False);
  RolePage.Add('Host - full DCMS server on this PC');
  RolePage.Add('Client - connect to an existing DCMS Host');
  RolePage.Values[0] := True;
end;

function DirHasSpaces(): Boolean;
begin
  Result := Pos(' ', WizardForm.DirEdit.Text) > 0;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;
  if (CurPageID = wpSelectDir) and DirHasSpaces() then begin
    MsgBox('Please choose an install folder without spaces, for example C:\DCMS. The web server PHP handler cannot start from a path containing spaces.', mbError, MB_OK);
    Result := False;
  end;
end;

function VCRedistInstalled(): Boolean;
var
  Installed: Cardinal;
begin
  Result := RegQueryDWordValue(HKLM64,
    'SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64',
    'Installed', Installed) and (Installed = 1);
end;

// Exit codes: 0 = installed, 1638 = newer version already present,
// 3010 = installed, reboot pending. All three are success.
function InstallVCRedist(): Boolean;
var
  Code: Integer;
begin
  Result := True;
  if VCRedistInstalled() then Exit;
  if Exec(ExpandConstant('{tmp}\vc_redist.x64.exe'), '/install /quiet /norestart',
    '', SW_HIDE, ewWaitUntilTerminated, Code) then
    Result := (Code = 0) or (Code = 1638) or (Code = 3010)
  else
    Result := False;
  if not Result then
    MsgBox('The Microsoft Visual C++ Runtime could not be installed, so the DCMS Host services cannot run. DCMS program files were installed. Install vc_redist.x64.exe manually, then run install-host.ps1 again from ' + ExpandConstant('{app}\host') + ' as Administrator.', mbError, MB_OK);
end;

// Setup replaces a file by deleting the old copy first. A running DCMSMySQL has
// mysqld.exe open, so setup fails with "DeleteFile failed; code 5. Access is
// denied." and then rolls back the entire install - which is exactly what
// happened on 2026-12-11 and left C:\DCMS empty except the locked MySQL files.
// Stop and deregister the services before the first file is written.
procedure StopDcmsServices();
var
  ResultCode: Integer;
begin
  ExtractTemporaryFile('stop-dcms.ps1');
  if not Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'),
    '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\stop-dcms.ps1') +
    '" -AppRoot "' + ExpandConstant('{app}') + '"',
    '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then
    MsgBox('Could not run the DCMS service teardown step, so setup cannot safely replace the program files.' + #13#10 +
      'Stop the DCMSMySQL and DCMSApache services (services.msc), then run setup again.', mbError, MB_OK)
  else if ResultCode <> 0 then
    MsgBox('The DCMS service teardown step returned code ' + IntToStr(ResultCode) + '.' + #13#10 +
      'If setup then fails with error code 5, stop DCMSMySQL and DCMSApache (services.msc) and run setup again.', mbInformation, MB_OK);
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
  RerunCmd: String;
begin
  if (CurStep = ssInstall) and IsHost() then
    StopDcmsServices();

  if (CurStep = ssPostInstall) and IsHost() then begin
    if not InstallVCRedist() then Exit;

    RerunCmd := 'powershell -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') + '"';

    if not Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'),
      '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') +
      '" -AppRoot "' + ExpandConstant('{app}') +
      '" -DataRoot "C:\DCMS-Data" -LibreOfficeMsi "' + ExpandConstant('{app}\host\LibreOffice_26.8.3_Win_x86-64.msi') + '"',
      '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then begin
      MsgBox('DCMS program files were installed, but the Host setup step could not start.' + #13#10 +
        'Log: C:\DCMS-Data\logs\install-host.log' + #13#10 +
        'Fix the cause, then run as Administrator:' + #13#10 + RerunCmd, mbError, MB_OK);
    end else if ResultCode <> 0 then begin
      MsgBox('DCMS program files were installed, but the Host setup step failed (exit code ' + IntToStr(ResultCode) + ').' + #13#10 +
        'Log: C:\DCMS-Data\logs\install-host.log' + #13#10 +
        'Fix the cause, then run as Administrator:' + #13#10 + RerunCmd, mbError, MB_OK);
    end else begin
      MsgBox('DCMS Host is ready. Open http://127.0.0.1:8800 and sign in as admin with initial password 1234 - change it immediately. Then complete institution setup, including choosing this Host network.', mbInformation, MB_OK);
    end;
  end;
end;

// Uninstall note: services are stopped by [UninstallRun] above; C:\DCMS-Data
// is intentionally kept (uninstall never deletes data).
