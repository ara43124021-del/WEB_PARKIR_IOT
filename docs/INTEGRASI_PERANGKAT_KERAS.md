# Integrasi Perangkat Keras SmartPark

## 1. Komponen & pin (sesuai Tabel L4.2 proposal)

| Komponen | Arduino UNO | ESP8266 (label NodeMCU) | Keterangan |
|---|---|---|---|
| IR slot 01–08 | D2–D9 | – | `LOW` = ada kendaraan |
| IR gerbang masuk | D10 | – | `LOW` = ada kendaraan |
| IR gerbang keluar | D11 | – | `LOW` = ada kendaraan |
| Servo palang masuk | A0 | – | PWM 50 Hz (Servo.h) |
| Servo palang keluar | A1 | – | PWM 50 Hz |
| Arduino TX → ESP RX | D13 | D5 (GPIO14) | Pembagi tegangan 1 kΩ + 2 kΩ (5 V → 3,3 V) |
| Arduino RX ← ESP TX | D12 | D6 (GPIO12) | Resistor seri 1 kΩ |

Catu: adaptor 5 V 3 A untuk Arduino (5V), NodeMCU (VIN), sensor IR, dan servo.
**Semua GND disatukan.** Kapasitor 470 µF pada jalur catu servo.

### Pembagi tegangan (wajib)
```
D13 (Arduino TX 5V) ──[1 kΩ]──┬── D5 / RX ESP8266
                              │
                            [2 kΩ]
                              │
                             GND
```
Jalur balik `D6 (ESP TX 3,3 V) ──[1 kΩ]── D12 (Arduino RX)` aman karena 3,3 V
sudah terbaca HIGH oleh Arduino.

---

## 2. Format komunikasi

### Arduino → ESP8266 (serial 4800 baud, saat sensor berubah dan heartbeat 5 detik)
```
STATE,0,0,1,0,0,0,0,0,0,1
```
Urutan nilainya adalah slot 01–08, sensor gerbang masuk, lalu sensor gerbang
keluar. ESP8266 mengubah baris ini menjadi JSON untuk API. Nilai `1` berarti
kendaraan terdeteksi.

### ESP8266 → Server (HTTP POST)
```
POST http://<IP-LAPTOP>:8001/api/device/sync
```
Payload JSON berisi `device`, 8 nilai `slots`, `gate_in`, dan `gate_out`.
ESP mengirim status saat ada perubahan sensor dan pada heartbeat Arduino.

### Server → ESP8266 → Arduino
Server membalas JSON; ESP8266 mengirimkan perintah satu karakter ke Arduino:

| Karakter | Arti |
|---|---|
| `I` | Buka palang masuk (servo 90°) |
| `i` | Tutup palang masuk (servo 0°) |
| `O` | Buka palang keluar |
| `o` | Tutup palang keluar |
| `x` | Wi-Fi terputus → palang tetap tertutup |

State machine Arduino: `TUTUP → BUKA → MENUNGGU LEWAT → TUTUP`.
Palang menutup 1 detik setelah sensor gerbang kembali kosong, dengan batas aman 15 detik.

---

## 3. Menyiapkan Arduino IDE

1. Install **Arduino IDE 2.x**: https://www.arduino.cc/en/software
2. Install pustaka **ArduinoJson** (v6) via Library Manager untuk ESP8266.
3. Buka `firmware/arduino_uno/arduino_uno.ino`, pilih board **Arduino Uno**, port COM
   yang sesuai, lalu upload. Sketch ini hanya membuka palang setelah menerima izin server.
4. Untuk ESP8266:
   - Tambahkan URL board manager: `http://arduino.esp8266.com/stable/package_esp8266com_index.json`
   - Install **esp8266 by ESP8266 Community**.
   - Install pustaka **ESP8266WiFi**, **ESP8266HTTPClient**, **ArduinoJson** (v6).
   - Buka `firmware/esp8266/esp8266.ino`, pilih board **NodeMCU 1.0 (ESP-12E Module)**.
5. Ubah konfigurasi Wi-Fi di firmware ESP8266 sesuai jaringan 2,4 GHz yang dipakai laptop. `SERVER_URL` harus memakai IPv4 laptop dan port 8001:

```cpp
const char *WIFI_SSID     = "NAMA_WIFI_2.4GHz";
const char *WIFI_PASSWORD = "PASSWORD_WIFI";
const char *SERVER_URL    = "http://<IP-LAPTOP>:8001/api/device/sync";
```

6. Jalankan server Laravel dengan `php artisan serve --host 0.0.0.0 --port 8001`.
   Serial Monitor Arduino menggunakan 9600 baud, Serial Monitor ESP8266 115200 baud,
   dan komunikasi antar-board 4800 baud. Sketch Arduino mengirim format `STATE,...`;
   ESP8266 mengubahnya menjadi JSON API, lalu meneruskan perintah palang `I/i/O/o`.
   Pesan `ACK` hanya menandakan status diterima; perintah palang tetap mengikuti API.

---

## 4. Urutan uji sesuai proposal

1. Uji blink Arduino & koneksi Wi-Fi ESP8266 via Serial Monitor.
2. Uji satu sensor IR, atur trimpot sampai mendeteksi mobil miniatur di jarak 3–5 cm.
3. Uji kesepuluh sensor: baca Serial Monitor Arduino (format ringkas `S` diikuti 10 bit).
4. Uji servo: 0° = tutup, 90° = buka.
5. Uji serial: ukur tegangan RX ESP ≈ 3,3 V dengan multimeter SEBELUM menyambungkan.
6. Kirim data uji dua arah antar-board pada 4800 baud.
7. Rakit di breadboard/PCB shield, pasang kapasitor 470 µF, uji gabungan.
8. Integrasi: Arduino → ESP8266 → API → website → skenario masuk–keluar penuh.

---

## 5. Kinerja yang diukur

| Pengujian | Target | Cara ukur di sistem ini |
|---|---|---|
| Penutupan palang | ≤ 3 detik | Timer state machine di firmware + log `device_logs` |
| Pembaruan website | ≤ 2 detik | Kios poll `/api/slots` tiap 1 detik |
| Akurasi deteksi slot | ≥ 95% | 20 percobaan × 8 slot, bandingkan DB vs kondisi nyata |
| Pembacaan QR | ≥ 95% | 20 kali scan di `/keluar`, hitung respons `ok:true` |

---

## 6. Hal yang belum termasuk (pengembangan lanjutan sesuai proposal)

- Payment gateway sungguhan (sekarang: konfirmasi admin).
- Pengenalan plat nomor.
- Akses website dari internet / pemantauan jarak jauh.
- Pencetakan struk dengan printer thermal (sekarang: cetak/Simpan PDF).
