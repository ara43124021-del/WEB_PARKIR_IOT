# Panduan Demo Tanpa Perangkat Keras

Gunakan ini untuk menguji seluruh alur website sebelum Arduino/ESP8266 selesai.

## 1. Pastikan server jalan
```powershell
php artisan serve --host 0.0.0.0 --port 8001
```

## 2. Alur lengkap lewat browser

1. Buka **http://127.0.0.1:8001/kios**
2. Sentuh slot hijau (misal 03) → tekan **Ya, pesan slot**
3. Tekan **Lihat Struk** → perhatikan denah rute menuju slot 03 dan QR code
4. Buka **http://127.0.0.1:8001/keluar**
5. Masukkan token dari struk (misal `SP3F2A9C1D7E4B805`) → tekan **Periksa**
   - Awalnya akan ditolak `NOT_ACTIVE` karena kendaraan belum terdeteksi masuk.
6. Buka terminal, jalankan simulasi sensor (langkah 3 di bawah)
7. Kembali ke `/keluar`, tekan **Periksa** lagi → tarif muncul
8. Login di **http://127.0.0.1:8001/admin** (`admin@smartpark.test` / `smartpark2026`)
9. Menu **Riwayat Tiket** → tekan **Konfirmasi Lunas**
10. Halaman `/keluar` otomatis menampilkan **PALANG TERBUKA**

## 3. Simulasi sensor lewat curl / Postman

```powershell
# Kirim status: slot 03 terisi, gerbang masuk ada kendaraan
curl -X POST http://127.0.0.1:8001/api/device/sync `
  -H "Content-Type: application/json" `
  -d '{"device":"simulasi","slots":[0,0,1,0,0,0,0,0],"gate_in":1,"gate_out":0}'

# Lepaskan gerbang masuk (palang akan ditutup server)
curl -X POST http://127.0.0.1:8001/api/device/sync `
  -H "Content-Type: application/json" `
  -d '{"device":"simulasi","slots":[0,0,1,0,0,0,0,0],"gate_in":0,"gate_out":0}'
```

Setelah pembayaran lunas, kirim sensor gerbang keluar:

```powershell
curl -X POST http://127.0.0.1:8001/api/device/sync `
  -H "Content-Type: application/json" `
  -d '{"device":"simulasi","slots":[0,0,1,0,0,0,0,0],"gate_in":0,"gate_out":1}'
```

Perhatikan `command.in` / `command.out` pada respons.

## 4. Menguji tarif lebih cepat

Tarif dihitung dari `entry_at` di database. Untuk simulasi durasi 61 menit tanpa
menunggu, buka phpMyAdmin → tabel `tickets` → ubah `entry_at` menjadi 61 menit
sebelum waktu sekarang, lalu ulangi pemindaian QR (sebelum QR dipindai).

Atau ubah tarif lewat `/admin/pengaturan` dan lihat perubahan langsung.

## 5. Menguji penolakan QR

| Skenario | Cara | Hasil |
|---|---|---|
| Token salah | Input `SP0000000000000000` | `NOT_FOUND` |
| QR dipakai ulang | Scan token yang sudah lunas | `USED` |
| Belum masuk slot | Pesan slot lalu langsung scan | `NOT_ACTIVE` |
| Reservasi lewat waktu | Tunggu > 5 menit atau jalankan `php artisan smartpark:release-expired` setelah mengubah `reserved_until` di DB | `INACTIVE` |

## 6. Import Postman

Buka Postman → **Import** → pilih `postman/SmartPark.postman_collection.json`.
Set variabel `baseUrl` = `http://127.0.0.1:8001` dan `token` = token tiket kamu.
