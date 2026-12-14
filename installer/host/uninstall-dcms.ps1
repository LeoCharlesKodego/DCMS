[CmdletBinding()]
param(
    [Parameter(Mandatory=$true)][string]$AppRoot,
    [string]$DataRoot = 'C:\DCMS-Data',
    [string]$ProgramDataRoot = $env:ProgramData,
    [switch]$DeleteData,
    [switch]$PlanOnly
)
$ErrorActionPreference='Stop'
function Get-SafeRoot([string]$Path,[string]$Label) {
    $full=[IO.Path]::GetFullPath($Path).TrimEnd('\')
    $driveRoot=[IO.Path]::GetPathRoot($full).TrimEnd('\')
    if(-not $full -or $full -eq $driveRoot -or $full.Length -le $driveRoot.Length+1){throw "Refusing unsafe $Label root: $full"}
    return $full
}
function Test-BackupPath([string]$Path) {
    $parts=$Path.Split([char[]]@([char]92,[char]47))
    return [bool]($parts | Where-Object { $_ -ieq 'backups' } | Select-Object -First 1)
}function Assert-Child([string]$Root,[string]$Path) {
    $full=[IO.Path]::GetFullPath($Path).TrimEnd('\');$prefix=$Root.TrimEnd('\')+'\'
    if(-not $full.StartsWith($prefix,[StringComparison]::OrdinalIgnoreCase)){throw "Refusing cleanup path outside known root: $full"}
    if(Test-BackupPath $full){throw "Refusing any cleanup path that can touch backups: $full"}
    return $full
}
function Get-TreeCleanupPlan([string]$Root,[string]$GuardRoot) {
    $result=[System.Collections.Generic.List[string]]::new()
    if(-not (Test-Path -LiteralPath $Root)){return $result}
    foreach($entry in Get-ChildItem -LiteralPath $Root -Force){
        if($entry.PSIsContainer -and $entry.Name -ieq 'backups'){continue}
        if($entry.PSIsContainer){foreach($child in (Get-TreeCleanupPlan $entry.FullName $GuardRoot)){$result.Add($child)};if(-not (Get-ChildItem -LiteralPath $entry.FullName -Force -ErrorAction SilentlyContinue)){$result.Add((Assert-Child $GuardRoot $entry.FullName))}}
        else{$result.Add((Assert-Child $GuardRoot $entry.FullName))}
    }
    return $result
}
function Remove-TreePreservingBackups([string]$Root,[string]$GuardRoot) {
    if(-not (Test-Path -LiteralPath $Root)){return}
    foreach($entry in Get-ChildItem -LiteralPath $Root -Force){
        if($entry.PSIsContainer -and $entry.Name -ieq 'backups'){Write-Output "PRESERVED: $($entry.FullName)";continue}
        if($entry.PSIsContainer){Remove-TreePreservingBackups $entry.FullName $GuardRoot;if(-not (Get-ChildItem -LiteralPath $entry.FullName -Force -ErrorAction SilentlyContinue)){Remove-Item -LiteralPath (Assert-Child $GuardRoot $entry.FullName) -Force}}
        else{Remove-Item -LiteralPath (Assert-Child $GuardRoot $entry.FullName) -Force}
    }
}
$app=Get-SafeRoot $AppRoot 'AppRoot';$data=Get-SafeRoot $DataRoot 'DataRoot';$pd=Get-SafeRoot $ProgramDataRoot 'ProgramDataRoot'
$programDcms=Join-Path $pd 'DCMS';$backupRoot=Join-Path $data 'backups'
$plan=[System.Collections.Generic.List[string]]::new()
$appDirs=@('logs','www','storage','backend','php','apache','mysql','host','installer','temp','client')
foreach($name in $appDirs){foreach($item in (Get-TreeCleanupPlan (Join-Path $app $name) $app)){$plan.Add($item)}}
$programDcms=Join-Path $pd 'DCMS'
foreach($item in (Get-TreeCleanupPlan $programDcms $pd)){$plan.Add($item)}
if($DeleteData){foreach($item in (Get-TreeCleanupPlan $data $data)){$plan.Add($item)}}
foreach($item in $plan){if(Test-BackupPath $item){throw "Cleanup plan would touch backups: $item"}}
if($PlanOnly){$plan|ForEach-Object{"PLAN: $_"};if($DeleteData){"PRESERVE: $backupRoot"};exit 0}

# Host-only resources are removed only when this AppRoot contains the Host runtime.
$hostInstall=Test-Path -LiteralPath (Join-Path $app 'mysql\bin\mysqld.exe')
if($hostInstall){
    $services=@('DCMSApache','DCMSMySQL','DCMSApacheTest','DCMSMySQLTest')
    $services += @(Get-Service -Name 'DCMS*Test*' -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Name)
    $pids=@()
    foreach($name in ($services|Select-Object -Unique)){
        $service=Get-Service -Name $name -ErrorAction SilentlyContinue;if(-not $service){continue}
        $instance=Get-CimInstance Win32_Service -Filter "Name='$name'" -ErrorAction SilentlyContinue
        if($instance.ProcessId -gt 0){$pids += [int]$instance.ProcessId}
        Stop-Service -Name $name -Force -ErrorAction SilentlyContinue
        try{(Get-Service -Name $name -ErrorAction SilentlyContinue).WaitForStatus('Stopped','00:00:45')}catch{}
        & sc.exe delete $name | Out-Null
    }
    foreach($processId in $pids){Stop-Process -Id $processId -Force -ErrorAction SilentlyContinue}
    Get-NetFirewallRule -ErrorAction SilentlyContinue | Where-Object { $_.DisplayName -match '^DCMS( Host| Test)' } | Remove-NetFirewallRule -ErrorAction SilentlyContinue
    Get-ScheduledTask -ErrorAction SilentlyContinue | Where-Object { $_.TaskName -match 'DCMS' } | Unregister-ScheduledTask -Confirm:$false -ErrorAction SilentlyContinue
}
$prefix=$app.TrimEnd('\')+'\'
$skipPids=@([int]$PID)
$self=Get-CimInstance Win32_Process -Filter "ProcessId=$PID" -ErrorAction SilentlyContinue
if($self -and $self.ParentProcessId){$skipPids += [int]$self.ParentProcessId}
foreach($process in Get-CimInstance Win32_Process -ErrorAction SilentlyContinue){
    if($skipPids -contains [int]$process.ProcessId){continue}
    if($process.Name -match '^(unins|setup).*\.exe$'){continue}
    if($process.ExecutablePath -and $process.ExecutablePath.StartsWith($prefix,[StringComparison]::OrdinalIgnoreCase)){Stop-Process -Id $process.ProcessId -Force -ErrorAction SilentlyContinue}
}
foreach($name in $appDirs){$target=Join-Path $app $name;if(Test-Path -LiteralPath $target){Remove-TreePreservingBackups $target $app;if(-not (Get-ChildItem -LiteralPath $target -Force -ErrorAction SilentlyContinue)){Remove-Item -LiteralPath (Assert-Child $app $target) -Force}}}
if(Test-Path -LiteralPath $programDcms){Remove-TreePreservingBackups $programDcms $pd;if(-not (Get-ChildItem -LiteralPath $programDcms -Force -ErrorAction SilentlyContinue)){Remove-Item -LiteralPath (Assert-Child $pd $programDcms) -Force}}
if($DeleteData -and (Test-Path -LiteralPath $data)){Remove-TreePreservingBackups $data $data}
Write-Output 'DCMS cleanup completed. The backups folder was preserved.'
