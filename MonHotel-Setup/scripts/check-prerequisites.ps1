param(
    [string]$HotelName,
    [string]$AdminPassword,
    [string]$DbPassword,
    [string]$DetectedIP,
    [string]$WebPort,
    [string]$InstallRoot,
    [string]$LaragonRoot,
    [string]$LaravelRoot,
    [string]$LogFile,
    [string]$CreateDesktopShortcut
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function Write-Log {
    param([string]$Message, [ValidateSet("INFO","WARN","ERROR")][string]$Level = "INFO")
    $line = "{0} [{1}] {2}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $Level, $Message
    Add-Content -LiteralPath $LogFile -Value $line -Encoding UTF8
}

# Vérifie que le script est exécuté en administrateur
$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw "Veuillez relancer en tant qu'administrateur."
}

# Vérifie l'OS Windows 10/11
$os = Get-CimInstance -ClassName Win32_OperatingSystem
if ([int]$os.BuildNumber -lt 10240) {
    throw "Cette installation nécessite Windows 10 ou Windows 11."
}

# Vérifie espace disque minimum 2 Go
$drive = Get-PSDrive -Name C
$freeGB = [math]::Round($drive.Free / 1GB, 2)
if ($freeGB -lt 2) {
    throw ("Il manque {0} Go d'espace disque." -f [math]::Round(2 - $freeGB, 2))
}

# Vérifie RAM minimum recommandée
$ramBytes = (Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory
$ramGB = [math]::Round($ramBytes / 1GB, 2)
if ($ramGB -lt 4) {
    Write-Log "RAM détectée: ${ramGB}Go (recommandation: 4Go)." "WARN"
}

# Vérifie le port sélectionné
$port = [int]$WebPort
$listener = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue
if ($listener) {
    if ($port -eq 80) {
        throw "Un autre programme utilise le port réseau. Voulez-vous utiliser le port 8080 à la place ?"
    }
    throw "Le port $port est déjà utilisé."
}

Write-Log "Prérequis validés avec succès."
