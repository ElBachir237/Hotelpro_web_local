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
    if (-not $php) { throw "php.exe introuvable dans Laragon." }
    return $php
}

$phpExe = Get-LaragonPhpExe -Root $LaragonRoot

Push-Location $LaravelRoot
try {
    foreach ($command in @(
            "config:cache",
            "route:cache",
            "view:cache",
            "storage:link"
        )) {
        Write-Log "Commande artisan: $command"
        $output = & $phpExe artisan $command 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw ("Échec de la commande artisan '$command': " + ($output -join [Environment]::NewLine))
        }
    }
}
finally {
    Pop-Location
}

# Permissions en lecture/écriture sur répertoires sensibles
$storagePath = Join-Path $LaravelRoot "storage"
$cachePath = Join-Path $LaravelRoot "bootstrap\cache"
foreach ($target in @($storagePath, $cachePath)) {
    if (Test-Path -LiteralPath $target) {
        & icacls $target /grant "*S-1-5-32-545:(OI)(CI)M" /T /C | Out-Null
        Write-Log "Permissions mises à jour sur $target"
    }
}

Write-Log "Optimisation Laravel terminée."
