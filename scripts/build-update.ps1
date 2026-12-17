<#
    Builds a code update for a site that is already live on IONOS Web Hosting, containing
    ONLY the files that changed since the previous update.zip (so the webspace explorer asks
    to replace a few files, not hundreds). It never contains .env, the database, storage or
    vendor, so extracting it keeps customers, SMS history, settings and passwords.

    Usage (from the project folder):
        powershell -ExecutionPolicy Bypass -File scripts\build-update.ps1          # changed files only
        powershell -ExecutionPolicy Bypass -File scripts\build-update.ps1 -All     # every code file

    Upload every update.zip you build before building the next one: the next one only contains
    what changed after it. If unsure what is on the server, use -All.

    Output: build\update.zip  ->  upload to the webspace root and Extract over /water-filter-reminders
    (If composer.json changed, vendor must be updated too: rebuild the full zip instead.)
#>
param([switch]$All)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$buildRoot = Join-Path $root 'build\update'
$app = Join-Path $buildRoot 'water-filter-reminders'
$zip = Join-Path $root 'build\update.zip'
$manifestPath = Join-Path $root 'build\update-manifest.json'

# database\migrations only (never the .sqlite file): new ones run by themselves on the first page load.
$dirs = 'app', 'config', 'resources', 'routes', 'database\migrations'
$files = 'bootstrap\app.php', 'bootstrap\providers.php', 'public\.htaccess', 'public\index.php', 'cron.php', '.htaccess'

$paths = @()
foreach ($dir in $dirs) {
    $paths += Get-ChildItem (Join-Path $root $dir) -Recurse -File -Force | ForEach-Object { $_.FullName.Substring($root.Length + 1) }
}
$paths += $files

$hashes = [ordered]@{}
foreach ($path in $paths) {
    $hashes[$path] = (Get-FileHash (Join-Path $root $path) -Algorithm SHA256).Hash
}

$previous = @{}
if (-not $All -and (Test-Path $manifestPath)) {
    (Get-Content $manifestPath -Raw | ConvertFrom-Json).PSObject.Properties | ForEach-Object { $previous[$_.Name] = $_.Value }
}

$changed = @($paths | Where-Object { $previous[$_] -ne $hashes[$_] })

if ($changed.Count -eq 0) {
    Write-Host 'Nothing changed since the last update.zip: nothing to upload.'
    exit 0
}

if (Test-Path $buildRoot) { Remove-Item $buildRoot -Recurse -Force }
if (Test-Path $zip) { Remove-Item $zip -Force }

foreach ($path in $changed) {
    $target = Join-Path $app $path
    New-Item -ItemType Directory -Force (Split-Path -Parent $target) | Out-Null
    Copy-Item (Join-Path $root $path) $target
}

& "$env:SystemRoot\System32\tar.exe" -a -c -f $zip -C $buildRoot 'water-filter-reminders'
if ($LASTEXITCODE -ne 0) { throw 'zip failed' }
Remove-Item $buildRoot -Recurse -Force

$hashes | ConvertTo-Json | Set-Content $manifestPath -Encoding UTF8

Write-Host "Done: $zip ($($changed.Count) files)"
$changed | ForEach-Object { Write-Host "  $_" }
