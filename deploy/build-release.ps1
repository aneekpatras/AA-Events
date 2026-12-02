<#
  AA Events: build a ready-to-upload release (Windows PowerShell).

  What it does (about 2 minutes):
    1. Builds the website CSS/JS (npm run build)
    2. Copies the project WITHOUT node_modules, tests, .env, logs or other development files
    3. Installs only the live PHP packages (composer install --no-dev --optimize-autoloader)
    4. Splits the result into the two folders your host needs:
         aa-events/    -> goes NEXT TO public_html (outside it)
         public_html/  -> goes INTO your public_html
       and points public_html/index.php at ../aa-events automatically
    5. Makes release\aa-events-release-<date>.zip

  Run from the project folder:   powershell -ExecutionPolicy Bypass -File deploy\build-release.ps1
  Needs: PHP 8.2+, Composer and Node.js on this computer.
#>
$ErrorActionPreference = 'Continue'   # native tools print progress on stderr; we check exit codes ourselves
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

foreach ($tool in 'php', 'composer', 'node', 'npm') {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) { throw "'$tool' was not found. Install it first." }
}

$stamp   = Get-Date -Format 'yyyy-MM-dd'
$out     = Join-Path $root 'release'
$stage   = Join-Path $out 'stage'
$app     = Join-Path $stage 'aa-events'
$pub     = Join-Path $stage 'public_html'
$zip     = Join-Path $out "aa-events-release-$stamp.zip"

Write-Host '1/5 Building CSS and JavaScript...' -ForegroundColor Cyan
if (-not (Test-Path 'node_modules')) { npm install --no-audit --no-fund 2>&1 | Out-Null }
npm run build 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'npm run build failed.' }
if (-not (Test-Path 'public\build\manifest.json')) { throw 'Build failed: public/build/manifest.json is missing.' }

Write-Host '2/5 Copying project files (no dev files)...' -ForegroundColor Cyan
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
New-Item -ItemType Directory -Force $app, $pub | Out-Null

$excludeDirs = @('node_modules', 'tests', '.git', '.idea', '.vscode', 'release', 'deploy', 'public', 'vendor',
                 'storage\logs', 'storage\framework\cache', 'storage\framework\sessions', 'storage\framework\views', 'storage\framework\testing',
                 'storage\app\public', 'resources\js', 'resources\css', 'bootstrap\cache')
$excludeFiles = @('.env', '.env.*', 'phpunit.xml', 'vite.config.js', 'package.json', 'package-lock.json', '*.log', '.phpunit.result.cache', '.gitignore', '.gitattributes', '.editorconfig', 'artisan.bat')
$xd = $excludeDirs | ForEach-Object { Join-Path $root $_ }
robocopy $root $app /E /NFL /NDL /NJH /NJS /NP /XD $xd /XF $excludeFiles | Out-Null
# keep the example env file in the upload so the README steps work
Copy-Item (Join-Path $root '.env.example') (Join-Path $app '.env.example') -Force

# empty folders Laravel needs
foreach ($d in 'storage\logs', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\app\public', 'bootstrap\cache') {
    New-Item -ItemType Directory -Force (Join-Path $app $d) | Out-Null
    Set-Content (Join-Path $app "$d\.gitkeep") '' # a zip cannot hold empty folders, so each gets a tiny keep-file
}

Write-Host '3/5 Installing live PHP packages (no dev tools)...' -ForegroundColor Cyan
Copy-Item (Join-Path $root 'composer.json'), (Join-Path $root 'composer.lock') $app -Force
Push-Location $app
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'composer install failed.' }
Remove-Item composer.lock -ErrorAction SilentlyContinue
Pop-Location
Copy-Item (Join-Path $root 'composer.lock') $app -Force   # keep the lock file for future updates

Write-Host '4/5 Preparing public_html...' -ForegroundColor Cyan
robocopy (Join-Path $root 'public') $pub /E /NFL /NDL /NJH /NJS /NP /XD (Join-Path $root 'public\storage') /XF 'hot' '_harness.html' | Out-Null
$index = Join-Path $pub 'index.php'
$code = Get-Content $index -Raw
$code = $code.Replace("__DIR__.'/../storage/framework/maintenance.php'", "__DIR__.'/../aa-events/storage/framework/maintenance.php'")
$code = $code.Replace("__DIR__.'/../vendor/autoload.php'", "__DIR__.'/../aa-events/vendor/autoload.php'")
$code = $code.Replace("__DIR__.'/../bootstrap/app.php'", "__DIR__.'/../aa-events/bootstrap/app.php'")
if ($code -notmatch 'aa-events/vendor/autoload.php') { throw 'Could not patch public_html/index.php' }
[IO.File]::WriteAllText($index, $code, (New-Object System.Text.UTF8Encoding($false)))

@"
AA EVENTS: UPLOAD GUIDE (short version, full steps are in README.md)

This zip has two folders:

  aa-events/     the website's program files  -> upload NEXT TO public_html (NOT inside it)
  public_html/   the public files            -> upload INTO your public_html folder

Your host should end up like this:

  /home/YOURUSER/aa-events/        (this folder)
  /home/YOURUSER/public_html/      (this folder)

Then, on the server:
  1. Copy aa-events/.env.example to aa-events/.env and fill it in (see comments inside).
  2. Run:  cd ~/aa-events && php artisan key:generate && php artisan migrate --force --seed
  3. Run:  php artisan storage:link   (if it fails, see README "Photos not showing")
  4. Run:  php artisan config:cache && php artisan route:cache && php artisan view:cache
  5. Add the two cron jobs from README.md
  6. Check everything with:  php artisan aa:check
"@ | Set-Content (Join-Path $stage 'UPLOAD_README.txt') -Encoding UTF8

Write-Host '5/5 Making the zip...' -ForegroundColor Cyan
if (Test-Path $zip) { Remove-Item $zip -Force }
# Build the zip with forward-slash paths (Compress-Archive in Windows PowerShell 5.1 writes backslashes, which break on Linux hosts).
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archive = [IO.Compression.ZipFile]::Open($zip, [IO.Compression.ZipArchiveMode]::Create)
try {
    $base = (Resolve-Path $stage).Path.TrimEnd('\') + '\'
    Get-ChildItem $stage -Recurse -Force -File | ForEach-Object {
        $entry = $_.FullName.Substring($base.Length).Replace('\', '/')
        [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $_.FullName, $entry, [IO.Compression.CompressionLevel]::Optimal)
    }
} finally { $archive.Dispose() }
$mb = [math]::Round((Get-Item $zip).Length / 1MB, 1)
Write-Host "Done: $zip ($mb MB)" -ForegroundColor Green
Write-Host 'Upload the two folders as described in UPLOAD_README.txt (inside the zip).'
