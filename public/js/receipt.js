/* Halaman struk digital */
(function () {
    const qrEl = $('#qr-code');
    const mapEl = $('#route-map');

    if (qrEl && typeof qrcode === 'function') {
        const token = qrEl.dataset.token;
        const qr = qrcode(0, 'M');
        qr.addData(token);
        qr.make();
        qrEl.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
    }

    if (mapEl && mapEl.dataset.route) {
        try {
            mapEl.innerHTML = routeSvg(JSON.parse(mapEl.dataset.route));
        } catch (e) {
            mapEl.textContent = 'Denah rute tidak tersedia.';
        }
    }

    const printBtn = $('#print-btn');
    if (printBtn) printBtn.addEventListener('click', () => window.print());

    const token = qrEl?.dataset.token;
    if (!token) return;

    async function refresh() {
        try {
            const res = await api.get('/api/tickets/' + encodeURIComponent(token));
            const t = res.ticket;
            const badge = $('#receipt-badge');
            badge.className = 'badge badge-' + statusMeta(t.status).class;
            badge.textContent = t.status_label;
            $('#receipt-status').textContent = t.status_label;
            $('#receipt-duration').textContent = t.duration_label || 'Berjalan';
            $('#receipt-amount').textContent = t.amount ? rupiah(t.amount) : 'Dihitung saat keluar';
        } catch (e) { /* biarkan data awal dari server */ }
    }

    refresh();
    setInterval(refresh, 5000);
})();
