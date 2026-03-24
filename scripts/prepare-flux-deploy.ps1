$ErrorActionPreference = "Stop"

$root = Split-Path -Parent $PSScriptRoot
$publicOutput = Join-Path $root ".output/public"
$deployRoot = Join-Path $root ".deploy"
$deployFlux = Join-Path $deployRoot "flux"
$apiSource = Join-Path $root "api-php"

if (-not (Test-Path $publicOutput)) {
  throw "Folder .output/public tidak ditemukan. Jalankan 'npm run generate' terlebih dahulu."
}

if (Test-Path $deployFlux) {
  Remove-Item $deployFlux -Recurse -Force
}

New-Item -ItemType Directory -Path $deployFlux | Out-Null

Copy-Item (Join-Path $publicOutput "*") $deployFlux -Recurse -Force
Copy-Item $apiSource (Join-Path $deployFlux "api-php") -Recurse -Force

$deployReadme = @"
Paket deploy untuk subfolder /flux sudah siap.

Upload isi folder ini ke document root subfolder hosting Anda, misalnya:
public_html/flux/

Struktur hasil upload yang diharapkan:
- public_html/flux/index.html
- public_html/flux/200.html
- public_html/flux/404.html
- public_html/flux/_nuxt/
- public_html/flux/uploads/
- public_html/flux/api-php/

Catatan:
- Sesuaikan config database di api-php/config.php pada hosting.
- Jika logo tidak tampil, pastikan file uploads/logo ikut ter-upload.
"@

Set-Content -Path (Join-Path $deployFlux "README-DEPLOY.txt") -Value $deployReadme -Encoding UTF8

Write-Host ""
Write-Host "Paket deploy siap di: $deployFlux"
Write-Host "Upload seluruh isi folder tersebut ke hosting pada path /flux"
