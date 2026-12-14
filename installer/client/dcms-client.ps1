<#
.SYNOPSIS
    DCMS Client setup and launcher.

.DESCRIPTION
    The Client installs no web server, PHP, MySQL or database: it only remembers
    the address of an existing DCMS Host and opens it in the default browser.

    Actions:
      setup   Validate + test the Host address, then save host-config.json.
              Used by the installer (Client mode) and for manual repair.
      test    Test the configured/entered Host without saving anything.
      launch  Default. Open the saved Host in the browser (first run asks).

    The address is saved in C:\ProgramData\DCMS\host-config.json so every
    Windows account on the Client PC shares it. The installer creates that
    folder and grants standard users modify, so the address can be changed
    without Administrator.

    A saved Host is tested before the browser opens. If it does not answer, the
    user is asked to confirm opening it anyway; the Client never silently
    finishes with an unreachable Host. Every step is written with a timestamp
    to AppRoot\logs\setup-client.log (the installer creates it).

    Exit codes: 0 ok, 1 failed/refused, 2 bad address/port, 3 Host unreachable.
#>
param(
    [ValidateSet('launch', 'setup', 'test')]
    [string]$Action = 'launch',
    [string]$HostAddress = '',
    [ValidateRange(1, 65535)]
    [int]$Port = 8800,
    [switch]$AllowUnreachable,
    [switch]$NonInteractive,
    [string]$ConfigPath = (Join-Path $env:ProgramData 'DCMS\host-config.json')
)

$ErrorActionPreference = 'Stop'

$appRoot = Split-Path -Parent $PSScriptRoot
$appLogs = Join-Path $appRoot 'logs'
$scriptLog = Join-Path $appLogs 'setup-client.log'

function Write-Step {
    param([string]$Message = '')
    $line = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Message
    Write-Host $line
    try { Add-Content -LiteralPath $scriptLog -Value $line -Encoding UTF8 -ErrorAction Stop } catch { }
}

$programDataLog = Join-Path $env:ProgramData 'DCMS\logs\setup-client.log'
try {
    New-Item -ItemType Directory -Path $appLogs -Force -ErrorAction Stop | Out-Null
    if (-not (Test-Path -LiteralPath $scriptLog)) { New-Item -ItemType File -Path $scriptLog -Force -ErrorAction Stop | Out-Null }
    Add-Content -LiteralPath $scriptLog -Value '' -Encoding UTF8 -ErrorAction Stop
} catch {
    $scriptLog = $programDataLog
    New-Item -ItemType Directory -Path (Split-Path -Parent $scriptLog) -Force | Out-Null
    if (-not (Test-Path -LiteralPath $scriptLog)) { New-Item -ItemType File -Path $scriptLog -Force | Out-Null }
    Add-Content -LiteralPath $scriptLog -Value '' -Encoding UTF8
}
function Show-DialogText([string]$Prompt, [string]$Title, [string]$Default = '') {
    if ($NonInteractive -or -not [Environment]::UserInteractive) { return (Read-Host $Prompt) }
    try {
        Add-Type -AssemblyName Microsoft.VisualBasic
        return [Microsoft.VisualBasic.Interaction]::InputBox($Prompt, $Title, $Default)
    } catch {
        return (Read-Host $Prompt)
    }
}

function Show-DialogYesNo([string]$Message, [string]$Title) {
    if ($NonInteractive -or -not [Environment]::UserInteractive) { return $false }
    try {
        Add-Type -AssemblyName System.Windows.Forms
        return ([System.Windows.Forms.MessageBox]::Show($Message, $Title,
                [System.Windows.Forms.MessageBoxButtons]::YesNo,
                [System.Windows.Forms.MessageBoxIcon]::Warning) -eq [System.Windows.Forms.DialogResult]::Yes)
    } catch {
        return $false
    }
}

function Show-DialogError([string]$Message, [string]$Title) {
    Write-Step "ERROR: $Message"
    if ($NonInteractive -or -not [Environment]::UserInteractive) { return }
    try {
        Add-Type -AssemblyName System.Windows.Forms
        [System.Windows.Forms.MessageBox]::Show($Message, $Title,
            [System.Windows.Forms.MessageBoxButtons]::OK,
            [System.Windows.Forms.MessageBoxIcon]::Error) | Out-Null
    } catch { }
}

function Normalize-HostAddress([string]$Value) {
    $clean = ($Value -replace '^\s*https?://', '').Trim().TrimEnd('/')
    # A pasted address can include a port; -Port wins, but do not merge them.
    if ($clean -match '^(?<host>[^:/\s]+)(:(?<port>\d+))?$') {
        return $Matches['host']
    }
    return $clean
}

function Test-HostAddressSyntax([string]$Address) {
    # Host names and IPv4 addresses only (no quotes, spaces or URL syntax),
    # so the value is safe to pass to the browser and to save as JSON.
    return ($Address -match '^[A-Za-z0-9]([A-Za-z0-9\.\-]*[A-Za-z0-9])?$')
}

function Test-DcmsHost([string]$Address, [int]$TestPort) {
    $url = 'http://{0}:{1}/api/health' -f $Address, $TestPort
    try {
        $response = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 8 -ErrorAction Stop
        if ($response.StatusCode -ne 200) {
            $script:HostTestMessage = "The server answered HTTP $($response.StatusCode) at $url. This may be the wrong port or a non-DCMS server."
            $script:HostTestCategory = 'wrong-server'
        } else {
            $payload = $response.Content | ConvertFrom-Json -ErrorAction SilentlyContinue
            if ($payload -and $payload.status -eq 'ok' -and $payload.application -match '^DCMS') {
                $script:HostTestMessage = "DCMS Host reachable: $url (HTTP 200)"
                Write-Step $script:HostTestMessage
                return $true
            }
            $script:HostTestMessage = "A server answered at $url, but it did not identify itself as DCMS. Check the Host address and port."
            $script:HostTestCategory = 'wrong-server'
        }
    } catch {
        $status = $null
        try { if ($_.Exception.Response) { $status = [int]$_.Exception.Response.StatusCode } } catch { }
        if ($null -ne $status) {
            $script:HostTestMessage = "The server answered HTTP $status at $url. This is likely the wrong port or a server that is not DCMS."
            $script:HostTestCategory = 'wrong-server'
        } else {
            $script:HostTestMessage = "Could not reach $url. Check that the Host PC is on, the port is correct, and its firewall allows inbound TCP $TestPort. Details: $( $_.Exception.Message)"
            $script:HostTestCategory = if ($_.Exception.Message -match 'actively refused|refused') { 'wrong-port' } else { 'unreachable' }
        }
    }
    Write-Step $script:HostTestMessage
    return $false
}

function Test-ClientPayloadManifest {
    $manifestPath = Join-Path $PSScriptRoot 'payload-manifest.json'
    if (-not (Test-Path -LiteralPath $manifestPath -PathType Leaf)) { throw "Client payload manifest missing: $manifestPath. Re-download the installer." }
    $manifest = Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json -ErrorAction Stop
    $issues=@()
    foreach($item in $manifest.files){
        if($item.role -ne 'client'){continue}
        if([IO.Path]::IsPathRooted($item.path) -or $item.path -match '(^|/)\.\.(/|$)'){$issues+="Unsafe manifest path: $($item.path)";continue}
        $target=Join-Path $appRoot ($item.path.Replace('/','\'))
        if(-not (Test-Path -LiteralPath $target -PathType Leaf)){$issues+="Missing: $($item.path)";continue}
        $file=Get-Item -LiteralPath $target
        if([long]$file.Length -ne [long]$item.size){$issues+="Size mismatch: $($item.path)";continue}
        if($item.hashOnInstall -and (Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash -ne $item.sha256){$issues+="SHA-256 mismatch: $($item.path)"}
    }
    if($issues.Count){throw ('Client payload verification failed; re-download the installer. '+($issues -join '; '))}
    Write-Step 'client payload manifest verified'
}
function Grant-UsersModify([string]$Path) {
    if (-not $Path) { return }
    try {
        $principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
        if ($principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
            & icacls.exe $Path /grant '*S-1-5-32-545:(OI)(CI)M' /T /Q 2>&1 | Out-Null
        }
    } catch { }
}

function Save-ClientConfig([string]$Address, [int]$SavePort) {
    $directory = Split-Path -Parent $ConfigPath
    if (-not (Test-Path $directory)) { New-Item -ItemType Directory -Path $directory -Force | Out-Null }
    # Let standard users change the address later without Administrator.
    Grant-UsersModify $directory
    $config = [ordered]@{
        host      = $Address
        port      = $SavePort
        url       = 'http://{0}:{1}/' -f $Address, $SavePort
        healthUrl = 'http://{0}:{1}/api/health' -f $Address, $SavePort
        updatedAt = (Get-Date -Format o)
    }
    $temp = "$ConfigPath.tmp"
    ConvertTo-Json -InputObject $config | Set-Content -LiteralPath $temp -Encoding ASCII
    Move-Item -LiteralPath $temp -Destination $ConfigPath -Force
    $saved = Read-ClientConfig
    if (-not $saved -or $saved.host -ne $Address -or [int]$saved.port -ne $SavePort) {
        throw "Client config could not be verified after saving: $ConfigPath"
    }
    Write-Step "verified saved Host config at $ConfigPath"
    Write-Step "saved Host $Address (port $SavePort) to $ConfigPath"
}

function Read-ClientConfig {
    if (-not (Test-Path -LiteralPath $ConfigPath)) { return $null }
    try {
        return (Get-Content -Raw -LiteralPath $ConfigPath | ConvertFrom-Json)
    } catch {
        Write-Step "WARNING: could not read $ConfigPath ($($_.Exception.Message)); asking again"
        return $null
    }
}

function Read-HostSettings {
    $address = Normalize-HostAddress (Show-DialogText 'DCMS Host address or name (ask your IT, for example 192.168.1.50)' 'DCMS Client' $HostAddress)
    if ([string]::IsNullOrWhiteSpace($address)) {
        Show-DialogError "No Host address was entered. Run the DCMS Client again and enter the Host address given by your IT." 'DCMS Client'
        exit 2
    }
    if (-not (Test-HostAddressSyntax $address)) {
        Show-DialogError "'$address' is not a valid Host address or name. Enter a name such as dcms-host or an address such as 192.168.1.50." 'DCMS Client'
        exit 2
    }
    $portAnswer = Show-DialogText 'Host port' 'DCMS Client' "$Port"
    $parsedPort = 0
    if (-not [int]::TryParse("$portAnswer".Trim(), [ref]$parsedPort) -or $parsedPort -lt 1 -or $parsedPort -gt 65535) {
        Show-DialogError "'$portAnswer' is not a valid port. Enter a number between 1 and 65535 (usual DCMS port: 8800)." 'DCMS Client'
        exit 2
    }
    return [pscustomobject]@{ Host = $address; Port = $parsedPort }
}

# ---------------------------------------------------------------------------
Write-Step ''
Write-Step "===== DCMS Client $Action started ====="

try {
    if (-not (Test-Path $appLogs)) { New-Item -ItemType Directory -Path $appLogs -Force | Out-Null }
} catch { }

switch ($Action) {
    'test' {
        $address = Normalize-HostAddress $HostAddress
        if ([string]::IsNullOrWhiteSpace($address)) {
            Write-Step 'ERROR: -HostAddress is required for -Action test'
            exit 2
        }
        if (-not (Test-HostAddressSyntax $address)) {
            Write-Step "ERROR: '$address' is not a valid Host address or name. Use a name such as dcms-host or an address such as 192.168.1.50."
            exit 2
        }
        if (Test-DcmsHost $address $Port) {
            Write-Step "Host reachable: http://${address}:$Port/"
            exit 0
        }
        Write-Step "ERROR: $HostTestMessage"
        if ($script:HostTestCategory -eq 'wrong-server') { exit 4 }
        if ($script:HostTestCategory -eq 'wrong-port') { exit 5 }
        exit 3
    }

    'setup' {
        Test-ClientPayloadManifest

        $address = Normalize-HostAddress $HostAddress
        if ([string]::IsNullOrWhiteSpace($address)) {
            Write-Step 'ERROR: -HostAddress is required for -Action setup'
            exit 2
        }
        if (-not (Test-HostAddressSyntax $address)) {
            Write-Step "ERROR: '$address' is not a valid Host address or name. Use a name such as dcms-host or an address such as 192.168.1.50."
            exit 2
        }
        # The installer runs this elevated: make the log folder writable for the
        # shortcut, which runs as the signed-in user.
        if (Test-Path $appLogs) { Grant-UsersModify $appLogs }
        $reachable = Test-DcmsHost $address $Port
        if (-not $reachable -and -not $AllowUnreachable) {
            Write-Step "ERROR: $HostTestMessage - the address was not saved."
            exit 3
        }
        if (-not $reachable) {
            Write-Step "WARNING: $HostTestMessage - saving the address because -AllowUnreachable was requested."
        }
        Save-ClientConfig $address $Port
        Write-Step '===== DCMS Client setup finished ====='
        exit 0
    }

    default {
        Test-ClientPayloadManifest
        $config = Read-ClientConfig
        $address = $null
        $usePort = $Port
        $reachable = $null
        if ($config -and $config.host) {
            $address = $config.host
            if ($config.port) { $usePort = [int]$config.port }
            if (-not (Test-HostAddressSyntax $address)) {
                Write-Step "ERROR: the saved Host address '$address' is not valid. Delete $ConfigPath or run -Action setup with the correct address."
                exit 2
            }
        } else {
            $settings = Read-HostSettings
            $address = $settings.Host
            $usePort = $settings.Port
            $reachable = Test-DcmsHost $address $usePort
            if (-not $reachable -and -not $AllowUnreachable) {
                $proceed = Show-DialogYesNo ("{3}{2}{2}Save it and open DCMS anyway?" -f $address, $usePort, [Environment]::NewLine, $script:HostTestMessage) 'DCMS Client'
                if (-not $proceed) {
                    Write-Step "ERROR: Host not reachable; the address was not saved and DCMS was not opened."
                    exit 3
                }
            }
            Save-ClientConfig $address $usePort
        }

        if ($null -eq $reachable) { $reachable = Test-DcmsHost $address $usePort }
        if (-not $reachable -and -not $AllowUnreachable) {
            $proceed = Show-DialogYesNo ("{3}{2}{2}Open DCMS anyway?" -f $address, $usePort, [Environment]::NewLine, $script:HostTestMessage) 'DCMS Client'
            if (-not $proceed) {
                Write-Step 'ERROR: Host not reachable; DCMS was not opened.'
                exit 3
            }
        }
        $target = 'http://{0}:{1}/' -f $address, $usePort
        Write-Step "opening $target"
        Start-Process $target
        Write-Step '===== DCMS Client launched ====='
        exit 0
    }
} catch {
    Show-DialogError ("DCMS Client could not continue.{0}{0}{1}{0}{0}Log: {2}" -f [Environment]::NewLine, $_.Exception.Message, $scriptLog) 'DCMS Client'
    Write-Step "===== DCMS Client failed ====="
    exit 1
}
