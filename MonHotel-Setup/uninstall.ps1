param(
    [Parameter(Mandatory = $true)][string]$InstallRoot
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Continue"

$logDir = "C:\HotelApp"
$logFile = Join-Path $logDir "uninstall.log"
$laragonRoot = "C:\laragon"
$laravelRoot = Join-Path $laragonRoot "www\hotel"

if (-not (Test-Path -LiteralPath $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}

function Write-Log {
    param([string]$Message, [ValidateSet("INFO","WARN","ERROR")][string]$Level = "INFO")
    $line = "{0} [{1}] {2}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $Level, $Message
    Add-Content -LiteralPath $logFile -Value $line -Encoding UTF8
}

function Get-MysqlExe {
    param([string]$Root)
    $mysql = Get-ChildItem -Path (Join-Path $Root "bin\mysql") -Directory -ErrorAction SilentlyContinue |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName "bin\mysql.exe" } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1
    return $mysql
}

function Remove-HostsEntry {
    $hostsFile = "C:\Windows\System32\drivers\etc\hosts"
    if (Test-Path -LiteralPath $hostsFile) {
        $hosts = Get-Content -LiteralPath $hostsFile -ErrorAction SilentlyContinue
        $filtered = $hosts | Where-Object { $_ -notmatch "hotel\.local" }
        $filtered | Set-Content -LiteralPath $hostsFile -Encoding ASCII
        Write-Log "Entrée hosts hotel.local supprimée."
    }
}

function Remove-Shortcuts {
    $desktop = [Environment]::GetFolderPath("Desktop")
    foreach ($shortcut in @("Hotel App.url", "Panneau de contrôle Hotel.lnk")) {
        $path = Join-Path $desktop $shortcut
        if (Test-Path -LiteralPath $path) {
            Remove-Item -LiteralPath $path -Force -ErrorAction SilentlyContinue
            Write-Log "Raccourci supprimé: $shortcut"
        }
    }
}

Add-Type -AssemblyName System.Windows.Forms
$choice = [System.Windows.Forms.MessageBox]::Show(
    "Conserver les données de l'hôtel ?`n`nOui = conserver la base de données.`nNon = supprimer la base de données.",
    "Désinstallation MonHotel",
    [System.Windows.Forms.MessageBoxButtons]::YesNoCancel,
    [System.Windows.Forms.MessageBoxIcon]::Question
)

if ($choice -eq [System.Windows.Forms.DialogResult]::Cancel) {
    Write-Log "Désinstallation annulée par l'utilisateur." "WARN"
    exit 1
}

$keepData = ($choice -eq [System.Windows.Forms.DialogResult]::Yes)
Write-Log "Désinstallation démarrée. Conserver données: $keepData"

# Suppression DB si demandé
if (-not $keepData) {
    try {
        $mysqlExe = Get-MysqlExe -Root $laragonRoot
        if ($mysqlExe) {
            & $mysqlExe -h127.0.0.1 -P3306 -uroot -e "DROP DATABASE IF EXISTS hotel_db;" 2>&1 | Out-Null
            Write-Log "Base hotel_db supprimée."
        }
        else {
            Write-Log "mysql.exe introuvable, suppression DB ignorée." "WARN"
        }
    }
    catch {
        Write-Log "Erreur suppression base: $($_.Exception.Message)" "ERROR"
    }
}

# Arrêt processus Laragon/Nginx/MySQL liés
foreach ($procName in @("laragon", "nginx", "mysqld")) {
    Get-Process -Name $procName -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
}
Write-Log "Processus serveur arrêtés."

# Supprime dossier application
if (Test-Path -LiteralPath $laravelRoot) {
    Remove-Item -LiteralPath $laravelRoot -Recurse -Force -ErrorAction SilentlyContinue
    Write-Log "Dossier application supprimé: $laravelRoot"
}

# Supprime config réseau
$vhostPath = Join-Path $laragonRoot "etc\nginx\sites-enabled\monhotel.conf"
if (Test-Path -LiteralPath $vhostPath) {
    Remove-Item -LiteralPath $vhostPath -Force -ErrorAction SilentlyContinue
    Write-Log "Virtualhost supprimé."
}
Get-NetFirewallRule -DisplayName "Hotel App" -ErrorAction SilentlyContinue | Remove-NetFirewallRule -ErrorAction SilentlyContinue
Write-Log "Règle pare-feu supprimée."
Remove-HostsEntry

# Supprime raccourcis
Remove-Shortcuts

# Supprime registre applicatif
if (Test-Path -LiteralPath "HKLM:\SOFTWARE\MonHotel") {
    Remove-Item -LiteralPath "HKLM:\SOFTWARE\MonHotel" -Recurse -Force -ErrorAction SilentlyContinue
    Write-Log "Clés registre MonHotel supprimées."
}

Write-Log "Désinstallation terminée."
exit 0
