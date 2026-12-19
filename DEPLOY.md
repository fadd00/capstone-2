# Panduan Deploy Produksi — SIM PPTQ Ibnu Juraimi

Panduan deploy ke server dengan **database kosong** sehingga hanya **1 akun admin utama** yang terbuat otomatis, lalu admin tersebut membuat akun ustadz, wali santri, dan data santri melalui panel admin.

---

## 1. Prasyarat Server

- **PHP >= 8.3** (disarankan 8.5) dengan ekstensi: `pdo_mysql` (MariaDB/MySQL) atau `pdo_sqlite`, `mbstring`, `xml`, `zip`, `gd`, `fileinfo`, `openssl`, `curl`
- **MariaDB / MySQL** (atau SQLite untuk skala kecil)
- **Composer >= 2.11**, **Node.js >= 18**, **npm**
- **HTTPS aktif** (wajib agar fitur kamera & GPS check-in ustadz bekerja di browser)
- Web server (Nginx/Apache) diarahkan ke direktori `public/`

---

## 2. Buat Database & User (MariaDB / MySQL)

```sql
CREATE DATABASE capstone2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'capstone2'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
CREATE USER 'capstone2'@'127.0.0.1' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON capstone2.* TO 'capstone2'@'localhost';
GRANT ALL PRIVILEGES ON capstone2.* TO 'capstone2'@'127.0.0.1';
FLUSH PRIVILEGES;
```

---

## 3. Instalasi & Konfigurasi `.env`

```bash
git clone https://github.com/fadd00/capstone-2.git
cd capstone-2
composer install --no-dev --optimize-autoloader
npm ci
npm run build
cp .env.example .env
php artisan key:generate
```

Atur nilai penting di `.env`:

```env
APP_NAME="SIM PPTQ Ibnu Juraimi"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
APP_URL=https://domain-kamu.com
# Isi IP reverse proxy (mis. 127.0.0.1 jika di belakang Nginx/Cloudflare lokal); jangan pakai * jika langsung ke internet
# TRUSTED_PROXIES=127.0.0.1

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=capstone2
DB_USERNAME=capstone2
DB_PASSWORD=GANTI_PASSWORD_KUAT

SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync

PESANTREN_RADIUS=150
PESANTREN_BYPASS_GPS=false

# 1 akun admin pertama yang dibuat oleh seeder (wajib diisi sebelum db:seed)
ADMIN_EMAIL=admin@domain-kamu.com
ADMIN_PASSWORD=GANTI_PASSWORD_ADMIN_KUAT
```

---

## 4. Migrasi & Seed Database Kosong

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

Perilaku saat `APP_ENV=production`:
- **`RoleSeeder`** membuat 3 role (`admin`, `ustadz`, `wali_murid`).
- **`AdminUserSeeder`** hanya membuat **1 akun admin** dari `ADMIN_EMAIL` & `ADMIN_PASSWORD` di `.env` (pakai `firstOrCreate`, sehingga menjalankan seeder ulang tidak mereset password yang sudah diubah).
- **`DemoPesantrenSeeder`** **otomatis dilewati** di `production`—tidak ada akun demo (`admin@pptq.test`, `ustadz1@pptq.test`, dst.) maupun data santri dummy.
- Migrasi `2026_12_14_000000_restructure_tahfidz` membuat 4 kegiatan tahfidz default (`Tahfidz Pagi`, `Tahfidz Dhuha`, `Tahfidz Sore`, `Tahfidz Malam`) yang bisa diubah/dihapus dari menu **Kegiatan Pondok**.

Pastikan izin direktori tulis:

```bash
chmod -R 775 storage bootstrap/cache
```

---

## 5. Setup Awal Setelah Deploy

1. Login ke `https://domain-kamu.com/login` memakai `ADMIN_EMAIL` dan `ADMIN_PASSWORD`.
2. Hapus atau kosongkan `ADMIN_PASSWORD` dari `.env` setelah admin berhasil login (opsional, untuk keamanan ekstra).
3. Mulai isi data operasional dari Dashboard Admin:
   - **Akun Admin** (`/admin/akun`) — tambah admin lain jika diperlukan
   - **Data Ustadz** (`/admin/ustadz`) — tambah satuan atau import Excel
   - **Data Wali Santri** (`/admin/wali-murid`) — buat akun wali santri
   - **Data Santri** (`/admin/santri`) — tambah satuan atau import Excel
   - **Santri Binaan** (`/admin/santri-binaan`) — hubungkan santri ke ustadz pembina
   - **Kegiatan Pondok** (`/admin/kegiatan`) — sesuaikan daftar sesi tahfidz

---

## 6. Update / Redeploy Berikutnya

```bash
git pull origin deploy
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

---

## 7. Catatan Penting Sebelum Live

- **Koordinat geofence**: 5 titik lokasi check-in berada di `app/Services/GeolocationService.php` (`GEOFENCE_POINTS`). Sesuaikan koordinat di sana jika lokasi pondok berubah.
- **Reset password admin**: tombol *Reset Sandi* di halaman **Akun Admin** membuka dialog untuk menetapkan kata sandi baru secara manual (minimal 8 karakter)—tidak lagi memakai kata sandi bawaan.
- **Database backup**: jadwalkan backup rutin MariaDB (`mariadb-dump`) dan folder `storage/app/private/presensi-kegiatan` (foto bukti presensi).
