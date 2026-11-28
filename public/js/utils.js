/* Utilitas bersama SmartPark */
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

function rupiah(value) {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function waktuSingkat(date = new Date()) {
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

function tanggalPanjang(value) {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    return isNaN(d) ? value : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function toast(message, type = 'info') {
    const stack = $('#toast-stack');
    if (!stack) return;
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4200);
}

function tickClock() {
    const el = $('#app-clock');
    if (el) el.textContent = waktuSingkat() + ' WIB';
    const el2 = $('#home-live-time');
    if (el2) el2.textContent = waktuSingkat();
}

document.addEventListener('DOMContentLoaded', tickClock);
tickClock();
setInterval(tickClock, 1000);

const STATUS_META = {
    kosong: { label: 'Kosong', class: 'success' },
    dipesan: { label: 'Dipesan', class: 'warning' },
    terisi: { label: 'Terisi', class: 'danger' },
    aktif: { label: 'Aktif', class: 'info' },
    menunggu_bayar: { label: 'Menunggu Bayar', class: 'warning' },
    lunas: { label: 'Lunas', class: 'success' },
    kedaluwarsa: { label: 'Kedaluwarsa', class: 'muted' },
    ditolak: { label: 'Ditolak', class: 'danger' },
};

function statusMeta(status) {
    return STATUS_META[status] || { label: String(status || '').replaceAll('_', ' '), class: 'muted' };
}

/** Gambar denah rute dari koordinat yang dikirim server. */
function routeSvg(route) {
    const columns = [35, 78, 121, 164];
    const target = route?.target || [35, 38];
    const points = (route?.points || [[6, 82], [target[0], 82], target]).map(p => p.join(',')).join(' ');
    const targetSlot = String(route?.slot || '01');

    let rects = '';
    for (let i = 0; i < 8; i++) {
        const x = columns[i % 4] - 15;
        const y = i < 4 ? 18 : 106;
        const number = String(i + 1).padStart(2, '0');
        const isTarget = number === targetSlot;
        rects += `<rect class="map-slot ${isTarget ? 'target' : ''}" x="${x}" y="${y}" width="30" height="40" rx="5"/>`;
        rects += `<text class="map-text ${isTarget ? 'target' : ''}" x="${columns[i % 4]}" y="${y + 24}" text-anchor="middle">${number}</text>`;
    }

    return `<svg viewBox="0 0 200 160" role="img" aria-label="Denah rute menuju slot ${targetSlot}">
        <line class="map-lane" x1="10" y1="82" x2="190" y2="82"/>
        ${rects}
        <polyline class="map-route" points="${points}"/>
        <circle class="map-pin" cx="${target[0]}" cy="${target[1]}" r="6"/>
        <text class="map-text" x="9" y="76">IN</text>
        <text class="map-text" x="176" y="76">OUT</text>
    </svg>`;
}
