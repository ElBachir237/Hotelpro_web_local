#requires -version 5.1
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)][string]$HotelName,
    [Parameter(Mandatory = $true)][string]$AdminPassword,
    [Parameter(Mandatory = $true)][string]$DbPassword,
    [Parameter(Mandatory = $true)][string]$DetectedIP,
    [Parameter(Mandatory = $true)][string]$WebPort,
    [Parameter(Mandatory = $true)][string]$InstallRoot,
    [Parameter(Mandatory = $false)][string]$CreateDesktopShortcut = "false"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

# -------------------------------------------------------------------
# Configuration globale
# -------------------------------------------------------------------
$global:LogDirectory = "C:\HotelApp"
$global:LogFile = Join-Path $global:LogDirectory "install.log"
$global:StateFile = Join-Path $global:LogDirectory "install-state.json"
$scriptsRoot = Join-Path $InstallRoot "scripts"
$laragonRoot = "C:\laragon"
$laravelRoot = Join-Path $laragonRoot "www\hotel"

function Resolve-LocalIPv4 {
    try {
        $route = Get-NetRoute -DestinationPrefix "0.0.0.0/0" -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object { $_.NextHop -ne "0.0.0.0" } |
            Sort-Object RouteMetric, InterfaceMetric |
            Select-Object -First 1

        if ($route) {
            $ip = Get-NetIPAddress -AddressFamily IPv4 -InterfaceIndex $route.InterfaceIndex -ErrorAction SilentlyContinue |
                Where-Object { $_.IPAddress -notlike "127.*" -and $_.IPAddress -notlike "169.254.*" } |
                Select-Object -First 1 -ExpandProperty IPAddress
            if ($ip) { return $ip }
        }

        $fallback = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object {
                $_.IPAddress -notlike "127.*" -and
                $_.IPAddress -notlike "169.254.*" -and
                $_.InterfaceAlias -notmatch "vEthernet|Virtual|VPN|Loopback"
            } |
            Sort-Object InterfaceMetric |
            Select-Object -First 1 -ExpandProperty IPAddress
        if ($fallback) { return $fallback }
    }
    catch {}

    return "127.0.0.1"
}

function Write-Log {
    param(
        [Parameter(Mandatory = $true)][string]$Message,
        [Parameter(Mandatory = $false)][ValidateSet("INFO", "WARN", "ERROR")][string]$Level = "INFO"
    )
    if (-not (Test-Path -LiteralPath $global:LogDirectory)) {
        New-Item -ItemType Directory -Path $global:LogDirectory -Force | Out-Null
    }
    $line = "{0} [{1}] {2}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $Level, $Message
    Add-Content -LiteralPath $global:LogFile -Value $line -Encoding UTF8
}

function Save-State {
    param(
        [Parameter(Mandatory = $true)][hashtable]$State
    )
    $json = $State | ConvertTo-Json -Depth 6
    $json | Set-Content -LiteralPath $global:StateFile -Encoding UTF8
}

function Show-UserErrorPrompt {
    param(
        [Parameter(Mandatory = $true)][string]$SimpleMessage
    )
    Add-Type -AssemblyName System.Windows.Forms
    $result = [System.Windows.Forms.MessageBox]::Show(
        "$SimpleMessage`n`nVoulez-vous réessayer ?",
        "Installation MonHotel",
        [System.Windows.Forms.MessageBoxButtons]::RetryCancel,
        [System.Windows.Forms.MessageBoxIcon]::Warning
    )
    return $result
}

function Invoke-PhaseScript {
    param(
        [Parameter(Mandatory = $true)][string]$PhaseName,
        [Parameter(Mandatory = $true)][string]$ScriptPath,
        [Parameter(Mandatory = $true)][hashtable]$Arguments
    )

    $attempt = 1
    while ($true) {
        Write-Log "Début phase [$PhaseName] tentative #$attempt."
        try {
            & $ScriptPath @Arguments
            Write-Log "Phase [$PhaseName] terminée avec succès."
            break
        }
        catch {
            $errorDetails = $_.Exception.Message
            Write-Log "Échec phase [$PhaseName] : $errorDetails" "ERROR"
            $prompt = Show-UserErrorPrompt -SimpleMessage "La phase '$PhaseName' a échoué."
            if ($prompt -eq [System.Windows.Forms.DialogResult]::Retry) {
                $attempt++
                continue
            }
            throw
        }
    }
}

function Invoke-RollbackSafe {
    param(
        [Parameter(Mandatory = $true)][string]$Reason
    )
    try {
        $rollbackScript = Join-Path $scriptsRoot "rollback.ps1"
        if (Test-Path -LiteralPath $rollbackScript) {
            Write-Log "Rollback déclenché. Raison: $Reason" "WARN"
            & $rollbackScript -InstallRoot $InstallRoot -LaragonRoot $laragonRoot -LaravelRoot $laravelRoot -LogFile $global:LogFile -DetectedIP $DetectedIP -WebPort $WebPort
            Write-Log "Rollback terminé."
        }
        else {
            Write-Log "Script rollback introuvable: $rollbackScript" "ERROR"
        }
    }
    catch {
        Write-Log "Rollback en erreur: $($_.Exception.Message)" "ERROR"
    }
}

try {
    Write-Log "===================================================="
    Write-Log "Démarrage installation MonHotel."

    $effectiveIP = $DetectedIP
    if ([string]::IsNullOrWhiteSpace($effectiveIP) -or $effectiveIP -like "127.*") {
        $effectiveIP = Resolve-LocalIPv4
        Write-Log "IP corrigée automatiquement: $DetectedIP -> $effectiveIP" "WARN"
    }

    $state = @{
        HotelName             = $HotelName
        DetectedIP            = $effectiveIP
        WebPort               = $WebPort
        InstallRoot           = $InstallRoot
        LaragonRoot           = $laragonRoot
        LaravelRoot           = $laravelRoot
        CreateDesktopShortcut = $CreateDesktopShortcut
        StartedAt             = (Get-Date).ToString("s")
    }
    Save-State -State $state

    $commonArgs = @{
        HotelName             = $HotelName
        AdminPassword         = $AdminPassword
        DbPassword            = $DbPassword
        DetectedIP            = $effectiveIP
        WebPort               = $WebPort
        InstallRoot           = $InstallRoot
        LaragonRoot           = $laragonRoot
        LaravelRoot           = $laravelRoot
        LogFile               = $global:LogFile
        CreateDesktopShortcut = $CreateDesktopShortcut
    }

    # Phase 1
    Invoke-PhaseScript -PhaseName "Installation des composants serveur" `
        -ScriptPath (Join-Path $scriptsRoot "check-prerequisites.ps1") `
        -Arguments $commonArgs

    # Phase 2
    Invoke-PhaseScript -PhaseName "Installation Laragon silencieuse" `
        -ScriptPath (Join-Path $scriptsRoot "install-laragon.ps1") `
        -Arguments $commonArgs

    # Phase 3
    Invoke-PhaseScript -PhaseName "Déploiement Laravel" `
        -ScriptPath (Join-Path $scriptsRoot "deploy-laravel.ps1") `
        -Arguments $commonArgs

    # Phase 4
    Invoke-PhaseScript -PhaseName "Configuration base de données" `
        -ScriptPath (Join-Path $scriptsRoot "configure-database.ps1") `
        -Arguments $commonArgs

    # Phase 5
    Invoke-PhaseScript -PhaseName "Configuration réseau local" `
        -ScriptPath (Join-Path $scriptsRoot "configure-network.ps1") `
        -Arguments $commonArgs

    # Phase 6
    Invoke-PhaseScript -PhaseName "Optimisation Laravel" `
        -ScriptPath (Join-Path $scriptsRoot "optimize-laravel.ps1") `
        -Arguments $commonArgs

    # Phase 7
    Invoke-PhaseScript -PhaseName "Finalisation et raccourcis" `
        -ScriptPath (Join-Path $scriptsRoot "create-shortcuts.ps1") `
        -Arguments $commonArgs

    Write-Log "Installation MonHotel terminée avec succès."
    Write-Host ("Installation terminée -> http://{0}{1}" -f $effectiveIP, ($(if ($WebPort -eq "80") { "" } else { ":" + $WebPort })))
    exit 0
}
catch {
    Write-Log "Installation interrompue: $($_.Exception.Message)" "ERROR"
    Invoke-RollbackSafe -Reason $_.Exception.Message
    Write-Host "La configuration a échoué. Le fichier install.log contient les détails."
    exit 1
}
