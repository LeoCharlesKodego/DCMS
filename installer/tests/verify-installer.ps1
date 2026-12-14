[CmdletBinding()]
param(
    [ValidateSet('Host','Client')][string]$Role='Host',
    [string]$AppRoot='C:\DCMS',
    [string]$DataRoot='C:\DCMS-Data',
    [string]$HostAddress='127.0.0.1',
    [int]$Port=8800,
    [string]$OutputPath='C:\dcms-verify.txt'
)
$ErrorActionPreference='Continue'
$results=[System.Collections.Generic.List[string]]::new()
function Record([string]$Name,[bool]$Passed,[string]$Detail=''){
    $state=if($Passed){'PASS'}else{'FAIL'}
    $line="$state | $Name";if($Detail){$line += " | $Detail"};$results.Add($line);Write-Host $line
}
function Check-Manifest([string]$Root,[string]$RoleName,[string]$ManifestPath){
    $manifestPath=$ManifestPath
    try{$manifest=Get-Content -LiteralPath $manifestPath -Raw|ConvertFrom-Json -ErrorAction Stop}catch{return "manifest unreadable: $($_.Exception.Message)"}
    $issues=@()
    foreach($item in $manifest.files){if($item.role -ne $RoleName){continue};$target=Join-Path $Root ($item.path.Replace('/','\'));if(-not (Test-Path -LiteralPath $target -PathType Leaf)){$issues+="missing $($item.path)";continue};$f=Get-Item $target;if($f.Length -ne $item.size){$issues+="size mismatch $($item.path)";continue};if($item.hashOnInstall -and (Get-FileHash $target -Algorithm SHA256).Hash -ne $item.sha256){$issues+="hash mismatch $($item.path)"}}
    if($issues.Count){return $issues -join '; '};return $null
}
function Test-Port([int]$TestPort){return [bool](Get-NetTCPConnection -State Listen -LocalPort $TestPort -ErrorAction SilentlyContinue|Select-Object -First 1)}
$baseUrl="http://${HostAddress}:$Port"
$manifestRoot=$AppRoot
$manifestPath=if($Role -eq 'Client'){Join-Path $AppRoot 'client\payload-manifest.json'}else{Join-Path $AppRoot 'payload-manifest.json'}
$manifestIssue=Check-Manifest $manifestRoot $Role.ToLowerInvariant() $manifestPathRecord 'payload manifest (existence, size, key hashes)' ($null -eq $manifestIssue) $manifestIssue

if($Role -eq 'Host'){
    $apacheFiles=@(Get-ChildItem (Join-Path $AppRoot 'apache') -File -Recurse -ErrorAction SilentlyContinue).Count
    $phpFiles=@(Get-ChildItem (Join-Path $AppRoot 'php') -File -Recurse -ErrorAction SilentlyContinue).Count
    $mysqlFiles=@(Get-ChildItem (Join-Path $AppRoot 'mysql') -File -Recurse -ErrorAction SilentlyContinue).Count
    Record 'Apache binary file count >= 150' ($apacheFiles -ge 150) "found $apacheFiles"
    Record 'PHP runtime files present' ($phpFiles -gt 0) "found $phpFiles"
    Record 'MySQL binary file count >= 200' ($mysqlFiles -ge 200) "found $mysqlFiles"
    foreach($serviceName in @('DCMSApache','DCMSMySQL')){$service=Get-Service -Name $serviceName -ErrorAction SilentlyContinue;Record "service $serviceName running" ($service -and $service.Status -eq 'Running') $(if($service){$service.Status}else{'missing'})}
    Record 'TCP port 8800 listening' (Test-Port 8800)
    Record 'TCP port 3307 listening' (Test-Port 3307)
    try{$health=Invoke-WebRequest -Uri "$baseUrl/api/health" -UseBasicParsing -TimeoutSec 10 -ErrorAction Stop;$payload=$health.Content|ConvertFrom-Json;Record 'GET /api/health returns HTTP 200 and DCMS' ($health.StatusCode -eq 200 -and $payload.status -eq 'ok' -and $payload.application -match '^DCMS') "HTTP $($health.StatusCode), application=$($payload.application)"}catch{Record 'GET /api/health returns HTTP 200 and DCMS' $false $_.Exception.Message}

    $phpCgi=Join-Path $AppRoot 'php\php-cgi.exe';$old=@{};$keys=@('SystemRoot','windir','TEMP','TMP','PHPRC','PATH','COMSPEC');foreach($k in $keys){$old[$k]=[Environment]::GetEnvironmentVariable($k,'Process')}
    $envValues=@{SystemRoot=$env:SystemRoot;windir=$env:windir;TEMP=(Join-Path $DataRoot 'tmp');TMP=(Join-Path $DataRoot 'tmp');PHPRC=(Join-Path $DataRoot 'conf');PATH="$AppRoot\php;$env:SystemRoot\System32;$env:SystemRoot";COMSPEC=$env:ComSpec}
    # Use direct native invocations with stderr captured after setting the service environment.
    $phpPassed=$false
    try{foreach($k in $envValues.Keys){[Environment]::SetEnvironmentVariable($k,$envValues[$k],'Process')};$out=& $phpCgi -v 2>&1;$ok1=$LASTEXITCODE -eq 0;$out=& $phpCgi -m 2>&1;$ok2=$LASTEXITCODE -eq 0;$phpPassed=$ok1 -and $ok2}catch{$phpPassed=$false}finally{foreach($k in $old.Keys){[Environment]::SetEnvironmentVariable($k,$old[$k],'Process')}}
    Record 'php-cgi -v and -m with service environment' $phpPassed
    try{$page=Invoke-WebRequest -Uri "$baseUrl/" -UseBasicParsing -TimeoutSec 10 -ErrorAction Stop;Record 'sign-in application page loads' ($page.StatusCode -eq 200 -and $page.Content -match 'DCMS') "HTTP $($page.StatusCode)"}catch{Record 'sign-in application page loads' $false $_.Exception.Message}

    # Log in only to confirm the fresh default account forces a password change; no password is changed.
    $session=New-Object Microsoft.PowerShell.Commands.WebRequestSession
    try{
        Invoke-WebRequest -Uri "$baseUrl/api/auth/csrf-cookie" -WebSession $session -UseBasicParsing -TimeoutSec 10 -ErrorAction Stop|Out-Null
        $xsrfCookie=$session.Cookies.GetCookies([uri]$baseUrl)|Where-Object Name -eq 'XSRF-TOKEN'|Select-Object -First 1
        $xsrf=if($xsrfCookie){$xsrfCookie.Value}else{$null}
        $headers=@{};if($xsrf){$headers['X-XSRF-TOKEN']=[uri]::UnescapeDataString($xsrf)}
        $loginBody=@{login='admin';password='1234'}|ConvertTo-Json
        $login=Invoke-RestMethod -Uri "$baseUrl/api/auth/login" -Method Post -ContentType 'application/json' -Body $loginBody -Headers $headers -WebSession $session -TimeoutSec 10 -ErrorAction Stop
        Record 'admin/1234 requires password change' ([bool]$login.user.must_change_password) "must_change_password=$($login.user.must_change_password)"
    }catch{Record 'admin/1234 requires password change' $false $_.Exception.Message}

    # Check the pristine four-item setup state directly without changing credentials or database data.
    $mysql=Join-Path $AppRoot 'mysql\bin\mysql.exe';$db=Join-Path $DataRoot 'conf\my.ini'
    $query="SELECT ((SELECT IF(TRIM(name)='',0,1) FROM dcms.institutions WHERE id=1)+(SELECT IF(COUNT(*)>0,1,0) FROM dcms.organizational_units WHERE is_committee=1 AND is_active=1)+(SELECT IF(COUNT(*)>0,1,0) FROM dcms.users WHERE is_system_admin=0 AND is_active=1)+(SELECT IF(host_network_configured_at IS NULL,0,1) FROM dcms.institutions WHERE id=1));"
    try{$countOut=& $mysql --host=127.0.0.1 --port=3307 --user=root --skip-password --batch --skip-column-names -e $query 2>&1;$checkExit=$LASTEXITCODE;$completed=($checkExit -eq 0 -and (($countOut|Select-Object -Last 1).ToString().Trim() -eq '0'));Record 'first-run setup checklist is 0 of 4' $completed ($countOut -join ' ')}catch{Record 'first-run setup checklist is 0 of 4' $false $_.Exception.Message}

    $textExtensions=@('.php','.json','.js','.css','.html','.conf','.ini','.md','.ps1')
    $bad=@();foreach($file in Get-ChildItem -LiteralPath $AppRoot -File -Recurse -ErrorAction SilentlyContinue|Where-Object Extension -in $textExtensions){try{if([IO.File]::ReadAllText($file.FullName) -match 'ONP|Palawan|Ospital ng'){$bad+=$file.FullName}}catch{}}
    Record 'installed files have no ONP or Palawan text' ($bad.Count -eq 0) ($bad -join '; ')
    $dump=Join-Path $env:TEMP 'dcms-selftest-db-dump.sql'
    try{& (Join-Path $AppRoot 'mysql\bin\mysqldump.exe') --host=127.0.0.1 --port=3307 --user=root --skip-password dcms | Set-Content -LiteralPath $dump -Encoding UTF8;if($LASTEXITCODE -ne 0){throw 'mysqldump failed'};$found=Select-String -LiteralPath $dump -Pattern 'ONP|Palawan|Ospital ng' -Quiet;Record 'database has no ONP or Palawan text' (-not $found);Remove-Item -LiteralPath $dump -Force -ErrorAction SilentlyContinue}catch{Record 'database has no ONP or Palawan text' $false $_.Exception.Message}
    $hostLog=Join-Path $AppRoot 'logs\setup-host.log';if(-not (Test-Path $hostLog)){$hostLog=Join-Path $env:ProgramData 'DCMS\logs\setup-host.log'}
    Record 'Host setup logs exist' ((Test-Path $hostLog) -and (Test-Path (Join-Path $DataRoot 'logs\install-host.log'))) $hostLog
}else{
    $config=Join-Path $env:ProgramData 'DCMS\host-config.json'
    $hostConfig=$null;try{$hostConfig=Get-Content -LiteralPath $config -Raw|ConvertFrom-Json}catch{}
    Record 'Client host-config.json exists and is readable' ($hostConfig -and $hostConfig.host -and $hostConfig.port) $config
    if($hostConfig){try{$clientHealth=Invoke-WebRequest -Uri $hostConfig.healthUrl -UseBasicParsing -TimeoutSec 10 -ErrorAction Stop;$healthData=$clientHealth.Content|ConvertFrom-Json;Record 'Client Host health test' ($clientHealth.StatusCode -eq 200 -and $healthData.status -eq 'ok' -and $healthData.application -match '^DCMS')}catch{Record 'Client Host health test' $false $_.Exception.Message}}
    $clientLog=Join-Path $AppRoot 'logs\setup-client.log';if(-not (Test-Path $clientLog)){$clientLog=Join-Path $env:ProgramData 'DCMS\logs\setup-client.log'}
    Record 'Client setup log exists' (Test-Path $clientLog) $clientLog
}
$parent=Split-Path -Parent $OutputPath;if($parent -and -not (Test-Path $parent)){New-Item -ItemType Directory -Path $parent -Force|Out-Null}
[IO.File]::WriteAllLines($OutputPath,$results,[Text.UTF8Encoding]::new($false))
Write-Host "Verification report: $OutputPath"
if($results -match '^FAIL'){exit 1}else{exit 0}
