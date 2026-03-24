# Solusi untuk Hosting Terbatas (Hanya File Manager)

## Situasi Anda

Berdasarkan screenshot:

- ✅ File sudah diupload (`.output/`, `.env`, `package.json`)
- ❌ Tidak ada akses cPanel
- ❌ Tidak ada akses Node.js App setup
- ❌ Hanya ada Tiny File Manager

**Kesimpulan: Hosting ini TIDAK SUPPORT aplikasi Node.js!**

---

## ⚠️ Masalah Utama

**Nuxt.js TIDAK BISA berjalan** di hosting yang hanya support static files (HTML/PHP).

Nuxt.js membutuhkan:

- ✅ Node.js runtime
- ✅ Port untuk menjalankan server (default: 3000)
- ✅ Process manager (PM2)

Hosting Anda hanya support:

- ❌ Static files (HTML, CSS, JS)
- ❌ PHP (mungkin)

---

## 🚀 Solusi: Deploy ke Platform Gratis

Karena hosting Anda tidak support Node.js, Anda punya 3 opsi:

### **Opsi 1: Vercel (PALING MUDAH - RECOMMENDED)**

#### Langkah-langkah:

**1. Install Vercel CLI**

```bash
# Di komputer local
npm install -g vercel
```

**2. Login ke Vercel**

```bash
vercel login
```

- Akan buka browser
- Login dengan GitHub/GitLab/Email

**3. Deploy**

```bash
# Di folder project
vercel
```

Ikuti wizard:

- Set up and deploy? **Y**
- Which scope? **Pilih account Anda**
- Link to existing project? **N**
- What's your project's name? **zynero-finance**
- In which directory is your code located? **./**
- Want to override the settings? **N**

**4. Deploy Production**

```bash
vercel --prod
```

**5. Setup Database**

Karena Vercel tidak support MySQL langsung, Anda perlu database eksternal:

**Opsi A: PlanetScale (MySQL Gratis)**

1. Buka https://planetscale.com
2. Sign up (gratis)
3. Create database
4. Copy connection string
5. Di Vercel dashboard → Settings → Environment Variables
6. Tambahkan:
   ```
   DB_HOST=xxx.planetscale.net
   DB_USER=xxx
   DB_PASSWORD=xxx
   DB_NAME=xxx
   ```

**Opsi B: Railway MySQL**

1. Buka https://railway.app
2. New Project → Provision MySQL
3. Copy credentials
4. Tambahkan ke Vercel environment variables

**6. Custom Domain (Optional)**

- Vercel dashboard → Settings → Domains
- Tambahkan domain Anda
- Update DNS di domain registrar

---

### **Opsi 2: Railway (All-in-One)**

Railway support Node.js + MySQL dalam satu platform.

**1. Buka https://railway.app**

**2. Sign up dengan GitHub**

**3. New Project → Deploy from GitHub**

- Connect repository Anda
- Atau upload manual

**4. Add MySQL Service**

- Klik **+ New**
- Pilih **Database → MySQL**

**5. Set Environment Variables**

- Klik service Anda
- Variables tab
- Tambahkan:
  ```
  DB_HOST=${{MySQL.MYSQLHOST}}
  DB_USER=${{MySQL.MYSQLUSER}}
  DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
  DB_NAME=${{MySQL.MYSQLDATABASE}}
  DB_PORT=${{MySQL.MYSQLPORT}}
  ```

**6. Deploy**

- Railway otomatis detect Nuxt.js
- Auto deploy setiap git push

**7. Import Database**

- Railway MySQL → Data tab
- Import SQL files Anda

---

### **Opsi 3: Netlify**

**1. Install Netlify CLI**

```bash
npm install -g netlify-cli
```

**2. Login**

```bash
netlify login
```

**3. Deploy**

```bash
netlify deploy --prod
```

**4. Database**

- Gunakan PlanetScale atau Railway MySQL
- Set environment variables di Netlify dashboard

---

## 📊 Perbandingan Platform

| Platform    | Node.js | MySQL                | Gratis               | Mudah      | Custom Domain |
| ----------- | ------- | -------------------- | -------------------- | ---------- | ------------- |
| **Vercel**  | ✅      | ❌ (perlu eksternal) | ✅                   | ⭐⭐⭐⭐⭐ | ✅            |
| **Railway** | ✅      | ✅                   | ✅ ($5 credit/bulan) | ⭐⭐⭐⭐   | ✅            |
| **Netlify** | ✅      | ❌ (perlu eksternal) | ✅                   | ⭐⭐⭐⭐   | ✅            |

**Rekomendasi:**

- **Paling Mudah**: Vercel + PlanetScale
- **All-in-One**: Railway (Node.js + MySQL dalam 1 tempat)

---

## 🔧 Setup Database Eksternal

### PlanetScale (MySQL Gratis)

**1. Sign Up**

- Buka https://planetscale.com
- Sign up dengan GitHub

**2. Create Database**

- New database → Nama: `zynero_finance`
- Region: **AWS ap-southeast-1** (Singapore - terdekat Indonesia)

**3. Import Data**

Via PlanetScale CLI:

```bash
# Install PlanetScale CLI
# Windows: scoop install pscale
# Mac: brew install planetscale/tap/pscale

# Login
pscale auth login

# Connect
pscale connect zynero_finance main --port 3309

# Import (di terminal baru)
mysql -h 127.0.0.1 -P 3309 -u root < database/coa_tables.sql
mysql -h 127.0.0.1 -P 3309 -u root < database/cash_tables.sql
mysql -h 127.0.0.1 -P 3309 -u root < database/journal_tables.sql
```

**4. Get Connection String**

- Dashboard → Connect
- Copy credentials

**5. Update .env**

```env
DB_HOST=xxx.connect.psdb.cloud
DB_USER=xxx
DB_PASSWORD=xxx
DB_NAME=zynero_finance
DB_PORT=3306
```

---

## 🎯 Langkah Cepat (Recommended)

### Deploy ke Vercel + PlanetScale (15 menit)

**1. Setup PlanetScale (5 menit)**

```bash
# Sign up di planetscale.com
# Create database: zynero_finance
# Import SQL files
```

**2. Deploy ke Vercel (5 menit)**

```bash
npm install -g vercel
vercel login
vercel --prod
```

**3. Set Environment Variables (2 menit)**

- Vercel dashboard → Settings → Environment Variables
- Tambahkan DB credentials dari PlanetScale

**4. Redeploy (1 menit)**

```bash
vercel --prod
```

**5. Test (2 menit)**

- Buka URL dari Vercel
- Cek dashboard muncul
- Cek data dari database tampil

---

## 💰 Biaya

**Semua GRATIS:**

- ✅ Vercel: Gratis unlimited
- ✅ PlanetScale: Gratis 1 database (5GB storage)
- ✅ Railway: Gratis $5 credit/bulan
- ✅ Netlify: Gratis 100GB bandwidth/bulan

---

## ❓ FAQ

**Q: Apakah bisa tetap pakai hosting saya?**
A: Tidak, kecuali hosting support Node.js. Hubungi provider hosting dan tanya "Apakah support Node.js application?"

**Q: Apakah domain saya bisa dipakai?**
A: Ya! Semua platform di atas support custom domain gratis.

**Q: Bagaimana cara update aplikasi?**
A: Tinggal `git push` atau `vercel --prod` lagi.

**Q: Data saya aman?**
A: Ya, semua platform ini enterprise-grade dan dipakai jutaan developer.

---

## 📞 Butuh Bantuan?

Pilih salah satu opsi di atas, lalu saya akan bantu step-by-step!

Beri tahu saya:

1. Mau pakai **Vercel** atau **Railway**?
2. Sudah punya akun **GitHub**?
3. Sudah install **Git** di komputer?

Saya akan guide langkah demi langkah! 🚀
