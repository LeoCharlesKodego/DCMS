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

    Exit code: 0 = Host ready, non-zero = failed (reason is in the log).
#>
param(
    [string]$AppRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path,
    [string]$DataRoot = 'C:\DCMS-Data',
    [int]$Port = 8800,
    [int]$MysqlPort = 3307,
    [string]$BindAddress = '0.0.0.0',
    [string]$DbName = 'dcms',
    [string]$DbUser = 'dcms',
    [string]$LibreOfficeMsi = '',
    [string]$MysqlService = 'DCMSMySQL',
    [string]$ApacheService = 'DCMSApache'
)

$ErrorActionPreference = 'Stop'

# ---------------------------------------------------------------------------
# Paths (defined once, before any use)
# ---------------------------------------------------------------------------
$conf        = Join-Path $DataRoot 'conf'
$logs        = Join-Path $DataRoot 'logs'
$tmpRoot     = Join-Path $DataRoot 'tmp'
$dataDir     = Join-Path $DataRoot 'database'
$www         = Join-Path $AppRoot 'www'
$phpExe      = Join-Path $AppRoot 'php\php.exe'
$mysqld      = Join-Path $AppRoot 'mysql\bin\mysqld.exe'
$mysqlClient = Join-Path $AppRoot 'mysql\bin\mysql.exe'
$mysqlAdmin  = Join-Path $AppRoot 'mysql\bin\mysqladmin.exe'
$httpd       = Join-Path $AppRoot 'apache\bin\httpd.exe'

# Everything below is also transcribed to DataRoot\logs\install-host.log so a
# failed Host configure step is diagnosable after the fact. The logs folder
# must exist before the transcript starts.
# The steps below register Windows services and change ACLs, so the script must
# run elevated. Inno Setup already runs it from its elevated process. A manual
# run from a normal PowerShell window relaunches itself elevated instead of
# half-failing with 'Access is denied' from icacls.exe and sc.exe (which left
# the old services running and then aborted on the busy MySQL port).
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
    if ($child.ExitCode -ne 0) {
        # The elevated window is gone by now; show the reason here as well.
        $scriptLog = Join-Path (Join-Path $DataRoot 'logs') 'install-host.log'
        Write-Host "Host setup failed with exit code $($child.ExitCode)."
        if (Test-Path $scriptLog) {
            Write-Host "--- last 30 lines of $scriptLog ---"
            Get-Content -Path $scriptLog -Tail 30 | ForEach-Object { Write-Host $_ }
        } else {
            Write-Host "No log at $scriptLog"
        }
    } else {
        Write-Host 'Host setup finished successfully.'
    }
    exit $child.ExitCode
}

if (-not (Test-Path $logs)) { New-Item -ItemType Directory -Path $logs -Force | Out-Null }
try {
    Start-Transcript -Path (Join-Path $logs 'install-host.log') -Force | Out-Null
} catch {
    Write-Host "WARNING: could not start transcript: $($_.Exception.Message)"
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
        foreach ($piece in @($output)) {
            if ($null -eq $piece) { continue }
            if ($piece -is [System.Management.Automation.ErrorRecord]) {
                Write-Host $piece.Exception.Message
            } else {
                Write-Host "$piece"
            }
        }
        return $exitCode
    } finally {
        $ErrorActionPreference = $previousPreference
    }
}

function Start-DcmsService {
    param([Parameter(Mandatory = $true)][string]$Name)

    Write-Host "starting service $Name"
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
    Write-Host "service $Name running"
}

# True when the file path is inside the DCMS program folder (AppRoot).
function Test-UnderAppRoot([string]$FilePath) {
    if (-not $FilePath) { return $false }
    $root = $AppRoot.TrimEnd('\') + '\'
    return $FilePath.StartsWith($root, [System.StringComparison]::OrdinalIgnoreCase)
}

# Returns the process listening on a TCP port (Pid, Name, Path) or $null.
function Get-PortOwner([int]$LocalPort) {
    $conn = Get-NetTCPConnection -State Listen -LocalPort $LocalPort -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $conn) { return $null }
    $name = '?'
    $path = $null
    try {
        $proc = Get-Process -Id $conn.OwningProcess -ErrorAction Stop
        $name = $proc.ProcessName
        $path = $proc.Path
    } catch { }
    return [pscustomobject]@{ Pid = $conn.OwningProcess; Name = $name; Path = $path }
}

# ---------------------------------------------------------------------------
Write-Host '1/10 folders'
foreach ($path in @($conf, $logs, $tmpRoot, $dataDir, (Join-Path $DataRoot 'documents'), (Join-Path $DataRoot 'backups'), (Join-Path $conf 'lo-profile'), (Join-Path $tmpRoot 'preview'))) {
    if (-not (Test-Path $path)) { New-Item -ItemType Directory -Path $path -Force | Out-Null }
}
# Services run as LocalSystem; make sure SYSTEM keeps full access to the data
# tree even on reinstalls where folders were created by an interactive admin.
$r = Invoke-CheckedNative -FilePath 'icacls.exe' -ArgumentList @($DataRoot, '/grant', '*S-1-5-18:(OI)(CI)F', '/T', '/Q')
Write-Host "icacls exit code: $r"
if ($r -ne 0) { Write-Warning "icacls returned $r" }

Write-Host '2/10 secrets (created once, reused on update)'
$keyFile = Join-Path $conf 'app-key.txt'
if (-not (Test-Path $keyFile)) { Set-Content -Path $keyFile -Value ('base64:' + (New-RandomSecret 32)) -NoNewline }
$key = (Get-Content -Raw $keyFile).Trim()
$passwordFile = Join-Path $conf 'db-password.txt'
if (-not (Test-Path $passwordFile)) { Set-Content -Path $passwordFile -Value (New-RandomSecret 18) -NoNewline }
$dbPassword = (Get-Content -Raw $passwordFile).Trim()

Write-Host '3/10 LibreOffice (silent install when missing)'
$sofficeCandidates = @(
    (Join-Path $env:ProgramFiles 'LibreOffice\program\soffice.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'LibreOffice\program\soffice.exe')
)
$soffice = $sofficeCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $soffice -and $LibreOfficeMsi -eq '') {
    $candidate = Join-Path $PSScriptRoot 'LibreOffice.msi'
    if (Test-Path $candidate) { $LibreOfficeMsi = $candidate }
}
if (-not $soffice -and $LibreOfficeMsi -ne '' -and (Test-Path $LibreOfficeMsi)) {
    Write-Host "installing LibreOffice silently from $LibreOfficeMsi"
    $msi = Start-Process msiexec.exe -ArgumentList @('/i', """$LibreOfficeMsi""", '/qn', '/norestart') -Wait -PassThru
    Write-Host "msiexec exit code: $($msi.ExitCode)"
    if ($msi.ExitCode -notin @(0, 3010)) { throw "LibreOffice install failed with exit code $($msi.ExitCode)" }
    for ($i = 0; $i -lt 60 -and -not $soffice; $i++) {
        $soffice = $sofficeCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
        if (-not $soffice) { Start-Sleep -Seconds 2 }
    }
}
if ($soffice) {
    Write-Host "LibreOffice found: $soffice"
} else {
    Write-Host 'WARNING: LibreOffice not found and no MSI supplied; DOCX/XLSX preview will fall back to unavailable.'
}

Write-Host '4/10 config templates'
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
}
$generated = @{
    'httpd.conf.template' = 'httpd.conf'
    'php.ini.template'    = 'php.ini'
    'my.ini.template'     = 'my.ini'
}
foreach ($pair in $generated.GetEnumerator()) {
    $template = Join-Path $PSScriptRoot $pair.Key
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
    Write-Host "wrote $(Join-Path $conf $pair.Value)"
}

Write-Host '5/10 front-controller loader'
$loader = @"
<?php
// DCMS Host front-controller loader (generated by install-host.ps1).
// Runs the real Laravel entry point installed under the app folder.
require '$(To-ForwardSlashes (Join-Path $AppRoot 'backend\public\index.php'))';
"@
Set-Content -Path (Join-Path $www 'index.php') -Value $loader -Encoding ASCII

Write-Host '6/10 MySQL data directory (initialize when missing)'
$initialized = (Test-Path (Join-Path $dataDir 'mysql'))
if (-not $initialized) {
    # A data folder without the 'mysql' system schema is not a valid database
    # (for example a killed first initialization). mysqld refuses to
    # initialize into a non-empty folder, so clear the leftovers.
    $leftovers = @(Get-ChildItem -Path $dataDir -Force -ErrorAction SilentlyContinue)
    if ($leftovers.Count -gt 0) {
        Write-Warning "data folder $dataDir has no MySQL system schema; clearing $($leftovers.Count) leftover item(s) before initializing"
        $leftovers | Remove-Item -Recurse -Force
    }
    $code = Invoke-CheckedNative -FilePath $mysqld -ArgumentList @("--defaults-file=$(Join-Path $conf 'my.ini')", '--initialize-insecure', '--console')
    if ($code -ne 0) { throw "mysqld --initialize-insecure failed with $code" }
} else {
    Write-Host 'existing MySQL data directory found; skipping initialization'
}

Write-Host 'Testing httpd.conf'
$httpdConf = Join-Path $conf 'httpd.conf'
$r = Invoke-CheckedNative -FilePath $httpd -ArgumentList @('-t', '-f', $httpdConf)
if ($r -ne 0) { throw "httpd -t -f $httpdConf failed with exit code $r (see the lines above)" }
Write-Host 'httpd.conf test passed'

Write-Host '7/10 services (reinstalling DCMSMySQL / DCMSApache)'
# Stop and remove existing DCMS services, then any stale DCMS processes
# (only processes whose program is inside AppRoot are touched).
foreach ($svcName in @($ApacheService, $MysqlService)) {
    $existing = Get-Service -Name $svcName -ErrorAction SilentlyContinue
    if ($existing) {
        Write-Host "stopping existing service $svcName"
        if ($existing.Status -ne 'Stopped') {
            Stop-Service -Name $svcName -Force -ErrorAction SilentlyContinue
            try { $existing.WaitForStatus('Stopped', '00:00:30') } catch { Write-Warning "service $svcName did not stop in 30 seconds" }
        }
        $r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('delete', $svcName)
        Write-Host "sc.exe delete $svcName exit code: $r"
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
        Write-Warning "stopping stale DCMS process $($proc.ProcessName) (PID $($proc.Id))"
        Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
    }
}
Start-Sleep -Seconds 2

# Port conflicts: anything still listening now is not ours.
foreach ($check in @(@($MysqlPort, 'MySQL'), @($Port, 'web server'))) {
    $owner = Get-PortOwner $check[0]
    if ($owner) {
        throw "Port $($check[0]) ($($check[1])) is already in use by PID $($owner.Pid) ($($owner.Name)) $($owner.Path). Stop that program or choose another port, then run install-host.ps1 again."
    }
}

Write-Host 'installing MySQL service'
$r = Invoke-CheckedNative -FilePath $mysqld -ArgumentList @('--install', $MysqlService, "--defaults-file=$(Join-Path $conf 'my.ini')")
if ($r -ne 0) { throw "installing $MysqlService failed with exit code $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('config', $MysqlService, 'start=', 'auto')
if ($r -ne 0) { Write-Warning "sc.exe config $MysqlService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('failure', $MysqlService, 'reset=', '86400', 'actions=', 'restart/5000/restart/10000/restart/30000')
if ($r -ne 0) { Write-Warning "sc.exe failure $MysqlService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('description', $MysqlService, 'DCMS MySQL 8.4 (separate program, own data folder)')
if ($r -ne 0) { Write-Warning "sc.exe description $MysqlService returned $r" }

Write-Host 'installing Apache service'
$r = Invoke-CheckedNative -FilePath $httpd -ArgumentList @('-k', 'install', '-n', $ApacheService, '-f', $httpdConf)
if ($r -ne 0) { throw "installing $ApacheService failed with exit code $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('config', $ApacheService, 'start=', 'auto')
if ($r -ne 0) { Write-Warning "sc.exe config $ApacheService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('failure', $ApacheService, 'reset=', '86400', 'actions=', 'restart/5000/restart/10000/restart/30000')
if ($r -ne 0) { Write-Warning "sc.exe failure $ApacheService returned $r" }
$r = Invoke-CheckedNative -FilePath 'sc.exe' -ArgumentList @('description', $ApacheService, 'DCMS Host web server (Apache 2.4 + mod_fcgid + PHP 8.5)')
if ($r -ne 0) { Write-Warning "sc.exe description $ApacheService returned $r" }

Write-Host "firewall rule for port $Port (private profile)"
Get-NetFirewallRule -DisplayName 'DCMS Host' -ErrorAction SilentlyContinue | Remove-NetFirewallRule -ErrorAction SilentlyContinue
New-NetFirewallRule -DisplayName 'DCMS Host' -Direction Inbound -Action Allow -Protocol TCP -LocalPort $Port -Profile Private | Out-Null

Write-Host '8/10 starting MySQL and creating the database/login'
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
        Write-Host '--- last lines of mysql-error.log ---'
        Get-Content $errLog -Tail 40 | ForEach-Object { Write-Host $_ }
    }
    throw 'MySQL did not answer ping within 120 seconds after start'
}
$sql = "CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;`nCREATE USER IF NOT EXISTS '$DbUser'@'127.0.0.1' IDENTIFIED BY '$dbPassword';`nALTER USER '$DbUser'@'127.0.0.1' IDENTIFIED BY '$dbPassword';`nGRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'127.0.0.1';`nFLUSH PRIVILEGES;`n"
$code = Invoke-CheckedNative -FilePath $mysqlClient -ArgumentList @('--host=127.0.0.1', "--port=$MysqlPort", '--user=root', '--skip-password') -InputText $sql
if ($code -ne 0) { throw "mysql client failed with exit code $code" }

Write-Host '9/10 migrations and reference seed (first install only for the seed)'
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
    if ($r -ne 0) { Write-Warning "icacls on $rel returned $r" }
}
Push-Location $backendRoot
try {
    $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'migrate', '--force', '--no-interaction')
    if ($code -ne 0) { throw "artisan migrate failed with exit code $code" }
    $seededMarker = Join-Path $conf '.seeded'
    if (-not (Test-Path $seededMarker)) {
        $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'db:seed', '--force', '--no-interaction')
        if ($code -ne 0) { throw "artisan db:seed failed with exit code $code" }
        $code = Invoke-CheckedNative -FilePath $phpExe -ArgumentList @('artisan', 'db:seed', '--class=ReferenceDataSeeder', '--force', '--no-interaction')
        if ($code -ne 0) { throw "artisan db:seed ReferenceDataSeeder failed with exit code $code" }
        Set-Content -Path $seededMarker -Value (Get-Date -Format o) -NoNewline
    }
} finally {
    Pop-Location
}

Write-Host '10/10 starting Apache and probing health'
Start-DcmsService -Name $ApacheService
$healthy = $false
for ($i = 0; $i -lt 10 -and -not $healthy; $i++) {
    Start-Sleep -Seconds 2
    try {
        $health = Invoke-RestMethod -Uri "http://127.0.0.1:$Port/api/health" -TimeoutSec 10
        if ($health.status -eq 'ok') { $healthy = $true }
    } catch {
        # keep trying until the loop ends
    }
}
if (-not $healthy) { throw 'DCMS health endpoint did not answer after starting Apache; see logs in DataRoot\logs' }

# ---------------------------------------------------------------------------
# Final verification: both services Running, both ports listening (by DCMS
# programs, not by something else), and the web server answers.
# ---------------------------------------------------------------------------
Write-Host 'Final verification'
$failReasons = @()
foreach ($svcName in @($MysqlService, $ApacheService)) {
    $svcObj = Get-Service -Name $svcName -ErrorAction SilentlyContinue
    if (-not $svcObj) { $failReasons += "Service $svcName not found" }
    elseif ($svcObj.Status -ne 'Running') { $failReasons += "Service $svcName is $($svcObj.Status), expected Running" }
}
foreach ($p in @($MysqlPort, $Port)) {
    $owner = Get-PortOwner $p
    if (-not $owner) {
        $failReasons += "Port $p is not LISTENING"
    } elseif (-not (Test-UnderAppRoot $owner.Path)) {
        $failReasons += "Port $p is held by another program: PID $($owner.Pid) $($owner.Name) $($owner.Path)"
    } else {
        Write-Host "port $p listening: $($owner.Name) (PID $($owner.Pid))"
    }
}
try {
    $resp = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/" -UseBasicParsing -TimeoutSec 15
    Write-Host "HTTP status from port ${Port}: $($resp.StatusCode)"
} catch {
    if ($_.Exception.Response) {
        Write-Host "HTTP status from port ${Port}: $([int]$_.Exception.Response.StatusCode)"
    } else {
        $failReasons += "HTTP request to http://127.0.0.1:$Port/ failed: $($_.Exception.Message)"
    }
}

if ($failReasons.Count -gt 0) {
    Write-Host ('Installation final verification FAILED: ' + ($failReasons -join '; '))
    try { Stop-Transcript | Out-Null } catch { }
    exit 1
}
Write-Host 'Final verification passed'

Write-Host ''
Write-Host "DCMS Host ready: http://127.0.0.1:$Port/"
Write-Host 'Sign in as admin with the initial password (1234) and change it immediately.'
Write-Host "Logs: $logs"
try { Stop-Transcript | Out-Null } catch { }
exit 0