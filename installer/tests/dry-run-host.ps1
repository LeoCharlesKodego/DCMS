[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
$source=Join-Path $PSScriptRoot '..\host\install-host.ps1'
$root=Join-Path ([IO.Path]::GetTempPath()) ('dcms-host-dryrun-'+[guid]::NewGuid().ToString('N'))
try {
    $exe=Join-Path $root 'php\php-cgi.exe';New-Item -ItemType Directory -Path (Split-Path -Parent $exe) -Force|Out-Null
    [IO.File]::WriteAllBytes($exe,[byte[]](1,2,3,4))
    $entry=[ordered]@{role='host';path='php/php-cgi.exe';size=(Get-Item $exe).Length;sha256=(Get-FileHash $exe -Algorithm SHA256).Hash;hashOnInstall=$true}
    [ordered]@{schemaVersion=1;role='host';files=@($entry)}|ConvertTo-Json -Depth 5|Set-Content -LiteralPath (Join-Path $root 'payload-manifest.json') -Encoding UTF8
    & (Join-Path $PSHOME 'powershell.exe') -NoProfile -ExecutionPolicy Bypass -File $source -AppRoot $root -DataRoot (Join-Path $root 'unused-data') -DryRun
    if($LASTEXITCODE -ne 0){throw "Host dry run failed ($LASTEXITCODE)"}
    'PASS: Host manifest dry run used only a temporary folder; no services were started.'
} finally { if(Test-Path $root){Remove-Item -LiteralPath $root -Recurse -Force} }
