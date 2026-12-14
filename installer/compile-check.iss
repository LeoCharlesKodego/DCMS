[Setup]
AppId={{B7E4C2A1-5D3F-4E8B-9A6C-1F2D3E4B5A60}
AppName=DCMS
AppVersion=1.0.0
DefaultDirName=C:\DCMS
DefaultGroupName=DCMS
DisableProgramGroupPage=yes
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
OutputDir=CompileTest
OutputBaseFilename=test
Compression=none
SetupLogging=yes
[Files]
Source: "assets\dcms.ico"; DestDir: "{app}"; Flags: ignoreversion
Source: "client\dcms-client.ps1"; DestDir: "{tmp}"; Flags: dontcopy
Source: "host\stop-dcms.ps1"; DestDir: "{tmp}"; Flags: dontcopy
[Icons]
Name: "{group}\DCMS"; Filename: "{sysnative}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-File ""{app}\x.ps1"""; Check: IsHost
[UninstallRun]
Filename: "sc.exe"; Parameters: "delete Nothing"; Flags: runhidden; RunOnceId: "x"; Check: IsHost
[Code]
var
  RolePage: TInputOptionWizardPage;
  ClientPage: TInputQueryWizardPage;
  ClientHost: String;
  ClientPort: Integer;
  ClientUnreachableApproved: Boolean;
  SetupFailure: Integer;
  AllowUnreachableParam: Boolean;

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
  RoleParam, HostParam, PortParam, AllowUnreachableValue: String;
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

  ClientPage := CreateInputQueryPage(RolePage.ID,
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
  AllowUnreachableValue := Lowercase(Trim(ExpandConstant('{param:ALLOWUNREACHABLE|}')));
  AllowUnreachableParam := (AllowUnreachableValue = '1') or (AllowUnreachableValue = 'yes') or (AllowUnreachableValue = 'true');
  if RoleParam = 'client' then
    RolePage.Values[0] := False;
  if HostParam <> '' then
    ClientPage.Values[0] := HostParam;
  if PortParam <> '' then
    ClientPage.Values[1] := PortParam;
end;

function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;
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
begin
  ExtractTemporaryFile('dcms-client.ps1');
  Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\dcms-client.ps1') +
    '" -Action test -HostAddress "' + Host + '" -Port ' + Port + ' -NonInteractive';
  Result := Exec(PowerShellExe(), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode) and (ResultCode = 0);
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
    end else if MsgBox('The DCMS Host at http://' + Host + ':' + IntToStr(Port) + '/ did not answer.' + #13#10 + #13#10 +
      'Check the address, the Host PC and its firewall, then try again.' + #13#10 + #13#10 +
      'Save this address anyway? The Client will be installed but cannot connect until the Host answers.',
      mbConfirmation, MB_YESNO) = IDYES then
      ClientUnreachableApproved := True
    else
      Exit;
  end;
  Result := True;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;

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

function HostRerunCommand(): String;
begin
  Result := 'powershell -NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') + '"' +
    ' -AppRoot "' + ExpandConstant('{app}') + '"' +
    ' -DataRoot "C:\DCMS-Data"' +
    ' -Port 8800 -MysqlPort 3307' +
    ' -LibreOfficeMsi "' + ExpandConstant('{app}\host\LibreOffice_26.8.3_Win_x86-64.msi') + '"';
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode, RetryCode: Integer;
  Params, RerunCmd, HostLog: String;
begin
  if (CurStep = ssInstall) and IsHost() then
    StopDcmsServices();

  if CurStep = ssPostInstall then begin
    if IsHost() then begin
      if not InstallVCRedist() then Exit;

      HostLog := ExpandConstant('{app}\logs\setup-host.log');
      RerunCmd := HostRerunCommand();
      Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\host\install-host.ps1') + '"' +
        ' -AppRoot "' + ExpandConstant('{app}') + '"' +
        ' -DataRoot "C:\DCMS-Data"' +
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
          'Why and how to fix it: ' + HostLog + #13#10 +
          '(the same detail is in C:\DCMS-Data\logs\install-host.log)' + #13#10 + #13#10 +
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

// Uninstall note: services are stopped by [UninstallRun] above; C:\DCMS-Data
// is intentionally kept (uninstall never deletes data).
