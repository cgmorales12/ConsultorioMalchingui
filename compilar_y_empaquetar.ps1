# Script de compilación y empaquetado unificado para InfinityFree
# Genera htdocs_para_infinityfree.zip con rutas POSIX (/) y actualiza descomprimir.php

$ErrorActionPreference = "Stop"
$Raiz = Split-Path -Parent $MyInvocation.MyCommand.Path
$FrontendDir = Join-Path $Raiz "Consultorio_Luz_y_Vida"
$WwwDir = Join-Path $FrontendDir "www"
$BackendDir = Join-Path $Raiz "backend"
$DatabaseDir = Join-Path $Raiz "database"
$DeployHtdocs = Join-Path $Raiz "infinityfree_deploy\htdocs"
$ZipSalida = Join-Path $Raiz "htdocs_para_infinityfree.zip"
$DescomprimirPhp = Join-Path $Raiz "descomprimir.php"

Write-Host "=== 1. Compilando Frontend Angular ===" -ForegroundColor Cyan
if (Get-Command npm -ErrorAction SilentlyContinue) {
    Push-Location $FrontendDir
    npm run build
    Pop-Location
} else {
    Write-Host "AVISO: npm no está en el PATH. Se usará la carpeta www/ existente." -ForegroundColor Yellow
}

Write-Host "=== 2. Preparando carpeta infinityfree_deploy/htdocs ===" -ForegroundColor Cyan
if (Test-Path $DeployHtdocs) {
    Remove-Item -Path $DeployHtdocs -Recurse -Force
}
New-Item -ItemType Directory -Path $DeployHtdocs -Force | Out-Null

# Copiar frontend compilado (www/)
if (Test-Path $WwwDir) {
    Copy-Item -Path (Join-Path $WwwDir "*") -Destination $DeployHtdocs -Recurse -Force
}

# Copiar backend/ (excluyendo .env por seguridad)
if (Test-Path $BackendDir) {
    $DestBackend = Join-Path $DeployHtdocs "backend"
    New-Item -ItemType Directory -Path $DestBackend -Force | Out-Null
    Copy-Item -Path (Join-Path $BackendDir "*") -Destination $DestBackend -Recurse -Force -Exclude ".env"
}

# Copiar database/ si existe
if (Test-Path $DatabaseDir) {
    $DestDb = Join-Path $DeployHtdocs "database"
    New-Item -ItemType Directory -Path $DestDb -Force | Out-Null
    Copy-Item -Path (Join-Path $DatabaseDir "*") -Destination $DestDb -Recurse -Force
}

Write-Host "=== 3. Generando htdocs_para_infinityfree.zip con rutas POSIX (/) ===" -ForegroundColor Cyan
if (Test-Path $ZipSalida) {
    Remove-Item -Path $ZipSalida -Force
}

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$zip = [System.IO.Compression.ZipFile]::Open($ZipSalida, [System.IO.Compression.ZipArchiveMode]::Create)
$baseLen = $DeployHtdocs.Length + 1
Get-ChildItem -Path $DeployHtdocs -Recurse -File | ForEach-Object {
    $relPath = $_.FullName.Substring($baseLen).Replace('\', '/')
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $relPath, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
}
$zip.Dispose()

Write-Host "=== 4. Actualizando versión y fecha en descomprimir.php ===" -ForegroundColor Cyan
$fechaActual = Get-Date -Format "dd/MM/yyyy HH:mm"
$versionActual = "v2.5.2"
$versionTs = Join-Path $FrontendDir "src\app\constantes\version_sistema.ts"
if (Test-Path $versionTs) {
    $match = Select-String -Path $versionTs -Pattern "etiqueta:\s*'([^']+)'" | Select-Object -First 1
    if ($match) { $versionActual = $match.Matches[0].Groups[1].Value }
}

if (Test-Path $DescomprimirPhp) {
    $contenido = Get-Content -Path $DescomprimirPhp -Raw -Encoding UTF8
    $contenido = $contenido -replace "\`$versionDespliegue\s*=\s*'[^']*';", "`$versionDespliegue = '$versionActual';"
    $contenido = $contenido -replace "\`$fechaDespliegue\s*=\s*'[^']*';", "`$fechaDespliegue   = '$fechaActual';"
    Set-Content -Path $DescomprimirPhp -Value $contenido -Encoding UTF8
}

Write-Host "LISTO: $ZipSalida y $DescomprimirPhp actualizados ($versionActual - $fechaActual)." -ForegroundColor Green
