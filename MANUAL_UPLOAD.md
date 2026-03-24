# Panduan Upload Manual ke Hosting

## Langkah 1: Build Aplikasi di Local

Buka terminal/command prompt di folder project:

```bash
npm run build
```

Tunggu sampai selesai. Hasilnya akan ada di folder `.output/`

## Langkah 2: Persiapkan File yang Akan Diupload

### File/Folder yang HARUS diupload:

1. ✅ Folder `.output/` (seluruh isinya)
2. ✅ File `package.json`
3. ✅ File `package-lock.json`
4. ✅ Folder `database/` (berisi file .sql)
5. ✅ File `.env` (buat baru di server dengan konfigurasi production)

### File/Folder yang TIDAK perlu diupload:

- ❌ `node_modules/` (akan di-install di server)
- ❌ `.nuxt/` (hasil development)
- ❌ `pages/`, `components/`, `server/` (sudah ter-bundle di `.output/`)
- ❌ `.git/`

## Langkah 3: Upload via FTP/SFTP

### Opsi A: Menggunakan FileZilla (Recommended)

1. **Download & Install FileZilla**
   - Download dari: https://filezilla-project.org/

2. **Connect ke Server**
   - Host: `ftp.your-domain.com` atau IP server
   - Username: username hosting Anda
   - Password: password hosting Anda
   - Port: 21 (FTP) atau 22 (SFTP)
   - Klik **Quickconnect**

3. **Upload File**
   - Panel kiri: Local (komputer Anda)
   - Panel kanan: Remote (server hosting)
   - Navigate ke folder `public_html/` di server
   - Drag & drop folder/file berikut dari local ke server:
     ```
     .output/          → public_html/.output/
     package.json      → public_html/package.json
     package-lock.json → public_html/package-lock.json
     database/         → public_html/database/
     ```

### Opsi B: Menggunakan cPanel File Manager

1. **Login ke cPanel**
   - Buka: `https://your-domain.com/cpanel`
   - Login dengan username & password

2. **Buka File Manager**
   - Klik icon **File Manager**
   - Navigate ke folder `public_html/`

3. **Upload File**

   **Cara 1: Upload langsung (untuk file kecil)**
   - Klik tombol **Upload**
   - Pilih file `package.json` dan `package-lock.json`
   - Upload

   **Cara 2: Upload ZIP (untuk folder besar - RECOMMENDED)**
   - Di komputer, compress folder `.output/` menjadi `output.zip`
   - Di cPanel File Manager, klik **Upload**
   - Upload file `output.zip`
   - Setelah selesai, klik kanan `output.zip` → **Extract**
   - Rename folder hasil extract dari `output/` menjadi `.output/`
   - Hapus file `output.zip`

4. **Upload Database Folder**
   - Compress folder `database/` menjadi `database.zip`
   - Upload dan extract seperti langkah sebelumnya

## Langkah 4: Setup Environment Variables

### Via cPanel File Manager:

1. Di File Manager, navigate ke `public_html/`
2. Klik **+ File** untuk buat file baru
3. Nama file: `.env`
4. Klik kanan file `.env` → **Edit**
5. Paste konfigurasi ini (sesuaikan dengan data hosting Anda):

```env
# Database Configuration
DB_HOST=localhost
DB_USER=cpanel_username_dbuser
DB_PASSWORD=your_database_password
DB_NAME=cpanel_username_dbname
DB_PORT=3306

# Application
NODE_ENV=production
```

6. **Save Changes**

### Cara mendapatkan info database:

- Login cPanel → **MySQL Databases**
- Lihat database yang sudah dibuat
- Username biasanya: `cpanel_username_dbuser`
- Database name: `cpanel_username_dbname`

## Langkah 5: Import Database

### Via phpMyAdmin:

1. **Login cPanel** → Klik **phpMyAdmin**
2. Pilih database Anda di sidebar kiri
3. Klik tab **Import**
4. Klik **Choose File**
5. Upload file SQL satu per satu:
   - `database/coa_tables.sql`
   - `database/cash_tables.sql`
   - `database/journal_tables.sql`
6. Klik **Go** untuk setiap file
7. Tunggu sampai muncul pesan sukses

### Via cPanel Terminal (jika tersedia):

```bash
cd public_html/database
mysql -u username -p database_name < coa_tables.sql
mysql -u username -p database_name < cash_tables.sql
mysql -u username -p database_name < journal_tables.sql
```

## Langkah 6: Setup Node.js Application

### Via cPanel (jika support Node.js):

1. **Login cPanel** → Cari **Setup Node.js App**
2. Klik **Create Application**
3. Isi form:
   - **Node.js version**: 18.x atau lebih baru
   - **Application mode**: Production
   - **Application root**: `/home/username/public_html`
   - **Application URL**: `your-domain.com`
   - **Application startup file**: `.output/server/index.mjs`
   - **Passenger log file**: (biarkan default)

4. Klik **Create**

5. **Install Dependencies**
   - Setelah app dibuat, akan muncul command untuk run
   - Copy command yang muncul (biasanya seperti ini):

   ```bash
   source /home/username/nodevenv/public_html/18/bin/activate && cd /home/username/public_html
   ```

   - Buka **Terminal** di cPanel
   - Paste command tersebut
   - Jalankan:

   ```bash
   npm install --production
   ```

6. **Set Environment Variables**
   - Di halaman Node.js App, scroll ke bawah
   - Klik **Environment Variables**
   - Tambahkan satu per satu:
     ```
     DB_HOST = localhost
     DB_USER = your_db_user
     DB_PASSWORD = your_db_password
     DB_NAME = your_db_name
     DB_PORT = 3306
     NODE_ENV = production
     ```

7. **Restart Application**
   - Klik tombol **Restart** di halaman Node.js App

## Langkah 7: Verifikasi

1. Buka browser
2. Akses domain Anda: `https://your-domain.com`
3. Cek apakah:
   - ✅ Dashboard muncul
   - ✅ Data dari database tampil
   - ✅ Tidak ada error

## Troubleshooting

### Error: "Application Error" atau "502 Bad Gateway"

**Cek logs di cPanel:**

1. Node.js App → klik **Log**
2. Atau via File Manager, buka file log di folder `logs/`

**Solusi umum:**

```bash
# Di Terminal cPanel
cd public_html
npm install --production
# Restart app via cPanel interface
```

### Error: "Cannot connect to database"

**Cek:**

1. File `.env` sudah benar?
2. Database sudah di-import?
3. User database punya akses?

**Test koneksi:**

```bash
# Di Terminal cPanel
mysql -h localhost -u your_user -p your_database
# Masukkan password
# Jika berhasil login, berarti koneksi OK
```

### Error: "Module not found"

```bash
# Install ulang dependencies
cd public_html
rm -rf node_modules
npm install --production
```

### Aplikasi lambat atau crash

**Cek resource hosting:**

- Pastikan hosting support Node.js
- Cek RAM dan CPU limit
- Upgrade hosting jika perlu

## Struktur Folder di Server (Final)

```
public_html/
├── .output/
│   ├── server/
│   │   └── index.mjs
│   └── public/
├── database/
│   ├── coa_tables.sql
│   ├── cash_tables.sql
│   └── journal_tables.sql
├── node_modules/
├── package.json
├── package-lock.json
└── .env
```

## Update Aplikasi (Setelah Deploy)

Jika ada perubahan code:

1. **Build di local:**

   ```bash
   npm run build
   ```

2. **Upload folder `.output/` yang baru**
   - Hapus folder `.output/` lama di server
   - Upload folder `.output/` yang baru

3. **Restart aplikasi** via cPanel Node.js App

## Tips & Best Practices

1. **Compress dulu sebelum upload**
   - Folder besar (seperti `.output/`) lebih cepat jika di-zip dulu
   - Upload ZIP, lalu extract di server

2. **Backup database sebelum update**
   - Export database via phpMyAdmin
   - Download sebagai backup

3. **Test di local dulu**
   - Jalankan `npm run preview` untuk test production build
   - Pastikan tidak ada error

4. **Monitor logs**
   - Cek logs secara berkala
   - Identifikasi error lebih cepat

5. **Setup SSL/HTTPS**
   - Di cPanel → SSL/TLS
   - Install Let's Encrypt (gratis)

---

**Selamat mencoba! Jika ada kendala, cek bagian Troubleshooting atau hubungi support hosting Anda. 🚀**
