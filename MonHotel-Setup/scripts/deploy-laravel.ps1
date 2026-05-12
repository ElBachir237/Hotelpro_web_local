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

function Get-LaragonPhpExe {
    param([string]$Root)
    $php = Get-ChildItem -Path (Join-Path $Root "bin\php") -Directory -ErrorAction SilentlyContinue |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName "php.exe" } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1
    if (-not $php) { throw "Impossible de trouver php.exe dans Laragon." }
    return $php
}

$zipPath = Join-Path $InstallRoot "assets\app.zip"
if (-not (Test-Path -LiteralPath $zipPath)) {
    throw "Archive application introuvable : $zipPath"
}

New-Item -ItemType Directory -Path (Split-Path -Path $LaravelRoot -Parent) -Force | Out-Null
if (Test-Path -LiteralPath $LaravelRoot) {
    Remove-Item -LiteralPath $LaravelRoot -Recurse -Force
}
New-Item -ItemType Directory -Path $LaravelRoot -Force | Out-Null

Write-Log "Extraction de l'application Laravel."
Expand-Archive -LiteralPath $zipPath -DestinationPath $LaravelRoot -Force

# Si zip contient un dossier racine unique, le remonter
$children = Get-ChildItem -LiteralPath $LaravelRoot
if ($children.Count -eq 1 -and $children[0].PSIsContainer) {
    $rootInside = $children[0].FullName
    Get-ChildItem -LiteralPath $rootInside -Force | ForEach-Object {
        Move-Item -LiteralPath $_.FullName -Destination $LaravelRoot -Force
    }
    Remove-Item -LiteralPath $rootInside -Recurse -Force
}

$envExample = Join-Path $LaravelRoot ".env.example"
$envFile = Join-Path $LaravelRoot ".env"
if (Test-Path -LiteralPath $envExample) {
    Copy-Item -LiteralPath $envExample -Destination $envFile -Force
}
elseif (Test-Path -LiteralPath $envFile) {
    Write-Log ".env.example introuvable, utilisation du .env existant." "WARN"
}
else {
    Write-Log ".env.example introuvable, génération d'un .env minimal." "WARN"
    New-Item -ItemType File -Path $envFile -Force | Out-Null
}

$appUrl = if ($WebPort -eq "80") { "http://$DetectedIP" } else { "http://$DetectedIP`:$WebPort" }

# Génère un .env prêt pour la production
$envContent = @"
APP_NAME=""$HotelName""
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=$appUrl

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_db
DB_USERNAME=root
DB_PASSWORD=$DbPassword

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120
"@
$envContent | Set-Content -LiteralPath $envFile -Encoding UTF8

$phpExe = Get-LaragonPhpExe -Root $LaragonRoot
Write-Log "Génération APP_KEY."
Push-Location $LaravelRoot
try {
    & $phpExe artisan key:generate --force | Out-Null
}
finally {
    Pop-Location
}

Write-Log "Déploiement Laravel terminé."
