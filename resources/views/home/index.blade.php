@extends('layouts.public')

@section('title', 'Beranda')
@section('body-class', 'page-home')

@push('styles')
    <link rel="stylesheet" href="/css/home.css">
@endpush

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow"><span class="pulse-ring"></span> Parkir jadi lebih gampang</span>
            <h1>Parkir nyaman,<br><span class="gradient-text">hati pun tenang.</span></h1>
            <p class="lead">Pilih slot parkir yang tersedia dan pesan dengan mudah.</p>

            <div class="hero-actions">
                <a href="/kios" class="btn btn-primary btn-lg">
                    <span>Cari tempat parkir</span>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <a href="/keluar" class="btn btn-outline btn-lg">Scan tiket keluar</a>
            </div>

            <div class="availability-note">
                <span class="availability-heart" aria-hidden="true">♡</span>
                <span><strong id="home-empty-count">{{ $stats['slots']['kosong'] }}</strong> tempat masih tersedia</span>
            </div>
        </div>

        <div class="hero-visual">
            <div class="visual-card">
                <div class="visual-head">
                    <div>
                        <span class="visual-kicker">AREA PARKIR</span>
                        <strong>Pilih yang kamu suka</strong>
                    </div>
                    <span class="live-pill"><span class="live-dot"></span> Live</span>
                </div>
                @php $slotPreviewClasses = ['kosong' => '', 'dipesan' => 'reserved', 'terisi' => 'occupied']; @endphp
                <div class="mini-lot" id="home-lot">
                    @foreach($slots as $slot)
                        <div class="mini-slot {{ $slotPreviewClasses[$slot['status']] ?? '' }}"
                             title="Slot {{ $slot['number'] }} — {{ $slot['status'] }}">
                            <span>{{ $slot['number'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="visual-lane"><span>JALUR MASUK</span><span aria-hidden="true">↓</span></div>
                <div class="visual-foot">
                    <span><i class="legend-dot success"></i> Kosong</span>
                    <span><i class="legend-dot warning"></i> Dipesan</span>
                    <span><i class="legend-dot danger"></i> Terisi</span>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="/js/home.js"></script>
@endpush
