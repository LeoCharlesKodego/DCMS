<#
.SYNOPSIS
    Host network choice for the DCMS Host Setup Config (PLAN 8.9.2/8.9.4).

.DESCRIPTION
    Lists this PC's own network connections with type/IP/status, validates that
    a chosen address really belongs to this PC, checks that the chosen port is
    free (suggesting the next free port when it is not), and warns on wireless
    or dynamically assigned (DHCP) addresses. It never changes Windows network
    settings and needs no elevation for listing/checking.

    Run without parameters for the interactive prompt flow. Use -ListOnly to
    print the choices, or -ChosenAddress/-Port for a one-shot assessment.
    -Json emits machine-readable output for the installer. Exit codes:
    0 = belongs to this PC and port is free, 1 = address not on this PC,
    2 = address ok but port in use (SuggestedPort in JSON).

    This is the logic core for the future Host Setup Config screen (D-077
    still decides the GUI shell). host-setup-config.ps1 wraps these functions
    in a WinForms form for manual testing.
#>
param(
    [string]$ChosenAddress,
    [int]$Port = 8800,
    [switch]$ListOnly,
    [switch]$Json,
    [switch]$NoMain
)

$ErrorActionPreference = 'Stop'

function Get-WifiSsidByInterfaceName {
    $map = @{}
    try {
        $output = & netsh wlan show interfaces 2>$null
        $currentName = $null
        foreach ($line in $output) {
            $trimmed = "$line".Trim()
            if ($trimmed -match '^Name\s*:\s*(.+)$') {
                $currentName = $Matches[1].Trim()
            } elseif ($currentName -and $trimmed -match '^SSID\s*:\s*(.+)$') {
                if (-not $map.ContainsKey($currentName)) {
                    $map[$currentName] = $Matches[1].Trim()
                }
            }
        }
    } catch {
        # No wireless interface or SSID hidden by Windows location settings:
        # choices simply carry no Ssid value.
    }
    return $map
}

function Get-HostNetworkChoices {
    $choices = @()
    $ssidByName = Get-WifiSsidByInterfaceName

    $adapters = Get-NetAdapter -ErrorAction SilentlyContinue |
        Where-Object { $_.Status -eq 'Up' }
    foreach ($adapter in $adapters) {
        $isWireless = ($adapter.MediaType -match '802\.11') -or
            ($adapter.InterfaceDescription -match 'Wi-Fi|Wireless|WLAN')
        $ips = Get-NetIPAddress -InterfaceIndex $adapter.ifIndex -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object { $_.IPAddress -notlike '169.254.*' }
        foreach ($ip in $ips) {
            $choices += [pscustomobject]@{
                InterfaceIndex = [int]$adapter.ifIndex
                Name           = $adapter.Name
                Description    = $adapter.InterfaceDescription
                MediaType      = "$($adapter.MediaType)"
                Status         = "$($adapter.Status)"
                IPAddress      = "$($ip.IPAddress)"
                Ssid           = $ssidByName[$adapter.Name]
                PrefixLength   = [int]$ip.PrefixLength
                AddressFamily  = "$($ip.AddressFamily)"
                PrefixOrigin   = "$($ip.PrefixOrigin)"
                IsWireless     = [bool]$isWireless
                IsDynamic      = ("$($ip.PrefixOrigin)" -eq 'Dhcp')
                IsLoopback     = ("$($ip.IPAddress)" -eq '127.0.0.1')
                IsPhysical     = [bool]$adapter.Physical
            }
        }
    }

    # Loopback is always a valid local-only choice (POC/testing).
    $choices += [pscustomobject]@{
        InterfaceIndex = 0
        Name           = 'Loopback'
        Description    = 'This PC only (127.0.0.1)'
        MediaType      = 'loopback'
        Status         = 'Up'
        IPAddress      = '127.0.0.1'
        Ssid           = $null
        PrefixLength   = 8
        AddressFamily  = 'IPv4'
        PrefixOrigin   = 'WellKnown'
        IsWireless     = $false
        IsDynamic      = $false
        IsLoopback     = $true
        IsPhysical     = $false
    }

    return $choices
}

function Test-AddressBelongsToHost {
    param([Parameter(Mandatory = $true)][string]$Address)

    try {
        $parsed = [System.Net.IPAddress]::Parse($Address).ToString()
    } catch {
        return $false
    }
    $choices = Get-HostNetworkChoices
    return [bool]($choices.IPAddress -contains $parsed)
}

function Test-PortAvailable {
    param(
        [Parameter(Mandatory = $true)][string]$Address,
        [Parameter(Mandatory = $true)][int]$Port
    )

    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener(
            [System.Net.IPAddress]::Parse($Address), $Port)
        $listener.Start()
        return $true
    } catch {
        return $false
    } finally {
        if ($null -ne $listener) { $listener.Stop() }
    }
}

function Find-NextFreePort {
    param(
        [Parameter(Mandatory = $true)][string]$Address,
        [Parameter(Mandatory = $true)][int]$StartPort,
        [int]$MaxTries = 50
    )

    for ($i = 0; $i -lt $MaxTries; $i++) {
        $candidate = $StartPort + $i
        if ($candidate -gt 65535) { break }
        if (Test-PortAvailable -Address $Address -Port $candidate) {
            return $candidate
        }
    }
    return $null
}

function Get-HostNetworkAssessment {
    param(
        [Parameter(Mandatory = $true)][string]$Address,
        [Parameter(Mandatory = $true)][int]$Port
    )

    $choices = Get-HostNetworkChoices
    $selected = $choices | Where-Object { $_.IPAddress -eq $Address } | Select-Object -First 1
    $belongs = [bool]$selected
    $warnings = @()

    if (-not $belongs) {
        $warnings += "Address $Address is not assigned to this PC. Choose one of the addresses listed for this PC."
    } else {
        if ($selected.IsWireless) {
            $warnings += 'Wireless connection selected. A wired Ethernet connection is recommended for a Host (stable address, no Wi-Fi drops).'
        }
        if ($selected.IsDynamic) {
            $warnings += 'Dynamic (DHCP) address. It can change when the PC rejoins the network; ask IT for a reserved/static address for the Host.'
        }
        if ($selected.IsLoopback) {
            $warnings += 'Loopback only (127.0.0.1): other PCs on the network cannot reach DCMS at this address.'
        }
    }

    $portAvailable = $false
    $suggestedPort = $null
    if ($belongs) {
        $portAvailable = Test-PortAvailable -Address $Address -Port $Port
        if (-not $portAvailable) {
            $suggestedPort = Find-NextFreePort -Address $Address -StartPort $Port
            if ($null -ne $suggestedPort) {
                $warnings += "Port $Port is already in use on $Address. Next free port: $suggestedPort."
            } else {
                $warnings += "Port $Port is already in use on $Address and no free port was found nearby."
            }
        }
    }

    return [pscustomobject]@{
        Address       = $Address
        Port          = $Port
        BelongsToHost = $belongs
        IsWireless    = if ($selected) { [bool]$selected.IsWireless } else { $false }
        IsDynamic     = if ($selected) { [bool]$selected.IsDynamic } else { $false }
        IsLoopback    = if ($selected) { [bool]$selected.IsLoopback } else { $false }
        PortAvailable = $portAvailable
        SuggestedPort = $suggestedPort
        Warnings      = $warnings
        Choices       = $choices
    }
}

if (-not $NoMain) {
    if ($ListOnly) {
        $list = Get-HostNetworkChoices
        if ($Json) {
            $list | ConvertTo-Json -Depth 3
        } else {
            $list | Format-Table Name, IPAddress, Ssid, MediaType, Status, PrefixOrigin, IsWireless, IsDynamic -AutoSize | Out-String | Write-Host
        }
        exit 0
    }

    if (-not $ChosenAddress) {
        $choices = Get-HostNetworkChoices
        Write-Host 'Network connections on this PC:'
        for ($i = 0; $i -lt $choices.Count; $i++) {
            $c = $choices[$i]
            $kind = if ($c.IsWireless) { 'Wi-Fi' } elseif ($c.IsLoopback) { 'Loopback' } else { 'Wired' }
            $ssidText = if ($c.IsWireless -and $c.Ssid) { " '$($c.Ssid)'" } else { '' }
            $addrKind = if ($c.IsDynamic) { 'dynamic (DHCP)' } else { 'static/reserved' }
            Write-Host ("{0,2}. {1} - {2} ({3}{6}, {4}) [{5}]" -f ($i + 1), $c.Name, $c.IPAddress, $kind, $addrKind, $c.Status, $ssidText)
        }
        $pick = Read-Host 'Choose a number'
        $index = 0
        if (-not [int]::TryParse($pick, [ref]$index) -or $index -lt 1 -or $index -gt $choices.Count) {
            Write-Host 'Invalid choice.'
            exit 1
        }
        $ChosenAddress = $choices[$index - 1].IPAddress
        $portAnswer = Read-Host "Port [$Port]"
        if ($portAnswer -ne '') {
            $Port = [int]$portAnswer
        }
    }

    $assessment = Get-HostNetworkAssessment -Address $ChosenAddress -Port $Port

    if ($Json) {
        $assessment | ConvertTo-Json -Depth 4
    } else {
        foreach ($warning in $assessment.Warnings) {
            Write-Host "WARNING: $warning"
        }
        if ($assessment.BelongsToHost -and $assessment.PortAvailable) {
            Write-Host "OK: $ChosenAddress`:$Port belongs to this PC and the port is free."
            Write-Host "Give this to IT: DCMS Host address http://${ChosenAddress}:$Port (clients open this address in a browser)."
        }
    }

    if (-not $assessment.BelongsToHost) { exit 1 }
    if (-not $assessment.PortAvailable) { exit 2 }
    exit 0
}
