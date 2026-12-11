param(
    [string]$PocHome = 'C:\dcms-poc'
)

# Console mode: no Windows service is registered and nothing starts at boot.
# Use this when the elevated service registration has not been approved yet.
$ErrorActionPreference = 'Stop'

$conf = Join-Path $PocHome 'conf'
$logs = Join-Path $PocHome 'logs'
$mysqld = Join-Path $PocHome 'mysql\bin\mysqld.exe'
$httpd = Join-Path $PocHome 'apache\bin\httpd.exe'

$mysqlPort = ((Get-Content -Raw (Join-Path $conf 'my.ini')) -split "`n" | Select-String '^port = (\d+)').Matches[0].Groups[1].Value
$httpPort = [int](((Get-Content -Raw (Join-Path $conf 'httpd.conf')) -split "`n" | Select-String '^Listen ').Line -replace '^Listen [^:]*:', '')

if (-not (Test-NetConnection -ComputerName 127.0.0.1 -Port $mysqlPort -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    Write-Host "starting MySQL on $mysqlPort"
    Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$conf\my.ini`"" -WindowStyle Hidden
    $deadline = (Get-Date).AddSeconds(60)
    do {
        Start-Sleep -Milliseconds 500
    } until ((Test-NetConnection -ComputerName 127.0.0.1 -Port $mysqlPort -InformationLevel Quiet -WarningAction SilentlyContinue) -or (Get-Date) -gt $deadline)
}

if (-not (Test-NetConnection -ComputerName 127.0.0.1 -Port $httpPort -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    Write-Host "starting Apache on $httpPort"
    Start-Process -FilePath $httpd -ArgumentList "-f `"$conf\httpd.conf`"" -WindowStyle Hidden
    Start-Sleep -Seconds 2
}

Write-Host "MySQL port $mysqlPort checked; Apache port $httpPort checked."
Write-Host "Logs: $logs (apache-error.log, apache-access.log, php-error.log, mysql-error.log)"
Write-Host "Stop with: Stop-Process -Name mysqld,httpd -Force"
Write-Host "Open http://127.0.0.1:$httpPort"
