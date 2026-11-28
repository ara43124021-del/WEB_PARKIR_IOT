@extends('layouts.public')

@section('title', 'Gerbang Keluar')
@section('body-class', 'page-keluar')

@push('styles')
    <link rel="stylesheet" href="/css/exit.css">
@endpush

@section('content')
    <div class="kios-head">
        <div>
            <span class="eyebrow">KELUAR</span>
            <h1>Scan Tiket</h1>
            <p class="muted">Pindai QR atau masukkan token untuk melihat tarif parkir.</p>
        </div>
        <div class="kios-head-actions">
            <span class="live-pill"><span class="live-dot"></span> Kamera Siap</span>
            <a href="/kios" class="btn btn-outline btn-sm">← Ke Kios</a>
        </div>
    </div>

    <div class="exit-layout">
        <section class="card scanner-card">
            <div class="card-head">
                <div><span class="eyebrow">TIKET PARKIR</span><h2>Pindai QR</h2></div>
                <span class="badge badge-info" id="scan-state">Belum aktif</span>
            </div>

            <div class="scanner-frame">
                <div id="qr-reader"></div>
                <div class="scanner-corner tl"></div><div class="scanner-corner tr"></div>
                <div class="scanner-corner bl"></div><div class="scanner-corner br"></div>
                <div class="scanner-idle" id="scanner-idle">
                    <span>◎</span>
                    <p>Kamera belum aktif</p>
                </div>
            </div>

            <p class="scanner-note" id="scan-note">Arahkan QR tiket ke kamera.</p>

            <div class="scanner-actions">
                <button type="button" class="btn btn-primary" id="start-scan">Mulai Scan</button>
                <button type="button" class="btn btn-ghost" id="stop-scan" disabled>Hentikan</button>
            </div>

            <div class="manual-scan">
                <span class="manual-divider">Atau masukkan kode tiket</span>
                <form id="manual-form" class="manual-form">
                    <input type="text" id="manual-token" class="form-control" placeholder="Contoh: SP3F2A9C1D7E4B805" autocomplete="off" value="{{ $token }}">
                    <button type="submit" class="btn btn-outline">Periksa</button>
                </form>
            </div>
        </section>

        <section class="card result-card" id="result-card">
            <div class="card-head">
                <div><span class="eyebrow">TIKET</span><h2>Detail Parkir</h2></div>
                <span class="badge badge-muted" id="result-badge">Menunggu</span>
            </div>

            <div class="empty-state small" id="result-empty">
                <span class="empty-icon">◇</span>
                <p>Pindai QR atau masukkan kode tiket untuk melihat detail dan tarif.</p>
            </div>

            <div class="result-body" id="result-body" hidden>
                <div class="result-alert" id="result-alert"></div>
                <div class="result-grid">
                    <div><span>TOKEN</span><strong id="r-token">—</strong></div>
                    <div><span>SLOT</span><strong id="r-slot">—</strong></div>
                    <div><span>WAKTU MASUK</span><strong id="r-entry">—</strong></div>
                    <div><span>DURASI</span><strong id="r-duration">—</strong></div>
                </div>

                <div class="tariff-box">
                    <span>Total Tarif</span>
                    <strong id="r-amount">Rp0</strong>
                    <small id="r-tariff-note">Dihitung otomatis oleh server</small>
                </div>

                <div class="barrier" id="barrier">
                    <div class="barrier-post left"></div>
                    <div class="barrier-arm" id="barrier-arm"></div>
                    <div class="barrier-post right"></div>
                    <div class="barrier-road"></div>
                    <span class="barrier-label" id="barrier-label">PALANG TERTUTUP</span>
                </div>

                <div class="payment-hint" id="payment-hint">
                    <strong>Menunggu konfirmasi pembayaran</strong>
                    <p>Palang akan terbuka setelah pembayaran dikonfirmasi.</p>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="/vendor/html5-qrcode.min.js"></script>
    <script src="/js/exit.js"></script>
@endpush
