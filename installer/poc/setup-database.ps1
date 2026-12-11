param(
    [string]$PocHome = 'C:\dcms-poc',
    [string]$DbName = 'dcms_poc',
    [string]$DbUser = 'dcms',
    [string]$RootUser = 'root',
    [string]$RootPassword = ''
)

# Creates the DCMS database and its own login. Run once, while MySQL is running,
# against a data directory created by `mysqld --initialize-insecure` (root has no
# password yet). The application connects as $DbUser only.
$ErrorActionPreference = 'Stop'

$conf = Join-Path $PocHome 'conf'
$password = (Get-Content -Raw (Join-Path $conf 'db-password.txt')).Trim()
$mysql = Join-Path $PocHome 'mysql\bin\mysql.exe'
$port = ((Get-Content -Raw (Join-Path $conf 'my.ini')) -split "`n" | Select-String '^port = (\d+)').Matches[0].Groups[1].Value

$rootFlag = if ($RootPassword -eq '') { '--skip-password' } else { "--password=$RootPassword" }
$sql = @"
CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER IF NOT EXISTS '$DbUser'@'127.0.0.1' IDENTIFIED BY '$password';
ALTER USER '$DbUser'@'127.0.0.1' IDENTIFIED BY '$password';
GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

$sql | & $mysql --host=127.0.0.1 --port=$port --user=$RootUser $rootFlag
if ($LASTEXITCODE -ne 0) { throw "mysql client failed with $LASTEXITCODE" }
Write-Host "database $DbName and account $DbUser created on port $port"
