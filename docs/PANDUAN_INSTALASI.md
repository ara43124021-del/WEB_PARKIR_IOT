# Panduan Instalasi SmartPark (Windows)

## A. Pasang XAMPP
1. Unduh XAMPP for Windows: https://www.apachefriends.org/download.html
2. Install ke `C:\xampp` (disarankan).
3. Jalankan **XAMPP Control Panel**, aktifkan modul **Apache** dan **MySQL**.
4. Buka http://localhost/phpmyadmin → buat database baru:
   - Nama: `smartpark`
   - Collation: `utf8mb4_unicode_ci`

## B. Pasang PHP & Composer (jika kustom)
- Pastikan PHP 8.2+ bisa dipanggil dengan `php -v` (Laravel 12 mensyaratkan PHP 8.2).
- Unduh Composer: https://getcomposer.org/download/
- Saat instalasi, pilih PHP executable (mis. `C:\xampp\php\php.exe`).
- Cek: `composer --version`.

> Jika memakai XAMPP, tambahkan `C:\xampp\php` dan lokasi Composer ke
> **Environment Variables → Path** agar perintah dikenal di VSCode terminal.

## C. Pasang proyek
Buka terminal VSCode di `D:\Haidar2`:

```powershell
copy .env.example .env
composer install
php artisan key:generate
```

> Folder `vendor/` sudah disertakan di `D:\Haidar2`, sehingga `composer install`
> tidak wajib dijalankan ulang. Kunci aplikasi juga sudah dibuat di `.env`.
> Jika PHP belum ada di PATH, awali perintah dengan:
> `$env:Path = "C:\xampp\php;" + $env:Path`

Edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartpark
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://127.0.0.1:8000
```

Lanjutkan:

```powershell
php artisan migrate --seed
php artisan serve --host 0.0.0.0 --port 8000
```

Buka http://127.0.0.1:8000 di browser.

## D. Akses dari perangkat lain (ESP8266 / ponsel)
1. Pastikan laptop, ESP8266, dan layar kios berada dalam **satu jaringan Wi-Fi lokal**.
2. Cek IP laptop: `ipconfig` → misalnya `192.168.1.7`.
3. Jalankan: `php artisan serve --host 0.0.0.0 --port 8000`.
4. Akses dari ponsel: `http://192.168.1.7:8000`.
5. Windows Firewall: izinkan **php.exe** / port 8000 untuk jaringan privat.
6. Ubah `serverURL` di firmware ESP8266 menjadi `http://192.168.1.7:8000/api/device/sync`.

## E. Perintah berguna

| Perintah | Fungsi |
|---|---|
| `php artisan migrate --seed` | Buat tabel + data awal |
| `php artisan migrate:fresh --seed` | Reset database lengkap |
| `php artisan smartpark:release-expired` | Lepaskan slot kedaluwarsa manual |
| `php artisan schedule:work` | Jalankan scheduler (alternatif cron) |
| `php artisan serve` | Jalankan website |
| `php vendor/bin/phpunit` | Jalankan tes fitur |

## F. Mengatasi masalah umum

| Masalah | Solusi |
|---|---|
| `SQLSTATE[HY000] [1045] Access denied` | Perbaiki `DB_USERNAME`/`DB_PASSWORD` di `.env`, lalu `php artisan config:clear` |
| Halaman putih / 500 | Cek `storage/logs/laravel.log`, pastikan `php artisan key:generate` sudah dijalankan |
| CSS/JS tidak load | `php artisan config:clear` lalu hard refresh (Ctrl+F5) |
| QR kamera tidak jalan | Izinkan kamera di browser; gunakan `http://127.0.0.1` atau HTTPS (localhost dianggap aman) |
| ESP8266 gagal POST | Cek IP server, firewall, dan SSID Wi-Fi di firmware |

## G. Panduan untuk teman/peserta
Panduan ringkas dan siap dibagikan (format Word) ada di
`docs/PANDUAN_TEMAN_MENCOBA.docx`. Berisi dua Cara: mengakses website lewat
Wi-Fi yang sama tanpa instalasi, dan instalasi proyek sendiri di laptop teman.
