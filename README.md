# Sistem Absensi Siswa SMP GIKI 2 Surabaya

Aplikasi absensi siswa berbasis web menggunakan **Laravel 12**, **MySQL**, **Bootstrap 5**, dan integrasi **RFID ESP32**. Versi ini adalah implementasi penuh (full-stack) dari prototipe frontend yang sebelumnya ada di repository ini.

## Fitur

- **Multi-role login**: Guru, Siswa, dan Tata Usaha (role terdeteksi otomatis)
- **Dashboard per role** dengan statistik kehadiran
- **Absensi siswa**: input kehadiran, status (Hadir/Terlambat/Izin/Sakit/Alpa), catatan, dan waktu
- **Jadwal pelajaran** per kelas/hari
- **Kelola data guru, siswa, dan kelas** (CRUD + import siswa)
- **Riwayat & detail kehadiran siswa**
- **Rekap absensi**: export PDF dan Excel
- **Log aktivitas** pengguna
- **Backup data siswa**
- **Endpoint RFID** untuk integrasi alat ESP32: `GET /input-rfid?uid=<UID_KARTU>`
- **Manajemen profil & ganti password**
- **Lupa/reset password**

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 12 / PHP 8.2+ |
| Database | MySQL 8 |
| Frontend | Blade, Bootstrap 5, Bootstrap Icons, Tailwind/Vite |
| Hardware | ESP32 + MFRC522 RFID + LCD I2C + relay/solenoid |
| Export | PDF & Excel |

## Persyaratan

- PHP >= 8.2 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)
- Composer 2
- MySQL 8 / MariaDB
- Node.js 20+ dan npm

## Instalasi

```bash
# 1. Install dependency
composer install
npm install

# 2. Siapkan environment
cp .env.example .env
php artisan key:generate

# 3. Buat database MySQL
#    Contoh: CREATE DATABASE web_absensi_giki CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#    Sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env

# 4. Migrasi + data contoh
php artisan migrate --seed

# 5. Build aset frontend
npm run build

# 6. Jalankan
php artisan serve
```

Buka **http://127.0.0.1:8000**.

Untuk mode development frontend, jalankan `npm run dev` di terminal terpisah.

## Akun Contoh (hasil seeder)

| Role | Username | Password |
|---|---|---|
| Guru | `guru01` | `password123` |
| Siswa | `siswa01` | `password123` |
| Tata Usaha | `tu01` | `password123` |

> Ganti password akun contoh setelah instalasi.

## Integrasi RFID (ESP32)

Endpoint yang dipanggil alat:

```text
GET http://<IP_SERVER>:8000/input-rfid?uid=<UID_KARTU>
```

Kode contoh ada di folder [`hardware/`](hardware/):

- `hardware/esp32_rfid_code.ino` — versi yang dipakai aplikasi lokal
- `hardware/Codingann.ino` — versi alternatif dengan pengecekan WiFi non-blocking

Sebelum upload ke ESP32, isi:

```cpp
const char* ssid = "WIFI_SSID";
const char* password = "WIFI_PASSWORD";
String serverBaseUrl = "http://192.168.1.10:8000/input-rfid";
```

## Struktur Proyek

```text
app/                 Controller, model, middleware
database/migrations  Skema database
database/seeders     Data contoh
resources/views      Halaman Blade (auth, guru, siswa, tatausaha)
routes/web.php       Routing aplikasi
public/css, js       Aset tampilan
hardware/            Kode ESP32 / RFID
```

## Catatan Keamanan

- File `.env` **tidak** ikut di-commit (sudah ada di `.gitignore`).
- Dump database (`*.sql`) dan file log tidak di-commit karena berisi data pengguna.
- Ganti kredensial WiFi dan password default sebelum menggunakan di lingkungan nyata.
- Jangan menaruh `APP_KEY`, password database, atau kredensial lain di source code.

## Lisensi

Dibuat untuk keperluan pembelajaran dan operasional SMP GIKI 2 Surabaya.
