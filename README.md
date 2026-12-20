# Shuttle Hub — Badminton Court Booking System

Aplikasi web pemesanan lapangan badminton full-stack (**Laravel 13 REST API + Vue 3 SPA**) dalam satu repository (*unified monorepo*), mobile-first, lengkap dengan autentikasi Google OAuth, pencegahan *double booking* 3 lapis, pembayaran QR dengan batas waktu 15 menit, struk digital (Court Pass) ber-QR yang bisa diunduh sebagai PNG/PDF, serta dashboard admin dengan *live camera QR scanner*.

---

## Cuplikan Tampilan

### Halaman Login Pelanggan (Desktop)

<p align="center">
  <img src="docs/screenshots/login-desktop.jpg" alt="Halaman Login Pelanggan Shuttle Hub dengan Google OAuth" width="100%" />
</p>

> Tampilan masuk pelanggan dengan latar slideshow interaktif, autentikasi otomatis Google OAuth, serta pintasan menuju panel Admin.

### Alur Booking Pelanggan (Mobile-First)

<table>
  <tr>
    <td align="center" width="33%">
      <img src="docs/screenshots/client-home-mobile.png" alt="Beranda Shuttle Hub - Cari Lapangan (Mobile)" width="250" />
      <br />
      <sub><strong>1. Beranda &amp; Fasilitas</strong><br />Informasi tarif, 6 fasilitas utama, dan akses cepat ke 15 lapangan.</sub>
    </td>
    <td align="center" width="33%">
      <img src="docs/screenshots/client-schedule-mobile.png" alt="Pilih Lapangan dan Jadwal Main (Mobile)" width="250" />
      <br />
      <sub><strong>2. Pilih Lapangan &amp; Jam</strong><br />Pindah lapangan 1–15, info tarif harian, dan pilih 1–4 jam berurutan.</sub>
    </td>
    <td align="center" width="33%">
      <img src="docs/screenshots/client-payment-mobile.png" alt="Pembayaran QRIS dan Countdown 15 Menit (Mobile)" width="250" />
      <br />
      <sub><strong>3. Pembayaran QRIS</strong><br />Hitung mundur 15 menit, QR siap unduh, dan unggah bukti bayar.</sub>
    </td>
  </tr>
</table>

### Dashboard Pengelola (Admin)

<p align="center">
  <img src="docs/screenshots/admin-bookings-desktop.png" alt="Dashboard Admin Shuttle Hub - Manajemen Booking" width="100%" />
</p>

> Panel pengelola untuk verifikasi pembayaran, validasi struk QR (termasuk *live camera scanner* di HP/tablet), kelola semua booking &amp; *walk-in*, master lapangan/tarif/libur, serta laporan pemasukan.

---

## Fitur Utama

### Sisi Pelanggan (Client)
- **Login & Registrasi Otomatis dengan Google OAuth** (Laravel Socialite + Sanctum SPA cookie) dengan slideshow background interaktif.
- **Wajib Lengkapi Profil Sebelum Booking:** nama lengkap, tanggal lahir, jenis kelamin, dan nomor WhatsApp (divalidasi di frontend dan backend).
- **Ketersediaan Real-Time 15 Lapangan:** tampilan mobile-first (*Find a court* → *Choose a time*), filter tanggal hingga 30 hari ke depan, strip tanggal horizontal, dan pemilihan 1–4 jam berurutan.
- **Tarif Otomatis di Server:**
  - Senin–Jumat `08:00–15:00`: **Rp 50.000/jam**
  - Senin–Jumat `15:00–24:00`: **Rp 60.000/jam**
  - Sabtu–Minggu & **Hari Libur Nasional**: **Rp 70.000/jam**
- **Pembayaran QR & Auto-Expire:** tampil QR pembayaran (bisa diunduh), hitung mundur **15 menit**, upload bukti transfer (JPG/PNG maks 2 MB) ke storage non-publik, dan pelepasan slot otomatis bila kedaluwarsa.
- **Court Pass / Struk Digital:** otomatis aktif setelah diverifikasi admin, dilengkapi **QR code kode booking** dan tombol unduh **PNG** & **PDF**.
- **Pembatalan & Aturan Refund:**
  - Booking `pending` / `waiting_verification`: bebas batal, refund otomatis Rp 0.
  - Booking `confirmed` batal **≥ 24 jam** sebelum jam main: refund **50%** (dicatat sistem, ditransfer manual oleh admin).
  - Batal **< 24 jam (H-1)**: tidak ada pengembalian dana (Rp 0).

### Sisi Pengelola (Admin)
- **Login Admin Terpisah** (`/admin/login`) menggunakan email & password ter-hash dengan *rate limiting* (terpisah dari OAuth pelanggan).
- **Verifikasi Pembayaran:** antrean bukti transfer dari storage private, setujui (mengaktifkan struk) atau tolak dengan alasan wajib (memperpanjang waktu upload ulang +15 menit).
- **Validasi Struk Kedatangan:** ketik kode booking atau **Scan QR langsung lewat kamera HP/tablet** (`html5-qrcode`, otomatis tersembunyi di desktop).
- **Manajemen Booking & Walk-in:** filter multi-kriteria (kode/nama/HP, tanggal, status, refund), buat booking manual *walk-in*, batalkan booking oleh pengelola (refund **100%**), dan tandai refund selesai ditransfer.
- **Kelola Master Data:** CRUD lapangan (aktif/nonaktif, rename), ubah tarif per jam (snapshot harga lama tetap aman), kelola daftar hari libur nasional, dan blokir slot perawatan/turnamen (otomatis menolak bila bentrok dengan booking aktif).
- **Laporan Pemasukan:** ringkasan pemasukan aktif, dana tertahan dari pembatalan, pemasukan bersih, total refund, serta rincian per lapangan berdasarkan rentang tanggal.

---

## Tech Stack & Arsitektur

| Lapisan | Teknologi |
|---|---|
| **Backend** | PHP 8.3+, Laravel 13, Sanctum (SPA Cookie Auth), Socialite (Google OAuth) |
| **Frontend** | Vue 3 (`<script setup>`), Vue Router, Pinia, Axios, Tailwind CSS v4, Reka UI, Lucide Icons |
| **QR & Struk** | `qrcode`, `html-to-image`, `jspdf`, `html5-qrcode` (lazy-loaded di mobile/tablet) |
| **Database** | MySQL 8 / MariaDB 10.11+ |
| **Deployment** | Multi-stage `Dockerfile` + `docker-compose.yml` (app, scheduler, MySQL) |

```text
[ Browser / HP ]
      │
      ▼
[ Vue 3 SPA (Vite) ] ── HTTP/JSON (Sanctum Cookie) ──► [ Laravel 13 REST API ] ──► [ MySQL ]
  Router, Pinia, Axios                                   Controller → Service         │
  Reka UI, Tailwind v4                                   (lockForUpdate + Unique)     ▼
                                                               ▲               [ Private Storage ]
                                                 [ Scheduler: bookings:expire / 1 mnt ]
```

**Keamanan & Integritas Data:**
- Pencegahan *double booking* 3 lapis: transaksi DB + `lockForUpdate()` + `UNIQUE (court_id, slot_date, hour)`.
- Perhitungan harga, batas 2 booking `pending` aktif per user, dan kalkulasi refund dilakukan 100% di server.
- Bukti transfer disimpan di `storage/app/private/proofs` dan disajikan hanya melalui endpoint terotorisasi.
- Dilengkapi middleware `SecurityHeaders` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`), *rate limiting*, dan sanitasi anti *Open Redirect*.

---

## Prasyarat

- PHP `>= 8.3` (ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `fileinfo`)
- Composer `>= 2.x`
- Node.js `>= 20.x` & npm
- MySQL / MariaDB (bisa via servis lokal, XAMPP, Laragon, atau Docker)

---

## Instalasi & Menjalankan Secara Lokal

### 1. Clone Repository
```bash
git clone https://github.com/alridhozikri/shuttle-hub.git
cd shuttle-hub
```

### 2. Install Dependensi
```bash
composer install
npm install
```

### 3. Buat File `.env` & App Key
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Siapkan Database MySQL / MariaDB
Buat database utama (`shuttlehub`) dan database testing (`shuttlehub_test`) lewat terminal atau tab **SQL** di phpMyAdmin:

```sql
CREATE DATABASE shuttlehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE shuttlehub_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'shuttlehub'@'localhost' IDENTIFIED BY 'shuttlehub_pw';
GRANT ALL PRIVILEGES ON shuttlehub.* TO 'shuttlehub'@'localhost';
GRANT ALL PRIVILEGES ON shuttlehub_test.* TO 'shuttlehub'@'localhost';
FLUSH PRIVILEGES;
```
*(Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` jika Anda menggunakan user MySQL lain.)*

### 5. Migrasi & Seeder Data Awal
```bash
php artisan migrate --seed
```
Seeder akan membuat:
- **1 akun admin demo:** `admin@shuttlehub.com` (password mengikuti `ADMIN_PASSWORD` di `.env`, default `.env.example` adalah `change-me` — silakan ubah sebelum seeding).
- **15 lapangan aktif** (`Lapangan 1` – `Lapangan 15`).
- **3 aturan tarif** (weekday pagi, weekday sore/malam, weekend & libur).
- **Daftar hari libur nasional** 2026–2027.

### 6. Konfigurasi Google OAuth (Wajib untuk Login Pelanggan)
1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan buat project baru.
2. Masuk ke **APIs & Services → OAuth consent screen** → pilih **External**, isi nama aplikasi dan email, lalu simpan.
3. Pada bagian **Test users**, tambahkan email Google yang akan dipakai untuk mencoba login.
4. Masuk ke **Credentials → Create Credentials → OAuth client ID** → pilih **Web application**.
5. Isi **Authorized redirect URIs** dengan:
   ```text
   http://localhost:8000/auth/google/callback
   ```
6. Salin **Client ID** dan **Client Secret** ke file `.env` Anda:
   ```env
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
   ```

### 7. Kustomisasi QR Pembayaran (Opsional)
Secara default, repo ini menggunakan **QR demo placeholder** (`/images/qris-demo.svg`) agar langsung tampil rapi tanpa menyertakan akun pribadi. Untuk memakai QRIS / e-wallet Anda sendiri:
1. Letakkan file gambar QR Anda di `public/images/` (mis. `public/images/qris.jpg` — sudah masuk `.gitignore` agar aman).
2. Ubah di file `.env`:
   ```env
   PAYMENT_QR_IMAGE=/images/qris.jpg
   PAYMENT_MERCHANT_NAME="Nama Merchant Anda"
   ```

### 8. Jalankan Aplikasi
Build aset frontend sekali (atau jalankan `npm run dev` saat aktif mengedit UI):
```bash
npm run build
```
Lalu jalankan server Laravel (dan scheduler bila ingin menguji auto-expire tiap menit):
```bash
# Terminal 1 — Server utama
php artisan serve

# Terminal 2 — Scheduler auto-expire 15 menit (opsional saat lokal)
php artisan schedule:work

# Terminal 3 — Hanya jika sedang mengedit file Vue/CSS
npm run dev
```

Akses aplikasi melalui **http://localhost:8000**:
- **Login Pelanggan (Google):** `http://localhost:8000/login`
- **Login Admin:** `http://localhost:8000/admin/login`

---

## Automated Testing

Jalankan seluruh **20 feature test** (mencakup tarif split-hour, hari libur, double booking & partial overlap, batas 4 jam & 2 pending, refund 50%/0%/100%, auto-expire 15 menit, perpanjangan reject, validasi profil, security headers, dan validasi struk):

```bash
php artisan test
```

---

## Menjalankan dengan Docker (Siap Deploy)

```bash
cp .env.example .env
# Lengkapi APP_KEY, GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, ADMIN_PASSWORD di .env
docker compose up --build
```

**Checklist keamanan sebelum deploy ke produksi:**
- Set `APP_ENV=production`, `APP_DEBUG=false`, dan wajib **HTTPS**.
- Set `SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT=true`.
- Sesuaikan `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, dan `GOOGLE_REDIRECT_URI` ke domain produksi.
- Kosongkan `TRUSTED_PROXIES=` atau isi hanya IP reverse proxy produksi (jangan `*`).
- Ganti `ADMIN_PASSWORD` dan `DB_PASSWORD` dengan password kuat.

---

## Lisensi & Pengembang

Dirilis di bawah lisensi [MIT](LICENSE) — bebas digunakan, dimodifikasi, dan dipelajari untuk keperluan edukasi maupun pengembangan lebih lanjut.

**Developed by Al Ridho Zikri**
