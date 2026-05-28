# 🚀 Deploy MovadOne via Cloudflare Tunnel (Gratis)

> **Tujuan**: Bikin user/dosen bisa akses MovadOne dari device manapun via URL public, **gratis selamanya**, tanpa credit card.
>
> **Cara kerja**: Aplikasi tetap jalan di laptop lu. Cloudflare Tunnel kasih URL public yang nge-forward request ke laptop lu via tunnel terenkripsi.
>
> **Yang penting**: Laptop harus **nyala + tidak sleep** selama user akses.

---

## 📋 Checklist Sebelum Mulai

- [ ] Aplikasi MovadOne udah bisa jalan lokal (`php artisan serve` works)
- [ ] Database MySQL/MariaDB udah running (XAMPP/Laragon)
- [ ] Sudah ada data demo (user, project, dll)
- [ ] Punya akun GitHub atau email valid (opsional, untuk Cloudflare account nanti)
- [ ] Koneksi internet stabil

**Estimasi waktu setup**: 15-30 menit (first time)

---

## Step 1: Install `cloudflared`

`cloudflared` adalah CLI tool dari Cloudflare untuk bikin tunnel.

### Cara A: Via Winget (Recommended, Windows 10+)

Buka **PowerShell** (Run as user biasa, bukan Admin), jalankan:

```powershell
winget install --id Cloudflare.cloudflared
```

Tunggu sampai selesai. **Tutup PowerShell dan buka baru** (biar PATH ke-update).

Verifikasi:

```powershell
cloudflared --version
```

Harus muncul versi (mis: `cloudflared version 2024.x.x`).

### Cara B: Manual Download (Kalau winget gak ada)

1. Download dari: https://github.com/cloudflare/cloudflared/releases/latest
2. Cari file `cloudflared-windows-amd64.exe`
3. Rename jadi `cloudflared.exe`
4. Pindah ke `C:\Windows\System32\` (atau folder yang udah di PATH)
5. Verify di PowerShell: `cloudflared --version`

---

## Step 2: Build Asset Frontend (Mode Production)

Saat development lu pake `npm run dev` (Vite HMR). Untuk tunnel, build sekali jadi static file biar gak ada koneksi WebSocket aneh.

Di folder project, buka PowerShell:

```powershell
npm run build
```

Tunggu ~30 detik – 1 menit. Akan ke-generate folder `public/build/` berisi compiled JS/CSS.

✅ **Done step 2** kalau ada folder `public/build/manifest.json`.

---

## Step 3: Setup `.env` untuk Production

Edit file `.env` di root project.

**Cari baris** ini, lalu ubah:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8000
```

> ⚠️ `APP_URL` akan kita update setelah dapat URL tunnel di Step 6. Sekarang biarin localhost dulu.

> 📝 **Tips**: Jangan commit `.env` ke Git (udah di-`.gitignore` by default).

---

## Step 4: Cache Config Laravel + Storage Link

Di PowerShell (folder project), jalankan satu per satu:

```powershell
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

Penjelasan:

- `config:cache` — Compile semua config jadi 1 file (faster)
- `route:cache` — Compile route definitions (faster)
- `view:cache` — Pre-compile Blade templates
- `storage:link` — Bikin symlink `public/storage` → `storage/app/public` biar file upload bisa diakses

✅ **Done step 4** kalau gak ada error.

---

## Step 5: Migrasi & Seed Database

Pastiin database udah ada data. Kalau belum:

```powershell
php artisan migrate:fresh --seed
```

> ⚠️ **`migrate:fresh` akan HAPUS semua data existing**. Kalau lu udah punya data demo bagus, **skip step ini**.

---

## Step 6: Jalankan Laravel Server

**Buka terminal pertama** (PowerShell, di folder project). Biarkan terbuka selama demo:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Output yang muncul harus kayak gini:

```
INFO  Server running on [http://0.0.0.0:8000].
Press Ctrl+C to stop the server.
```

> 💡 Pake `--host=0.0.0.0` (bukan `127.0.0.1`) biar cloudflared bisa akses. Pake port `8000`.

**Jangan tutup terminal ini.** Kalau ketutup, server mati, URL public down.

---

## Step 7: Jalankan Cloudflare Tunnel

**Buka terminal kedua** (PowerShell baru, gak perlu di folder project):

```powershell
cloudflared tunnel --url http://localhost:8000
```

Tunggu beberapa detik. Output yang muncul:

```
2026-05-16T10:30:00Z INF +--------------------------------------------------------------------------------------------+
2026-05-16T10:30:00Z INF |  Your quick Tunnel has been created! Visit it at (it may take some time to be reachable):  |
2026-05-16T10:30:00Z INF |  https://example-words-and-numbers.trycloudflare.com                                       |
2026-05-16T10:30:00Z INF +--------------------------------------------------------------------------------------------+
```

🎯 **URL public lu ada di situ.** Format: `https://[3-4 kata random].trycloudflare.com`

**Copy URL itu.**

**Jangan tutup terminal ini.** Kalau ketutup, tunnel mati.

---

## Step 8: Update `APP_URL` ke URL Tunnel

Edit `.env` lagi:

```env
APP_URL=https://example-words-and-numbers.trycloudflare.com
```

Ganti `example-words-and-numbers` dengan URL beneran yang lu dapat di Step 7.

**Re-cache config**:

Buka terminal ketiga (jangan ganggu 2 terminal sebelumnya):

```powershell
php artisan config:clear
php artisan config:cache
```

---

## Step 9: Trust Proxy Cloudflare

Karena traffic lewat Cloudflare, Laravel harus trust proxy biar URL generation + HTTPS detection bener.

Edit file `app/Http/Middleware/TrustProxies.php`. Cari:

```php
protected $proxies;
```

Ubah jadi:

```php
protected $proxies = '*';
```

Atau yang lebih spesifik (lebih aman), pake range IP Cloudflare:

```php
protected $proxies = [
    '173.245.48.0/20',
    '103.21.244.0/22',
    '103.22.200.0/22',
    '103.31.4.0/22',
    '141.101.64.0/18',
    '108.162.192.0/18',
    '190.93.240.0/20',
    '188.114.96.0/20',
    '197.234.240.0/22',
    '198.41.128.0/17',
    '162.158.0.0/15',
    '104.16.0.0/13',
    '104.24.0.0/14',
    '172.64.0.0/13',
    '131.0.72.0/22',
];
```

Untuk demo, `'*'` cukup. Untuk production, pake list IP.

Re-cache:

```powershell
php artisan config:clear
```

---

## Step 10: Test Akses

1. **Test dari laptop sendiri** — buka URL tunnel di browser. Harus muncul halaman login.
2. **Test dari HP** — buka URL di browser HP (pake data seluler, bukan WiFi sama dengan laptop). Test login + check-in (GPS akan minta izin, allow).
3. **Test login** sebagai 3 role:
   - `amanda@movadone.test` (karyawan)
   - `bagas@movadone.test` (admin proyek)
   - `super@movadone.test` (super admin)

✅ Kalau semua bisa, **deployment siap!** Kirim URL ke user/dosen.

---

## 📤 Cara Kirim URL ke User/Dosen

Template pesan:

```
Halo Pak/Bu,

Saya sudah siapkan aplikasi MovadOne untuk review. Bisa diakses via:

🔗 URL: https://example-words.trycloudflare.com

Akun demo:
- Karyawan: amanda@movadone.test / password
- Admin Proyek: bagas@movadone.test / password
- Super Admin: super@movadone.test / password

Catatan:
- URL ini berlaku selama saya online (jam 8 pagi - 10 malam)
- Browser akan minta izin GPS (untuk fitur presensi), mohon di-allow
- Mohon test login & fitur presensi/aktivitas

Terima kasih.
```

---

## ⚠️ Yang Harus Lu Inget

| Hal | Catatan |
|-----|---------|
| **URL berubah tiap restart tunnel** | Kalau Ctrl+C di terminal cloudflared, URL hilang. Restart kasih URL baru |
| **Laptop harus nyala** | Sleep / mati → URL down |
| **Disable sleep mode** | Windows Settings → System → Power → Sleep: Never (saat presentasi) |
| **WiFi stabil** | Tunnel butuh internet konsisten |
| **Performa** | Request pertama agak lambat (~1-2 detik), selanjutnya cepet |
| **Cron job lokal** | Gak jalan di Windows default. Pake Task Scheduler kalau perlu |

---

## 🐛 Troubleshooting

### Error: "419 Page Expired" saat login

**Penyebab**: CSRF token mismatch karena `APP_URL` belum bener atau cookie domain salah.

**Fix**:
1. Pastikan `APP_URL` di `.env` PERSIS sama dengan URL tunnel (termasuk `https://`)
2. Run `php artisan config:clear` di terminal ketiga
3. Tutup browser, buka incognito, akses ulang

### Error: "500 Server Error"

**Penyebab**: Biasanya storage permission atau missing dependencies.

**Fix**:
1. Buka file `storage/logs/laravel.log` (paling bawah)
2. Lihat error spesifik
3. Common: `php artisan storage:link` belum dijalanin → run sekarang

### Asset CSS/JS 404 (halaman muncul tanpa style)

**Penyebab**: `npm run build` belum dijalanin atau APP_URL salah.

**Fix**:
1. Run `npm run build` lagi
2. Cek file `public/build/manifest.json` ada
3. Hard refresh browser (Ctrl+Shift+R)

### "Akses ditolak" / Cloudflare blocking

**Penyebab**: Cloudflare detect anomaly atau tunnel kena rate limit.

**Fix**:
1. Restart `cloudflared` (Ctrl+C lalu jalankan ulang)
2. Dapat URL baru, update `APP_URL` lagi

### GPS gak detect di HP

**Penyebab**: Aplikasi butuh HTTPS untuk akses Geolocation API. Cloudflare Tunnel udah HTTPS, harusnya OK.

**Fix**:
1. Pastikan akses via `https://...trycloudflare.com` (BUKAN `http://`)
2. Di HP, klik gembok di address bar → Site Settings → Location → Allow
3. Restart browser

### Tunnel disconnect tiba-tiba

**Penyebab**: Koneksi internet drop / Cloudflare reconnect.

**Fix**: cloudflared biasanya auto-reconnect. Kalau gagal, Ctrl+C dan jalankan ulang.

---

## 🔄 Cara Restart / Stop

### Stop semua

1. Terminal cloudflared → `Ctrl+C` (tunnel mati)
2. Terminal Laravel serve → `Ctrl+C` (server mati)

### Restart cepat (URL akan beda)

1. Terminal pertama: `php artisan serve --host=0.0.0.0 --port=8000`
2. Terminal kedua: `cloudflared tunnel --url http://localhost:8000`
3. Update `APP_URL` di `.env`
4. `php artisan config:clear`
5. Share URL baru

---

## 🎯 Tips Pro

### 1. Bikin script `.bat` biar auto-start

Buat file `deploy-demo.bat` di root project:

```bat
@echo off
echo Starting MovadOne demo...
start "Laravel Server" powershell -NoExit -Command "php artisan serve --host=0.0.0.0 --port=8000"
timeout /t 3
start "Cloudflare Tunnel" powershell -NoExit -Command "cloudflared tunnel --url http://localhost:8000"
echo Done. Cek window 'Cloudflare Tunnel' untuk URL.
pause
```

Double-click `deploy-demo.bat` → otomatis nyalain 2 terminal.

### 2. Disable Windows Sleep selama demo

```powershell
powercfg /change standby-timeout-ac 0
powercfg /change monitor-timeout-ac 0
```

Setelah demo selesai, balikin (mis: 15 menit):

```powershell
powercfg /change standby-timeout-ac 15
powercfg /change monitor-timeout-ac 15
```

### 3. Monitor traffic via Cloudflare Tunnel log

Terminal cloudflared akan tampilin tiap request masuk. Bagus untuk debug kalau user lapor ada error — lu bisa lihat dari logs.

### 4. Naik tier: Named Tunnel (URL Permanen)

Kalau mau URL permanen yang gak berubah tiap restart, butuh:
1. Akun Cloudflare (gratis)
2. Domain yang ditambahin ke Cloudflare (atau pake `.pages.dev`)
3. Setup Named Tunnel (~20 menit setup)

Guide-nya panjang, kalau butuh kabarin gw — bisa gw bikin lanjutan.

---

## 📦 Setelah User ACC, Deploy Proper

Setelah dapat persetujuan dari dosen/user, lu bisa migrate ke hosting beneran:

| Platform | Harga | Cocok untuk |
|----------|-------|-------------|
| **Niagahoster Cloud VPS** | ~Rp 75rb/bulan | Indonesia-based, support B.Indo, MySQL built-in |
| **DigitalOcean Droplet** | $6/bulan (~Rp 95rb) | Lebih cepat, banyak guide online, pake Laravel Forge ($12/bulan) buat manage gampang |
| **Hostinger VPS** | ~Rp 80rb/bulan | Murah, KVM-based, OK performance |
| **Railway** | $5/bulan after trial | Easiest DX, MySQL + Redis + cron built-in, no server management |

Kabarin gw kalau udah sampai tahap "deploy proper" — gw bisa bikin guide step-by-step buat platform yang lu pilih.

---

## 📌 Quick Reference

```powershell
# Start Laravel server (terminal 1)
php artisan serve --host=0.0.0.0 --port=8000

# Start Cloudflare Tunnel (terminal 2)
cloudflared tunnel --url http://localhost:8000

# Setelah dapat URL tunnel, update .env APP_URL
# Lalu:
php artisan config:clear
php artisan config:cache

# Build asset (kalau ada perubahan frontend)
npm run build
```

---

**Last updated**: 16 Mei 2026
**Project**: MovadOne — Work Connected
