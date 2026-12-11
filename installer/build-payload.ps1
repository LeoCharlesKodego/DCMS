<#
.SYNOPSIS
    Stages the all-in-one DCMS installer payload for Inno Setup.

.DESCRIPTION
    Copies the program files the Host installer needs into installer/staging:
      staging/app/backend   Laravel (vendor included, dev data excluded)
      staging/app/www       built frontend (run npm run build first)
      staging/app/host      config templates + install-host.ps1 + open-dcms.ps1
      staging/app/installer/poc/host-network.ps1  (runtime helper for the
                            in-app network step; relative path from backend
                            is preserved so the controller default finds it)
    Institution-specific ONP reference documents are NOT staged: a fresh install
    is institution-neutral and seeds only roles/permissions and the default admin.
      staging/php           PHP 8.5 NTS runtime (from C:\dcms-poc\php)
      staging/apache        Apache 2.4 + mod_fcgid (from C:\dcms-poc\apache)
      staging/mysql         MySQL 8.4 server files (data/log folders excluded)
      staging/client        Client-mode launcher files
    LibreOffice is NOT copied: dcms.iss references the MSI in this folder
    directly. The staging folder is build output (regenerated every run).
#>
param(
    [string]$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path,
    [string]$PocBinaries = 'C:\dcms-poc',
    [string]$Staging = (Join-Path $PSScriptRoot 'staging')
)

$ErrorActionPreference = 'Stop'

function Invoke-RoboCopy {
    param(
        [Parameter(Mandatory = $true)][string]$Source,
        [Parameter(Mandatory = $true)][string]$Destination,
        [string[]]$ExcludeDirs = @(),
        [string[]]$ExcludeFiles = @()
    )
    if (-not (Test-Path $Source)) { throw "payload source not found: $Source" }
    New-Item -ItemType Directory -Force -Path $Destination | Out-Null
    $args = @($Source, $Destination, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/R:2', '/W:2')
    if ($ExcludeDirs.Count -gt 0) { $args += '/XD'; $args += $ExcludeDirs }
    if ($ExcludeFiles.Count -gt 0) { $args += '/XF'; $args += $ExcludeFiles }
    & robocopy.exe @args | Out-Null
    if ($LASTEXITCODE -gt 7) { throw "robocopy failed ($LASTEXITCODE): $Source -> $Destination" }
}

if (Test-Path $Staging) {
    Remove-Item $Staging -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $Staging | Out-Null

Write-Host '1/7 backend (excluding tests, dev data, caches, logs, secrets)'
# Robocopy /XD matches a bare directory name anywhere in the tree, so
# 'cache' or 'views' would also drop vendor\laravel\framework\src\Illuminate\Cache
# and every dependency 'views' folder, leaving a vendor tree that cannot boot.
# Exclude the Laravel runtime folders by full path instead.
$backendRoot = (Resolve-Path (Join-Path $RepoRoot 'backend')).Path
Invoke-RoboCopy `
    -Source $backendRoot `
    -Destination (Join-Path $Staging 'app\backend') `
    -ExcludeDirs @(
        (Join-Path $backendRoot 'tests'),
        (Join-Path $backendRoot 'local-demo'),
        (Join-Path $backendRoot 'storage\logs'),
        (Join-Path $backendRoot 'storage\framework\cache'),
        (Join-Path $backendRoot 'storage\framework\sessions'),
        (Join-Path $backendRoot 'storage\framework\views'),
        (Join-Path $backendRoot 'storage\app\dry-run'),
        (Join-Path $backendRoot 'storage\app\private'),
        (Join-Path $backendRoot 'storage\app\public')
    ) `
    -ExcludeFiles @('*.sqlite', '*.bak', '.env', '.env.*')

Write-Host '2/7 frontend build -> app/www'
$dist = Join-Path $RepoRoot 'frontend\dist'
if (-not (Test-Path (Join-Path $dist 'index.html'))) {
    throw "frontend build missing at $dist - run: cd frontend; npm run build"
}
Invoke-RoboCopy -Source $dist -Destination (Join-Path $Staging 'app\www')

Write-Host '3/7 host templates and scripts -> app/host'
New-Item -ItemType Directory -Force -Path (Join-Path $Staging 'app\host') | Out-Null
Copy-Item (Join-Path $RepoRoot 'installer\poc\*.template') (Join-Path $Staging 'app\host') -Force
Copy-Item (Join-Path $RepoRoot 'installer\host\install-host.ps1') (Join-Path $Staging 'app\host') -Force
Copy-Item (Join-Path $RepoRoot 'installer\host\open-dcms.ps1') (Join-Path $Staging 'app\host') -Force
New-Item -ItemType Directory -Force -Path (Join-Path $Staging 'app\installer\poc') | Out-Null
Copy-Item (Join-Path $RepoRoot 'installer\poc\host-network.ps1') (Join-Path $Staging 'app\installer\poc') -Force

Write-Host '4/7 PHP runtime'
Invoke-RoboCopy -Source (Join-Path $PocBinaries 'php') -Destination (Join-Path $Staging 'php')

Write-Host '5/7 Apache runtime'
Invoke-RoboCopy -Source (Join-Path $PocBinaries 'apache') -Destination (Join-Path $Staging 'apache')

Write-Host '6/7 MySQL server files (data/log folders excluded)'
Invoke-RoboCopy `
    -Source (Join-Path $PocBinaries 'mysql') `
    -Destination (Join-Path $Staging 'mysql') `
    -ExcludeDirs @('data', 'logs')

Write-Host '7/7 client launcher'
Invoke-RoboCopy -Source (Join-Path $RepoRoot 'installer\client') -Destination (Join-Path $Staging 'client')

$total = (Get-ChildItem $Staging -Recurse -File | Measure-Object Length -Sum).Sum
Write-Host ''
Write-Host "staging ready: $Staging"
Write-Host "total payload MB: $([math]::Round($total / 1MB, 1))"
Write-Host 'LibreOffice MSI is referenced in place by dcms.iss (not copied).'
