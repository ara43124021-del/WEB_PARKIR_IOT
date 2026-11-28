@extends('layouts.public')

@section('title', 'Kios Gerbang Masuk')
@section('body-class', 'page-kios')

@push('styles')
    <link rel="stylesheet" href="/css/kiosk.css">
@endpush

@section('content')
    <div class="kios-head">
        <div>
            <span class="eyebrow">SMARTPARK</span>
            <h1>Pilih Slot Parkir</h1>
            <p class="muted">Sentuh slot kosong untuk memesan.</p>
        </div>
        <div class="kios-head-actions">
            <span class="live-pill"><span class="live-dot"></span> <span id="kios-conn">Menghubungkan…</span></span>
        </div>
    </div>

    <section class="lot-section">
        <div class="lot-toolbar">
            <h2>Slot Parkir</h2>
            <div class="legend">
                <span><i class="legend-dot success"></i> Kosong <b id="sum-kosong">{{ $summary['kosong'] }}</b></span>
                <span><i class="legend-dot warning"></i> Dipesan <b id="sum-dipesan">{{ $summary['dipesan'] }}</b></span>
                <span><i class="legend-dot danger"></i> Penuh <b id="sum-terisi">{{ $summary['terisi'] }}</b></span>
            </div>
        </div>

        <div class="lot-board">
            <div class="lot-gates">
                <div class="gate-box gate-in"><span class="gate-arrow" aria-hidden="true">↓</span><strong>MASUK</strong></div>
                <span class="lot-board-title">AREA PARKIR</span>
                <div class="gate-box gate-out"><strong>KELUAR</strong><span class="gate-arrow" aria-hidden="true">↑</span></div>
            </div>

            <div class="slot-grid" id="slot-grid">
                @foreach($slots as $slot)
                    <button type="button"
                            class="slot slot-{{ $slot['status'] }}"
                            data-slot="{{ $slot['number'] }}"
                            data-status="{{ $slot['status'] }}"
                            aria-label="Slot {{ $slot['number'] }} — {{ $slot['status'] === 'kosong' ? 'Kosong, pilih untuk memesan' : ($slot['status'] === 'dipesan' ? 'Dipesan' : 'Penuh') }}"
                            @if($slot['status'] !== 'kosong') disabled @endif>
                        <span class="slot-number">{{ $slot['number'] }}</span>
                        <span class="slot-status">{{ $slot['status'] === 'kosong' ? 'Kosong · Pilih' : ($slot['status'] === 'dipesan' ? 'Dipesan' : 'Penuh') }}</span>
                    </button>
                    @if($loop->iteration == 4)
                        <div class="drive-lane"><span>← JALUR KENDARAAN →</span></div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <div class="modal-backdrop" id="reserve-modal" hidden>
        <div class="modal-card">
            <span class="modal-icon" aria-hidden="true">P</span>
            <h3>Pesan slot <span id="modal-slot">—</span>?</h3>
            <p>Slot ditahan selama <strong>{{ $settings['batas_pesan_menit'] ?? 5 }} menit</strong>. Jika belum digunakan, slot akan tersedia kembali.</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="modal-cancel">Batal</button>
                <button type="button" class="btn btn-primary" id="modal-confirm">Pesan</button>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="success-modal" hidden>
        <div class="modal-card success-card">
            <span class="modal-icon success">✓</span>
            <h3>Slot berhasil dipesan!</h3>
            <p>Tiket digital dan QR sudah siap. Simpan tiket untuk ditunjukkan saat keluar.</p>
            <div class="success-token">Token: <code id="success-token">—</code></div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" id="success-close">Selesai</button>
                <a href="#" class="btn btn-primary" id="success-link">Lihat Tiket →</a>
            </div>
        </div>
    </div>

    <input type="hidden" id="reserve-minutes" value="{{ $settings['batas_pesan_menit'] ?? 5 }}">
@endsection

@push('scripts')
    <script src="/js/kiosk.js"></script>
@endpush
