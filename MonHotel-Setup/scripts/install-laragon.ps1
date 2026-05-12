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

$installer = Join-Path $InstallRoot "assets\laragon-wamp.exe"
if (-not (Test-Path -LiteralPath $installer)) {
    throw "Fichier Laragon introuvable : $installer"
}

Write-Log "Lancement installation silencieuse de Laragon."
$proc = Start-Process -FilePath $installer -ArgumentList "/SILENT /NORESTART" -PassThru -WindowStyle Hidden
$finished = $proc.WaitForExit(1200000)
if (-not $finished) {
    try { $proc.Kill() } catch {}
    throw "L'installation de Laragon a dépassé le temps limite (20 minutes)."
}
if ($proc.ExitCode -ne 0) {
    throw "L'installation de Laragon a échoué (code $($proc.ExitCode))."
}

# Vérifie la présence des composants principaux
$nginxExe = Join-Path $LaragonRoot "bin\nginx"
$mysqlExe = Join-Path $LaragonRoot "bin\mysql"
$phpExeDir = Join-Path $LaragonRoot "bin\php"
if (-not (Test-Path -LiteralPath $nginxExe)) { throw "Nginx n'a pas été détecté dans Laragon." }
if (-not (Test-Path -LiteralPath $mysqlExe)) { throw "MySQL n'a pas été détecté dans Laragon." }
if (-not (Test-Path -LiteralPath $phpExeDir)) { throw "PHP n'a pas été détecté dans Laragon." }

# Configure Laragon en démarrage automatique Windows
$laragonExe = Join-Path $LaragonRoot "laragon.exe"
if (Test-Path -LiteralPath $laragonExe) {
    New-Item -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Run" -Force | Out-Null
    New-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Run" -Name "Laragon" -Value "`"$laragonExe`"" -PropertyType String -Force | Out-Null
}

Write-Log "Installation Laragon terminée."
