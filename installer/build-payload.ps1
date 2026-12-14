<# Stage and validate the offline DCMS installer payload. #>
[CmdletBinding()]
param(
    [string]$RepoRoot = '',
    [string]$PocRoot = 'C:\dcms-poc',
    [string]$Staging = ''
)
$ErrorActionPreference = 'Stop'
$scriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
if (-not $RepoRoot) { $RepoRoot = (Resolve-Path (Join-Path $scriptRoot '..')).Path }
if (-not $Staging) { $Staging = Join-Path $scriptRoot 'staging' }

function Get-FileCount([string]$Path) {
    if (-not (Test-Path -LiteralPath $Path -PathType Container)) { return 0 }
    return @(Get-ChildItem -LiteralPath $Path -File -Recurse -Force -ErrorAction SilentlyContinue).Count
}
function Assert-File([string]$Base, [string]$Relative, [string]$Label) {
    $p = Join-Path $Base $Relative
    if (-not (Test-Path -LiteralPath $p -PathType Leaf)) { $script:Missing.Add("$Label missing: $p") }
}
function Invoke-RoboCopy {
    param([string]$Source,[string]$Destination,[string[]]$ExcludeDirs=@(),[string[]]$ExcludeFiles=@())
    New-Item -ItemType Directory -Force -Path $Destination | Out-Null
    $rcArgs = @($Source,$Destination,'/E','/NFL','/NDL','/NJS','/R:2','/W:2')
    if ($ExcludeDirs.Count) { $rcArgs += '/XD'; $rcArgs += $ExcludeDirs }
    if ($ExcludeFiles.Count) { $rcArgs += '/XF'; $rcArgs += $ExcludeFiles }
    & robocopy.exe @rcArgs | Out-Null
    if ($LASTEXITCODE -gt 7) { throw "robocopy failed ($LASTEXITCODE): $Source -> $Destination" }
}
function To-ForwardSlashes([string]$Path) { return ($Path -replace '\\','/') }

# All source validation and syntax checks happen before staging is deleted.
$script:Missing = [System.Collections.Generic.List[string]]::new()
$apache = Join-Path $PocRoot 'apache'; $php = Join-Path $PocRoot 'php'; $mysql = Join-Path $PocRoot 'mysql'
$apacheCount = Get-FileCount $apache; $phpCount = Get-FileCount $php; $mysqlCount = Get-FileCount $mysql
foreach ($entry in @(@('Apache',$apache,$apacheCount,150),@('PHP',$php,$phpCount,1),@('MySQL',$mysql,$mysqlCount,200))) {
    Write-Host ('{0}: {1} files, {2:N1} MB' -f $entry[0],$entry[2],((Get-ChildItem -LiteralPath $entry[1] -File -Recurse -Force -ErrorAction SilentlyContinue | Measure-Object Length -Sum).Sum / 1MB))
}
foreach($folder in @((Join-Path $RepoRoot 'backend'),(Join-Path $RepoRoot 'frontend\dist'),(Join-Path $RepoRoot 'installer\host'))){
    $files=if(Test-Path -LiteralPath $folder){@(Get-ChildItem -LiteralPath $folder -File -Recurse -Force -ErrorAction SilentlyContinue)}else{@()}
    $bytes=($files|Measure-Object Length -Sum).Sum
    Write-Host ('{0}: {1} files, {2:N1} MB' -f $folder,$files.Count,($bytes/1MB))
}if ($apacheCount -lt 150) { $script:Missing.Add("Apache requires at least 150 files (found $apacheCount): $apache") }
foreach ($f in @('bin\httpd.exe','bin\libhttpd.dll','modules\mod_fcgid.so')) { Assert-File $apache $f 'Apache' }
if ($mysqlCount -lt 200) { $script:Missing.Add("MySQL requires at least 200 files (found $mysqlCount): $mysql") }
foreach ($f in @('bin\mysqld.exe','bin\mysql.exe','bin\mysqladmin.exe','share\english\errmsg.sys')) { Assert-File $mysql $f 'MySQL' }
foreach ($f in @('php.exe','php-cgi.exe','ext\php_pdo_mysql.dll','ext\php_mbstring.dll','ext\php_openssl.dll')) { Assert-File $php $f 'PHP' }
$backend = Join-Path $RepoRoot 'backend'; $dist = Join-Path $RepoRoot 'frontend\dist'
foreach ($f in @('artisan','vendor\autoload.php')) { Assert-File $backend $f 'Backend' }
Assert-File $dist 'index.html' 'Frontend build (run: cd frontend; npm run build)'
$lo = @(Get-ChildItem -LiteralPath (Join-Path $RepoRoot 'installer') -Filter 'LibreOffice_*.msi' -File -ErrorAction SilentlyContinue)
if (-not $lo.Count) { $script:Missing.Add("LibreOffice_*.msi missing under $scriptRoot") }
foreach ($folder in @($apache,$php,$mysql)) {
    if (Test-Path -LiteralPath $folder) {
        $files = Get-ChildItem -LiteralPath $folder -File -Recurse -Force -ErrorAction SilentlyContinue
        foreach ($f in $files) {
            if ($f.Name -match '^\.env($|\.)|\.sqlite$|\.log$') { $script:Missing.Add("Forbidden source file: $($f.FullName)") }
        }
    }
}
$installerRoot = $scriptRoot
foreach ($psFile in (Get-ChildItem -LiteralPath $installerRoot -Filter '*.ps1' -File -Recurse | Where-Object { $_.FullName -notmatch '[\\\\](staging|Output|CompileTest)[\\\\]' })) {
    $tokens=$null; $parseErrors=$null
    [System.Management.Automation.Language.Parser]::ParseFile($psFile.FullName,[ref]$tokens,[ref]$parseErrors) | Out-Null
    foreach ($parseError in $parseErrors) { $script:Missing.Add("PowerShell parse error $($psFile.FullName):$($parseError.Extent.StartLineNumber) $($parseError.Message)") }
}
if ($script:Missing.Count) {
    Write-Host 'BUILD BLOCKED. Missing or invalid source files:' -ForegroundColor Red
    $script:Missing | ForEach-Object { Write-Host " - $_" -ForegroundColor Red }
    Write-Host "Download httpd-2.4.72-261209-Win64-VS18.zip and mod_fcgid-2.3.10-win64-VS18.zip from Apache Lounge; extract Apache to C:\\dcms-poc\\apache and place mod_fcgid.so in its modules folder. Download php-8.5.13-nts-Win32-vs17-x64.zip from PHP for Windows and extract to C:\\dcms-poc\\php. Download mysql-8.4.13.1-winx64.zip from MySQL Community Server and extract to C:\\dcms-poc\\mysql. Do not copy from an installed DCMS folder. Install/copy LibreOffice_*.msi to $scriptRoot and run 'cd frontend; npm run build'. Then rerun this script."
    exit 2
}

# No destructive staging action occurs until every source guard has passed.
if (Test-Path -LiteralPath $Staging) { Remove-Item -LiteralPath $Staging -Recurse -Force }
New-Item -ItemType Directory -Path $Staging -Force | Out-Null
$appStage=Join-Path $Staging 'app'
$backendExcludes=@((Join-Path $backend 'tests'),(Join-Path $backend 'local-demo'),(Join-Path $backend 'storage\logs'),(Join-Path $backend 'storage\framework\cache'),(Join-Path $backend 'storage\framework\sessions'),(Join-Path $backend 'storage\framework\views'),(Join-Path $backend 'storage\app\dry-run'),(Join-Path $backend 'storage\app\private'),(Join-Path $backend 'storage\app\public'),(Join-Path $backend 'vendor\fakerphp\faker\src\Faker\Provider\en_PH'))
Invoke-RoboCopy $backend (Join-Path $appStage 'backend') $backendExcludes @('*.sqlite','*.bak','.env','.env.*','*.log')
# The en_PH Faker provider contains a generic province list that includes
# Palawan. It is only used by development/test fixtures, so omit that locale
# from the production payload and remove its generated classmap references.
foreach($autoloadFile in @((Join-Path $appStage 'backend\vendor\composer\autoload_classmap.php'),(Join-Path $appStage 'backend\vendor\composer\autoload_static.php'))){
    if(Test-Path -LiteralPath $autoloadFile -PathType Leaf){
        $content=[IO.File]::ReadAllText($autoloadFile)
        $content=[regex]::Replace($content,'(?m)^\s*''Faker\\Provider\\en_PH\\[^\r\n]+\r?\n','')
        [IO.File]::WriteAllText($autoloadFile,$content,[Text.UTF8Encoding]::new($false))
    }
}
Invoke-RoboCopy $dist (Join-Path $appStage 'www')
New-Item -ItemType Directory -Force -Path (Join-Path $appStage 'host') | Out-Null
Copy-Item (Join-Path $installerRoot 'poc\*.template') (Join-Path $appStage 'host') -Force
Copy-Item (Join-Path $installerRoot 'host\install-host.ps1') (Join-Path $appStage 'host') -Force
Copy-Item (Join-Path $installerRoot 'host\open-dcms.ps1') (Join-Path $appStage 'host') -Force
New-Item -ItemType Directory -Force -Path (Join-Path $appStage 'installer\poc') | Out-Null
Copy-Item (Join-Path $installerRoot 'poc\host-network.ps1') (Join-Path $appStage 'installer\poc') -Force
Invoke-RoboCopy $php (Join-Path $Staging 'php')
Invoke-RoboCopy $apache (Join-Path $Staging 'apache')
Invoke-RoboCopy $mysql (Join-Path $Staging 'mysql') @('data','logs')
Invoke-RoboCopy (Join-Path $installerRoot 'client') (Join-Path $Staging 'client')

# Parse every shipped PowerShell script after staging as well as the source scripts.
foreach($stagedPs in Get-ChildItem -LiteralPath $Staging -Filter '*.ps1' -File -Recurse){
    $t=$null;$e=$null
    [System.Management.Automation.Language.Parser]::ParseFile($stagedPs.FullName,[ref]$t,[ref]$e)|Out-Null
    if($e.Count){throw "Staged PowerShell parse error in $($stagedPs.FullName): $($e -join '; ')"}
}
# Audit staged payload, including files accidentally copied inside vendor/runtime trees.
$stagedFiles=@(Get-ChildItem -LiteralPath $Staging -File -Recurse -Force)
$badDirs=@(Get-ChildItem -LiteralPath $Staging -Directory -Recurse -Force | Where-Object { $_.Name -eq 'mysql-data' -or $_.FullName -match '\\mysql\\(data|mysql-data)(\\|$)' })
$badFiles=@($stagedFiles | Where-Object { $_.Name -match '^\.env($|\.)|\.sqlite$|\.log$' })
$forbiddenText=@()
foreach ($f in $stagedFiles | Where-Object { $_.Extension -in @('.php','.json','.js','.css','.html','.conf','.ini','.ps1','.md') }) {
    try { $t=[IO.File]::ReadAllText($f.FullName); if ($t -match 'Palawan|Ospital ng') { $forbiddenText += $f.FullName } } catch { }
}
$templatePath=Join-Path $installerRoot 'poc\httpd.conf.template'; $rendered=Get-Content -LiteralPath $templatePath -Raw
# Render with non-sensitive deterministic sample values, matching runtime token names.
$rendered=$rendered.Replace('@@POC_HOME@@','C:/DCMS').Replace('@@PORT@@','8800').Replace('@@MYSQL_PORT@@','3307').Replace('@@BIND_ADDRESS@@','0.0.0.0').Replace('@@APP_KEY@@','base64sample').Replace('@@DB_NAME@@','dcms').Replace('@@DB_USER@@','dcms').Replace('@@DB_PASSWORD@@','sample').Replace('@@SYSTEM_ROOT@@','C:/Windows').Replace('@@WINDIR@@','C:/Windows').Replace('@@TEMP_DIR@@','C:/DCMS-Data/tmp').Replace('@@TMP_DIR@@','C:/DCMS-Data/tmp').Replace('@@SYSTEM32@@','C:/Windows/System32').Replace('@@COMSPEC@@','C:/Windows/System32/cmd.exe')
if ($badFiles.Count -or $badDirs.Count -or $forbiddenText.Count -or $rendered -match '\$ENV\{|@@') {
    throw "Staging audit failed. Forbidden files: $($badFiles.FullName -join ', '); data directories: $($badDirs.FullName -join ', '); institution text: $($forbiddenText -join ', '); rendered config has unresolved tokens: $($rendered -match '\$ENV\{|@@')"
}

# Role-specific manifests use AppRoot-relative paths. Only the role's manifest
# is installed by the Inno [Files] Check expression.
$manifestItems=[System.Collections.Generic.List[object]]::new()
function Add-ManifestTree([string]$Source,[string]$DestinationRelative,[string]$Role,[string[]]$HashNames=@()) {
    foreach ($f in Get-ChildItem -LiteralPath $Source -File -Recurse -Force) {
        $rel=($DestinationRelative.TrimEnd('/')+'/'+$f.FullName.Substring($Source.Length).TrimStart('\').Replace('\','/'))
        $hash=(Get-FileHash -LiteralPath $f.FullName -Algorithm SHA256).Hash
        $verifyHash=($HashNames -contains $f.Name) -or $f.Name -eq 'install-host.ps1' -or $f.Name -eq 'dcms-client.ps1'
        $manifestItems.Add([ordered]@{ role=$Role; path=$rel; size=[long]$f.Length; sha256=$hash; hashOnInstall=$verifyHash })
    }
}
Add-ManifestTree (Join-Path $Staging 'apache') 'apache' 'host' @('httpd.exe','libhttpd.dll','mod_fcgid.so')
Add-ManifestTree (Join-Path $Staging 'php') 'php' 'host' @('php.exe','php-cgi.exe','php_pdo_mysql.dll')
Add-ManifestTree (Join-Path $Staging 'mysql') 'mysql' 'host' @('mysqld.exe','mysql.exe','mysqladmin.exe','errmsg.sys')
Add-ManifestTree (Join-Path $appStage 'backend') 'backend' 'host'
Add-ManifestTree (Join-Path $appStage 'www') 'www' 'host'
Add-ManifestTree (Join-Path $appStage 'host') 'host' 'host'
Add-ManifestTree (Join-Path $appStage 'installer') 'installer' 'host'
Add-ManifestTree (Join-Path $Staging 'client') 'client' 'client'
$hostManifest=[ordered]@{ schemaVersion=1; role='host'; files=@($manifestItems | Where-Object role -eq 'host') }
$clientManifest=[ordered]@{ schemaVersion=1; role='client'; files=@($manifestItems | Where-Object role -eq 'client') }
$hostManifest | ConvertTo-Json -Depth 8 | Set-Content -LiteralPath (Join-Path $appStage 'payload-manifest.json') -Encoding UTF8
$clientManifest | ConvertTo-Json -Depth 8 | Set-Content -LiteralPath (Join-Path (Join-Path $Staging 'client') 'payload-manifest.json') -Encoding UTF8

foreach ($f in @((Join-Path $Staging 'apache'),(Join-Path $Staging 'php'),(Join-Path $Staging 'mysql'),(Join-Path $appStage 'backend'),(Join-Path $appStage 'www'),(Join-Path $appStage 'host'))) {
    $items=@(Get-ChildItem -LiteralPath $f -File -Recurse -Force); $bytes=($items | Measure-Object Length -Sum).Sum
    Write-Host ('{0}: {1} files, {2:N1} MB' -f $f,$items.Count,($bytes/1MB))
}
$total=(Get-ChildItem -LiteralPath $Staging -File -Recurse -Force | Measure-Object Length -Sum).Sum
Write-Host "Staging ready: $Staging ($([math]::Round($total/1MB,1)) MB)"
Write-Host 'Payload manifests created for Host and Client.'

# Compile only after every input and staged audit passes. Refuse a small output.
$compiler = 'C:\Program Files\Inno Setup 7\ISCC.exe'
$installerSource = Join-Path $installerRoot 'dcms.iss'
$installerOutput = Join-Path $installerRoot 'Output\dcms-setup-v1.exe'
if (Test-Path -LiteralPath $compiler -PathType Leaf) {
    & $compiler $installerSource
    if ($LASTEXITCODE -ne 0) { throw "Inno Setup compile failed (exit $LASTEXITCODE). Command: `"$compiler`" `"$installerSource`"" }
    if (-not (Test-Path -LiteralPath $installerOutput)) { throw "ISCC did not produce $installerOutput" }
    $built = Get-Item -LiteralPath $installerOutput
    if ($built.Length -lt 500MB) { Remove-Item -LiteralPath $installerOutput -Force; throw "Refusing to label the installer final: output is only $([math]::Round($built.Length/1MB,1)) MB; minimum is 500 MB." }
    Get-ChildItem -LiteralPath (Split-Path -Parent $installerOutput) -Filter '*.exe' -File | Where-Object FullName -ne $installerOutput | Remove-Item -Force
    Write-Host ('FINAL CANDIDATE: {0}; {1:N1} MB; LastWriteTime {2}' -f $installerOutput,($built.Length/1MB),$built.LastWriteTime)
} else {
    Write-Host "UNVERIFIED: Inno Setup 7 compiler not found at $compiler. Run: `"$compiler`" `"$installerSource`""
}
