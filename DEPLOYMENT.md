# Deployment Guide - Zynero Vue Finance App

Panduan lengkap untuk deploy aplikasi Nuxt.js ke hosting production.

## Persiapan Sebelum Deploy

### 1. Pastikan Aplikasi Berjalan dengan Baik di Local

```bash
# Test build production
npm run build

# Test preview production build
npm run preview
```

Jika ada error, perbaiki dulu sebelum deploy.

### 2. Update Environment Variables

Buat file `.env.production` untuk production settings:

```env
# Database Configuration
DB_HOST=your_production_db_host
DB_USER=your_production_db_user
DB_PASSWORD=your_production_db_password
DB_NAME=your_production_db_name
DB_PORT=3306

# Application
NODE_ENV=production
NUXT_PUBLIC_API_BASE=/api
```

⚠️ **PENTING**: Jangan commit file `.env.production` ke Git!

### 3. Update `.gitignore`

Pastikan file-file sensitif tidak ter-commit:

```
.env
.env.production
.env.local
node_modules/
.nuxt/
.output/
dist/
```

## Opsi Deployment

### Opsi 1: VPS/Dedicated Server (Recommended)

Cocok untuk: VPS, DigitalOcean, AWS EC2, Google Cloud, dll.

#### Langkah-langkah:

**1. Persiapan Server**

```bash
# SSH ke server
ssh user@your-server-ip

# Install Node.js (versi 18 atau lebih baru)
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# Install PM2 (Process Manager)
sudo npm install -g pm2

# Install MySQL (jika belum ada)
sudo apt-get install mysql-server
```

**2. Upload Project ke Server**

Opsi A - Menggunakan Git (Recommended):

```bash
# Di server
cd /var/www
git clone https://github.com/username/zynero-vue.git
cd zynero-vue
```

Opsi B - Menggunakan FTP/SFTP:

- Upload semua file kecuali `node_modules/`, `.nuxt/`, `.output/`

**3. Install Dependencies & Build**

```bash
# Install dependencies
npm install

# Build untuk production
npm run build
```

**4. Setup Environment Variables**

```bash
# Buat file .env
nano .env

# Paste konfigurasi production Anda
# Ctrl+X, Y, Enter untuk save
```

**5. Setup Database**

```bash
# Login ke MySQL
mysql -u root -p

# Buat database
CREATE DATABASE zynero_finance;

# Import schema
mysql -u root -p zynero_finance < database/coa_tables.sql
mysql -u root -p zynero_finance < database/cash_tables.sql
mysql -u root -p zynero_finance < database/journal_tables.sql

# Buat user khusus (optional tapi recommended)
CREATE USER 'zynero_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON zynero_finance.* TO 'zynero_user'@'localhost';
FLUSH PRIVILEGES;
```

**6. Jalankan dengan PM2**

```bash
# Start aplikasi
pm2 start npm --name "zynero-finance" -- run start

# Save PM2 configuration
pm2 save

# Setup PM2 untuk auto-start saat server reboot
pm2 startup
# Jalankan command yang muncul (biasanya dimulai dengan sudo)
```

**7. Setup Nginx sebagai Reverse Proxy**

```bash
# Install Nginx
sudo apt-get install nginx

# Buat konfigurasi
sudo nano /etc/nginx/sites-available/zynero
```

Paste konfigurasi ini:

```nginx
server {
    listen 80;
    server_name your-domain.com www.your-domain.com;

    location / {
        proxy_pass http://localhost:3000;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_cache_bypass $http_upgrade;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

```bash
# Enable site
sudo ln -s /etc/nginx/sites-available/zynero /etc/nginx/sites-enabled/

# Test konfigurasi
sudo nginx -t

# Restart Nginx
sudo systemctl restart nginx
```

**8. Setup SSL dengan Let's Encrypt (HTTPS)**

```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-nginx

# Dapatkan SSL certificate
sudo certbot --nginx -d your-domain.com -d www.your-domain.com

# Auto-renewal sudah disetup otomatis oleh Certbot
```

**9. Monitoring & Maintenance**

```bash
# Lihat status aplikasi
pm2 status

# Lihat logs
pm2 logs zynero-finance

# Restart aplikasi
pm2 restart zynero-finance

# Stop aplikasi
pm2 stop zynero-finance
```

---

### Opsi 2: Shared Hosting (cPanel)

⚠️ **Catatan**: Nuxt.js membutuhkan Node.js runtime. Pastikan hosting Anda support Node.js!

#### Langkah-langkah:

**1. Build di Local**

```bash
# Build production
npm run build

# Hasilnya ada di folder .output/
```

**2. Upload ke Hosting**

Via cPanel File Manager atau FTP:

- Upload folder `.output/` ke `public_html/`
- Upload `package.json` dan `package-lock.json`

**3. Setup Node.js di cPanel**

- Buka **Setup Node.js App** di cPanel
- Application root: `/home/username/public_html`
- Application URL: `your-domain.com`
- Application startup file: `.output/server/index.mjs`
- Node.js version: 18.x atau lebih baru
- Klik **Create**

**4. Install Dependencies**

Di terminal cPanel:

```bash
cd public_html
npm install --production
```

**5. Setup Environment Variables**

Di cPanel Node.js App settings, tambahkan environment variables:

```
DB_HOST=localhost
DB_USER=cpanel_username_dbuser
DB_PASSWORD=your_db_password
DB_NAME=cpanel_username_dbname
```

**6. Restart Application**

Klik tombol **Restart** di cPanel Node.js App interface.

---

### Opsi 3: Platform as a Service (PaaS)

#### A. Vercel (Easiest)

```bash
# Install Vercel CLI
npm i -g vercel

# Login
vercel login

# Deploy
vercel

# Production deploy
vercel --prod
```

⚠️ **Catatan**: Vercel tidak support MySQL langsung. Anda perlu:

- Gunakan external MySQL (PlanetScale, Railway, dll)
- Atau gunakan Vercel Postgres

#### B. Railway

1. Buat akun di [railway.app](https://railway.app)
2. Klik **New Project** → **Deploy from GitHub**
3. Pilih repository Anda
4. Railway akan auto-detect Nuxt.js
5. Tambahkan MySQL service
6. Set environment variables
7. Deploy!

#### C. Netlify

```bash
# Install Netlify CLI
npm i -g netlify-cli

# Login
netlify login

# Deploy
netlify deploy

# Production deploy
netlify deploy --prod
```

---

## Checklist Sebelum Go Live

- [ ] Test semua fitur di production build (`npm run preview`)
- [ ] Database sudah di-import dan terisi data
- [ ] Environment variables sudah diset dengan benar
- [ ] SSL/HTTPS sudah aktif
- [ ] Backup database sudah disetup
- [ ] Monitoring sudah aktif (PM2, logs, dll)
- [ ] Domain sudah pointing ke server
- [ ] Test dari berbagai device (mobile, desktop)
- [ ] Test performa (loading speed)

## Troubleshooting

### Error: "Cannot connect to database"

```bash
# Cek apakah MySQL running
sudo systemctl status mysql

# Cek environment variables
cat .env

# Test koneksi manual
mysql -h DB_HOST -u DB_USER -p DB_NAME
```

### Error: "Port 3000 already in use"

```bash
# Cek process yang menggunakan port 3000
sudo lsof -i :3000

# Kill process
sudo kill -9 PID

# Atau gunakan port lain di nuxt.config.ts
```

### Aplikasi Crash Terus

```bash
# Lihat error logs
pm2 logs zynero-finance --lines 100

# Restart dengan fresh state
pm2 delete zynero-finance
pm2 start npm --name "zynero-finance" -- run start
```

### Performance Issues

```bash
# Enable production mode
export NODE_ENV=production

# Increase PM2 instances (cluster mode)
pm2 start npm --name "zynero-finance" -i max -- run start
```

## Update/Redeploy

### Jika menggunakan Git:

```bash
# Di server
cd /var/www/zynero-vue
git pull origin main
npm install
npm run build
pm2 restart zynero-finance
```

### Jika manual upload:

1. Build di local: `npm run build`
2. Upload folder `.output/` yang baru
3. Restart aplikasi

## Backup Strategy

### Database Backup (Automated)

```bash
# Buat script backup
nano /home/backup-db.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/home/backups"
DB_NAME="zynero_finance"
DB_USER="root"
DB_PASS="your_password"

mkdir -p $BACKUP_DIR
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/db_backup_$DATE.sql
find $BACKUP_DIR -name "db_backup_*.sql" -mtime +7 -delete
```

```bash
# Jadikan executable
chmod +x /home/backup-db.sh

# Setup cron job (backup setiap hari jam 2 pagi)
crontab -e
# Tambahkan:
0 2 * * * /home/backup-db.sh
```

## Monitoring & Analytics

### Setup PM2 Monitoring

```bash
# Link ke PM2 Plus (free)
pm2 link your_secret_key your_public_key

# Monitoring di https://app.pm2.io
```

### Setup Error Tracking (Optional)

Tambahkan Sentry untuk error tracking:

```bash
npm install @sentry/vue
```

## Security Checklist

- [ ] Gunakan HTTPS (SSL)
- [ ] Set strong database password
- [ ] Jangan expose `.env` file
- [ ] Enable firewall (UFW)
- [ ] Regular security updates
- [ ] Limit database access (hanya dari localhost)
- [ ] Setup fail2ban untuk SSH protection

## Support & Resources

- [Nuxt Deployment Docs](https://nuxt.com/docs/getting-started/deployment)
- [PM2 Documentation](https://pm2.keymetrics.io/docs/usage/quick-start/)
- [Nginx Documentation](https://nginx.org/en/docs/)

---

**Good luck with your deployment! 🚀**
