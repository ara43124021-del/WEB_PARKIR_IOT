@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-eyebrow', 'PANTAUAN PARKIR')
@section('body-class', 'page-dashboard')

@section('content')
    @php $s = $stats; @endphp
    <div class="admin-stats">
        <div class="admin-stat"><span class="admin-stat-icon success">◫</span><div><small>Slot Kosong</small><strong>{{ $s['slots']['kosong'] }}</strong><em>dari {{ $s['slots']['total'] }} slot</em></div></div>
        <div class="admin-stat"><span class="admin-stat-icon warning">◷</span><div><small>Dipesan</small><strong>{{ $s['slots']['dipesan'] }}</strong><em>menunggu kendaraan</em></div></div>
        <div class="admin-stat"><span class="admin-stat-icon danger">▣</span><div><small>Terisi</small><strong>{{ $s['slots']['terisi'] }}</strong><em>sedang diparkir</em></div></div>
        <div class="admin-stat"><span class="admin-stat-icon info">Rp</span><div><small>Pendapatan Hari Ini</small><strong class="small">Rp{{ number_format($s['revenue']['today'], 0, ',', '.') }}</strong><em>{{ $s['tickets']['paid'] }} transaksi lunas</em></div></div>
    </div>

    <div class="admin-grid">
        <section class="panel">
            <div class="panel-head"><h2>Kondisi Slot</h2><span class="panel-note">8 area</span></div>
            <div class="admin-slot-grid" id="admin-slot-grid">
                @foreach($slots as $slot)
                    <div class="admin-slot slot-{{ $slot['status'] }}">
                        <strong>{{ $slot['number'] }}</strong>
                        <small>{{ smartpark_status_label($slot['status']) }}</small>
                    </div>
                @endforeach
            </div>
            <div class="panel-foot"><span>Data diperbarui otomatis setiap 2 detik</span><a href="/kios">Lihat kios →</a></div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Status Perangkat</h2><span class="badge {{ $device['online'] ? 'badge-success' : 'badge-danger' }}" id="device-badge">{{ $device['online'] ? 'Online' : 'Offline' }}</span></div>
            <div class="device-list">
                <div><span>Sinkron terakhir</span><strong id="device-sync">{{ $device['last_sync_label'] ?? 'Belum ada data' }}</strong></div>
                <div><span>Palang masuk</span><strong class="gate-value" id="gate-in">{{ strtoupper($device['gate']['in']) }}</strong></div>
                <div><span>Palang keluar</span><strong class="gate-value" id="gate-out">{{ strtoupper($device['gate']['out']) }}</strong></div>
                <div><span>Wi-Fi SSID</span><strong>{{ $device['wifi_ssid'] }}</strong></div>
                <div><span>Perintah keluar tertunda</span><strong id="gate-pending">{{ $device['pending_out'] ? 'Ya' : 'Tidak' }}</strong></div>
            </div>
            <div class="panel-foot"><span>Arduino → ESP8266 → API</span><a href="/admin/pengaturan">Pengaturan →</a></div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>Tiket Terbaru</h2>
            <a href="/admin/tiket" class="btn btn-ghost btn-sm">Lihat semua →</a>
        </div>
        <div class="table-wrap">
            <table class="data-table" id="recent-table">
                <thead><tr><th>Token</th><th>Slot</th><th>Masuk</th><th>Durasi</th><th>Tarif</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td><code>{{ $ticket['token'] }}</code></td>
                            <td><strong>{{ $ticket['slot'] }}</strong></td>
                            <td>{{ $ticket['entry_at_label'] }}</td>
                            <td>{{ $ticket['duration_label'] ?? '—' }}</td>
                            <td>{{ $ticket['amount'] ? $ticket['amount_label'] : '—' }}</td>
                            <td><span class="badge badge-{{ smartpark_status_class($ticket['status']) }}">{{ $ticket['status_label'] }}</span></td>
                            <td><a href="/tiket/{{ $ticket['token'] }}" class="table-link">Struk</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty">Belum ada tiket. Silakan buka kios dan pesan slot.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="/js/admin.js"></script>
    <script>window.adminPage = 'dashboard';</script>
@endpush
