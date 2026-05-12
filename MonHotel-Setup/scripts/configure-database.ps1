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
    if (-not $php) { throw "php.exe introuvable." }
    return $php
}

function Get-LaragonMysqlExe {
    param([string]$Root)
    $mysql = Get-ChildItem -Path (Join-Path $Root "bin\mysql") -Directory -ErrorAction SilentlyContinue |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName "bin\mysql.exe" } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1
    if (-not $mysql) { throw "mysql.exe introuvable." }
    return $mysql
}

function Ensure-MySqlRunning {
    param([string]$Root)
    $laragonExe = Join-Path $Root "laragon.exe"
    if (Test-Path -LiteralPath $laragonExe) {
        Start-Process -FilePath $laragonExe -WindowStyle Hidden | Out-Null
        Start-Sleep -Seconds 5
    }
    $retry = 0
    while ($retry -lt 12) {
        $conn = Test-NetConnection -ComputerName "127.0.0.1" -Port 3306 -WarningAction SilentlyContinue
        if ($conn.TcpTestSucceeded) {
            return
        }
        Start-Sleep -Seconds 2
        $retry++
    }
    throw "La base de données n'a pas pu démarrer. Vérifiez qu'aucun autre MySQL n'est installé."
}

function Invoke-MySql {
    param([string]$MysqlExe, [string]$Sql, [string]$Password = "")
    $args = @("--connect-timeout=15", "-h127.0.0.1", "-P3306", "-uroot", "-e", $Sql)
    if (-not [string]::IsNullOrWhiteSpace($Password)) {
        $args = @("--connect-timeout=15", "-h127.0.0.1", "-P3306", "-uroot", "--password=$Password", "-e", $Sql)
    }
    $outFile = Join-Path ([System.IO.Path]::GetTempPath()) ("monhotel-mysql-" + [Guid]::NewGuid().ToString("N") + ".log")
    $proc = Start-Process -FilePath $MysqlExe -ArgumentList $args -PassThru -NoNewWindow -RedirectStandardOutput $outFile -RedirectStandardError $outFile
    $finished = $proc.WaitForExit(90000)
    if (-not $finished) {
        try { $proc.Kill() } catch {}
        throw "MySQL ne répond pas dans les délais."
    }
    $output = ""
    if (Test-Path -LiteralPath $outFile) {
        $output = Get-Content -LiteralPath $outFile -Raw -ErrorAction SilentlyContinue
        Remove-Item -LiteralPath $outFile -Force -ErrorAction SilentlyContinue
    }
    if ($proc.ExitCode -ne 0) {
        throw $output
    }
}

Write-Log "Démarrage MySQL Laragon."
Ensure-MySqlRunning -Root $LaragonRoot

$mysqlExe = Get-LaragonMysqlExe -Root $LaragonRoot
$phpExe = Get-LaragonPhpExe -Root $LaragonRoot

# Tente de poser le mot de passe root, compatible MySQL 5.7/8
Write-Log "Configuration du mot de passe root MySQL."
$passwordConfigured = $false
try {
    Invoke-MySql -MysqlExe $mysqlExe -Password "" -Sql "ALTER USER 'root'@'localhost' IDENTIFIED BY '$DbPassword'; FLUSH PRIVILEGES;"
    $passwordConfigured = $true
}
catch {
    Write-Log "ALTER USER direct a échoué, tentative SET PASSWORD." "WARN"
}
if (-not $passwordConfigured) {
    try {
        Invoke-MySql -MysqlExe $mysqlExe -Password "" -Sql "SET PASSWORD FOR 'root'@'localhost' = PASSWORD('$DbPassword'); FLUSH PRIVILEGES;"
        $passwordConfigured = $true
    }
    catch {
        Write-Log "Le mot de passe root est peut-être déjà défini. Vérification avec le mot de passe fourni." "WARN"
        Invoke-MySql -MysqlExe $mysqlExe -Password $DbPassword -Sql "SELECT 1;"
    }
}

Write-Log "Création base hotel_db."
Invoke-MySql -MysqlExe $mysqlExe -Password $DbPassword -Sql "CREATE DATABASE IF NOT EXISTS hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

Push-Location $LaravelRoot
try {
    Write-Log "Exécution migrations Laravel."
    $migrateOutput = & $phpExe artisan migrate --force 2>&1
    if ($LASTEXITCODE -ne 0) {
        throw ("Migration échouée: " + ($migrateOutput -join [Environment]::NewLine))
    }

    $seedersPath = Join-Path $LaravelRoot "database\seeders"
    if (Test-Path -LiteralPath $seedersPath) {
        $seedFiles = Get-ChildItem -LiteralPath $seedersPath -File -Filter "*.php" -ErrorAction SilentlyContinue
        if ($seedFiles.Count -gt 0) {
            Write-Log "Exécution seeders Laravel."
            $seedOutput = & $phpExe artisan db:seed --force 2>&1
            if ($LASTEXITCODE -ne 0) {
                throw ("Seed échoué: " + ($seedOutput -join [Environment]::NewLine))
            }
        }
    }
}
finally {
    Pop-Location
}

Write-Log "Configuration base de données terminée."
