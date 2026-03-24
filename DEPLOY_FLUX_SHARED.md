# Deploy ke `gangga.dev/flux`

Panduan ini untuk hosting biasa yang melayani file statis + PHP di subfolder `flux`.

## Struktur target di hosting

Folder tujuan yang diharapkan:

```text
public_html/
  flux/
    index.html
    200.html
    404.html
    .htaccess
    _nuxt/
    uploads/
    api-php/
```

## Langkah lokal

1. Generate static build:

```bash
npm run generate
```

2. Siapkan paket deploy:

```bash
npm run deploy:flux
```

3. Ambil hasil paket di folder:

```text
.deploy/flux/
```

## Yang di-upload ke hosting

Upload seluruh isi folder `.deploy/flux/` ke:

```text
public_html/flux/
```

Jangan upload ke `public_html/` jika target URL Anda adalah:

```text
https://gangga.dev/flux
```

## Konfigurasi penting

### 1. Database hosting

Edit file berikut di hosting:

[`api-php/config.php`](./api-php/config.php)

Sesuaikan:
- `$host`
- `$db_name`
- `$username`
- `$password`

### 2. Uploads/logo

Jika logo perusahaan tidak muncul, pastikan file pada database benar-benar ada di:

```text
public_html/flux/uploads/logo/
```

### 3. SPA fallback

Project ini sudah memakai:

[`public/.htaccess`](./public/.htaccess)

File itu akan ikut masuk ke `.deploy/flux/` dan dipakai untuk route SPA Nuxt di subfolder `/flux`.

## Verifikasi cepat

Buka URL berikut:

- `https://gangga.dev/flux/`
- `https://gangga.dev/flux/login`
- `https://gangga.dev/flux/api-php/settings.php`

Kalau frontend muncul tapi data gagal:
- cek `api-php/config.php`
- cek `error_log` hosting

Kalau halaman kosong atau 404:
- cek apakah `index.html` ada di `public_html/flux/`
- cek apakah `.htaccess` ikut ter-upload
- cek apakah `_nuxt/` ada di `public_html/flux/_nuxt/`
