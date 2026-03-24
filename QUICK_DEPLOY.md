# Quick Deployment Guide 🚀

Panduan singkat untuk deploy ke hosting. Untuk panduan lengkap, lihat [DEPLOYMENT.md](./DEPLOYMENT.md)

## Langkah Cepat (VPS/Server)

### 1. Build di Local

```bash
npm run build
npm run deploy:check
```

### 2. Upload ke Server

```bash
# Via Git (Recommended)
git push origin main

# Atau via SFTP
# Upload: .output/, package.json, database/
```

### 3. Di Server

```bash
# Clone/pull project
git pull origin main

# Install dependencies
npm install --production

# Setup environment
nano .env
# Paste konfigurasi database Anda

# Import database
mysql -u root -p your_database < database/coa_tables.sql
mysql -u root -p your_database < database/cash_tables.sql
mysql -u root -p your_database < database/journal_tables.sql

# Start dengan PM2
pm2 start npm --name "zynero-finance" -- run start
pm2 save
```

### 4. Setup Nginx (Optional)

```bash
sudo nano /etc/nginx/sites-available/zynero
```

Paste:

```nginx
server {
    listen 80;
    server_name your-domain.com;

    location / {
        proxy_pass http://localhost:3000;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_cache_bypass $http_upgrade;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/zynero /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### 5. Setup SSL

```bash
sudo certbot --nginx -d your-domain.com
```

## Langkah Cepat (Shared Hosting/cPanel)

### 1. Build di Local

```bash
npm run build
```

### 2. Upload via cPanel

- Upload folder `.output/` ke `public_html/`
- Upload `package.json`

### 3. Setup Node.js App di cPanel

- Application root: `/home/username/public_html`
- Application startup file: `.output/server/index.mjs`
- Node.js version: 18.x+

### 4. Install Dependencies

```bash
cd public_html
npm install --production
```

### 5. Set Environment Variables di cPanel

```
DB_HOST=localhost
DB_USER=your_db_user
DB_PASSWORD=your_db_password
DB_NAME=your_db_name
```

### 6. Restart App

## Verifikasi

Buka browser dan akses domain Anda:

- ✅ Dashboard muncul
- ✅ Data dari database tampil
- ✅ Tidak ada error di console

## Troubleshooting Cepat

**Error: Cannot connect to database**

```bash
# Cek .env file
cat .env

# Test koneksi MySQL
mysql -h localhost -u user -p database_name
```

**Error: Port already in use**

```bash
# Kill process
pm2 delete zynero-finance
pm2 start npm --name "zynero-finance" -- run start
```

**Aplikasi tidak muncul**

```bash
# Cek logs
pm2 logs zynero-finance

# Restart
pm2 restart zynero-finance
```

## Update Aplikasi

```bash
# Di server
git pull origin main
npm install
npm run build
pm2 restart zynero-finance
```

## Butuh Bantuan?

Lihat panduan lengkap di [DEPLOYMENT.md](./DEPLOYMENT.md)

---

**Selamat Deploy! 🎉**
