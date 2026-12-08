<#
.SYNOPSIS
    Build dan kemas paket produksi Prevanta Laravel untuk upload cPanel DomaiNesia Nimbus One (tanpa SSH).
.DESCRIPTION
    Menyalin proyek bersih ke folder staging, mengompilasi aset Vite, memasang vendor --no-dev
    dengan PHP 8.3 Laragon (sesuai PHP cPanel), membersihkan cache Windows, menyuntikkan
    public_html/index.php (usePublicPath) & .htaccess HTTPS AutoSSL-safe, lalu menghasilkan:
      - prevanta_core.zip   (unggah & ekstrak ke /home/<cpanel_user>/prevanta_core/)
      - prevanta_public.zip (unggah & ekstrak ke /home/<cpanel_user>/public_html/)
.EXAMPLE
    .\scripts\package-domainesia.ps1
    .\scripts\package-domainesia.ps1 -PhpExe "D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe"
#>
param(
    [string]$ProjectDir = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path,
    [string]$OutputDir = "D:\deploy-build\prevanta-domainesia",
    [string]$CoreFolderName = "prevanta_core",
    [string]$PlatformPhp = "8.3.0",
    [switch]$IncludeLocalUploads
)

$ErrorActionPreference = "Stop"

Write-Host "============================================================" -ForegroundColor Cyan
Write-Host "  PREVANTA: PACKAGING PRODUKSI DOMAINESIA NIMBUS ONE (cPanel)" -ForegroundColor Cyan
Write-Host "============================================================" -ForegroundColor Cyan

# 1. Validasi PHP & Composer aktif (platform target dikunci via composer config platform.php di folder staging)
$PhpExe = (Get-Command php -ErrorAction Stop).Source
$ComposerCmd = (Get-Command composer.bat -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Source)
if (-not $ComposerCmd) {
    $ComposerCmd = (Get-Command composer -ErrorAction Stop).Source
}
Write-Host "[1/6] PHP lokal aktif : $PhpExe" -ForegroundColor Yellow
Write-Host "      Target cPanel   : PHP $PlatformPhp (platform.php di staging)" -ForegroundColor Gray
Write-Host "      Composer        : $ComposerCmd" -ForegroundColor Gray

# 2. Build frontend Vite di proyek utama (memanfaatkan node_modules yang sudah ada)
Write-Host "[2/6] Mengompilasi aset frontend (npm run build)..." -ForegroundColor Yellow
Push-Location $ProjectDir
try {
    & npm run build
    if ($LASTEXITCODE -ne 0) {
        throw "npm run build gagal dengan exit code $LASTEXITCODE"
    }
} finally {
    Pop-Location
}

$buildManifest = Join-Path $ProjectDir "public\build\manifest.json"
if (-not (Test-Path $buildManifest)) {
    throw "Build Vite tidak menghasilkan public\build\manifest.json!"
}

# 3. Siapkan direktori staging bersih
Write-Host "[3/6] Menyalin file bersih ke staging ($OutputDir)..." -ForegroundColor Yellow
$stagingDir = Join-Path $OutputDir "staging"
$coreZip = Join-Path $OutputDir "prevanta_core.zip"
$publicZip = Join-Path $OutputDir "prevanta_public.zip"

if (Test-Path $stagingDir) {
    Remove-Item $stagingDir -Recurse -Force
}
New-Item -ItemType Directory -Path $stagingDir -Force | Out-Null
Remove-Item $coreZip, $publicZip -ErrorAction SilentlyContinue

$excludeDirs = @(
    ".git", ".github", ".agents", ".idea", ".vscode", ".phpunit.cache",
    "node_modules", "vendor", "tests", "docs", "scripts",
    (Join-Path $ProjectDir "storage\logs"),
    (Join-Path $ProjectDir "storage\app\firebase"),
    (Join-Path $ProjectDir "storage\app\public"),
    (Join-Path $ProjectDir "storage\framework\cache\data"),
    (Join-Path $ProjectDir "storage\framework\sessions"),
    (Join-Path $ProjectDir "storage\framework\views"),
    (Join-Path $ProjectDir "public\storage")
)
if (-not $IncludeLocalUploads) {
    $excludeDirs += (Join-Path $ProjectDir "public\uploads")
}

$excludeFiles = @(
    ".env", ".env.backup", ".env.production", ".phpunit.result.cache",
    "phpunit.xml", "AGENTS.md", "CLAUDE.md", "boost.json", "hot", "*.log", "*.sql"
)

$robocopyArgs = @($ProjectDir, $stagingDir, "/E", "/NFL", "/NDL", "/NJH", "/NJS", "/NC", "/NS", "/NP", "/XD") + $excludeDirs + @("/XF") + $excludeFiles
& robocopy @robocopyArgs | Out-Null
if ($LASTEXITCODE -ge 8) {
    throw "Robocopy gagal dengan exit code $LASTEXITCODE"
}

# Pastikan direktori runtime kosong tersedia
$requiredDirs = @(
    "bootstrap\cache",
    "storage\app\firebase",
    "storage\app\private",
    "storage\app\public\profil-orangtua",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\testing",
    "storage\framework\views",
    "storage\logs",
    "public\uploads\balita",
    "public\uploads\edukasi"
)
foreach ($rel in $requiredDirs) {
    New-Item -ItemType Directory -Path (Join-Path $stagingDir $rel) -Force | Out-Null
}

# Hapus cache PHP lokal Windows di bootstrap/cache
Get-ChildItem -Path (Join-Path $stagingDir "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force

# 4. Install vendor --no-dev dengan platform.php target cPanel (hanya di staging)
Write-Host "[4/6] Memasang dependensi PHP produksi (--no-dev --optimize-autoloader, platform PHP $PlatformPhp)..." -ForegroundColor Yellow
Push-Location $stagingDir
try {
    & $ComposerCmd config platform.php $PlatformPhp --no-interaction
    if ($LASTEXITCODE -ne 0) {
        throw "Gagal menyetel composer platform.php $PlatformPhp"
    }
    & $ComposerCmd install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --ignore-platform-req=ext-gd
    if ($LASTEXITCODE -ne 0) {
        throw "Composer install --no-dev gagal dengan exit code $LASTEXITCODE"
    }
} finally {
    Pop-Location
}

# Hapus ulang cache bila ada file bootstrap/cache/*.php yang terbuat di Windows
Get-ChildItem -Path (Join-Path $stagingDir "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force

# 5. Siapkan public_html/index.php (usePublicPath) & public_html/.htaccess produksi
Write-Host "[5/6] Menulis public_html/index.php dan .htaccess khusus cPanel..." -ForegroundColor Yellow
$indexPhpContent = @"
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

`$corePath = __DIR__.'/../$CoreFolderName';

// Determine if the application is in maintenance mode...
if (file_exists(`$maintenance = `$corePath.'/storage/framework/maintenance.php')) {
    require `$maintenance;
}

// Register the Composer autoloader...
require `$corePath.'/vendor/autoload.php';

// Bootstrap Laravel and bind public_path() to public_html...
/** @var Application `$app */
`$app = require_once `$corePath.'/bootstrap/app.php';
`$app->usePublicPath(__DIR__);

`$app->handleRequest(Request::capture());
"@
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText((Join-Path $stagingDir "public\index.php"), ($indexPhpContent -replace "`r`n", "`n"), $utf8NoBom)

$htaccessContent = @"
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Paksa HTTPS, kecualikan jalur validasi AutoSSL Let's Encrypt
    RewriteCond %{HTTPS} !=on
    RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]
    RewriteCond %{REQUEST_URI} !^/\.well-known/acme-challenge/
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Handle Authorization Header (Wajib untuk Laravel Sanctum Mobile)
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

# Blokir akses langsung ke file sensitif jika ada di public_html
<FilesMatch "(^\.env|composer\.(json|lock)|package(-lock)?\.json|\.git)">
    Require all denied
</FilesMatch>
"@
[System.IO.File]::WriteAllText((Join-Path $stagingDir "public\.htaccess"), ($htaccessContent -replace "`r`n", "`n"), $utf8NoBom)

# 6. Kompres menjadi 2 arsip ZIP (prevanta_public.zip & prevanta_core.zip)
Write-Host "[6/6] Mengompres arsip prevanta_public.zip dan prevanta_core.zip..." -ForegroundColor Yellow
$stagingPublic = Join-Path $stagingDir "public"
$publicStagingMove = Join-Path $OutputDir "staging_public"
if (Test-Path $publicStagingMove) {
    Remove-Item $publicStagingMove -Recurse -Force
}
Move-Item -Path $stagingPublic -Destination $publicStagingMove

Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($publicStagingMove, $publicZip, [System.IO.Compression.CompressionLevel]::Optimal, $false)
[System.IO.Compression.ZipFile]::CreateFromDirectory($stagingDir, $coreZip, [System.IO.Compression.CompressionLevel]::Optimal, $false)

$coreSizeMb = [math]::Round((Get-Item $coreZip).Length / 1MB, 2)
$pubSizeMb = [math]::Round((Get-Item $publicZip).Length / 1MB, 2)

Write-Host ""
Write-Host "============================================================" -ForegroundColor Green
Write-Host "  [BERHASIL] Paket Produksi DomaiNesia Siap Diunggah!" -ForegroundColor Green
Write-Host "============================================================" -ForegroundColor Green
Write-Host "  1. $coreZip ($coreSizeMb MB)" -ForegroundColor White
Write-Host "     -> Extract ke: /home/<cpanel_user>/$CoreFolderName/" -ForegroundColor Gray
Write-Host "  2. $publicZip ($pubSizeMb MB)" -ForegroundColor White
Write-Host "     -> Extract ke: /home/<cpanel_user>/public_html/" -ForegroundColor Gray
Write-Host ""
Write-Host "  JANGAN LUPA UPLOAD MANUAL DI CPANEL:" -ForegroundColor Yellow
Write-Host "   - /home/<cpanel_user>/$CoreFolderName/.env (chmod 0600)" -ForegroundColor Gray
Write-Host "   - /home/<cpanel_user>/$CoreFolderName/storage/app/firebase/service-account.json (chmod 0600)" -ForegroundColor Gray
Write-Host ""
