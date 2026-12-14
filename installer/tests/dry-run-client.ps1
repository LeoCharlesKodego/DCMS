[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
$source=Join-Path $PSScriptRoot '..\client\dcms-client.ps1'
$root=Join-Path ([IO.Path]::GetTempPath()) ('dcms-client-dryrun-'+[guid]::NewGuid().ToString('N'))
try {
    $client=Join-Path $root 'client';New-Item -ItemType Directory -Path $client -Force|Out-Null
    $copy=Join-Path $client 'dcms-client.ps1';Copy-Item -LiteralPath $source -Destination $copy
    $entry=[ordered]@{role='client';path='client/dcms-client.ps1';size=(Get-Item $copy).Length;sha256=(Get-FileHash $copy -Algorithm SHA256).Hash;hashOnInstall=$true}
    [ordered]@{schemaVersion=1;role='client';files=@($entry)}|ConvertTo-Json -Depth 5|Set-Content -LiteralPath (Join-Path $client 'payload-manifest.json') -Encoding UTF8
    $config=Join-Path $root 'host-config.json'
    & (Join-Path $PSHOME 'powershell.exe') -NoProfile -ExecutionPolicy Bypass -File $copy -Action setup -HostAddress 127.0.0.1 -Port 1 -AllowUnreachable -ConfigPath $config -NonInteractive
    if($LASTEXITCODE -ne 0){throw "Client dry run failed ($LASTEXITCODE)"}
    $saved=Get-Content -LiteralPath $config -Raw|ConvertFrom-Json
    if($saved.host -ne '127.0.0.1' -or [int]$saved.port -ne 1){throw 'Client config readback mismatch'}
    'PASS: Client manifest and config save/readback dry run used only a temporary folder; no services were started.'
} finally { if(Test-Path $root){Remove-Item -LiteralPath $root -Recurse -Force} }
