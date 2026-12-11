<#
.SYNOPSIS
    Stops and removes the DCMS Windows services before an install/upgrade copies
    program files.

.DESCRIPTION
    Inno Setup replaces files by deleting the old copy first. If DCMSMySQL is
    still running, mysqld.exe is locked and setup fails with
    "DeleteFile failed; code 5. Access is denied."
    dcms.iss runs this from CurStepChanged(ssPostInstall)'s sibling step
    (ssInstall), before any file is written.

    Only the two DCMS services and processes whose image lives under -AppRoot
    are touched, so an unrelated MySQL/Apache (for example XAMPP) keeps running.

    The services are also deregistered: install-host.ps1 recreates them, and a
    stale registration keeps a file handle on the binaries being replaced.
#>
param(
    [string]$AppRoot = 'C:\DCMS'
)

$ErrorActionPreference = 'Continue'
$services = @('DCMSApache', 'DCMSMySQL')
$priorPids = @()

foreach ($name in $services) {
    $svc = Get-Service -Name $name -ErrorAction SilentlyContinue
    if (-not $svc) { continue }

    $wmi = Get-CimInstance Win32_Service -Filter "Name='$name'" -ErrorAction SilentlyContinue
    if ($wmi -and $wmi.ProcessId -gt 0) { $priorPids += $wmi.ProcessId }

    if ($svc.Status -ne 'Stopped') {
        Write-Host "stopping service $name"
        Stop-Service -Name $name -Force -ErrorAction SilentlyContinue
    }
}

$deadline = (Get-Date).AddSeconds(60)
while ((Get-Date) -lt $deadline) {
    $busy = @($services |
        ForEach-Object { Get-Service -Name $_ -ErrorAction SilentlyContinue } |
        Where-Object { $_.Status -ne 'Stopped' })
    if ($busy.Count -eq 0) { break }
    Start-Sleep -Seconds 1
}

$prefix = $AppRoot.TrimEnd('\') + '\'
$targets = @(
    Get-CimInstance Win32_Process -Filter "Name='mysqld.exe' or Name='httpd.exe' or Name='php-cgi.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.ExecutablePath -and $_.ExecutablePath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase) }
    $priorPids | ForEach-Object { Get-CimInstance Win32_Process -Filter "ProcessId=$_" -ErrorAction SilentlyContinue }
)
foreach ($proc in ($targets | Where-Object { $_ } | Sort-Object ProcessId -Unique)) {
    Write-Host "stopping process $($proc.Name) ($($proc.ProcessId))"
    Stop-Process -Id $proc.ProcessId -Force -ErrorAction SilentlyContinue
    Start-Sleep -Milliseconds 300
}

foreach ($name in $services) {
    if (Get-Service -Name $name -ErrorAction SilentlyContinue) {
        Write-Host "removing service $name"
        & sc.exe delete $name | Out-Null
    }
}

exit 0
