; DCMS all-in-one installer, v1 (PLAN 8.9.1, D-040 item 1: Inno Setup).
;
; First question: Host or Client (fixed at install; changing it reruns setup).
;   Host   - full server on this PC: Apache + PHP 8.5 NTS + MySQL 8.4 as native
;            Windows services, built client, LibreOffice silent install.
;            Program files under {app}; mutable state under the Host-only
;            folder selected in setup (default C:\DCMS-Data).
;   Client - only the connector launcher.
;
; Build:  powershell -File installer\build-payload.ps1
;         ISCC.exe installer\dcms.iss
; Output: installer\Output\dcms-setup-v1.exe
;
; Diagnostics (2026-12-14): setup always writes an Inno log (SetupLogging),
; Host steps are timestamped in {app}\logs\setup-host.log, Client steps in
; {app}\logs\setup-client.log. Both setup scripts are idempotent, so the
; supported recovery path is to fix the reported cause and run the printed
; command again as Administrator; data and secrets are never discarded.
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
UninstallDisplayName=DCMS
Compression=lzma2/ultra
SolidCompression=yes
WizardStyle=modern
; Always keep an Inno Setup log in %TEMP% (Setup Log *.txt) in addition to the
; timestamped setup-host.log / setup-client.log written by the setup scripts.
SetupLogging=yes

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
; Role-specific manifests: each verifies the exact installed payload for that mode.
; Client payload: launcher only.
Source: "staging\client\*"; DestDir: "{app}\client"; Flags: recursesubdirs createallsubdirs ignoreversion; Check: IsClient
; Client launcher copy extracted to {tmp} so the Host address can be tested on
; the wizard page, before any program file is installed.
Source: "client\dcms-client.ps1"; DestDir: "{tmp}"; Flags: dontcopy
; Pre-install teardown helper, extracted to {tmp} and run from [Code] at ssInstall
; before any program file is replaced. Referenced from host\ (not staging) so it
; does not land in {app}.
Source: "host\stop-dcms.ps1"; DestDir: "{tmp}"; Flags: dontcopy
; The uninstaller cannot call ExtractTemporaryFile. Keep its cleanup helper at
; the app root so it is available during InitializeUninstall and is removed
; afterward. The helper only touches Host services/data when Host binaries exist.
Source: "host\uninstall-dcms.ps1"; DestDir: "{app}"; Flags: ignoreversion

[InstallDelete]
; Builds before 2026-12-11 shipped the institution-specific ONP reference
; documents. A fresh install is institution-neutral (D-093), so an upgrade
; must not leave that folder behind.
Type: filesandordirs; Name: "{app}\DCMS_AI_Development_Pack"

[Icons]
Name: "{group}\DCMS (this Host)"; Filename: "{sysnative}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\host\open-dcms.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\dcms.ico"; Check: IsHost
Name: "{commondesktop}\DCMS"; Filename: "{sysnative}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\host\open-dcms.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\dcms.ico"; Check: IsHost
Name: "{group}\DCMS Client"; Filename: "{sysnative}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\client\dcms-client.ps1"""; WorkingDir: "{app}\client"; IconFilename: "{app}\dcms.ico"; Check: IsClient
Name: "{commondesktop}\DCMS Client"; Filename: "{sysnative}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-WindowStyle Hidden -NoProfile -ExecutionPolicy Bypass -File ""{app}\client\dcms-client.ps1"""; WorkingDir: "{app}\client"; IconFilename: "{app}\dcms.ico"; Check: IsClient

[Run]
; Host configuration runs from [Code] CurStepChanged (ssPostInstall) so a
; failure cannot roll back the installed program files. See
; {app}\logs\setup-host.log and C:\DCMS-Data\logs\install-host.log, then rerun
; {app}\host\install-host.ps1 as Administrator. Client setup runs the same way.

[Code]
var
  RolePage: TInputOptionWizardPage;
  HostDataPage: TInputDirWizardPage;
  ClientPage: TInputQueryWizardPage;
  ClientHost: String;
  ClientPort: Integer;
  ClientUnreachableApproved: Boolean;
  ClientTestMessage: String;
  SetupFailure: Integer;
  AllowUnreachableParam: Boolean;
  DeleteDataOnUninstall: Boolean;
  HostDataInitialValue: String;
  HostDataPrefilled: Boolean;

// Setup completes normally even when a post-install step fails, because the
// program files are already in place. This exit code tells an unattended
// install (/SILENT or /VERYSILENT) that configuration needs attention.
function GetCustomSetupExitCode(): Integer;
begin
  Result := SetupFailure;
end;

function IsHost(): Boolean;
begin
  Result := (RolePage = nil) or RolePage.Values[0];
end;

function IsClient(): Boolean;
begin
  Result := (RolePage <> nil) and (not RolePage.Values[0]);
end;

function SelectedHostDataRoot(): String;
begin
  Result := Trim(HostDataPage.Values[0]);
  if Result = '' then Result := 'C:\DCMS-Data';
end;

function InstalledHostDataRoot(): String;
begin
  Result := 'C:\DCMS-Data';
  RegQueryStringValue(HKLM64, 'SOFTWARE\DCMS', 'DataRoot', Result);
end;

function GetDriveType(const RootPathName: String): Cardinal;
  external 'GetDriveTypeW@kernel32.dll stdcall';

// {sysnative} is the 64-bit System32 directory on x64 Windows; fall back to
// {sys} only if that path is somehow unavailable, so setup never starts the
// 32-bit PowerShell by accident (its %ProgramFiles% points at the x86 tree).
function PowerShellExe(): String;
begin
  Result := ExpandConstant('{sysnative}\WindowsPowerShell\v1.0\powershell.exe');
  if not FileExists(Result) then
    Result := ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe');
end;

procedure InitializeWizard();
var
  RoleParam, HostParam, PortParam, DataRootParam, AllowUnreachableValue: String;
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

  // Keep the directory picker after Inno's install-directory page, where the
  // {app} constant has already been initialized. Creating an input-directory
  // page before wpSelectDir can make Inno resolve its default directory too
  // early on an upgrade.
  HostDataPage := CreateInputDirPage(wpSelectDir,
    'Host data folder',
    'Where should this Host store its database and documents?',
    'Choose a folder on this PC. This setting is used only when installing the Host; Client installs do not use a data folder.',
    False, 'New folder');
  HostDataPage.Add('DCMS Host data folder:');
  // Keep page construction independent of registry-selected folder state;
  // the registered data root is checked before proceeding below to prevent
  // moving an existing database.
  HostDataInitialValue := InstalledHostDataRoot();
  HostDataPage.Values[0] := 'C:\DCMS-Data';

  ClientPage := CreateInputQueryPage(HostDataPage.ID,
    'DCMS Host connection',
    'Which DCMS Host should this Client open?',
    'Enter the address and port your IT gave you for the DCMS Host. The address is tested on the next step and saved for every account on this PC.');
  ClientPage.Add('Host address or name:', False);
  ClientPage.Add('Port:', False);
  ClientPage.Values[0] := '';
  ClientPage.Values[1] := '8800';

  // Unattended installs: setup.exe /ROLE=client /HOST=192.168.1.50 /PORT=8800
  // /ROLE=host is the default. The values also prefill the pages for
  // interactive installs.
  RoleParam := Lowercase(Trim(ExpandConstant('{param:ROLE|}')));
  HostParam := Trim(ExpandConstant('{param:HOST|}'));
  PortParam := Trim(ExpandConstant('{param:PORT|}'));
  DataRootParam := Trim(ExpandConstant('{param:DATAROOT|}'));
  AllowUnreachableValue := Lowercase(Trim(ExpandConstant('{param:ALLOWUNREACHABLE|}')));
  AllowUnreachableParam := (AllowUnreachableValue = '1') or (AllowUnreachableValue = 'yes') or (AllowUnreachableValue = 'true');
  if RoleParam = 'client' then
    RolePage.Values[0] := False;
  if HostParam <> '' then
    ClientPage.Values[0] := HostParam;
  if PortParam <> '' then
    ClientPage.Values[1] := PortParam;
  if DataRootParam <> '' then
    HostDataInitialValue := DataRootParam;
end;

procedure CurPageChanged(CurPageID: Integer);
begin
  // Set the selected data root only after the wizard has initialized {app}.
  if (HostDataPage <> nil) and (CurPageID = HostDataPage.ID) and
     (not HostDataPrefilled) then begin
    HostDataPage.Values[0] := HostDataInitialValue;
    HostDataPrefilled := True;
  end;
end;

function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;
  if (HostDataPage <> nil) and (PageID = HostDataPage.ID) then
    Result := IsClient();
  if (ClientPage <> nil) and (PageID = ClientPage.ID) then
    Result := IsHost();
end;

function DirHasSpaces(): Boolean;
begin
  Result := Pos(' ', WizardForm.DirEdit.Text) > 0;
end;

// Host names and IPv4 addresses only: the value is passed on a command line
// and saved to disk, so quotes, spaces and URL punctuation are rejected.
function IsValidClientHost(const Value: String): Boolean;
var
  I: Integer;
  C: Char;
begin
  Result := (Value <> '');
  if not Result then Exit;
  for I := 1 to Length(Value) do begin
    C := Value[I];
    if not (((C >= 'A') and (C <= 'Z')) or ((C >= 'a') and (C <= 'z')) or
            ((C >= '0') and (C <= '9')) or (C = '.') or (C = '-')) then begin
      Result := False;
      Exit;
    end;
  end;
end;

// Runs the staged Client script in test mode. 0 = the Host answered
// /api/health with status "ok"; anything else means it could not be reached.
function TestClientHost(const Host, Port: String): Boolean;
var
  ResultCode: Integer;
  Params: String;
  Started: Boolean;
begin
  ExtractTemporaryFile('dcms-client.ps1');
  Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\dcms-client.ps1') +
    '" -Action test -HostAddress "' + Host + '" -Port ' + Port + ' -NonInteractive';
  Started := Exec(PowerShellExe(), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
  Result := Started and (ResultCode = 0);
  if Result then ClientTestMessage := 'DCMS Host responded successfully.'
  else if not Started then ClientTestMessage := 'Host test could not start. See the installer log.'
  else if ResultCode = 4 then ClientTestMessage := 'A server answered, but it is not DCMS or this is the wrong port.'
  else if ResultCode = 5 then ClientTestMessage := 'Connection was refused. Check the Host port and confirm the DCMS Host service is running.'
  else ClientTestMessage := 'Host is unreachable. Check the Host PC, address, port, and firewall inbound TCP rule.';
end;
// Validates the address/port page, tests the Host, and on approval stores the
// target. Returns False when the user must stay on the page (interactive) or
// when the address cannot be used (unattended).
function ResolveClientTarget(ShowErrors: Boolean): Boolean;
var
  Host, PortText: String;
  Port: Integer;
begin
  Result := False;
  Host := Trim(ClientPage.Values[0]);
  PortText := Trim(ClientPage.Values[1]);
  if Pos('://', Host) > 0 then
    Host := Copy(Host, Pos('://', Host) + 3, Length(Host));
  while (Length(Host) > 0) and (Host[Length(Host)] = '/') do
    Delete(Host, Length(Host), 1);
  if Host = '' then begin
    if ShowErrors then
      MsgBox('Enter the Host address or name your IT gave you (for example 192.168.1.50).', mbError, MB_OK);
    Exit;
  end;
  if not IsValidClientHost(Host) then begin
    if ShowErrors then
      MsgBox('"' + Host + '" is not a valid Host address or name. Use a name such as dcms-host or an address such as 192.168.1.50.', mbError, MB_OK);
    Exit;
  end;
  Port := StrToIntDef(PortText, -1);
  if (Port < 1) or (Port > 65535) then begin
    if ShowErrors then
      MsgBox('"' + PortText + '" is not a valid port. Enter a number between 1 and 65535 (the usual DCMS port is 8800).', mbError, MB_OK);
    Exit;
  end;

  ClientHost := Host;
  ClientPort := Port;
  ClientUnreachableApproved := False;
  if not TestClientHost(Host, IntToStr(Port)) then begin
    if WizardSilent() then begin
      // Unattended: no one can confirm. Saving an unreachable Host requires
      // the explicit /ALLOWUNREACHABLE=1 switch, so a silent deployment never
      // silently ends up pointing at a Host that does not answer.
      ClientUnreachableApproved := AllowUnreachableParam;
      if not ClientUnreachableApproved then
        Exit;
    end else if MsgBox(ClientTestMessage + #13#10 + #13#10 +
      'Check the address and port, then try again.' + #13#10 + #13#10 +
      'Save this address anyway? The Client will not connect until the Host answers.',
      mbConfirmation, MB_YESNO) = IDYES then
      ClientUnreachableApproved := True
    else
      Exit;
  end;
  Result := True;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  DataRoot, DriveRoot, PreviousDataRoot, AppRoot: String;
begin
  Result := True;

  if (CurPageID = HostDataPage.ID) and IsHost() then begin
    DataRoot := RemoveBackslashUnlessRoot(Trim(HostDataPage.Values[0]));
    if (DataRoot = '') or (ExtractFileDrive(DataRoot) = '') or (Copy(DataRoot, 1, 2) = '\\') then begin
      MsgBox('Choose a folder on a local drive in this PC. Network paths are not supported for the DCMS database.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    DriveRoot := ExtractFileDrive(DataRoot) + '\';
    if GetDriveType(DriveRoot) <> 3 then begin
      MsgBox('Choose a folder on an internal, fixed drive in this PC. Removable and network drives are not supported for the DCMS database.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if CompareText(DataRoot, DriveRoot) = 0 then begin
      MsgBox('Choose a folder below the drive root, for example C:\DCMS-Data.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    AppRoot := RemoveBackslashUnlessRoot(ExpandConstant('{app}'));
    if (CompareText(DataRoot, AppRoot) = 0) or
       (Pos(AddBackslash(AppRoot), AddBackslash(DataRoot)) = 1) or
       (Pos(AddBackslash(DataRoot), AddBackslash(AppRoot)) = 1) then begin
      MsgBox('Keep the database folder separate from the program folder. Choose a different location, such as C:\DCMS-Data.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    PreviousDataRoot := InstalledHostDataRoot();
    if (CompareText(DataRoot, PreviousDataRoot) <> 0) and DirExists(AddBackslash(PreviousDataRoot) + 'database\mysql') then begin
      MsgBox('An existing DCMS database was found in ' + PreviousDataRoot + '. Setup does not move an existing database. Keep that location or contact IT before changing it.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end;

  if CurPageID = ClientPage.ID then begin
    Result := ResolveClientTarget(True);
    Exit;
  end;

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
  LogPath: String;
begin
  Result := True;
  if VCRedistInstalled() then Exit;
  if Exec(ExpandConstant('{tmp}\vc_redist.x64.exe'), '/install /quiet /norestart',
    '', SW_HIDE, ewWaitUntilTerminated, Code) then
    Result := (Code = 0) or (Code = 1638) or (Code = 3010)
  else
    Result := False;
  if not Result then begin
    LogPath := ExpandConstant('{app}\logs\setup-host.log');
    if not FileExists(LogPath) then LogPath := ExpandConstant('{commonappdata}\DCMS\logs\setup-host.log');
    MsgBox('The Microsoft Visual C++ Runtime could not be installed, so the DCMS Host services cannot run.' + #13#10 +
      'Last failing step: Microsoft Visual C++ Runtime installation.' + #13#10 +
      'Log: ' + LogPath + #13#10 +
      'Install vc_redist.x64.exe manually, then run install-host.ps1 again from ' + ExpandConstant('{app}\host') + ' as Administrator.', mbError, MB_OK);
  end;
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
  if not Exec(PowerShellExe(),
    '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\stop-dcms.ps1') +
    '" -AppRoot "' + ExpandConstant('{app}') + '"',
    '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then
    MsgBox('Could not run the DCMS service teardown step, so setup cannot safely replace the program files.' + #13#10 +
      'Stop the DCMSMySQL and DCMSApache services (services.msc), then run setup again.', mbError, MB_OK)
  else if ResultCode <> 0 then
    MsgBox('The DCMS service teardown step returned code ' + IntToStr(ResultCode) + '.' + #13#10 +
      'If setup then fails with error code 5, stop DCMSMySQL and DCMSApache (services.msc) and run setup again.', mbInformation, MB_OK);
end;

function InitializeUninstall(): Boolean;
var
  ResultCode: Integer;
  Params, DataRoot, AppRoot: String;
  IsHostInstall: Boolean;
begin
  Result := True;
  AppRoot := ExtractFileDir(ParamStr(0));
  IsHostInstall := FileExists(AppRoot + '\mysql\bin\mysqld.exe');
  DeleteDataOnUninstall := False;
  DataRoot := 'C:\DCMS-Data';
  if IsHostInstall then DataRoot := InstalledHostDataRoot();
  if IsHostInstall then
    DeleteDataOnUninstall := MsgBox('Also delete the DCMS database and data? This permanently removes the database and documents. The backups folder will always be preserved.', mbConfirmation, MB_YESNO or MB_DEFBUTTON2) = IDYES;
  Params := '-NoProfile -ExecutionPolicy Bypass -File "' + AppRoot + '\uninstall-dcms.ps1' +
    '" -AppRoot "' + AppRoot + '" -DataRoot "' + DataRoot + '"';
  if DeleteDataOnUninstall then Params := Params + ' -DeleteData';
  if not Exec(PowerShellExe(), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode) or (ResultCode <> 0) then begin
    MsgBox('DCMS cleanup could not complete. Protected data and backups were left in place. Check the cleanup error and remove only the listed DCMS folders manually.', mbError, MB_OK);
    Result := False;
  end else if IsHostInstall then begin
    RegDeleteValue(HKLM64, 'SOFTWARE\DCMS', 'DataRoot');
    RegDeleteKeyIfEmpty(HKLM64, 'SOFTWARE\DCMS');
  end;
end;
function HostSetupLogPath(): String;
begin
  Result := ExpandConstant('{app}\logs\setup-host.log');
  if not FileExists(Result) then
    Result := ExpandConstant('{commonappdata}\DCMS\logs\setup-host.log');
end;

function HostFailureReason(): String;
var
  LogText: AnsiString;
  Line, Remaining: String;
  NewLine: Integer;
begin
  Result := 'No detailed failure reason was recorded.';
  if not LoadStringFromFile(HostSetupLogPath(), LogText) then Exit;
  Remaining := LogText;
  while Remaining <> '' do begin
    NewLine := Pos(#10, Remaining);
    if NewLine = 0 then begin Line := Remaining; Remaining := ''; end
    else begin Line := Copy(Remaining, 1, NewLine - 1); Delete(Remaining, 1, NewLine); end;
    if Pos('Reason:', Line) > 0 then Result := Trim(Line);
  end;
end;
function HostFailureStep(): String;
var
  LogText: AnsiString;
  Line, Remaining: String;
  NewLine: Integer;
begin
  Result := 'Setup stopped before the script reported a failing step.';
  if not LoadStringFromFile(HostSetupLogPath(), LogText) then Exit;
  Remaining := LogText;
  while Remaining <> '' do begin
    NewLine := Pos(#10, Remaining);
    if NewLine = 0 then begin Line := Remaining; Remaining := ''; end
    else begin Line := Copy(Remaining, 1, NewLine - 1); Delete(Remaining, 1, NewLine); end;
    if Pos('HOST SETUP FAILED at step:', Line) > 0 then Result := Trim(Line);
  end;
end;
function HostRerunCommand(): String;
begin
  Result := 'powershell -NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') + '"' +
    ' -AppRoot "' + ExpandConstant('{app}') + '"' +
    ' -DataRoot "' + SelectedHostDataRoot() + '"' +
    ' -Port 8800 -MysqlPort 3307' +
    ' -LibreOfficeMsi "' + ExpandConstant('{app}\host\LibreOffice_26.8.3_Win_x86-64.msi') + '"';
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode, RetryCode: Integer;
  Params, RerunCmd, HostLog: String;
begin
  if (CurStep = ssInstall) and IsHost() then begin
    RegWriteStringValue(HKLM64, 'SOFTWARE\DCMS', 'DataRoot', SelectedHostDataRoot());
    HostLog := ExpandConstant('{app}\logs\setup-host.log');
    if not ForceDirectories(ExpandConstant('{app}\logs')) then
      HostLog := ExpandConstant('{commonappdata}\DCMS\logs\setup-host.log');
    ForceDirectories(ExtractFileDir(HostLog));
    if not FileExists(HostLog) then SaveStringToFile(HostLog, 'Host installer starting.' + #13#10, False);
    SaveStringToFile(HostLog, 'Pre-install service teardown step.' + #13#10, True);
    StopDcmsServices();
  end;

  if CurStep = ssPostInstall then begin
    if IsHost() then begin
      HostLog := ExpandConstant('{app}\logs\setup-host.log');
      ForceDirectories(ExpandConstant('{app}\logs'));
      if not FileExists(HostLog) then SaveStringToFile(HostLog, 'Host setup starting.' + #13#10, False);
      if not InstallVCRedist() then Exit;
      HostLog := HostSetupLogPath();
      RerunCmd := HostRerunCommand();
      Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') + '"' +
        ' -AppRoot "' + ExpandConstant('{app}') + '"' +
        ' -DataRoot "' + SelectedHostDataRoot() + '"' +
        ' -Port 8800 -MysqlPort 3307' +
        ' -LibreOfficeMsi "' + ExpandConstant('{app}\host\LibreOffice_26.8.3_Win_x86-64.msi') + '"';

      if not Exec(PowerShellExe(), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then begin
        SetupFailure := 1;
        MsgBox('DCMS program files were installed, but the Host setup step could not start.' + #13#10 +
          'Log: ' + HostLog + #13#10 +
          'Run this command in an Administrator PowerShell:' + #13#10 + RerunCmd, mbError, MB_OK);
      end else if ResultCode <> 0 then begin
        SetupFailure := 1;
        MsgBox('DCMS program files were installed, but the Host setup step failed (exit code ' + IntToStr(ResultCode) + ').' + #13#10 + #13#10 +
          'Last failing step: ' + HostFailureStep() + #13#10 +
          'Reason: ' + HostFailureReason() + #13#10 +
          'Log: ' + HostLog + #13#10 + #13#10 +
          'After fixing the cause, run this command in an Administrator PowerShell - it keeps existing data:' + #13#10 + RerunCmd,
          mbError, MB_OK);
      end else begin
        MsgBox('DCMS Host is ready. Open http://127.0.0.1:8800 and sign in as admin with initial password 1234 - change it immediately. Then complete institution setup, including choosing this Host network.', mbInformation, MB_OK);
      end;
    end;

    if IsClient() then begin
      ForceDirectories(ExpandConstant('{app}\logs'));
      // Unattended installs never visit the address page, so resolve the target
      // from /HOST and /PORT here. Interactive installs already resolved it.
      if (ClientHost = '') and (Trim(ClientPage.Values[0]) <> '') then
        ResolveClientTarget(not WizardSilent());
      if ClientHost = '' then begin
        SetupFailure := 1;
        MsgBox('DCMS Client program files were installed, but no Host address was saved.' + #13#10 +
          'Run the DCMS Client shortcut and enter the Host address, or run:' + #13#10 +
          'powershell -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\client\dcms-client.ps1') + '" -Action setup -HostAddress "<host>" -Port 8800',
          mbError, MB_OK);
      end else begin
        Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\client\dcms-client.ps1') + '"' +
          ' -Action setup -HostAddress "' + ClientHost + '" -Port ' + IntToStr(ClientPort);
        if ClientUnreachableApproved then
          Params := Params + ' -AllowUnreachable';
        if not Exec(PowerShellExe(), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then begin
          SetupFailure := 1;
          MsgBox('DCMS Client program files were installed, but the address could not be saved.' + #13#10 +
            'Log: ' + ExpandConstant('{app}\logs\setup-client.log'), mbError, MB_OK);
        end else if ResultCode = 3 then begin
          // Reachable on the wizard page but not now: ask again instead of
          // leaving the Client without an address. Unattended setups already
          // decided through /ALLOWUNREACHABLE.
          if (not WizardSilent()) and (MsgBox('The DCMS Host at http://' + ClientHost + ':' + IntToStr(ClientPort) + '/ does not answer now.' + #13#10 + #13#10 +
            'Save this address anyway? The Client will be installed but cannot connect until the Host answers.',
            mbConfirmation, MB_YESNO) = IDYES) then begin
            if Exec(PowerShellExe(), Params + ' -AllowUnreachable', '', SW_HIDE, ewWaitUntilTerminated, RetryCode) and (RetryCode = 0) then
              MsgBox('DCMS Client is ready. The address was saved but the Host did not answer during setup.' + #13#10 +
                'Check that the Host PC is on and its firewall allows port ' + IntToStr(ClientPort) + '.', mbInformation, MB_OK)
            else begin
              SetupFailure := 1;
              MsgBox('DCMS Client program files were installed, but the address could not be saved.' + #13#10 +
                'Log: ' + ExpandConstant('{app}\logs\setup-client.log'), mbError, MB_OK);
            end;
          end else begin
            SetupFailure := 1;
            MsgBox('DCMS Client program files were installed, but no Host address was saved.' + #13#10 +
              'Run the DCMS Client shortcut and enter the Host address, or run -Action setup from ' + ExpandConstant('{app}\client\dcms-client.ps1') + '.',
              mbInformation, MB_OK);
          end;
        end else if ResultCode <> 0 then begin
          SetupFailure := 1;
          MsgBox('DCMS Client program files were installed, but the Host address was not saved (exit code ' + IntToStr(ResultCode) + ').' + #13#10 + #13#10 +
            'Log: ' + ExpandConstant('{app}\logs\setup-client.log') + #13#10 + #13#10 +
            'Run this command in an Administrator PowerShell after checking the address:' + #13#10 +
            'powershell -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\client\dcms-client.ps1') + '" -Action setup -HostAddress "<host>" -Port 8800',
            mbError, MB_OK);
        end else begin
          MsgBox('DCMS Client is ready. Open the DCMS Client shortcut to sign in at http://' + ClientHost + ':' + IntToStr(ClientPort) + '/.', mbInformation, MB_OK);
        end;
      end;
    end;
  end;
end;

// Uninstall note: services are stopped by the safe uninstall helper; C:\DCMS-Data
// is intentionally kept (uninstall never deletes data).
