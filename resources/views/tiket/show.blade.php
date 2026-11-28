@extends('layouts.public')

@section('title', 'Struk Digital')
@section('body-class', 'page-tiket')

@push('styles')
    <link rel="stylesheet" href="/css/receipt.css">
@endpush

@section('content')
    @if(! $ticket)
        <div class="empty-state">
            <span class="empty-icon">⌕</span>
            <h2>Tiket tidak ditemukan</h2>
            <p>Token <code>{{ $token }}</code> tidak ada di database. Silakan pesan slot terlebih dahulu di kios.</p>
            <a href="/kios" class="btn btn-primary">Kembali ke Kios</a>
        </div>
    @else
        <div class="receipt-toolbar no-print">
            <a href="/kios" class="btn btn-ghost btn-sm">← Kios</a>
            <div class="receipt-toolbar-right">
                <span class="live-pill"><span class="live-dot"></span> Status: <b id="receipt-status">{{ $ticket['status_label'] }}</b></span>
                <button type="button" class="btn btn-outline btn-sm" id="print-btn">⎙ Cetak Struk</button>
                <a href="/keluar?token={{ $ticket['token'] }}" class="btn btn-primary btn-sm">Ke Gerbang Keluar →</a>
            </div>
        </div>

        <article class="receipt" id="receipt">
            <div class="receipt-top">
                <div class="receipt-brand">
                    <span class="brand-mark">P</span>
                    <div><strong>SmartPark</strong><small>Parkir lebih praktis</small></div>
                </div>
                <span class="badge badge-{{ smartpark_status_class($ticket['status']) }}" id="receipt-badge">{{ $ticket['status_label'] }}</span>
            </div>

            <div class="receipt-title">
                <span class="eyebrow">STRUK PARKIR DIGITAL</span>
                <h1>{{ $ticket['token'] }}</h1>
                <p>Denah rute menuju slot yang Anda pilih</p>
            </div>

            <div class="receipt-divider"><span>✂</span></div>

            <div class="receipt-info">
                <div><span>WAKTU MASUK</span><strong>{{ $ticket['entry_at_label'] ?? '—' }}</strong></div>
                <div><span>NOMOR SLOT</span><strong class="accent">{{ $ticket['slot'] }}</strong></div>
                <div><span>DURASI</span><strong id="receipt-duration">{{ $ticket['duration_label'] ?? 'Berjalan' }}</strong></div>
                <div><span>TARIF</span><strong id="receipt-amount">{{ $ticket['amount'] ? $ticket['amount_label'] : 'Dihitung saat keluar' }}</strong></div>
            </div>

            <div class="receipt-map">
                <div class="receipt-map-head"><strong>DENAH RUTE</strong><span>Gerbang masuk → Slot {{ $ticket['slot'] }}</span></div>
                <div id="route-map" class="route-map" data-route='@json($ticket["route"])'></div>
            </div>

            <div class="receipt-qr">
                <div class="qr-frame" id="qr-code" data-token="{{ $ticket['token'] }}"></div>
                <div class="qr-caption">
                    <strong>Tiket Masuk / Keluar</strong>
                    <p>Pindai QR ini di kamera gerbang keluar. Token hanya berlaku <b>satu kali</b> dan tarif dihitung otomatis oleh server.</p>
                    <code>{{ $ticket['token'] }}</code>
                </div>
            </div>

            <div class="receipt-divider"><span>✂</span></div>

            <div class="receipt-foot">
                <span>Terima kasih menggunakan SmartPark</span>
                <span id="receipt-printed">{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
            </div>
        </article>

        <p class="receipt-hint no-print">
            Tips: gunakan tombol <b>Cetak Struk</b> lalu pilih “Simpan sebagai PDF” untuk menyimpan struk di ponsel.
        </p>
    @endif
@endsection

@push('scripts')
    <script src="/vendor/qrcode.min.js"></script>
    <script src="/js/receipt.js"></script>
@endpush
