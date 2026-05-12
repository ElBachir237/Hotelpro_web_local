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

function Get-NginxExe {
    param([string]$Root)
    $nginx = Get-ChildItem -Path (Join-Path $Root "bin\nginx") -Directory -ErrorAction SilentlyContinue |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName "nginx.exe" } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1
    if (-not $nginx) { throw "nginx.exe introuvable dans Laragon." }
    return $nginx
}

$port = [int]$WebPort
$vhostDir = Join-Path $LaragonRoot "etc\nginx\sites-enabled"
New-Item -ItemType Directory -Path $vhostDir -Force | Out-Null
$vhostPath = Join-Path $vhostDir "monhotel.conf"

# Normalise le chemin Windows vers format Nginx
$nginxRoot = ($LaravelRoot -replace '\\', '/')
$nginxPublicRoot = "$nginxRoot/public"

$vhost = @"
server {
    listen $port;
    server_name $DetectedIP hotel.local;
    root $nginxPublicRoot;
    index index.php index.html;

    location / {
        try_files `$uri `$uri/ /index.php?`$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_param SCRIPT_FILENAME `$realpath_root`$fastcgi_script_name;
    }
}
"@
$vhost | Set-Content -LiteralPath $vhostPath -Encoding UTF8
Write-Log "Virtualhost Nginx créé: $vhostPath"

# Ouvre le pare-feu sur le port choisi
$ruleName = "Hotel App"
$existingRule = Get-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue
if (-not $existingRule) {
    New-NetFirewallRule -DisplayName $ruleName -Direction Inbound -Action Allow -Protocol TCP -LocalPort $port | Out-Null
    Write-Log "Règle pare-feu ajoutée sur le port $port."
}
else {
    Set-NetFirewallRule -DisplayName $ruleName -Enabled True -Action Allow | Out-Null
    Write-Log "Règle pare-feu existante réutilisée."
}

# Ajoute hotel.local dans hosts si absent
$hostsFile = "C:\Windows\System32\drivers\etc\hosts"
$hostEntry = "$DetectedIP`t hotel.local"
$hostsContent = Get-Content -LiteralPath $hostsFile -ErrorAction Stop
if (-not ($hostsContent -match "hotel\.local")) {
    Add-Content -LiteralPath $hostsFile -Value $hostEntry -Encoding ASCII
    Write-Log "Entrée hosts ajoutée: $hostEntry"
}
else {
    Write-Log "Entrée hosts hotel.local déjà présente."
}

# Redémarre Nginx pour recharger la configuration
$nginxExe = Get-NginxExe -Root $LaragonRoot
Get-Process -Name nginx -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 1
Start-Process -FilePath $nginxExe -WorkingDirectory (Split-Path -Path $nginxExe -Parent) -WindowStyle Hidden | Out-Null
Write-Log "Nginx redémarré."
