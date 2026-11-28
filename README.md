# SmartPark — Sistem Parkir Otomatis Berbasis IoT

Website + backend Laravel untuk purwarupa **SmartPark** sesuai proposal
`Proposal_PKM-KC_SmartPark_Arduino_ESP8266_revisi.docx`.

Sistem ini mengelola 8 slot parkir, 2 palang otomatis, tiket QR sekali pakai,
panduan rute, perhitungan tarif, dan dashboard pengelola. Seluruh aturan tiket
dan tarif berada di server; Arduino tetap mengendalikan palang walau Wi-Fi putus.

> **Catatan mesin ini:** XAMPP bawaan masih PHP 8.0 sehingga tidak bisa menjalankan
> Laravel 12. Proyek sudah menyertakan PHP 8.2 portabel di `tools/php82`.
> MySQL XAMPP lama juga gagal start (InnoDB), jadi dipakai instance MariaDB
> terpisah di `tools/mariadb-data` pada port **3307**. Server web berjalan di
> port **8001** dengan `--no-reload`. Jalankan lewat `scripts\jalankan.bat`.

---

## 1. Daftar isi proyek

```
D:\Haidar2
├── app/                  # Model, Service, Controller, Console Command
│   ├── Console/Commands/ # smartpark:release-expired (scheduler)
│   ├── Helpers/          # rupiah(), smartpark_setting(), status label
│   ├── Http/Controllers/ # halaman + API
│   ├── Models/           # Slot, Ticket, Payment, Setting, User, DeviceLog
│   └── Services/         # ParkingService & DeviceService (logika inti)
├── bootstrap/            # bootstrap aplikasi Laravel
├── config/               # konfigurasi (app, database, cache, session, ...)
├── database/
│   ├── migrations/       # skema users, slots, tickets, payments, settings, logs
│   ├── seeders/          # admin, 8 slot, tarif & pengaturan awal
│   └── factories/
├── docs/                 # panduan instalasi, API, integrasi hardware, demo
│   ├── API.md
│   ├── INTEGRASI_PERANGKAT_KERAS.md
│   ├── PANDUAN_DEMO.md
│   ├── PANDUAN_INSTALASI.md
│   └── PANDUAN_TEMAN_MENCOBA.docx  # panduan Word untuk teman/peserta
├── firmware/
│   ├── arduino_uno/arduino_uno.ino
│   └── esp8266/esp8266.ino
├── postman/
│   └── SmartPark.postman_collection.json
├── public/
│   ├── css/              # design system + CSS per halaman
│   ├── js/               # logika kios, struk, scanner, admin
│   ├── vendor/           # qrcode.min.js & html5-qrcode.min.js (lokal)
│   └── index.php
├── resources/views/      # Blade: beranda, kios, struk, keluar, admin, login
├── routes/               # web.php & api.php (endpoint sesuai Tabel L4.3)
├── scripts/              # setup.bat & reset_db.bat
├── storage/              # cache, session, log, view (digenerated Laravel)
├── tests/                # tes fitur API
├── .env.example
├── artisan
└── composer.json
```

---

## 2. Instalasi (Windows + XAMPP)

### 2.1 Yang harus terpasang
- **PHP ≥ 8.2** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `curl`, `zip`. Laravel 12 memerlukan PHP 8.2 atau lebih baru.
- **Composer** (https://getcomposer.org).
- **MySQL / MariaDB** (XAMPP paling praktis: https://www.apachefriends.org).

> Alternatif tanpa XAMPP: Laravel Herd (https://herd.laravel.com) sudah termasuk PHP + Composer + database lokal.

### 2.2 Langkah instalasi

Buka PowerShell/CMD di folder `D:\Haidar2`, lalu jalankan:

```powershell
# 1. Salin contoh konfigurasi
copy .env.example .env

# 2. Pasang dependency Laravel (folder vendor sudah disertakan; langkah ini bisa dilewati)
composer install

# 3. Buat kunci aplikasi
php artisan key:generate

# 4. Buat database 'smartpark' di MySQL (phpMyAdmin atau mysql CLI):
#    CREATE DATABASE smartpark CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 5. Sesuaikan DB_USERNAME / DB_PASSWORD di file .env bila perlu

# 6. Buat tabel + isi data awal
php artisan migrate --seed

# 7. Jalankan server lokal
php artisan serve --host 0.0.0.0 --port 8001
```

Atau cukup klik ganda file `scripts\setup.bat` (pastikan `php` dan `composer`
sudah ada di PATH), lalu `scripts\jalankan.bat` untuk menyalakan server.

### 2.3 Akun admin (data seeder)

| Email | Kata sandi |
|---|---|
| `admin@smartpark.test` | `smartpark2026` |

Ganti kata sandi ini sebelum demonstrasi/public deployment.

---

## 3. Halaman website

| URL | Fungsi |
|---|---|
| `/` | Beranda + ringkasan sistem |
| `/kios` | Kios gerbang masuk: peta 8 slot real-time (1 detik), pemilihan slot |
| `/tiket/{token}` | Struk digital: nomor tiket, waktu masuk, denah rute SVG, QR code |
| `/keluar` | Gerbang keluar: scan QR via webcam atau input token manual |
| `/admin` | Dashboard: statistik, monitor slot, status perangkat |
| `/admin/tiket` | Riwayat tiket + konfirmasi pembayaran |
| `/admin/pengaturan` | Tarif, batas pesan, daftar API, pemetaan pin |

---

## 4. Alur singkat sistem

1. Kios menampilkan status slot dari `GET /api/slots` (poll 1 detik).
2. Pengguna menyentuh slot kosong → `POST /api/tickets` → slot jadi **dipesan** selama 5 menit.
3. Website membuka `/tiket/{token}` berisi denah rute + QR token acak 16 heksadesimal.
4. Sensor gerbang masuk tertentu → server mengirim perintah `open` palang masuk.
5. Sensor slot mendeteksi kendaraan → tiket jadi **aktif**, slot jadi **terisi**.
6. Di gerbang keluar, QR dipindai → `POST /api/exit/scan` → durasi & tarif dihitung server, tiket jadi **menunggu bayar**.
7. Admin menekan “Konfirmasi Lunas” → `POST /api/tickets/{id}/pay` → palang keluar terbuka, slot dikosongkan.
8. Scheduler `php artisan smartpark:release-expired` mengembalikan slot yang pesannya kedaluwarsa.

### Aturan tarif (dapat diubah di `/admin/pengaturan`)
- Jam pertama: **Rp2.000**
- Setiap jam berikutnya yang dimulai: **Rp1.000**
- Durasi dibulatkan ke atas ke jam berikutnya (mis. 61 menit → Rp3.000).

### Aturan token QR
- Token hanya berlaku **satu kali**.
- QR yang sudah dipakai / tidak dikenal / belum lunas ditolak.
- Tarif tidak disimpan di QR, sehingga tidak bisa dimanipulasi.

---

## 5. Integrasi perangkat keras

- Firmware Arduino: `firmware/arduino_uno/arduino_uno.ino`
- Firmware ESP8266: `firmware/esp8266/esp8266.ino`
- Panduan lengkap + pemetaan pin: `docs/INTEGRASI_PERANGKAT_KERAS.md`

Ringkasnya, Arduino mengirim status sensor melalui serial ke ESP8266. ESP8266
mengirim JSON saat status berubah dan heartbeat ke API lokal:

```
POST http://<IP-LAPTOP>:8001/api/device/sync
Content-Type: application/json

{
  "device": "arduino-01",
  "slots": [0, 0, 1, 0, 0, 0, 0, 0],
  "gate_in": 0,
  "gate_out": 1
}
```

Server membalas:

```json
{
  "ok": true,
  "command": { "in": "close", "out": "open" },
  "gate": { "in": false, "out": true },
  "slots": ["kosong", "kosong", "terisi", "..."]
}
```

Nilai `1` pada sensor berarti **LOW / kendaraan terdeteksi** (sudah dinormalisasi
oleh firmware). Arduino menerima perintah karakter `I`/`i`/`O`/`o` dari ESP8266.

---

## 6. Pengujian tanpa perangkat keras

Gunakan Postman (`postman/SmartPark.postman_collection.json`) atau curl.
Panduan lengkap ada di `docs/PANDUAN_DEMO.md`.

Contoh cepat:

```powershell
# Status slot
curl http://127.0.0.1:8001/api/slots

# Pesan slot 03
curl -X POST http://127.0.0.1:8001/api/tickets -H "Content-Type: application/json" -d '{"slot":"03"}'

# Simulasikan kendaraan masuk ke slot 03
curl -X POST http://127.0.0.1:8001/api/device/sync -H "Content-Type: application/json" -d '{"slots":[0,0,1,0,0,0,0,0],"gate_in":1,"gate_out":0}'

# Pindai QR (ganti TOKEN dengan token dari respons sebelumnya)
curl -X POST http://127.0.0.1:8001/api/exit/scan -H "Content-Type: application/json" -d '{"token":"SPXXXXXXXXXXXXXXXX"}'
```

---

## 7. Catatan untuk laporan PKM

- Proyek ini memakai **Laravel + MySQL** persis seperti proposal (bukan mockup statis).
- UI memakai aset lokal (`public/vendor`), sehingga tetap berjalan tanpa internet.
- Endpoint mengikuti Tabel L4.3 proposal, ditambah endpoint pendukung
  (`/api/device/status`, `/api/stats`, `/api/tickets`, `/api/settings`).
- Indikator kinerja yang diukur: palang ≤ 3 detik, pembaruan website ≤ 2 detik,
  akurasi deteksi slot ≥ 95%, pembacaan QR ≥ 95%.
- Pembayaran disimulasikan dengan konfirmasi admin sesuai batasan prototipe.

### Status verifikasi
- `php vendor/bin/phpunit` → **OK (5 tests, 23 assertions)**.
- Smoke test HTTP berhasil untuk `"/"`, `/kios`, `/tiket/{token}`, `/keluar`,
  `/login`, `/admin`, `/admin/tiket`, `/admin/pengaturan`, dan seluruh endpoint API.
- Alur lengkap pesan → sensor → scan QR → konfirmasi bayar → palang keluar
  sudah diuji. QR sekali pakai dan tarif otomatis terverifikasi.

---

## 8. Lisensi & atribusi

- `public/vendor/qrcode.min.js` — qrcode-generator (Kazuhiko Arase), MIT.
- `public/vendor/html5-qrcode.min.js` — html5-qrcode (Mehul Jariwala), MIT.
- Kode aplikasi SmartPark dibuat untuk keperluan PKM-KC 2026.
