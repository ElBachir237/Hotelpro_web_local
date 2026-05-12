param(
    [string]$InstallRoot,
    [string]$LaragonRoot,
    [string]$LaravelRoot,
    [string]$LogFile,
    [string]$DetectedIP,
    [string]$WebPort
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Continue"

function Write-Log {
    param([string]$Message, [ValidateSet("INFO","WARN","ERROR")][string]$Level = "INFO")
    if (-not [string]::IsNullOrWhiteSpace($LogFile)) {
        $line = "{0} [{1}] {2}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $Level, $Message
        Add-Content -LiteralPath $LogFile -Value $line -Encoding UTF8
    }
}

Write-Log "Rollback démarré." "WARN"

# Supprime le dossier Laravel déployé
if (Test-Path -LiteralPath $LaravelRoot) {
    Remove-Item -LiteralPath $LaravelRoot -Recurse -Force -ErrorAction SilentlyContinue
    Write-Log "Dossier Laravel supprimé: $LaravelRoot" "WARN"
}

# Supprime virtualhost
$vhostPath = Join-Path $LaragonRoot "etc\nginx\sites-enabled\monhotel.conf"
if (Test-Path -LiteralPath $vhostPath) {
    Remove-Item -LiteralPath $vhostPath -Force -ErrorAction SilentlyContinue
    Write-Log "Virtualhost supprimé: $vhostPath" "WARN"
}

# Supprime règle pare-feu
Get-NetFirewallRule -DisplayName "Hotel App" -ErrorAction SilentlyContinue | Remove-NetFirewallRule -ErrorAction SilentlyContinue
Write-Log "Règle pare-feu supprimée." "WARN"

# Supprime entrée hosts
$hostsFile = "C:\Windows\System32\drivers\etc\hosts"
if (Test-Path -LiteralPath $hostsFile) {
    $hosts = Get-Content -LiteralPath $hostsFile -ErrorAction SilentlyContinue
    $filtered = $hosts | Where-Object { $_ -notmatch "hotel\.local" }
    $filtered | Set-Content -LiteralPath $hostsFile -Encoding ASCII
    Write-Log "Entrée hosts hotel.local supprimée." "WARN"
}

# Supprime raccourcis bureau
$desktop = [Environment]::GetFolderPath("Desktop")
foreach ($shortcut in @("Hotel App.url", "Panneau de contrôle Hotel.lnk")) {
    $path = Join-Path $desktop $shortcut
    if (Test-Path -LiteralPath $path) {
        Remove-Item -LiteralPath $path -Force -ErrorAction SilentlyContinue
    }
}

# Supprime clés registre applicatives
if (Test-Path -LiteralPath "HKLM:\SOFTWARE\MonHotel") {
    Remove-Item -LiteralPath "HKLM:\SOFTWARE\MonHotel" -Recurse -Force -ErrorAction SilentlyContinue
}

Write-Log "Rollback terminé." "WARN"
