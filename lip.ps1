param(
    [int]$StartPort = 8000,
    [int]$EndPort = 8100,
    [int]$PreferredPort = 8000,
    [switch]$OpenBrowser,
    [switch]$NoEnvUpdate,
    [switch]$DryRun
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Get-PrimaryIpv4Address {
    $route = Get-NetRoute -DestinationPrefix "0.0.0.0/0" |
        Sort-Object RouteMetric, InterfaceMetric |
        Select-Object -First 1

    if (-not $route) {
        throw "Aucune interface réseau active détectée."
    }

    $ip = Get-NetIPAddress -AddressFamily IPv4 -InterfaceIndex $route.InterfaceIndex |
        Where-Object {
            $_.IPAddress -ne "127.0.0.1" -and
            $_.IPAddress -notlike "169.254.*"
        } |
        Select-Object -ExpandProperty IPAddress -First 1

    if (-not $ip) {
        throw "Impossible de détecter une adresse IPv4 valide."
    }

    return $ip
}

function Test-PortAvailable {
    param([int]$Port)
    $conn = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue |
        Where-Object { $_.LocalPort -eq $Port } |
        Select-Object -First 1
    return ($null -eq $conn)
}

function Get-FreePort {
    param(
        [int]$From,
        [int]$To,
        [int]$Preferred
    )

    if ($Preferred -ge $From -and $Preferred -le $To -and (Test-PortAvailable -Port $Preferred)) {
        return $Preferred
    }

    for ($p = $From; $p -le $To; $p++) {
        if (Test-PortAvailable -Port $p) {
            return $p
        }
    }

    $listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Any, 0)
    $listener.Start()
    try {
        return ($listener.LocalEndpoint).Port
    } finally {
        $listener.Stop()
    }
}

function Update-EnvAppUrl {
    param(
        [string]$ProjectRoot,
        [string]$NewUrl
    )

    $envPath = Join-Path $ProjectRoot ".env"
    if (-not (Test-Path -LiteralPath $envPath)) {
        Write-Warning "Fichier .env introuvable, mise à jour APP_URL ignorée."
        return
    }

    $lines = Get-Content -LiteralPath $envPath
    $updated = $false

    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match '^APP_URL=') {
            $lines[$i] = "APP_URL=$NewUrl"
            $updated = $true
            break
        }
    }

    if (-not $updated) {
        $lines += "APP_URL=$NewUrl"
    }

    Set-Content -LiteralPath $envPath -Value $lines -Encoding UTF8
    Write-Host ".env mis à jour : APP_URL=$NewUrl" -ForegroundColor Yellow
}

if ($StartPort -gt $EndPort) {
    throw "StartPort doit être inférieur ou égal à EndPort."
}

$hostIp = Get-PrimaryIpv4Address
$port = Get-FreePort -From $StartPort -To $EndPort -Preferred $PreferredPort
$url = "http://$hostIp`:$port"

Write-Host ""
Write-Host "HotelPro lancé via lip" -ForegroundColor Cyan
Write-Host "IP détectée : $hostIp"
Write-Host "Port choisi : $port"
Write-Host "URL        : $url" -ForegroundColor Green
Write-Host ""

if (-not $NoEnvUpdate) {
    Update-EnvAppUrl -ProjectRoot $PSScriptRoot -NewUrl $url
}

if ($DryRun) {
    Write-Host "Mode DryRun activé : aucun serveur démarré."
    exit 0
}

if ($OpenBrowser) {
    Start-Process $url | Out-Null
}

php artisan serve --host=$hostIp --port=$port
