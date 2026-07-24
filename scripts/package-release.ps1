# Karasuno Project Manager - Release Packaging Script

$ErrorActionPreference = "Continue"

$PluginDir = "C:\wamp64\www\sms\wp-content\plugins\kpm\kpm-plugin\karasuno-project-manager"
$BuildTempDir = Join-Path $env:TEMP "kpm-release-temp"
$ZipOutputDir = "C:\wamp64\www\sms\wp-content\plugins\kpm"
$Version = "2.3.0"
$ZipFileName = "karasuno-project-manager-v$Version.zip"
$ZipPath = Join-Path $ZipOutputDir $ZipFileName

# Add WampServer PHP to PATH if php is not available
if (-not (Get-Command "php" -ErrorAction SilentlyContinue)) {
    $PhpPath = "C:\wamp64\bin\php\php8.2.26"
    if (Test-Path $PhpPath) {
        $env:PATH = "$PhpPath;$env:PATH"
    }
}

Write-Host "1. Building production frontend assets..." -ForegroundColor Green
Set-Location $PluginDir
npm run build

Write-Host "2. Preparing temporary directory..." -ForegroundColor Green
if (Test-Path $BuildTempDir) { Remove-Item -Path $BuildTempDir -Recurse -Force -ErrorAction SilentlyContinue }
New-Item -Path (Join-Path $BuildTempDir "karasuno-project-manager") -ItemType Directory -Force | Out-Null

$TargetDir = Join-Path $BuildTempDir "karasuno-project-manager"

Write-Host "3. Copying source files..." -ForegroundColor Green
$IncludeItems = @("karasuno-project-manager.php", "readme.txt", "uninstall.php", "composer.json", "package.json", "includes", "src", "assets", "languages")

foreach ($item in $IncludeItems) {
    $srcPath = Join-Path $PluginDir $item
    if (Test-Path $srcPath) {
        Copy-Item -Path $srcPath -Destination $TargetDir -Recurse -Force
    }
}

Write-Host "4. Installing production PHP composer autoloaders..." -ForegroundColor Green
Set-Location $TargetDir
if (Test-Path "$PluginDir\vendor") {
    Copy-Item -Path "$PluginDir\vendor" -Destination "$TargetDir\vendor" -Recurse -Force
}

Write-Host "5. Creating ZIP package: $ZipFileName ..." -ForegroundColor Green
if (Test-Path $ZipPath) { Remove-Item -Path $ZipPath -Force }
Compress-Archive -Path $TargetDir -DestinationPath $ZipPath -Force

Write-Host "6. Cleaning up temporary files..." -ForegroundColor Green
Set-Location $PluginDir
Remove-Item -Path $BuildTempDir -Recurse -Force -ErrorAction SilentlyContinue

Write-Host "SUCCESS! Production release package created at: $ZipPath" -ForegroundColor Cyan
