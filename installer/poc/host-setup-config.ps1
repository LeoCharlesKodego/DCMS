<#
.SYNOPSIS
    POC WinForms screen for the Host network choice (PLAN 8.9.2/8.9.4, D-077).

.DESCRIPTION
    Thin GUI over host-network.ps1: pick one of this PC's addresses from the
    list, check a port (default 8800), see plain-word warnings, and copy the
    "Give this to IT" summary. This proves the screen shape only; the final
    Host Setup Config shell still depends on the D-077 framework decision and
    on the installer (8.9.1) that will host it.

    Run with:  powershell -STA -File host-setup-config.ps1
    Self-test: powershell -STA -File host-setup-config.ps1 -SelfTest
#>
param(
    [switch]$SelfTest
)

$ErrorActionPreference = 'Stop'

. (Join-Path $PSScriptRoot 'host-network.ps1') -NoMain

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

$script:Choices = @(Get-HostNetworkChoices)

function New-HostSetupForm {
    $form = New-Object System.Windows.Forms.Form
    $form.Text = 'DCMS Host Setup - Network'
    $form.Size = New-Object System.Drawing.Size(680, 440)

    $lblIntro = New-Object System.Windows.Forms.Label
    $lblIntro.Text = 'Choose the network address and port other PCs will use to reach DCMS.'
    $lblIntro.Location = New-Object System.Drawing.Point(16, 14)
    $lblIntro.Size = New-Object System.Drawing.Size(620, 30)
    [void]$form.Controls.Add($lblIntro)

    $lblAddr = New-Object System.Windows.Forms.Label
    $lblAddr.Text = 'Address on this PC:'
    $lblAddr.Location = New-Object System.Drawing.Point(16, 54)
    $lblAddr.Size = New-Object System.Drawing.Size(150, 24)
    [void]$form.Controls.Add($lblAddr)

    $cmb = New-Object System.Windows.Forms.ComboBox
    $cmb.Location = New-Object System.Drawing.Point(172, 50)
    $cmb.Size = New-Object System.Drawing.Size(460, 24)
    $cmb.DropDownStyle = 'DropDownList'
    foreach ($c in $script:Choices) {
        $kind = if ($c.IsWireless) { 'Wi-Fi' } elseif ($c.IsLoopback) { 'Loopback' } else { 'Wired' }
        $addrKind = if ($c.IsDynamic) { 'dynamic (DHCP)' } else { 'static/reserved' }
        $ssidText = if ($c.IsWireless -and $c.Ssid) { " '$($c.Ssid)'" } else { '' }
        [void]$cmb.Items.Add("$($c.Name) - $($c.IPAddress) ($kind$ssidText, $addrKind)")
    }
    if ($cmb.Items.Count -gt 0) { $cmb.SelectedIndex = 0 }
    [void]$form.Controls.Add($cmb)

    $lblPort = New-Object System.Windows.Forms.Label
    $lblPort.Text = 'Port:'
    $lblPort.Location = New-Object System.Drawing.Point(16, 94)
    $lblPort.Size = New-Object System.Drawing.Size(150, 24)
    [void]$form.Controls.Add($lblPort)

    $txtPort = New-Object System.Windows.Forms.TextBox
    $txtPort.Location = New-Object System.Drawing.Point(172, 90)
    $txtPort.Size = New-Object System.Drawing.Size(120, 24)
    $txtPort.Text = '8800'
    [void]$form.Controls.Add($txtPort)

    $lblWarn = New-Object System.Windows.Forms.Label
    $lblWarn.Location = New-Object System.Drawing.Point(16, 130)
    $lblWarn.Size = New-Object System.Drawing.Size(620, 60)
    $lblWarn.ForeColor = [System.Drawing.Color]::DarkRed
    [void]$form.Controls.Add($lblWarn)

    $txtSummary = New-Object System.Windows.Forms.TextBox
    $txtSummary.Location = New-Object System.Drawing.Point(16, 200)
    $txtSummary.Size = New-Object System.Drawing.Size(620, 130)
    $txtSummary.Multiline = $true
    $txtSummary.ReadOnly = $true
    $txtSummary.WordWrap = $true
    [void]$form.Controls.Add($txtSummary)

    $btnCheck = New-Object System.Windows.Forms.Button
    $btnCheck.Text = 'Check address and port'
    $btnCheck.Location = New-Object System.Drawing.Point(16, 350)
    $btnCheck.Size = New-Object System.Drawing.Size(200, 32)
    [void]$form.Controls.Add($btnCheck)

    $btnCopy = New-Object System.Windows.Forms.Button
    $btnCopy.Text = 'Copy "Give this to IT" summary'
    $btnCopy.Location = New-Object System.Drawing.Point(232, 350)
    $btnCopy.Size = New-Object System.Drawing.Size(240, 32)
    [void]$form.Controls.Add($btnCopy)

    $btnCheck.Add_Click({
        $portValue = 0
        if (-not [int]::TryParse($txtPort.Text.Trim(), [ref]$portValue) -or $portValue -lt 1 -or $portValue -gt 65535) {
            $lblWarn.Text = 'Enter a port number between 1 and 65535.'
            $txtSummary.Text = ''
            return
        }
        $selected = $script:Choices[$cmb.SelectedIndex]
        $a = Get-HostNetworkAssessment -Address $selected.IPAddress -Port $portValue
        $lblWarn.Text = ($a.Warnings -join ' ')
        $usePort = if ($a.PortAvailable) { $a.Port } else { $a.SuggestedPort }
        $lines = @(
            'Give this to IT:',
            "DCMS Host address: http://$($selected.IPAddress):$usePort",
            'Open that address in a browser on client PCs. The Host PC must stay on and must not sleep.'
        )
        if (-not $a.PortAvailable -and $null -ne $a.SuggestedPort) {
            $lines += "Note: port $portValue was already in use, so the next free port $usePort is shown above."
        }
        $txtSummary.Text = ($lines -join "`r`n")
    })

    $btnCopy.Add_Click({
        if ($txtSummary.Text -ne '') {
            [System.Windows.Forms.Clipboard]::SetText($txtSummary.Text)
        }
    })

    return $form
}

if ($SelfTest) {
    $testForm = New-HostSetupForm
    $ok = $null -ne $testForm -and $testForm.Controls.Count -ge 6
    if ($ok) {
        Write-Host "GUI_SELFTEST_PASS controls=$($testForm.Controls.Count) choices=$($script:Choices.Count)"
    } else {
        Write-Host 'GUI_SELFTEST_FAIL'
    }
    $testForm.Dispose()
    if (-not $ok) { exit 1 }
    exit 0
}

$form = New-HostSetupForm
[void]$form.ShowDialog()
$form.Dispose()
