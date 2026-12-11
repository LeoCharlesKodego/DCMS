param(
    [string]$BaseUrl = 'http://127.0.0.1:8800'
)

# Minimal acceptance probe for the stage-1 proof-of-concept.
$ErrorActionPreference = 'Stop'
$failures = @()

try {
    $health = Invoke-RestMethod -Uri "$BaseUrl/api/health" -TimeoutSec 15
    Write-Host "health: $($health | ConvertTo-Json -Compress)"
} catch {
    $failures += "GET /api/health failed: $($_.Exception.Message)"
}

try {
    $login = Invoke-WebRequest -Uri "$BaseUrl/" -UseBasicParsing -TimeoutSec 15
    if ($login.Content -match '<div id="root"') { Write-Host "client: HTTP $($login.StatusCode), index.html served" }
    else { $failures += 'GET / did not return the built client (no #root mount point)' }
} catch {
    $failures += "GET / failed: $($_.Exception.Message)"
}

if ($failures.Count -gt 0) {
    $failures | ForEach-Object { Write-Host "FAIL: $_" }
    exit 1
}
Write-Host 'proof-of-concept host probe passed'
