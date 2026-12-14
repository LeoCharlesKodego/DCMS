<#
.SYNOPSIS
    DCMS Host installation/configure step, run elevated by the Inno Setup
    installer (Host mode). Generalized from installer/poc/bootstrap.ps1,
    setup-database.ps1 and install-services.ps1 (all proven on MySQL).

.DESCRIPTION
    Layout:
      AppRoot   program files (backend, www, php, apache, mysql, host)
      DataRoot  mutable state (conf, logs, tmp, database, documents, backups)
                default C:\DCMS-Data (the 8.9.3 data-location step will let
                IT choose the internal drive; this script accepts -DataRoot).
    Generates Apache/PHP/MySQL config from the templates in this folder,
    initializes MySQL if needed, creates the database and its login,
    registers the DCMSApache/DCMSMySQL services (auto-start, restart on
    failure), opens the private-profile firewall rule for the chosen port,
    installs LibreOffice silently when missing, runs migrations + the
    reference seed (default administrator), and probes /api/health.
    Secrets (app key, database password) are created once in DataRoot/conf
    and reused on reinstall/update. No Windows network setting is changed
    beyond the one private-profile firewall rule for the DCMS port.

    Re-running is safe and is the supported recovery path after a partial
    failure: folders, secrets, the MySQL data directory, the database/login,
    and the reference seed are reused, existing DCMS services are removed and
    recreated, and a database whose data folder was wiped is re-seeded.

    Every step is written with a timestamp to AppRoot\logs\setup-host.log.
    The full console output is also transcribed to
    DataRoot\logs\install-host.log.

    Exit code: 0 = Host ready, non-zero = failed (reason is in the logs).
    -VerifyOnly checks the installed Host without changing anything and prints
    a PASS/FAIL summary; it does not require elevation.
#>
param(
    [string]$AppRoot = '',
    [string]$DataRoot = 'C:\DCMS-Data',
    [int]$Port = 8800,
    [int]$MysqlPort = 3307,
    [string]$BindAddress = '0.0.0.0',
    [string]$DbName = 'dcms',
    [string]$DbUser = 'dcms',
    [string]$LibreOfficeMsi = '',
    [string]$MysqlService = 'DCMSMySQL',
    [string]$ApacheService = 'DCMSApache',
    [switch]$VerifyOnly,
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'

# ---------------------------------------------------------------------------
# Establish a guaranteed fallback log before resolving or validating AppRoot.
$bootstrapLogRoot = if ($DryRun -and $AppRoot) { Join-Path $AppRoot 'logs' } else { Join-Path $env:ProgramData 'DCMS\logs' }
$scriptLog = Join-Path $bootstrapLogRoot 'setup-host.log'
try {
    New-Item -ItemType Directory -Path (Split-Path -Parent $scriptLog) -Force -ErrorAction Stop | Out-Null
    if (-not (Test-Path -LiteralPath $scriptLog)) { New-Item -ItemType File -Path $scriptLog -Force -ErrorAction Stop | Out-Null }
    Add-Content -LiteralPath $scriptLog -Value '' -Encoding UTF8 -ErrorAction Stop
} catch { Write-Host "WARNING: could not create fallback setup log: $($_.Exception.Message)" }
# Program root. Inno Setup always passes -AppRoot. A manual rerun from
# AppRoot\host must resolve AppRoot to the folder that contains backend\www,
# not to its parent (the old '..\..' default pointed at C:\ once installed).
# ---------------------------------------------------------------------------
if (-not $AppRoot) {
    $candidate = Split-Path -Parent $PSScriptRoot
    if (Test-Path (Join-Path $candidate 'backend')) {
        $AppRoot = $candidate
    } else {
        $AppRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
    }
}
if (-not (Test-Path $AppRoot)) { Add-Content -LiteralPath $scriptLog -Value "HOST SETUP FAILED at step: AppRoot validation`nReason: AppRoot does not exist: $AppRoot" -Encoding UTF8 -ErrorAction SilentlyContinue; throw "AppRoot does not exist: $AppRoot" }
$AppRoot = (Resolve-Path $AppRoot).Path

# ---------------------------------------------------------------------------
# Paths (defined once, before any use)
# ---------------------------------------------------------------------------
$conf        = Join-Path $DataRoot 'conf'
$logs        = Join-Path $DataRoot 'logs'
$appLogs     = Join-Path $AppRoot 'logs'
$tmpRoot     = Join-Path $DataRoot 'tmp'
$dataDir     = Join-Path $DataRoot 'database'
$www         = Join-Path $AppRoot 'www'
$phpExe      = Join-Path $AppRoot 'php\php.exe'
$phpCgiExe   = Join-Path $AppRoot 'php\php-cgi.exe'
$mysqld      = Join-Path $AppRoot 'mysql\bin\mysqld.exe'
$mysqlClient = Join-Path $AppRoot 'mysql\bin\mysql.exe'
$mysqlAdmin  = Join-Path $AppRoot 'mysql\bin\mysqladmin.exe'
$httpd       = Join-Path $AppRoot 'apache\bin\httpd.exe'
$scriptLog   = Join-Path $appLogs 'setup-host.log'
$script:currentStep = 'startup'

# ---------------------------------------------------------------------------
# Logging: every step is timestamped into AppRoot\logs\setup-host.log so a
# failed install can be diagnosed after the installer window is gone.
# Add-Content is best-effort: a non-elevated manual run cannot write into
# AppRoot and must still get its console output.
# ---------------------------------------------------------------------------
function Write-Step {
    param([string]$Message = '')
    $line = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Message
    Write-Host $line
    try { Add-Content -LiteralPath $scriptLog -Value $line -Encoding UTF8 -ErrorAction Stop } catch { }
}

# Create a durable log before elevation, validation, or service work.
$programDataLog = if ($DryRun -and $AppRoot) { Join-Path $AppRoot 'logs' } else { Join-Path $env:ProgramData 'DCMS\logs' }
try {
    New-Item -ItemType Directory -Path $appLogs -Force -ErrorAction Stop | Out-Null
    if (-not (Test-Path -LiteralPath $scriptLog)) { New-Item -ItemType File -Path $scriptLog -Force -ErrorAction Stop | Out-Null }
    Add-Content -LiteralPath $scriptLog -Value '' -Encoding UTF8 -ErrorAction Stop
} catch {
    $scriptLog = $programDataLog
    New-Item -ItemType Directory -Path (Split-Path -Parent $scriptLog) -Force | Out-Null
    if (-not (Test-Path -LiteralPath $scriptLog)) { New-Item -ItemType File -Path $scriptLog -Force | Out-Null }
    Add-Content -LiteralPath $scriptLog -Value '' -Encoding UTF8
}
# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------
function New-RandomSecret([int]$Bytes) {
    $buffer = New-Object byte[] $Bytes
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($buffer)
    $rng.Dispose()
    return [Convert]::ToBase64String($buffer)
}

function To-ForwardSlashes([string]$Path) {
    return ($Path -replace '\\', '/')
}

# Native tools (mysqld, mysqladmin, mysql, httpd, sc, php) write harmless
# warnings to stderr; under 'Stop' PowerShell 5.1 turns native stderr into
# terminating errors. This runs the tool with 'Continue' and 2>&1, logs all
# output as plain text, and returns ONLY the exit code as [int]. Callers
# check the exit code explicitly. -InputText is piped to the tool's stdin.
function Invoke-CheckedNative {
    param(
        [Parameter(Mandatory = $true)][string]$FilePath,
        [string[]]$ArgumentList = @(),
        [string]$InputText
    )

    $parameters = @{ FilePath = $FilePath; ArgumentList = $ArgumentList }
    if ($PSBoundParameters.ContainsKey('InputText')) { $parameters['InputText'] = $InputText }
    $result = Invoke-CapturedNative @parameters
    foreach ($piece in $result.Lines) { Write-Step "$piece" }
    return $result.Code
}

# Same as Invoke-CheckedNative but returns the exit code and captured text
# (used to read a single scalar such as a row count from mysql).
function Invoke-CapturedNative {
    param(
        [Parameter(Mandatory = $true)][string]$FilePath,
        [string[]]$ArgumentList = @(),
        [string]$InputText
    )

    $previousPreference = $ErrorActionPreference
    try {
        $ErrorActionPreference = 'Continue'
        $global:LASTEXITCODE = 0
        if ($PSBoundParameters.ContainsKey('InputText')) {
            $output = $InputText | & $FilePath @ArgumentList 2>&1
        } else {
            $output = & $FilePath @ArgumentList 2>&1
        }
        $exitCode = [int]$LASTEXITCODE
        $lines = @()
        foreach ($piece in @($output)) {
            if ($null -eq $piece) { continue }
            if ($piece -is [System.Management.Automation.ErrorRecord]) {
                $lines += $piece.Exception.Message
            } else {
                $lines += "$piece"
            }
        }
        return [pscustomobject]@{ Code = $exitCode; Lines = $lines; Text = ($lines -join "`n") }
    } finally {
        $ErrorActionPreference = $previousPreference
    }
}

function Test-InstalledPayloadManifest {
    $manifestPath = Join-Path $AppRoot 'payload-manifest.json'
    $issues = @()
    if (-not (Test-Path -LiteralPath $manifestPath -PathType Leaf)) { return @("Payload manifest missing: $manifestPath. Re-download the installer.") }
    try { $manifest = Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json -ErrorAction Stop }
    catch { return @("Payload manifest cannot be read: $($_.Exception.Message). Re-download the installer.") }
    foreach ($item in $manifest.files) {
        if ($item.role -ne 'host') { continue }
        if ([IO.Path]::IsPathRooted($item.path) -or $item.path -match '(^|/)\.\.(/|$)') { $issues += "Unsafe manifest path: $($item.path)"; continue }
        $path = Join-Path $AppRoot ($item.path.Replace('/', '\'))
        if (-not (Test-Path -LiteralPath $path -PathType Leaf)) { $issues += "Missing: $($item.path)"; continue }
        $file = Get-Item -LiteralPath $path
        if ([long]$file.Length -ne [long]$item.size) { $issues += "Size mismatch: $($item.path) (expected $($item.size), found $($file.Length))"; continue }
        if ($item.hashOnInstall -and (Get-FileHash -LiteralPath $path -Algorithm SHA256).Hash -ne $item.sha256) { $issues += "SHA-256 mismatch: $($item.path)" }
    }
    return $issues
}
function Get-MySqlScalar {
    param([Parameter(Mandatory = $true)][string]$Sql)

    $result = Invoke-CapturedNative -FilePath $mysqlClient -ArgumentList @(
        '--host=127.0.0.1', "--port=$MysqlPort", '--user=root', '--skip-password',
        '--batch', '--skip-column-names', '-e', $Sql
    )
    if ($result.Code -ne 0) { return $null }
    # mysql.exe may warn on stderr (merged into Text by Invoke-CapturedNative),
    # so accept only a bare numeric line; the value is the last one.
    $value = $result.Text -split "`r?`n" | Where-Object { $_ -match '^\s*-?\d+\s*$' } | Select-Object -Last 1
    if ($null -eq $value) { return $null }
    return $value.Trim()
}

function Start-DcmsService {
    param([Parameter(Mandatory = $true)][string]$Name)

    Write-Step "starting service $Name"
    Start-Service $Name
    $svc = Get-Service $Name
    try {
        $svc.WaitForStatus('Running', '00:01:00')
    } catch {
        $svc.Refresh()
        throw "Service $Name did not reach Running state within 60 seconds (status: $($svc.Status)). See DataRoot\logs and the Windows Event Viewer (System / Service Control Manager)."
    }
    $svc.Refresh()
    if ($svc.Status -ne 'Running') {
        throw "Service $Name is $($svc.Status), expected Running. See DataRoot\logs and the Windows Event Viewer (System / Service Control Manager)."
    }
    Write-Step "service $Name running"
}

# True when the file path is inside the DCMS program folder (AppRoot).
function Test-UnderAppRoot([string]$FilePath) {
    if (-not $FilePath) { return $false }
    $root = $AppRoot.TrimEnd('\') + '\'
    return $FilePath.StartsWith($root, [System.StringComparison]::OrdinalIgnoreCase)
}

# PID of the process that a Windows service is running, or 0.
# Preferred over reading a process ExecutablePath: on this platform the
# elevated installer gets an empty Path/ExecutablePath for LocalSystem
# services, which made the old port check report DCMS's own mysqld/httpd as
# "another program" and exit 1 after a successful install (2026-12-14).
function Get-ServiceProcessId([string]$Name) {
    $svc = Get-CimInstance Win32_Service -Filter "Name='$Name'" -ErrorAction SilentlyContinue
    if ($svc -and $svc.ProcessId -and [int]$svc.ProcessId -gt 0) { return [int]$svc.ProcessId }
    return 0
}

# Returns the process listening on a TCP port (Pid, Name, Path) or $null.
# Path is best-effort: it can be empty for a service process even when the
# process name is readable, so callers must not treat an empty Path as proof
# that the listener belongs to another program.
function Get-PortOwner([int]$LocalPort) {
    $conn = Get-NetTCPConnection -State Listen -LocalPort $LocalPort -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $conn) { return $null }

    $ownerPid = [int]$conn.OwningProcess
    $name = '?'
    $path = $null
    $proc = Get-Process -Id $ownerPid -ErrorAction SilentlyContinue
    if ($proc) {
        $name = $proc.ProcessName
        try { if ($proc.Path) { $path = $proc.Path } } catch { }
    }
    if (-not $path) {
        try {
            $cim = Get-CimInstance Win32_Process -Filter "ProcessId = $ownerPid" -ErrorAction Stop
            if ($cim -and $cim.ExecutablePath) { $path = $cim.ExecutablePath }
        } catch { }
    }
    if (-not $path) {
        try {
            $wmi = Get-WmiObject Win32_Process -Filter "ProcessId = $ownerPid" -ErrorAction Stop
            if ($wmi -and $wmi.ExecutablePath) { $path = $wmi.ExecutablePath }
        } catch { }
    }
    return [pscustomobject]@{ Pid = $ownerPid; Name = $name; Path = $path }
}

function Format-PortOwner($Owner) {
    if (-not $Owner) { return 'nothing is listening' }
    $where = if ($Owner.Path) { $Owner.Path } else { 'executable path not readable' }
    return "PID $($Owner.Pid) ($($Owner.Name)) $where"
}

# Decides whether a listening port is served by the expected DCMS service.
# Service PID match is authoritative; the executable path is a fallback for
# the case where an administrator started the binary by hand.
function Test-DcmsPort {
    param([int]$LocalPort, [string]$ServiceName)

    $owner = Get-PortOwner $LocalPort
    if (-not $owner) {
        return [pscustomobject]@{ Ok = $false; Message = "Port $LocalPort ($ServiceName) is not LISTENING" }
    }
    $servicePid = Get-ServiceProcessId $ServiceName
    if ($servicePid -gt 0 -and $owner.Pid -eq $servicePid) {
        return [pscustomobject]@{ Ok = $true; Message = "port $LocalPort listening: $ServiceName service (PID $($owner.Pid))" }
    }
    if ($owner.Path -and (Test-UnderAppRoot $owner.Path)) {
        return [pscustomobject]@{ Ok = $true; Message = "port $LocalPort listening: $($owner.Name) (PID $($owner.Pid)) $($owner.Path)" }
    }
    return [pscustomobject]@{
        Ok      = $false
        Message = "Port $LocalPort ($ServiceName) is held by another program: $(Format-PortOwner $owner)"
    }
}

function Get-LibreOfficePath {
    $candidates = New-Object System.Collections.Generic.List[string]
    foreach ($base in @($env:ProgramFiles, ${env:ProgramFiles(x86)}, (Join-Path $env:SystemDrive 'Program Files'), (Join-Path $env:SystemDrive 'Program Files (x86)'))) {
        if ($base) { $candidates.Add((Join-Path $base 'LibreOffice\program\soffice.exe')) }
    }
    foreach ($key in @(
            'HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall',
            'HKLM:\SOFTWARE\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall')) {
        if (-not (Test-Path $key)) { continue }
        foreach ($item in (Get-ChildItem $key -ErrorAction SilentlyContinue)) {
            $props = Get-ItemProperty $item.PSPath -ErrorAction SilentlyContinue
            if ($props.DisplayName -like 'LibreOffice*' -and $props.InstallLocation) {
                $candidates.Add((Join-Path $props.InstallLocation 'program\soffice.exe'))
            }
        }
    }
    foreach ($candidate in ($candidates | Select-Object -Unique)) {
        if ($candidate -and (Test-Path -LiteralPath $candidate)) { return $candidate }
    }
    return $null
}

function Get-RerunCommand {
    $parts = @(
        ('powershell -NoProfile -ExecutionPolicy Bypass -File "' + (Join-Path $AppRoot 'host\install-host.ps1') + '"'),
        ('-AppRoot "' + $AppRoot + '"'),
        ('-DataRoot "' + $DataRoot + '"'),
        "-Port $Port",
        "-MysqlPort $MysqlPort"
    )
    if ($LibreOfficeMsi) { $parts += ('-LibreOfficeMsi "' + $LibreOfficeMsi + '"') }
    return ($parts -join ' ')
}

function Test-HostInstallation {
    $failReasons = @()
    foreach ($svcName in @($MysqlService, $ApacheService)) {
        $svcObj = Get-Service -Name $svcName -ErrorAction SilentlyContinue
        if (-not $svcObj) { $failReasons += "Service $svcName not found" }
        elseif ($svcObj.Status -ne 'Running') { $failReasons += "Service $svcName is $($svcObj.Status), expected Running" }
    }
    foreach ($pair in @(@($MysqlPort, $MysqlService), @($Port, $ApacheService))) {
        $portCheck = Test-DcmsPort -LocalPort $pair[0] -ServiceName $pair[1]
        if ($portCheck.Ok) { Write-Step $portCheck.Message } else { $failReasons += $portCheck.Message }
    }
    try {
        $resp = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/" -UseBasicParsing -TimeoutSec 15
        Write-Step "HTTP status from port ${Port}: $($resp.StatusCode)"
    } catch {
        if ($_.Exception.Response) {
            Write-Step "HTTP status from port ${Port}: $([int]$_.Exception.Response.StatusCode)"
        } else {
            $failReasons += "HTTP request to http://127.0.0.1:$Port/ failed: $($_.Exception.Message)"
        }
    }
    return $failReasons
}

# ---------------------------------------------------------------------------
if ($DryRun) {
    Write-Step 'DRY RUN: validating the installed Host payload manifest only; no services or data are changed.'
    $issues = @(Test-InstalledPayloadManifest)
    if ($issues.Count) { $issues | ForEach-Object { Write-Step "FAIL: $_" }; exit 1 }
    Write-Step 'PASS: Host payload manifest and key binary hashes verified.'
    exit 0
}
# Read-only verification mode (no elevation, no changes)
# ---------------------------------------------------------------------------
if ($VerifyOnly) {
    Write-Host "DCMS Host verification"
    Write-Host "  AppRoot:  $AppRoot"
    Write-Host "  DataRoot: $DataRoot"
    $failReasons = Test-HostInstallation
    if ($failReasons.Count -gt 0) {
        Write-Host ''
        Write-Host 'VERIFICATION FAILED:'
        foreach ($reason in $failReasons) { Write-Host "  - $reason" }
        exit 1
    }
    Write-Host ''
    Write-Host 'VERIFICATION PASSED'
    exit 0
}

# ---------------------------------------------------------------------------
# Elevation. Inno Setup already runs this elevated. A manual run from a normal
# PowerShell window relaunches itself elevated instead of half-failing with
# 'Access is denied' from icacls.exe and sc.exe.
# ---------------------------------------------------------------------------
$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    $elevatedArgs = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$PSCommandPath`"")
    foreach ($bound in $PSBoundParameters.GetEnumerator()) {
        if ($null -eq $bound.Value -or "$($bound.Value)" -eq '') { continue }
        $elevatedArgs += "-$($bound.Key)"
        $elevatedArgs += "`"$($bound.Value)`""
    }
    Write-Host 'DCMS Host setup needs Administrator. Relaunching elevated - accept the UAC prompt...'
    try {
        $child = Start-Process -FilePath (Get-Process -Id $PID).Path -ArgumentList $elevatedArgs -Verb RunAs -Wait -PassThru
    } catch {
        Write-Host "ERROR: could not relaunch elevated ($($_.Exception.Message))."
        Write-Host 'Right-click PowerShell -> Run as administrator, then run this script again.'
        exit 2
    }
    $scriptLog = Join-Path (Join-Path $AppRoot 'logs') 'setup-host.log'
    if ($child.ExitCode -ne 0) {
        Write-Host "Host setup failed with exit code $($child.ExitCode)."
        if (Test-Path $scriptLog) {
            Write-Host "--- last 40 lines of $scriptLog ---"
            Get-Content -Path $scriptLog -Tail 40 | ForEach-Object { Write-Host $_ }
        } else {
            Write-Host "No log at $scriptLog"
        }
    } else {
        Write-Host 'Host setup finished successfully.'
    }
    exit $child.ExitCode
}

if (-not (Test-Path $appLogs)) { New-Item -ItemType Directory -Path $appLogs -Force | Out-Null }
Write-Step ''
Write-Step '===== DCMS Host setup started ====='
Write-Step "AppRoot=$AppRoot DataRoot=$DataRoot Port=$Port MysqlPort=$MysqlPort"
Write-Step "64-bit PowerShell process: $([Environment]::Is64BitProcess); ProgramFiles=$env:ProgramFiles"

if (-not (Test-Path $logs)) { New-Item -ItemType Directory -Path $logs -Force | Out-Null }
try {
    Start-Transcript -Path (Join-Path $logs 'install-host.log') -Force | Out-Null
} catch {
    Write-Step "WARNING: could not start transcript: $($_.Exception.Message)"
}

try {

$script:currentStep = '0/10 payload manifest verification'
Write-Step $script:currentStep
$manifestIssues = @(Test-InstalledPayloadManifest)
if ($manifestIssues.Count) { throw ('Payload verification failed; re-download the installer before setup. ' + ($manifestIssues -join '; ')) }
Write-Step 'payload manifest verified'
if ($AppRoot -match '\s') {
    throw "AppRoot contains a space ($AppRoot). Apache mod_fcgid cannot start the PHP handler from a spaced path; install DCMS in a folder such as C:\DCMS."
}

# ---------------------------------------------------------------------------
$script:currentStep = '1/10 folders'
Write-Step $script:currentStep
foreach ($path in @($conf, $logs, $tmpRoot, $dataDir, (Join-Path $DataRoot 'documents'), (Join-Path $DataRoot 'backups'), (Join-Path $conf 'lo-profile'), (Join-Path $tmpRoot 'preview'))) {
    if (-not (Test-Path $path)) { New-Item -ItemType Directory -Path $path -Force | Out-Null }
}
# DataRoot\tmp must exist and LocalSystem must have modify rights — required by mod_fcgid / php-cgi.exe
if (-not (Test-Path $tmpRoot)) { New-Item -ItemType Directory -Path $tmpRoot -Force | Out-Null }
$r = Invoke-CheckedNative -FilePath 'icacls.exe' -ArgumentList @($tmpRoot, '/grant', '*S-1-5-18:(OI)(CI)F', '/T', '/Q')
Write-Step "icacls on tmp exit code: $r"
if ($r -ne 0) { Write-Step "WARNING: icacls on tmp returned $r" }
# The installer payload must contain the runtime it is about to configure.
# www\index.php is deliberately not listed: it is the front-controller loader
# written at step 5, so it cannot exist on a first install.
foreach ($required in @($phpExe, $mysqld, $mysqlClient, $mysqlAdmin, $httpd, (Join-Path $AppRoot 'php\php-cgi.exe'), (Join-Path $AppRoot 'backend\artisan'), (Join-Path $AppRoot 'backend\public\index.php'), (Join-Path $www 'index.html'))) {
    if (-not (Test-Path $required)) {
        throw "Required program file is missing: $required. The installer payload is incomplete; reinstall DCMS or restore that file, then run this script again."
    }
}
# Services run as LocalSystem; make sure SYSTEM keeps full access to the data
# tree even on reinstalls where folders were created by an interactive admin.
$r = Invoke-CheckedNative -FilePath 'icacls.exe' -ArgumentList @($DataRoot, '/grant', '*S-1-5-18:(OI)(CI)F', '/T', '/Q')
Write-Step "icacls exit code: $r"
if ($r -ne 0) { Write-Step "WARNING: icacls returned $r" }

$script:currentStep = '2/10 secrets (created once, reused on update)'
Write-Step $script:currentStep
$keyFile = Join-Path $conf 'app-key.txt'
if (-not (Test-Path $keyFile)) { Set-Content -Path $keyFile -Value ('base64:' + (New-RandomSecret 32)) -NoNewline }
$key = (Get-Content -Raw $keyFile).Trim()
$passwordFile = Join-Path $conf 'db-password.txt'
if (-not (Test-Path $passwordFile)) { Set-Content -Path $passwordFile -Value (New-RandomSecret 18) -NoNewline }
$dbPassword = (Get-Content -Raw $passwordFile).Trim()

$script:currentStep = '3/10 LibreOffice (silent install when missing)'
Write-Step $script:currentStep
$soffice = Get-LibreOfficePath
if (-not $soffice -and $LibreOfficeMsi -eq '') {
    $candidate = Join-Path $PSScriptRoot 'LibreOffice.msi'
    if (Test-Path $candidate) { $LibreOfficeMsi = $candidate }
}
if (-not $soffice -and $LibreOfficeMsi -ne '' -and (Test-Path -LiteralPath $LibreOfficeMsi)) {
    Write-Step "installing LibreOffice silently from $LibreOfficeMsi"
    $msi = Start-Process msiexec.exe -ArgumentList @('/i', """$LibreOfficeMsi""", '/qn', '/norestart') -Wait -PassThru
    Write-Step "msiexec exit code: $($msi.ExitCode)"
    if ($msi.ExitCode -notin @(0, 1638, 3010)) { throw "LibreOffice install failed with exit code $($msi.ExitCode)" }
    for ($i = 0; $i -lt 60 -and -not $soffice; $i++) {
        Start-Sleep -Seconds 2
        $soffice = Get-LibreOfficePath
    }
}
if ($soffice) {
    Write-Step "LibreOffice found: $soffice"
} else {
    Write-Step 'WARNING: LibreOffice is not installed; DOCX/XLSX preview will fall back to unavailable. Install LibreOffice, then run this script again to enable it.'
}

$script:currentStep = '4/10 config templates'
Write-Step $script:currentStep
$pathTokens = @(
    @('@@POC_HOME@@/mysql-data', (To-ForwardSlashes $dataDir)),
    @('@@POC_HOME@@/conf/php.ini', (To-ForwardSlashes (Join-Path $conf 'php.ini'))),
    @('@@POC_HOME@@/apache', (To-ForwardSlashes (Join-Path $AppRoot 'apache'))),
    @('@@POC_HOME@@/php/php-cgi.exe', (To-ForwardSlashes (Join-Path $AppRoot 'php\php-cgi.exe'))),
    @('@@POC_HOME@@/php/ext', (To-ForwardSlashes (Join-Path $AppRoot 'php\ext'))),
    @('@@POC_HOME@@/php', (To-ForwardSlashes (Join-Path $AppRoot 'php'))),
    @('@@POC_HOME@@/mysql', (To-ForwardSlashes (Join-Path $AppRoot 'mysql'))),
    @('@@POC_HOME@@/www', (To-ForwardSlashes $www)),
    @('@@POC_HOME@@/conf', (To-ForwardSlashes $conf)),
    @('@@POC_HOME@@/logs', (To-ForwardSlashes $logs)),
    @('@@POC_HOME@@/tmp', (To-ForwardSlashes $tmpRoot)),
    @('@@POC_HOME@@', (To-ForwardSlashes $DataRoot))
)
$tokens = @{
    '@@PORT@@'         = "$Port"
    '@@MYSQL_PORT@@'   = "$MysqlPort"
    '@@BIND_ADDRESS@@' = $BindAddress
    '@@APP_KEY@@'      = $key
    '@@DB_NAME@@'      = $DbName
    '@@DB_USER@@'      = $DbUser
    '@@DB_PASSWORD@@'  = $dbPassword
    '@@SYSTEM_ROOT@@'  = (To-ForwardSlashes $env:SystemRoot)
    '@@WINDIR@@'       = (To-ForwardSlashes $env:windir)
    '@@TEMP_DIR@@'     = (To-ForwardSlashes (Join-Path $DataRoot 'tmp'))
    '@@TMP_DIR@@'      = (To-ForwardSlashes (Join-Path $DataRoot 'tmp'))
    '@@SYSTEM32@@'     = (To-ForwardSlashes (Join-Path $env:SystemRoot 'System32'))
    '@@COMSPEC@@'      = (To-ForwardSlashes $env:ComSpec)
}
$generated = @{
    'httpd.conf.template' = 'httpd.conf'
    'php.ini.template'    = 'php.ini'
    'my.ini.template'     = 'my.ini'
}
# Templates ship beside the installed script ({app}\host). Prefer the AppRoot
# copy so a script run from the source tree still configures that AppRoot.
$templateDir = $PSScriptRoot
if (Test-Path (Join-Path $AppRoot 'host\httpd.conf.template')) {
    $templateDir = Join-Path $AppRoot 'host'
}
foreach ($pair in $generated.GetEnumerator()) {
    $template = Join-Path $templateDir $pair.Key
    if (-not (Test-Path $template)) { throw "Config template is missing: $template" }
    $text = Get-Content -Raw $template
    foreach ($pair2 in $pathTokens) {
        $text = $text.Replace($pair2[0], $pair2[1])
    }
    foreach ($token in $tokens.GetEnumerator()) {
        $text = $text.Replace($token.Key, $token.Value)
    }
    if ($pair.Value -eq 'httpd.conf' -and $soffice) {
        $setEnv = @(
            "    SetEnv DOCUMENT_PREVIEW_LIBREOFFICE_PATH `"$(To-ForwardSlashes $soffice)`"",
            "    SetEnv DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE `"$(To-ForwardSlashes (Join-Path $conf 'lo-profile'))`"",
            "    SetEnv DOCUMENT_PREVIEW_TEMP_PATH `"$(To-ForwardSlashes (Join-Path $tmpRoot 'preview'))`""
        ) -join "`n"
        $text = $text.Replace('</Directory>', $setEnv + "`n</Directory>")
    }
    Set-Content -Path (Join-Path $conf $pair.Value) -Value $text -Encoding ASCII
    Write-Step "wrote $(Join-Path $conf $pair.Value)"
}

$script:currentStep = '0b/10 runtime preflight'
Write-Step $script:currentStep
$runtimeEnv = @{
    SystemRoot=$env:SystemRoot; windir=$env:windir; TEMP=$tmpRoot; TMP=$tmpRoot
    PHPRC=$conf; PATH="$AppRoot\php;$env:SystemRoot\System32;$env:SystemRoot"; COMSPEC=$env:ComSpec
}
$savedRuntimeEnv=@{}
foreach($name in $runtimeEnv.Keys){$savedRuntimeEnv[$name]=[Environment]::GetEnvironmentVariable($name,'Process')}
try {
    foreach($name in $runtimeEnv.Keys){[Environment]::SetEnvironmentVariable($name,$runtimeEnv[$name],'Process')}
    $runtimeChecks = @(
        [pscustomobject]@{ File=$phpCgiExe; Arguments=@('-v') },
        [pscustomobject]@{ File=$phpCgiExe; Arguments=@('-m') },
        [pscustomobject]@{ File=$mysqld; Arguments=@('--version') },
        [pscustomobject]@{ File=$httpd; Arguments=@('-t','-f',(Join-Path $conf 'httpd.conf')) }
    )
    foreach($runtimeCheck in $runtimeChecks) {
        $check=Invoke-CapturedNative -FilePath $runtimeCheck.File -ArgumentList $runtimeCheck.Arguments
        foreach($line in $check.Lines){Write-Step $line}
        if($check.Code -ne 0){throw "Runtime preflight failed: $($runtimeCheck.File) $($runtimeCheck.Arguments -join ' ') returned $($check.Code)"}
    }
} finally {
    foreach($name in $savedRuntimeEnv.Keys){[Environment]::SetEnvironmentVariable($name,$savedRuntimeEnv[$name],'Process')}
}
Write-Step 'php-cgi, MySQL, and Apache runtime preflight passed'
$script:currentStep = '5/10 front-controller loader'
Write-Step $script:currentStep
$loader = @"
<?php
// DCMS Host front-controller loader (generated by install-host.ps1).
// Runs the real Laravel entry point installed under the app folder.
require '$(To-ForwardSlashes (Join-Path $AppRoot 'backend\public\index.php'))';
"@
Set-Content -Path (Join-Path $www 'index.php') -Value $loader -Encoding ASCII

$script:currentStep = '6/10 MySQL data directory (initialize when missing)'
Write-Step $script:currentStep
$initialized = (Test-Path (Join-Path $dataDir 'mysql'))
if (-not $initialized) {
    # A data folder without the 'mysql' system schema is not a valid database
    # (for example a killed first initialization). mysqld refuses to
    # initialize into a non-empty folder, so clear the leftovers.
    $leftovers = @(Get-ChildItem -Path $dataDir -Force -ErrorAction SilentlyContinue)
    if ($leftovers.Count -gt 0) {
        Write-Step "WARNING: data folder $dataDir has no MySQL system schema; clearing $($leftovers.Count) leftover item(s) before initializing"
        $leftovers | Remove-Item -Recurse -Force
    }
    $code = Invoke-CheckedNative -FilePath $mysqld -ArgumentList @("--defaults-file=$(Join-Path $conf 'my.ini')", '--initialize-insecure', '--console')
    if ($code -ne 0) { throw "mysqld --initialize-insecure failed with $code" }
} else {
    Write-Step 'existing MySQL data directory found; skipping initialization'
}

Write-Step 'Testing httpd.conf'
$httpdConf = Join-Path $conf 'httpd.conf'
$r = Invoke-CheckedNative -FilePath $httpd -ArgumentList @('-t', '-f', $httpdConf)
if ($r -ne 0) { throw "httpd -t -f $httpdConf failed with exit code $r (see the lines above)" }
Write-Step 'httpd.conf test passed'

$script:currentStep = '7/10 services (reinstalling DCMSMySQL / DCMSApache)'
Write-Step $script:currentStep
# Stop and remove existing DCMS services, then any stale DCMS processes
# (only processes whose program is inside AppRoot are touched).
foreach ($svcName in @($ApacheService, $MysqlService)) {
    $existing = Get-Service -Name $svcName -ErrorAction SilentlyContinue
    if ($existing) {
        Write-Step "stopping existing service $svcName"
        if ($existing.Status -ne 'Stopped') {
            Stop-Service -Name $svcName -Force -ErrorAction SilentlyContinue
            try { $existing.WaitForStatus('Stopped', '00:00:30') } catch { Write-Step "WARNING: service $svcName did not stop in 30 seconds" }
        }
        $r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('delete', $svcName)
        Write-Step "sc.exe delete $svcName exit code: $r"
    }
}
for ($i = 0; $i -lt 15; $i++) {
    $left = @(Get-Service -Name $MysqlService, $ApacheService -ErrorAction SilentlyContinue)
    if ($left.Count -eq 0) { break }
    Start-Sleep -Seconds 2
}
foreach ($proc in @(Get-Process -Name 'mysqld', 'httpd', 'php-cgi', 'php' -ErrorAction SilentlyContinue)) {
    $procPath = $null
    try { $procPath = $proc.Path } catch { }
    if (Test-UnderAppRoot $procPath) {
        Write-Step "stopping stale DCMS process $($proc.ProcessName) (PID $($proc.Id))"
        Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
    }
}
Start-Sleep -Seconds 2

# Port conflicts: anything still listening now is not ours.
foreach ($check in @(@($MysqlPort, 'MySQL'), @($Port, 'web server'))) {
    $owner = Get-PortOwner $check[0]
    if ($owner) {
        throw "Port $($check[0]) ($($check[1])) is already in use by $(Format-PortOwner $owner). Stop that program or choose another port, then run install-host.ps1 again."
    }
}

# A service that sc.exe just deleted can stay "marked for deletion" for a few
# seconds while its handles close; a retry turns that into a successful
# reinstall instead of a hard failure.
function Install-DcmsService {
    param([Parameter(Mandatory = $true)][scriptblock]$Install, [Parameter(Mandatory = $true)][string]$Label)

    for ($attempt = 1; $attempt -le 6; $attempt++) {
        $code = & $Install
        if ($code -eq 0) { return }
        Write-Step "installing $Label failed with exit code $code (attempt $attempt of 6)"
        if ($attempt -lt 6) { Start-Sleep -Seconds 5 }
    }
    throw "installing $Label failed after 6 attempts; see the lines above and DataRoot\logs\mysql-error.log"
}

Write-Step 'installing MySQL service'
Install-DcmsService -Label $MysqlService -Install { Invoke-CheckedNative -FilePath $mysqld -ArgumentList @('--install', $MysqlService, "--defaults-file=$(Join-Path $conf 'my.ini')") }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('config', $MysqlService, 'start=', 'auto')
if ($r -ne 0) { Write-Step "WARNING: sc.exe config $MysqlService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('failure', $MysqlService, 'reset=', '86400', 'actions=', 'restart/5000/restart/10000/restart/30000')
if ($r -ne 0) { Write-Step "WARNING: sc.exe failure $MysqlService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('description', $MysqlService, 'DCMS MySQL 8.4 (separate program, own data folder)')
if ($r -ne 0) { Write-Step "WARNING: sc.exe description $MysqlService returned $r" }

Write-Step 'installing Apache service'
Install-DcmsService -Label $ApacheService -Install { Invoke-CheckedNative -FilePath $httpd -ArgumentList @('-k', 'install', '-n', $ApacheService, '-f', $httpdConf) }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('config', $ApacheService, 'start=', 'auto')
if ($r -ne 0) { Write-Step "WARNING: sc.exe config $ApacheService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('failure', $ApacheService, 'reset=', '86400', 'actions=', 'restart/5000/restart/10000/restart/30000')
if ($r -ne 0) { Write-Step "WARNING: sc.exe failure $ApacheService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('description', $ApacheService, 'DCMS Host web server (Apache 2.4 + mod_fcgid + PHP 8.5)')
if ($r -ne 0) { Write-Step "WARNING: sc.exe description $ApacheService returned $r" }

Write-Step "firewall rule for port $Port (private profile)"
Get-NetFirewallRule -DisplayName 'DCMS Host' -ErrorAction SilentlyContinue | Remove-NetFirewallRule -ErrorAction SilentlyContinue
try {
    New-NetFirewallRule -DisplayName 'DCMS Host' -Direction Inbound -Action Allow -Protocol TCP -LocalPort $Port -Profile Private | Out-Null
} catch {
    # The Host works on this PC without the rule; only other LAN PCs need it.
    Write-Step "WARNING: could not create the private-profile firewall rule for port ${Port}: $($_.Exception.Message)"
}

$script:currentStep = '8/10 starting MySQL and creating the database/login'
Write-Step $script:currentStep
Start-DcmsService -Name $MysqlService
# First start: root has an empty password (--initialize-insecure), so no
# password is sent. The application login is created below.
$pingOk = $false
for ($i = 0; $i -lt 60 -and -not $pingOk; $i++) {
    Start-Sleep -Seconds 2
    $pingCode = Invoke-CheckedNative -FilePath $mysqlAdmin -ArgumentList @('--host=127.0.0.1', "--port=$MysqlPort", '--user=root', '--skip-password', 'ping')
    if ($pingCode -eq 0) { $pingOk = $true }
}
if (-not $pingOk) {
    $errLog = Join-Path $logs 'mysql-error.log'
    if (Test-Path $errLog) {
        Write-Step '--- last lines of mysql-error.log ---'
        Get-Content $errLog -Tail 40 | ForEach-Object { Write-Step $_ }
    }
    throw 'MySQL did not answer ping within 120 seconds after start'
}
$sql = "CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;`nCREATE USER IF NOT EXISTS '$DbUser'@'127.0.0.1' IDENTIFIED BY '$dbPassword';`nALTER USER '$DbUser'@'127.0.0.1' IDENTIFIED BY '$dbPassword';`nGRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'127.0.0.1';`nFLUSH PRIVILEGES;`n"
$code = Invoke-CheckedNative -FilePath $mysqlClient -ArgumentList @('--host=127.0.0.1', "--port=$MysqlPort", '--user=root', '--skip-password') -InputText $sql
if ($code -ne 0) { throw "mysql client failed with exit code $code" }

$script:currentStep = '9/10 migrations and reference seed (first install only for the seed)'
Write-Step $script:currentStep
$env:PHPRC = Join-Path $conf 'php.ini'
$env:APP_ENV = 'production'
$env:APP_KEY = $key
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = "$MysqlPort"
$env:DB_DATABASE = $DbName
$env:DB_USERNAME = $DbUser
$env:DB_PASSWORD = $dbPassword
$env:SESSION_DRIVER = 'database'
$env:CACHE_STORE = 'file'
$env:QUEUE_CONNECTION = 'sync'
$env:LOG_CHANNEL = 'single'
# Laravel needs these folders. The payload build excludes caches and logs, so
# create them here and let SYSTEM (Apache/PHP) and Administrators write to them.
$backendRoot = Join-Path $AppRoot 'backend'
foreach ($rel in @('bootstrap\cache', 'storage\app', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs')) {
    $dir = Join-Path $backendRoot $rel
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
}
foreach ($rel in @('bootstrap\cache', 'storage')) {
    $r = Invoke-CheckedNative -FilePath 'icacls.exe' -ArgumentList @((Join-Path $backendRoot $rel), '/grant', '*S-1-5-18:(OI)(CI)F', '*S-1-5-32-544:(OI)(CI)F', '/T', '/Q')
    if ($r -ne 0) { Write-Step "WARNING: icacls on $rel returned $r" }
}
Push-Location $backendRoot
try {
    $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'migrate', '--force', '--no-interaction')
    if ($code -ne 0) { throw "artisan migrate failed with exit code $code" }

    $seededMarker = Join-Path $conf '.seeded'
    $needsSeed = $true
    if (Test-Path $seededMarker) {
        # Reuse the existing install, but do not trust the marker on its own:
        # a wiped/empty database (roles or default administrator missing) must
        # be seeded again or the Host would start without sign-in accounts.
        $roleCount = Get-MySqlScalar ('SELECT COUNT(*) FROM `' + $DbName + '`.roles;')
        $adminCount = Get-MySqlScalar ('SELECT COUNT(*) FROM `' + $DbName + '`.users WHERE is_default_admin = 1;')
        if ($null -ne $roleCount -and $null -ne $adminCount -and [int]$roleCount -gt 0 -and [int]$adminCount -gt 0) {
            $needsSeed = $false
        } else {
            Write-Step "reference data is missing (roles=$roleCount, default administrator=$adminCount); seeding again"
        }
    }

    if ($needsSeed) {
        $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'db:seed', '--force', '--no-interaction')
        if ($code -ne 0) { throw "artisan db:seed failed with exit code $code" }
        Set-Content -Path $seededMarker -Value (Get-Date -Format o) -NoNewline
        Write-Step 'reference data seeded (roles/permissions and the default administrator)'
    } else {
        Write-Step 'existing install: reference data already present'
        # Idempotent and never resets an existing account or edited role names;
        # repairs the case where only the default administrator row is gone.
        $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'db:seed', '--class=DefaultAdministratorSeeder', '--force', '--no-interaction')
        if ($code -ne 0) { throw "artisan db:seed DefaultAdministratorSeeder failed with exit code $code" }
    }
} finally {
    Pop-Location
}

# ------

# ---------------------------------------------------------------------------
# 10/10 starting Apache and probing health
# ---------------------------------------------------------------------------
$script:currentStep = '10/10 starting Apache and probing health'
Write-Step $script:currentStep
Start-DcmsService -Name $ApacheService

$healthy = $false
$lastHttpStatus = 'unknown'
for ($i = 0; $i -lt 30 -and -not $healthy; $i++) {
    Start-Sleep -Seconds 2
    try {
        $health = Invoke-RestMethod -Uri "http://127.0.0.1:$Port/api/health" -TimeoutSec 10
        if ($health.status -eq 'ok') { $healthy = $true }
    } catch {
        if ($_.Exception.Response) {
            $lastHttpStatus = $_.Exception.Response.StatusCode.value__
        }
    }
}
if (-not $healthy) {
    # Surface the real reason: dump the last lines of the Apache error log
    # and the HTTP status so the user sees what actually failed.
    $apacheErrorLog = Join-Path $DataRoot 'logs\apache-error.log'
    $logLines = @()
    if (Test-Path $apacheErrorLog) {
        $allLines = Get-Content $apacheErrorLog
        $logLines = $allLines[-20..-1]
    }
    $logText = $logLines -join "`n"
    $statusInfo = if ($lastHttpStatus -ne 'unknown') { "HTTP status: $lastHttpStatus" } else { 'HTTP status: unknown' }
    $msg = "DCMS health endpoint did not answer after starting Apache ($statusInfo)."
    if ($logText) {
        $msg += "`nLast 20 lines of Apache error log:`n$logText"
        # Also write to the setup log so the user can see it on rerun
        $setupHostLog = Join-Path (Join-Path $AppRoot 'logs') 'setup-host.log'
        Add-Content -Path $setupHostLog -Value ($(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + " $msg") -Encoding UTF8
    }
    throw $msg
}

# ---------------------------------------------------------------------------
# Final verification: both services Running, both ports listening (by the
# DCMS services), and the web server answers.
# ---------------------------------------------------------------------------
$script:currentStep = 'final verification'
Write-Step $script:currentStep
$failReasons = Test-HostInstallation

if ($failReasons.Count -gt 0) {
    Write-Step ('Installation final verification FAILED: ' + ($failReasons -join '; '))
    throw ('Final verification failed: ' + ($failReasons -join '; '))
}
Write-Step 'Final verification passed'

Write-Step ''
Write-Step "DCMS Host ready: http://127.0.0.1:$Port/"
Write-Step 'Sign in as admin with the initial password (1234) and change it immediately.'
Write-Step "Logs: $logs and $scriptLog"
Write-Step '===== DCMS Host setup finished successfully ====='
try { Stop-Transcript | Out-Null } catch { }
exit 0

} catch {
    Write-Step ''
    Write-Step "HOST SETUP FAILED at step: $($script:currentStep)"
    Write-Step "Reason: $($_.Exception.Message)"
    Write-Step "Log: $scriptLog"
    Write-Step "Full console transcript: $(Join-Path $logs 'install-host.log')"
    Write-Step "Rerun as Administrator: $(Get-RerunCommand)"
    Write-Step 'Existing data and secrets were kept; rerunning reuses them and repairs the failed step.'
    Write-Step '===== DCMS Host setup failed ====='
    try { Stop-Transcript | Out-Null } catch { }
    exit 1
}
