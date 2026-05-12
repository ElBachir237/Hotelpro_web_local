Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$projectRoot = $PSScriptRoot
$lipScriptPath = Join-Path $projectRoot "lip.ps1"

if (-not (Test-Path -LiteralPath $lipScriptPath)) {
    throw "lip.ps1 introuvable à l'emplacement attendu : $lipScriptPath"
}

$profilePath = $PROFILE
$profileDir = Split-Path -Parent $profilePath

if (-not (Test-Path -LiteralPath $profileDir)) {
    New-Item -ItemType Directory -Path $profileDir -Force | Out-Null
}

if (-not (Test-Path -LiteralPath $profilePath)) {
    New-Item -ItemType File -Path $profilePath -Force | Out-Null
}

$profileContent = ""
try {
    $profileContent = Get-Content -LiteralPath $profilePath -Raw
} catch {
    $profileContent = ""
}

if ($null -eq $profileContent) {
    $profileContent = ""
}
$marker = "# HotelPro lip command"

if ($profileContent -notmatch [regex]::Escape($marker)) {
    $snippet = @"

$marker
function lip {
    param(
        [int]`$StartPort = 8000,
        [int]`$EndPort = 8100,
        [int]`$PreferredPort = 8000,
        [switch]`$OpenBrowser,
        [switch]`$NoEnvUpdate,
        [switch]`$DryRun
    )

    & "$lipScriptPath" -StartPort `$StartPort -EndPort `$EndPort -PreferredPort `$PreferredPort -OpenBrowser:`$OpenBrowser -NoEnvUpdate:`$NoEnvUpdate -DryRun:`$DryRun
}
"@
    Add-Content -LiteralPath $profilePath -Value $snippet -Encoding UTF8
    Write-Host "Commande 'lip' ajoutée au profil PowerShell : $profilePath" -ForegroundColor Green
} else {
    Write-Host "Commande 'lip' déjà présente dans le profil : $profilePath" -ForegroundColor Yellow
}

Write-Host "Redémarre PowerShell (ou exécute : . `$PROFILE) pour utiliser 'lip' directement." -ForegroundColor Cyan
