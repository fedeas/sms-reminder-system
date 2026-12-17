<#
    Builds a ready-to-upload zip for IONOS Web Hosting (shared hosting, no SSH needed):
    production dependencies, a production .env, a migrated SQLite database and (optionally) the admin user.

    Usage (from the project folder):
        powershell -ExecutionPolicy Bypass -File scripts\build-ionos.ps1 -AppUrl https://filtra.example.co.uk

    Output: build\water-filter-reminders.zip
#>
param(
    [Parameter(Mandatory = $true)][string]$AppUrl,
    [switch]$SkipAdmin
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$buildRoot = Join-Path $root 'build'
$app = Join-Path $buildRoot 'water-filter-reminders'
$zip = Join-Path $buildRoot 'water-filter-reminders.zip'

Write-Host '-> Copying project files'
if (Test-Path $buildRoot) { Remove-Item $buildRoot -Recurse -Force }
New-Item -ItemType Directory -Force $app | Out-Null

$excludeDirs = @('vendor', 'node_modules', 'build', 'tests', '.git', 'scripts')
$excludeFiles = @('.env', '.env.backup', 'database.sqlite', '*.log', 'phpunit.xml', '.phpunit.result.cache')
robocopy $root $app /E /NFL /NDL /NJH /NJS /NP /XD @($excludeDirs | ForEach-Object { Join-Path $root $_ }) /XF @excludeFiles | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed ($LASTEXITCODE)" }

# No local editor/tool folders and no Markdown docs on the server.
Get-ChildItem $app -Directory -Force | Where-Object Name -like '.*' | Remove-Item -Recurse -Force
Get-ChildItem $app -File -Filter '*.md' | Remove-Item -Force

# Drop local caches/sessions but keep the folders Laravel expects.
Get-ChildItem (Join-Path $app 'storage') -Recurse -File | Where-Object Name -ne '.gitignore' | Remove-Item -Force
Get-ChildItem (Join-Path $app 'bootstrap\cache') -File -Filter '*.php' | Remove-Item -Force

Write-Host '-> Writing production .env'
$envText = Get-Content (Join-Path $root '.env.example') -Raw -Encoding UTF8
$key = php -r "echo 'base64:'.base64_encode(random_bytes(32));"
$envText = $envText `
    -replace '(?m)^APP_ENV=.*$', 'APP_ENV=production' `
    -replace '(?m)^APP_KEY=.*$', "APP_KEY=$key" `
    -replace '(?m)^APP_DEBUG=.*$', 'APP_DEBUG=false' `
    -replace '(?m)^APP_URL=.*$', "APP_URL=$AppUrl" `
    -replace '(?m)^LOG_LEVEL=.*$', 'LOG_LEVEL=warning' `
    -replace '(?m)^SEED_ADMIN_.*\r?\n', ''
[IO.File]::WriteAllText((Join-Path $app '.env'), $envText, (New-Object Text.UTF8Encoding $false))

Push-Location $app
try {
    Write-Host '-> Installing production dependencies'
    composer install --no-dev --optimize-autoloader --no-interaction --quiet
    if ($LASTEXITCODE -ne 0) { throw 'composer install failed' }

    Write-Host '-> Creating database'
    New-Item -ItemType File -Force 'database\database.sqlite' | Out-Null
    php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'migrate failed' }

    if (-not $SkipAdmin) {
        Write-Host '-> Create the admin account you will log in with'
        php artisan make:filament-user
        if ($LASTEXITCODE -ne 0) { throw 'make:filament-user failed' }
    }
}
finally {
    Pop-Location
}

Write-Host '-> Zipping'
# Windows' bundled tar writes forward-slash paths, so the zip extracts correctly on Linux hosting.
& "$env:SystemRoot\System32\tar.exe" -a -c -f $zip -C $buildRoot 'water-filter-reminders'
if ($LASTEXITCODE -ne 0) { throw 'zip failed' }

$sizeMb = [math]::Round((Get-Item $zip).Length / 1MB, 1)
Write-Host "Done: $zip ($sizeMb MB)"
Write-Host 'Fill in SMS settings in water-filter-reminders/.env (on the server) before going live.'
