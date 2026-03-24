# Troubleshooting: 403 Forbidden Error

## Penyebab Umum & Solusi

### 1. **File Permission Salah** (Paling Sering)

#### Cek Permission File di cPanel:

1. Login cPanel → File Manager
2. Navigate ke folder `public_html/`
3. Klik kanan folder → **Change Permissions**

#### Permission yang Benar:

```
Folders (directories): 755
Files: 644
.env file: 600 (untuk keamanan)
```

#### Cara Set Permission:

**Via cPanel File Manager:**

1. Select semua folder di `public_html/`
2. Klik kanan → **Change Permissions**
3. Set ke **755** untuk folder
4. Centang "Recurse into subdirectories"
5. Apply

**Via Terminal cPanel:**

```bash
cd public_html
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 600 .env
```

---

### 2. **Index File Tidak Ada**

Nuxt.js adalah SPA (Single Page Application), jadi tidak ada `index.html` di root.

#### Solusi A: Setup Node.js App (RECOMMENDED)

Aplikasi Nuxt.js **HARUS** dijalankan sebagai Node.js application, bukan static files.

1. cPanel → **Setup Node.js App**
2. Create application dengan settings:
   - Application root: `/home/username/public_html`
   - Application startup file: `.output/server/index.mjs`
   - Application URL: `your-domain.com`

3. Setelah dibuat, akan ada file `.htaccess` otomatis

#### Solusi B: Buat .htaccess Manual

Jika hosting tidak support Node.js App, buat file `.htaccess` di `public_html/`:

```apache
# .htaccess untuk Nuxt.js
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /

  # Redirect semua request ke Node.js app
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule ^(.*)$ http://localhost:3000/$1 [P,L]
</IfModule>

# Prevent directory listing
Options -Indexes

# Allow access to .output folder
<Directory ".output">
  Require all granted
</Directory>
```

⚠️ **PENTING**: Hosting HARUS support Node.js untuk menjalankan Nuxt.js!

---

### 3. **Hosting Tidak Support Node.js**

#### Cek apakah hosting support Node.js:

1. Login cPanel
2. Cari menu **"Setup Node.js App"** atau **"Node.js Selector"**
3. Jika tidak ada → hosting tidak support Node.js

#### Solusi:

**Opsi 1: Upgrade Hosting**

- Upgrade ke paket yang support Node.js
- Atau pindah ke hosting yang support (Hostinger, Niagahoster, dll)

**Opsi 2: Deploy ke VPS**

- DigitalOcean, Vultr, AWS, Google Cloud
- Lihat panduan di `DEPLOYMENT.md`

**Opsi 3: Deploy ke Platform Gratis**

- Vercel (https://vercel.com) - GRATIS
- Railway (https://railway.app) - GRATIS
- Netlify (https://netlify.com) - GRATIS

---

### 4. **Application Belum Running**

Jika sudah setup Node.js App tapi masih 403:

#### Cek Status Application:

1. cPanel → Setup Node.js App
2. Lihat status aplikasi (harus **Running**)
3. Jika **Stopped**, klik **Restart**

#### Cek Logs:

```bash
# Via Terminal cPanel
cd public_html
pm2 logs
# atau
cat logs/app.log
```

#### Install Dependencies:

```bash
cd public_html
npm install --production
```

#### Restart Application:

Di cPanel Node.js App interface, klik **Restart**

---

### 5. **Domain Pointing Salah**

#### Cek DNS Settings:

1. Domain harus pointing ke IP hosting
2. cPanel → **Zone Editor**
3. Pastikan A Record pointing ke IP server

#### Cek di cPanel:

1. cPanel → **Domains**
2. Pastikan domain sudah terdaftar
3. Document root harus ke `public_html/`

---

### 6. **File .htaccess Bermasalah**

#### Hapus .htaccess sementara:

```bash
# Via Terminal cPanel
cd public_html
mv .htaccess .htaccess.backup
```

Refresh browser. Jika masih 403, bukan masalah .htaccess.

#### Restore jika perlu:

```bash
mv .htaccess.backup .htaccess
```

---

### 7. **SELinux atau ModSecurity Blocking**

#### Disable ModSecurity (sementara):

1. cPanel → **ModSecurity**
2. Disable untuk domain Anda
3. Test lagi

#### Whitelist IP:

1. cPanel → **IP Blocker**
2. Pastikan IP Anda tidak terblokir

---

## Langkah Troubleshooting Sistematis

### Step 1: Verifikasi File Uploaded

```bash
# Via Terminal cPanel
cd public_html
ls -la

# Harus ada:
# .output/
# package.json
# .env
```

### Step 2: Cek Permission

```bash
ls -la .output/
# Harus bisa dibaca (r--)
```

### Step 3: Cek Node.js App Status

1. cPanel → Setup Node.js App
2. Status harus **Running**
3. Jika tidak ada menu ini → hosting tidak support Node.js

### Step 4: Cek Error Logs

```bash
# Via Terminal
cd public_html
tail -f logs/*.log

# Atau di cPanel
# Setup Node.js App → View Logs
```

### Step 5: Test Manual Start

```bash
# Via Terminal cPanel
cd public_html
node .output/server/index.mjs
```

Jika muncul error, catat error messagenya.

---

## Solusi Berdasarkan Hosting

### Jika Menggunakan Shared Hosting (cPanel):

✅ **HARUS ada menu "Setup Node.js App"**

Jika tidak ada:

1. Hubungi support hosting
2. Tanya: "Apakah support Node.js application?"
3. Jika tidak → pindah hosting atau gunakan VPS

### Jika Menggunakan VPS:

Ikuti panduan di `DEPLOYMENT.md` bagian VPS:

1. Install Node.js
2. Install PM2
3. Setup Nginx reverse proxy
4. Start dengan PM2

---

## Quick Fix Checklist

Coba satu per satu:

- [ ] Set permission folder ke 755: `chmod -R 755 public_html/`
- [ ] Set permission file ke 644: `find public_html/ -type f -exec chmod 644 {} \;`
- [ ] Pastikan Node.js App sudah dibuat di cPanel
- [ ] Pastikan Node.js App status **Running**
- [ ] Restart Node.js App
- [ ] Install dependencies: `npm install --production`
- [ ] Cek .env file sudah ada dan benar
- [ ] Cek logs untuk error message
- [ ] Disable ModSecurity sementara
- [ ] Clear browser cache (Ctrl+Shift+Del)

---

## Jika Masih Belum Berhasil

### Informasi yang Perlu Dikumpulkan:

1. **Jenis Hosting:**
   - Shared hosting? VPS? Cloud?
   - Provider: (Hostinger, Niagahoster, dll)

2. **Apakah ada menu "Setup Node.js App" di cPanel?**
   - Ya / Tidak

3. **Error logs:**

   ```bash
   # Ambil dari terminal
   cat public_html/logs/*.log
   ```

4. **File structure:**

   ```bash
   ls -la public_html/
   ```

5. **Permission:**
   ```bash
   ls -la public_html/.output/
   ```

### Hubungi Support Hosting

Tanyakan:

1. "Apakah hosting ini support Node.js application?"
2. "Bagaimana cara deploy aplikasi Nuxt.js?"
3. "Kenapa saya dapat error 403 Forbidden?"
4. Berikan info: "Saya ingin deploy aplikasi Nuxt.js (Node.js framework)"

---

## Alternatif: Deploy ke Platform Lain

Jika hosting tidak support Node.js, deploy ke:

### 1. Vercel (Paling Mudah - GRATIS)

```bash
# Install Vercel CLI
npm i -g vercel

# Login
vercel login

# Deploy
vercel --prod
```

### 2. Railway (GRATIS)

1. Buka https://railway.app
2. Connect GitHub
3. Deploy from repo
4. Otomatis detect Nuxt.js

### 3. Netlify (GRATIS)

```bash
npm i -g netlify-cli
netlify login
netlify deploy --prod
```

---

## Kesimpulan

**Error 403 Forbidden** untuk aplikasi Nuxt.js biasanya karena:

1. ❌ Hosting tidak support Node.js
2. ❌ Node.js App belum disetup
3. ❌ Permission file salah
4. ❌ Application tidak running

**Solusi Terbaik:**

- Pastikan hosting support Node.js
- Setup Node.js App di cPanel
- Atau deploy ke Vercel/Railway (gratis & mudah)

---

**Butuh bantuan lebih lanjut? Share screenshot error dan info hosting Anda!**
