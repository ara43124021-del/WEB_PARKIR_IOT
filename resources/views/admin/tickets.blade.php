@extends('layouts.admin')

@section('title', 'Riwayat Tiket')
@section('page-title', 'Riwayat Tiket')

@section('content')
    <section class="panel">
        <div class="panel-head tickets-head">
            <div><h2>Semua Tiket</h2><p class="muted">Konfirmasi pembayaran akan mengirim perintah buka palang keluar ke ESP8266.</p></div>
            <div class="filter-chips" id="ticket-filters">
                <button type="button" class="filter-chip active" data-filter="all">Semua</button>
                <button type="button" class="filter-chip" data-filter="menunggu_bayar">Menunggu Bayar</button>
                <button type="button" class="filter-chip" data-filter="aktif">Aktif</button>
                <button type="button" class="filter-chip" data-filter="lunas">Lunas</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="tickets-table">
                <thead><tr><th>Token</th><th>Slot</th><th>Waktu Masuk</th><th>Keluar</th><th>Durasi</th><th>Tarif</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody id="tickets-body">
                    @forelse($tickets as $ticket)
                        <tr data-status="{{ $ticket['status'] }}">
                            <td><code>{{ $ticket['token'] }}</code></td>
                            <td><strong>{{ $ticket['slot'] }}</strong></td>
                            <td>{{ $ticket['entry_at_label'] }}</td>
                            <td>{{ $ticket['exit_at'] ?? '—' }}</td>
                            <td>{{ $ticket['duration_label'] ?? '—' }}</td>
                            <td>{{ $ticket['amount'] ? $ticket['amount_label'] : '—' }}</td>
                            <td><span class="badge badge-{{ smartpark_status_class($ticket['status']) }}">{{ $ticket['status_label'] }}</span></td>
                            <td>
                                @if($ticket['status'] === 'menunggu_bayar')
                                    <button type="button" class="btn btn-primary btn-xs pay-btn" data-id="{{ $ticket['id'] }}">✓ Konfirmasi Lunas</button>
                                @else
                                    <a href="/tiket/{{ $ticket['token'] }}" class="table-link">Lihat struk</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty">Belum ada tiket.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="/js/admin.js"></script>
    <script>window.adminPage = 'tickets';</script>
@endpush
