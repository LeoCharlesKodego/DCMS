<#
.SYNOPSIS
    DCMS Client launcher (skeleton, PLAN 8.9.5).

.DESCRIPTION
    Opens DCMS from the existing Host PC in the default browser. On first
    run it asks for the Host address/port and remembers them in
    host-config.json next to this script; later runs reuse them. The full
    Client connect screen/window app (reachability test, plain-word errors,
    admin-gated host change) is PLAN 8.9.5 and is not built yet.
#>
$ErrorActionPreference = 'Stop'

$configPath = Join-Path $PSScriptRoot 'host-config.json'

if (-not (Test-Path $configPath)) {
    $server = Read-Host 'DCMS Host address or name (example from your IT: 192.168.1.50)'
    if ([string]::IsNullOrWhiteSpace($server)) {
        Write-Host 'No Host address entered. Edit host-config.json next to this script, then run it again.'
        exit 1
    }
    $portAnswer = Read-Host 'Port [8800]'
    $port = if ([string]::IsNullOrWhiteSpace($portAnswer)) { 8800 } else { [int]$portAnswer }
    @{ server = $server.Trim(); port = $port } |
        ConvertTo-Json | Set-Content -Path $configPath -Encoding ASCII
    Write-Host "Saved to $configPath (delete that file to be asked again)."
}

$cfg = Get-Content -Raw $configPath | ConvertFrom-Json
Start-Process "http://$($cfg.server):$($cfg.port)/"
