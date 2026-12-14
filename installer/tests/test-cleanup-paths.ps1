[CmdletBinding()]
param()
$ErrorActionPreference='Stop'
$helper=Join-Path $PSScriptRoot '..\host\uninstall-dcms.ps1'
$root=Join-Path ([IO.Path]::GetTempPath()) ('dcms-cleanup-plan-'+[guid]::NewGuid().ToString('N'))
try {
    $app=Join-Path $root 'app';$data=Join-Path $root 'data';$pd=Join-Path $root 'programdata'
    New-Item -ItemType Directory -Path (Join-Path $data 'backups') -Force|Out-Null
    [IO.File]::WriteAllText((Join-Path $data 'backups\keep.txt'),'preserve')
    New-Item -ItemType Directory -Path (Join-Path $data 'nested\backups') -Force|Out-Null
    [IO.File]::WriteAllText((Join-Path $data 'nested\backups\nested-keep.txt'),'preserve')
    New-Item -ItemType Directory -Path (Join-Path $app 'backend\storage\backups') -Force|Out-Null
    [IO.File]::WriteAllText((Join-Path $app 'backend\storage\backups\app-keep.txt'),'preserve')
    $output=& (Join-Path $PSHOME 'powershell.exe') -NoProfile -ExecutionPolicy Bypass -File $helper -AppRoot $app -DataRoot $data -ProgramDataRoot $pd -DeleteData -PlanOnly 2>&1
    if($LASTEXITCODE -ne 0){throw 'Cleanup plan returned a failure.'}
    $backup=[IO.Path]::GetFullPath((Join-Path $data 'backups')).TrimEnd('\')
    foreach($line in $output){if("$line" -match '^PLAN: '){$target="$line".Substring(6);if($target -eq $backup -or $target.StartsWith($backup+'\',[StringComparison]::OrdinalIgnoreCase)){throw "Cleanup plan includes backup path: $target"}}}
    foreach($keep in @((Join-Path $data 'backups\keep.txt'),(Join-Path $data 'nested\backups\nested-keep.txt'),(Join-Path $app 'backend\storage\backups\app-keep.txt'))){if(-not (Test-Path $keep)){throw "Backup fixture was unexpectedly changed: $keep"}}
    'PASS: no cleanup plan path can reach the backups folder.'
} finally {if(Test-Path $root){Remove-Item -LiteralPath $root -Recurse -Force}}
