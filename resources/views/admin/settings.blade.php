@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan Sistem')

@section('content')
    <div class="admin-grid">
        <section class="panel">
            <div class="panel-head"><h2>Tarif & Waktu</h2><span class="badge badge-info">Tersimpan di MySQL</span></div>
            <form id="settings-form" class="settings-form">
                <div class="form-group">
                    <label class="form-label" for="tarif_jam_pertama">Tarif jam pertama (Rp)</label>
                    <input class="form-control" type="number" id="tarif_jam_pertama" name="tarif_jam_pertama" min="0" value="{{ $settings['tarif_jam_pertama'] ?? 2000 }}" required>
                    <small>Dipakai untuk durasi 1 jam pertama atau kurang.</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tarif_jam_berikutnya">Tarif setiap jam berikutnya (Rp)</label>
                    <input class="form-control" type="number" id="tarif_jam_berikutnya" name="tarif_jam_berikutnya" min="0" value="{{ $settings['tarif_jam_berikutnya'] ?? 1000 }}" required>
                    <small>Ditambahkan per jam berikutnya yang dimulai (dibulatkan ke atas).</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="batas_pesan_menit">Batas waktu pesan slot (menit)</label>
                    <input class="form-control" type="number" id="batas_pesan_menit" name="batas_pesan_menit" min="1" max="60" value="{{ $settings['batas_pesan_menit'] ?? 5 }}" required>
                    <small>Slot kembali kosong otomatis bila kendaraan belum masuk.</small>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    <span class="form-status" id="settings-status"></span>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Konfigurasi Jaringan</h2><span class="badge badge-muted">Lokal</span></div>
            <div class="device-list">
                <div><span>Nama area</span><strong>{{ $settings['nama_area'] ?? 'SmartPark' }}</strong></div>
                <div><span>Lokasi</span><strong>{{ $settings['lokasi'] ?? 'Politeknik Negeri Semarang' }}</strong></div>
                <div><span>SSID Wi-Fi ESP8266</span><strong>{{ $settings['wifi_ssid'] ?? 'SmartPark-IoT' }}</strong></div>
                <div><span>Base URL API</span><code>/api</code></div>
                <div><span>Interval sinkron</span><strong>500 ms</strong></div>
            </div>
            <div class="panel-foot"><span>Ubah SSID di firmware ESP8266 bila diperlukan.</span><a href="/docs/INTEGRASI.md" target="_blank">Panduan →</a></div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>Daftar Endpoint API</h2><span class="badge badge-success">Sesuai Tabel L4.3 Proposal</span></div>
        <div class="table-wrap">
            <table class="data-table endpoint-table">
                <thead><tr><th>Method</th><th>Endpoint</th><th>Fungsi</th></tr></thead>
                <tbody>
                    <tr><td><span class="method post">POST</span></td><td><code>/api/device/sync</code></td><td>Kirim status 10 sensor & terima perintah palang</td></tr>
                    <tr><td><span class="method get">GET</span></td><td><code>/api/slots</code></td><td>Status 8 slot untuk kios dan admin</td></tr>
                    <tr><td><span class="method post">POST</span></td><td><code>/api/tickets</code></td><td>Buat tiket & kunci slot pilihan</td></tr>
                    <tr><td><span class="method get">GET</span></td><td><code>/tiket/{token}</code></td><td>Halaman struk digital + denah rute + QR</td></tr>
                    <tr><td><span class="method post">POST</span></td><td><code>/api/exit/scan</code></td><td>Verifikasi QR & hitung durasi/tarif</td></tr>
                    <tr><td><span class="method post">POST</span></td><td><code>/api/tickets/{id}/pay</code></td><td>Konfirmasi lunas & buka palang keluar</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Pemetaan Pin (Ringkas)</h2></div>
        <div class="pin-grid">
            <div><strong>D2–D9</strong><span>IR slot 01–08</span></div>
            <div><strong>D10</strong><span>IR gerbang masuk</span></div>
            <div><strong>D11</strong><span>IR gerbang keluar</span></div>
            <div><strong>A0 / A1</strong><span>Servo palang masuk / keluar</span></div>
            <div><strong>D13 → D5</strong><span>Arduino TX → ESP RX (pembagi 1k/2k)</span></div>
            <div><strong>D12 ← D6</strong><span>Arduino RX ← ESP TX (resistor 1k)</span></div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="/js/admin.js"></script>
    <script>window.adminPage = 'settings';</script>
@endpush
