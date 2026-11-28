# Daftar Endpoint API SmartPark

Base URL: `http://<IP-SERVER>:8000/api`
Semua respons berbentuk JSON dengan field `ok` (boolean).

---

## 1. `POST /api/device/sync`
Dipanggil ESP8266 setiap 500 ms. Menerima status 10 sensor dan membalas perintah palang.

**Request**
```json
{
  "device": "arduino-01",
  "slots": [0, 0, 1, 0, 0, 0, 0, 0],
  "gate_in": 1,
  "gate_out": 0
}
```
- `slots[0..7]` = sensor IR slot 01–08. `1` = kendaraan terdeteksi (sensor LOW).
- `gate_in` = sensor D10, `gate_out` = sensor D11.

**Response**
```json
{
  "ok": true,
  "server_time": "2026-11-26T10:12:03+07:00",
  "command": { "in": "open", "out": "close" },
  "gate": { "in": true, "out": false },
  "slots": ["kosong", "kosong", "terisi", "kosong", "kosong", "kosong", "kosong", "kosong"]
}
```

Logika perintah:
- Palang masuk terbuka jika ada tiket baru (< 90 detik) dan sensor gerbang masuk mendeteksi kendaraan; tutup 1 detik setelah sensor gerbang kosong.
- Palang keluar terbuka hanya setelah pembayaran lunas dan sensor gerbang keluar mendeteksi kendaraan; tutup setelah kendaraan lewat.
- Batas aman palang: 15 detik (dijaga firmware Arduino).

---

## 2. `GET /api/slots`
Status 8 slot untuk kios & admin.

```json
{
  "ok": true,
  "server_time": "...",
  "summary": { "total": 8, "kosong": 6, "dipesan": 1, "terisi": 1 },
  "slots": [
    { "number": "01", "status": "kosong", "reserved_until": null }
  ]
}
```

---

## 3. `POST /api/tickets`
Membuat tiket dan mengunci slot yang dipilih.

**Request** `{ "slot": "03" }`

**Response** `201`
```json
{
  "ok": true,
  "message": "Slot 03 berhasil dipesan...",
  "ticket": {
    "id": 12,
    "token": "SP3F2A9C1D7E4B805",
    "slot": "03",
    "status": "dipesan",
    "entry_at_label": "26 Nov 2026, 10:12",
    "route": { "slot": "03", "points": [[6,82],[121,82],[121,38]] }
  }
}
```

Gagal bila slot tidak ada / sudah dipesan / terisi: `422` dengan `{"message": "..."}`.

---

## 4. `GET /api/tickets/{token}`
Detail tiket + rute (dipakai halaman struk untuk pembaruan status).

```json
{ "ok": true, "ticket": { "token": "SP...", "status": "menunggu_bayar", "duration_label": "1 jam 1 menit", "amount": 3000 } }
```

`GET /api/tickets` → daftar 50 tiket terbaru.

---

## 5. `POST /api/exit/scan`
Verifikasi QR sekali pakai + hitung tarif. **Tidak melempar error HTTP** untuk penolakan; cek field `ok`.

**Request** `{ "token": "SP3F2A9C1D7E4B805" }`

**Respons valid**
```json
{
  "ok": true,
  "code": "OK",
  "message": "QR valid. Tarif dihitung otomatis...",
  "ticket": { "token": "SP...", "slot": "03", "duration_label": "1 jam 1 menit", "amount": 3000, "status": "menunggu_bayar" }
}
```

**Respons ditolak**
| `code` | Arti |
|---|---|
| `NOT_FOUND` | Token tidak dikenal |
| `USED` | QR sudah dipakai / sudah lunas |
| `NOT_ACTIVE` | Tiket baru dipesan, kendaraan belum masuk |
| `INACTIVE` | Tiket kedaluwarsa / ditolak |
| `INVALID` | Status tiket tidak dikenal |

---

## 6. `POST /api/tickets/{id}/pay`
Admin mengonfirmasi lunas. Menandai tiket `lunas`, menyimpan baris `payments`,
mengosongkan slot, dan menandai perintah buka palang keluar.

```json
{ "ok": true, "message": "Pembayaran dikonfirmasi..." }
```

---

## 7. `GET /api/settings` & `PUT /api/settings`
Pengaturan tarif & waktu.

**PUT request**
```json
{ "tarif_jam_pertama": 2000, "tarif_jam_berikutnya": 1000, "batas_pesan_menit": 5 }
```

---

## 8. Endpoint pendukung

| Endpoint | Fungsi |
|---|---|
| `GET /api/stats` | Ringkasan slot, tiket, pendapatan |
| `GET /api/device/status` | Status koneksi & palang terakhir |

---

## Kode status tiket

| Status | Arti |
|---|---|
| `dipesan` | Slot dikunci, menunggu kendaraan (maks. 5 menit) |
| `aktif` | Kendaraan sudah terdeteksi di slot |
| `menunggu_bayar` | QR sudah dipindai, tarif dihitung |
| `lunas` | Dibayar, palang keluar diizinkan terbuka |
| `kedaluwarsa` | Reservasi lewat waktu |
| `ditolak` | Tiket dibatalkan |
