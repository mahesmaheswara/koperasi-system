<#
.SYNOPSIS
  Membuat paket portofolio: screenshot semua halaman, dokumentasi, rute, skema, dan brief untuk chat lain.

.DESCRIPTION
  Memakai database TERPISAH "<nama_db>_portfolio" berisi data fiktif. Database utama tidak dibaca
  maupun diubah, .env tidak diubah, dan email dialihkan ke log.
  Hasil: portfolio-export\ dan portfolio-export.zip di root project.

.EXAMPLE
  & ".\scripts\portfolio\export.ps1"
#>
[CmdletBinding()]
param(
    [string]$ProjectPath = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path,
    [int]$Port = 8899,
    [switch]$NoOpen
)

$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = New-Object System.Text.UTF8Encoding($false)

function Step([string]$t) { Write-Host ''; Write-Host "==> $t" -ForegroundColor Cyan }
function Ok([string]$t)   { Write-Host "    OK  $t" -ForegroundColor Green }
function Warn([string]$t) { Write-Host "    !!  $t" -ForegroundColor Yellow }
function Exec([string]$exe, [string[]]$arguments) {
    & $exe @arguments
    if ($LASTEXITCODE -ne 0) { throw ("Perintah gagal (exit {0}): {1} {2}" -f $LASTEXITCODE, $exe, ($arguments -join ' ')) }
}
function Save([string]$path, [string[]]$lines) {
    [System.IO.File]::WriteAllText($path, (($lines -join "`n") + "`n"), (New-Object System.Text.UTF8Encoding($false)))
}
function PortBusy([int]$p) {
    $c = New-Object System.Net.Sockets.TcpClient
    try { $c.Connect('127.0.0.1', $p); return $true } catch { return $false } finally { $c.Close() }
}

$oldLocation = Get-Location
$envKeys = @('DB_DATABASE', 'MAIL_MAILER', 'SESSION_DRIVER', 'CACHE_STORE', 'QUEUE_CONNECTION', 'APP_LOCALE', 'APP_DEBUG', 'APP_URL',
             'BASE_URL', 'OUT_DIR', 'PW_MODULES', 'BROWSER_CHANNEL')
$oldEnv = @{}
foreach ($k in $envKeys) { $oldEnv[$k] = [Environment]::GetEnvironmentVariable($k) }
$server = $null

try {
    Step 'Pemeriksaan awal'
    Set-Location $ProjectPath
    foreach ($tool in @('php', 'node', 'npm', 'git')) {
        if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { throw "'$tool' tidak ada di PATH." }
    }
    if (-not (Test-Path 'app/Console/Commands/PortfolioDemo.php')) { throw "Jalankan dari branch yang memuat perintah demo:portfolio." }
    if (-not (Test-Path 'vendor')) { throw "Folder vendor belum ada. Jalankan: composer install" }
    while (PortBusy $Port) { $Port++ }
    Exec 'php' @('artisan', 'config:clear')

    $demoDb = [string](& php artisan demo:portfolio --name | Select-Object -Last 1)
    $demoDb = $demoDb.Trim()
    if (($LASTEXITCODE -ne 0) -or (-not $demoDb.EndsWith('_portfolio'))) { throw "Nama database demo tidak valid: '$demoDb'. Pastikan MySQL menyala dan .env memakai DB_CONNECTION=mysql." }
    Ok "database demo: $demoDb (database utama tidak disentuh)"

    Step 'Mengisi database demo dengan data fiktif'
    Exec 'php' @('artisan', 'demo:portfolio')

    $out   = Join-Path $ProjectPath 'portfolio-export'
    $shots = Join-Path $out 'screenshots'
    if (Test-Path $out) { Remove-Item $out -Recurse -Force }
    New-Item -ItemType Directory -Path $shots -Force | Out-Null

    Step 'Mengekspor dokumentasi, rute, dan skema'
    Exec 'php' @('artisan', 'demo:portfolio', "--schema=$(Join-Path $out 'skema-database.md')")
    Save (Join-Path $out 'rute.json') (& php artisan route:list --json --except-vendor)
    Save (Join-Path $out 'riwayat-commit.md') (& git log --no-merges --date=short '--pretty=format:## %s%n%n%ad, %h%n%n%b')
    $files = & git ls-files
    $stat = foreach ($g in @(@('Controller', '^app/Http/Controllers/'), @('Service', '^app/Services/'), @('Model', '^app/Models/'),
                             @('Migrasi', '^database/migrations/'), @('View Blade', '^resources/views/'), @('Tes', '^tests/'))) {
        $match = @($files | Where-Object { $_ -match $g[1] })
        $n = 0
        foreach ($f in $match) { if (Test-Path -LiteralPath $f -PathType Leaf) { $n += [System.IO.File]::ReadAllLines((Join-Path $ProjectPath $f)).Length } }
        "| {0} | {1} | {2} |" -f $g[0], $match.Count, $n
    }
    Save (Join-Path $out 'statistik-kode.md') (@('# Statistik Kode', '', '| Bagian | Berkas | Baris |', '|---|---|---|') + $stat)
    if (Test-Path 'docs') {
        New-Item -ItemType Directory -Path (Join-Path $out 'docs') | Out-Null
        Copy-Item 'docs/*.md' (Join-Path $out 'docs')
        if (Test-Path 'docs/BRIEF-PORTOFOLIO.md') { Copy-Item 'docs/BRIEF-PORTOFOLIO.md' (Join-Path $out '00-BACA-DULU.md') }
    }
    Copy-Item 'README.md' (Join-Path $out 'README-repo.md')
    Ok 'dokumen siap'

    Step 'Menyiapkan pengambil gambar (di luar folder project)'
    $pw = Join-Path ([System.IO.Path]::GetTempPath()) 'koperasi-portfolio-pw'
    New-Item -ItemType Directory -Path $pw -Force | Out-Null
    if (-not (Test-Path (Join-Path $pw 'node_modules/playwright-core'))) {
        Save (Join-Path $pw 'package.json') '{"private":true}'
        Exec 'npm' @('install', '--prefix', $pw, '--no-audit', '--no-fund', '--silent', 'playwright-core@1')
    }
    if (-not $env:BROWSER_PATH) {
        $edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") | Where-Object { Test-Path $_ }
        if ($edge) { $env:BROWSER_CHANNEL = 'msedge' } else { $env:BROWSER_CHANNEL = 'chrome' }
        Ok "browser: $env:BROWSER_CHANNEL"
    }

    Step "Menyalakan server demo di port $Port"
    $env:DB_DATABASE      = $demoDb
    $env:MAIL_MAILER      = 'log'
    $env:SESSION_DRIVER   = 'file'
    $env:CACHE_STORE      = 'file'
    $env:QUEUE_CONNECTION = 'sync'
    $env:APP_LOCALE       = 'id'
    $env:APP_DEBUG        = 'false'
    $env:APP_URL          = "http://127.0.0.1:$Port"
    $router = Join-Path $ProjectPath 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
    $server = Start-Process -FilePath (Get-Command php).Source -ArgumentList @('-S', "127.0.0.1:$Port", ('"{0}"' -f $router)) `
        -WorkingDirectory (Join-Path $ProjectPath 'public') -PassThru `
        -RedirectStandardOutput (Join-Path $pw 'server.out.log') -RedirectStandardError (Join-Path $pw 'server.err.log')
    $tries = 0
    while (-not (PortBusy $Port)) { Start-Sleep -Milliseconds 300; $tries++; if ($tries -gt 50) { throw 'Server demo tidak menyala.' } }

    Step 'Mengambil screenshot'
    $env:BASE_URL   = "http://127.0.0.1:$Port"
    $env:OUT_DIR    = $shots
    $env:PW_MODULES = $pw
    Exec 'node' @('scripts/portfolio/capture.mjs')

    Step 'Membuat zip'
    $zip = Join-Path $ProjectPath 'portfolio-export.zip'
    if (Test-Path $zip) { Remove-Item $zip -Force }
    Compress-Archive -Path (Join-Path $out '*') -DestinationPath $zip
    Ok ("{0} ({1:N1} MB)" -f $zip, ((Get-Item $zip).Length / 1MB))

    Write-Host ''
    Write-Host '==============================================================' -ForegroundColor Green
    Write-Host ' Selesai. Unggah portfolio-export.zip ke chat portofolio, lalu tulis:' -ForegroundColor Green
    Write-Host '   "Baca 00-BACA-DULU.md di zip ini, lalu ikuti isinya."'
    Write-Host '==============================================================' -ForegroundColor Green
    if ((-not $NoOpen) -and (Get-Command explorer.exe -ErrorAction SilentlyContinue)) { & explorer.exe "/select,$zip" }
}
catch {
    Write-Host ''
    Write-Host "    XX  $($_.Exception.Message)" -ForegroundColor Red
    $global:LASTEXITCODE = 1
}
finally {
    if ($server -and (-not $server.HasExited)) { Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue }
    foreach ($k in $envKeys) { [Environment]::SetEnvironmentVariable($k, $oldEnv[$k]) }
    Set-Location $oldLocation
}
