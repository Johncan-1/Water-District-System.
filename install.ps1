<#
 Water Monitoring and Payment Management System - installer for XAMPP (Windows)
 Extracts the downloaded zip into XAMPP's htdocs folder and (optionally) imports the database.

 Examples:
   .\install.ps1                                  # find zip in Downloads, extract to C:\xampp\htdocs\water-system
   .\install.ps1 -ImportDatabase -WithDemoData    # also create the MySQL database (XAMPP MySQL must be running)
   .\install.ps1 -ZipPath "D:\dl\water-monitoring-system.zip" -XamppPath "D:\xampp"
#>
param(
    [string]$ZipPath = "",
    [string]$XamppPath = "C:\xampp",
    [string]$FolderName = "water-system",
    [switch]$ImportDatabase,
    [switch]$WithDemoData
)
$ErrorActionPreference = "Stop"

# 1. Locate the zip
if (-not $ZipPath) {
    $dl = Join-Path $env:USERPROFILE "Downloads"
    $found = Get-ChildItem -Path $dl -Filter "water-monitoring-system*.zip" -ErrorAction SilentlyContinue | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (-not $found) { throw "No 'water-monitoring-system*.zip' found in $dl. Pass -ZipPath <path-to-zip>." }
    $ZipPath = $found.FullName
}
if (-not (Test-Path $ZipPath)) { throw "Zip file not found: $ZipPath" }
$htdocs = Join-Path $XamppPath "htdocs"
if (-not (Test-Path $htdocs)) { throw "XAMPP htdocs folder not found at $htdocs. Pass -XamppPath <your xampp folder>." }
$target = Join-Path $htdocs $FolderName
Write-Host "Zip    : $ZipPath"; Write-Host "Target : $target"

# 2. Extract to a temp folder first
Unblock-File -Path $ZipPath -ErrorAction SilentlyContinue
$tmp = Join-Path $env:TEMP ("wmps_" + [guid]::NewGuid().ToString("N"))
Expand-Archive -Path $ZipPath -DestinationPath $tmp -Force
$src = Join-Path $tmp "water-system"
if (-not (Test-Path $src)) { $src = $tmp }   # zip without a top-level folder

# 3. Back up an existing install, keep its config and uploaded proofs
$backup = $null
if (Test-Path $target) {
    $backup = "$target`_backup_" + (Get-Date -Format "yyyyMMdd-HHmmss")
    Rename-Item -Path $target -NewName (Split-Path $backup -Leaf)
    Write-Host "Existing install backed up to $backup" -ForegroundColor Yellow
}
Move-Item -Path $src -Destination $target
Remove-Item -Path $tmp -Recurse -Force -ErrorAction SilentlyContinue
if ($backup) {
    if (Test-Path "$backup\config\db.php") { Copy-Item "$backup\config\db.php" "$target\config\db.php" -Force }
    if (Test-Path "$backup\uploads\proofs") { Copy-Item "$backup\uploads\proofs\*" "$target\uploads\proofs" -Recurse -Force -ErrorAction SilentlyContinue }
    Write-Host "Restored previous config/db.php and uploaded proofs." -ForegroundColor Yellow
}
New-Item -ItemType Directory -Path "$target\uploads\proofs" -Force | Out-Null
Write-Host "Files installed." -ForegroundColor Green

# 4. Optional database import
if ($ImportDatabase) {
    $mysql = Join-Path $XamppPath "mysql\bin\mysql.exe"
    if (-not (Test-Path $mysql)) { throw "mysql.exe not found at $mysql" }
    if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) { Write-Warning "MySQL does not seem to be running. Start it in the XAMPP Control Panel, then re-run with -ImportDatabase." }
    else {
        & $mysql -u root -e ("source " + ("$target\database.sql" -replace '\\', '/'))
        if ($WithDemoData) { & $mysql -u root -e ("source " + ("$target\demo_data.sql" -replace '\\', '/')) }
        Write-Host "Database 'water_system' imported." -ForegroundColor Green
    }
}
if (-not (Get-Process httpd -ErrorAction SilentlyContinue)) { Write-Warning "Apache is not running - start Apache and MySQL in the XAMPP Control Panel." }
$url = "http://localhost/$FolderName/login.php"
Write-Host "`nOpen: $url   (admin / admin123)" -ForegroundColor Cyan
Start-Process $url
