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

function New-InternetShortcut {
    param([string]$Path, [string]$Url)
    $content = "[InternetShortcut]`r`nURL=$Url`r`n"
    Set-Content -LiteralPath $Path -Value $content -Encoding ASCII
}

$appUrl = if ($WebPort -eq "80") { "http://$DetectedIP" } else { "http://$DetectedIP`:$WebPort" }
$desktop = [Environment]::GetFolderPath("Desktop")
$laragonExe = Join-Path $LaragonRoot "laragon.exe"

# Crée un raccourci URL dans le dossier d'installation
$launcherPath = Join-Path $InstallRoot "MonHotel-Launcher.url"
New-InternetShortcut -Path $launcherPath -Url $appUrl

# Crée raccourci bureau Hotel App selon choix utilisateur
if ($CreateDesktopShortcut -eq "true") {
    New-InternetShortcut -Path (Join-Path $desktop "Hotel App.url") -Url $appUrl
    Write-Log "Raccourci bureau Hotel App créé."
}

# Crée raccourci bureau vers Laragon
if (Test-Path -LiteralPath $laragonExe) {
    $shell = New-Object -ComObject WScript.Shell
    $shortcut = $shell.CreateShortcut((Join-Path $desktop "Panneau de contrôle Hotel.lnk"))
    $shortcut.TargetPath = $laragonExe
    $shortcut.WorkingDirectory = $LaragonRoot
    $shortcut.IconLocation = "$laragonExe,0"
    $shortcut.Description = "Ouvrir Laragon pour administrer MonHotel"
    $shortcut.Save()
    Write-Log "Raccourci Panneau de contrôle Hotel créé."
}

# Enregistre les informations d'installation
$installTxt = @"
Date d'installation : $(Get-Date -Format "yyyy-MM-dd HH:mm:ss")
Version : 1.0.0
URL locale : $appUrl
Nom hôtel : $HotelName
Base de données : hotel_db
"@
$installTxtPath = Join-Path $LaravelRoot "INSTALLATION.txt"
$installTxt | Set-Content -LiteralPath $installTxtPath -Encoding UTF8

# Clés de registre applicatives
$regPath = "HKLM:\SOFTWARE\MonHotel"
New-Item -Path $regPath -Force | Out-Null
New-ItemProperty -Path $regPath -Name "InstallPath" -Value $InstallRoot -PropertyType String -Force | Out-Null
New-ItemProperty -Path $regPath -Name "LaravelPath" -Value $LaravelRoot -PropertyType String -Force | Out-Null
New-ItemProperty -Path $regPath -Name "AppUrl" -Value $appUrl -PropertyType String -Force | Out-Null
New-ItemProperty -Path $regPath -Name "HotelName" -Value $HotelName -PropertyType String -Force | Out-Null

Write-Log "Finalisation terminée."
