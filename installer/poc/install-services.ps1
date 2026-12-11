#Requires -RunAsAdministrator
param(
    [string]$PocHome = 'C:\dcms-poc',
    [int]$Port = 8800,
    [string]$MysqlService = 'DCMSMySQL',
    [string]$ApacheService = 'DCMSApache'
)

# Phase 8.9 stage 1 service registration, run only in an elevated PowerShell.
# Registers the two native services shipped by their own vendors (no WinSW/NSSM),
# sets auto-start, restart-on-failure, and opens the Host's private-network
# firewall rule for the DCMS port. It does not change any other Windows setting.

$ErrorActionPreference = 'Stop'
$conf = Join-Path $PocHome 'conf'
$logs = Join-Path $PocHome 'logs'
$mysqld = Join-Path $PocHome 'mysql\bin\mysqld.exe'
$mysqladmin = Join-Path $PocHome 'mysql\bin\mysqladmin.exe'
$httpd = Join-Path $PocHome 'apache\bin\httpd.exe'

$mysqlPort = ((Get-Content -Raw (Join-Path $conf 'my.ini')) -split "`n" | Select-String '^port = (\d+)').Matches[0].Groups[1].Value

Write-Host "1/6 registering $MysqlService"
& $mysqld --install $MysqlService --defaults-file="$conf\my.ini"
& sc.exe config $MysqlService start= auto
& sc.exe failure $MysqlService reset= 86400 actions= restart/5000/restart/10000/restart/30000
& sc.exe description $MysqlService "DCMS MySQL 8.4 (proof-of-concept: separate program, own data folder)"

Write-Host "2/6 registering $ApacheService"
& $httpd -k install -n $ApacheService -f "$conf\httpd.conf"
& sc.exe config $ApacheService start= auto
& sc.exe failure $ApacheService reset= 86400 actions= restart/5000/restart/10000/restart/30000
& sc.exe description $ApacheService "DCMS Host web server (Apache 2.4 + mod_fcgid + PHP 8.5)"

Write-Host "3/6 allowing TCP $Port on the private profile only"
& netsh advfirewall firewall delete rule name="DCMS Host (proof-of-concept)"
& netsh advfirewall firewall add rule name="DCMS Host (proof-of-concept)" dir=in action=allow protocol=TCP localport=$Port profile=private

Write-Host "4/6 starting $MysqlService"
& Start-Service $MysqlService -ErrorAction SilentlyContinue
Start-Sleep -Seconds 5
& $mysqladmin --host=127.0.0.1 --port=$mysqlPort --user=root --skip-password ping 2>$null | Out-Null

Write-Host "5/6 starting $ApacheService"
& Start-Service $ApacheService -ErrorAction SilentlyContinue
Start-Sleep -Seconds 3

Write-Host "6/6 state"
& sc.exe query $MysqlService
& sc.exe query $ApacheService
Write-Host "Open http://127.0.0.1:$Port/api/health and http://127.0.0.1:$Port/"
Write-Host "Logs: $logs"
