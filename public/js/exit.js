/* Gerbang keluar: pemindai QR + verifikasi */
(function () {
    let scanner = null;
    let currentToken = null;
    let pollTimer = null;

    const idle = $('#scanner-idle');
    const scanState = $('#scan-state');
    const scanNote = $('#scan-note');
    const resultBody = $('#result-body');
    const resultEmpty = $('#result-empty');
    const alertEl = $('#result-alert');
    const barrier = $('#barrier');
    const hint = $('#payment-hint');

    function showAlert(message, type) {
        alertEl.textContent = message;
        alertEl.className = 'result-alert show ' + type;
    }

    function setBadge(status) {
        const meta = statusMeta(status);
        const badge = $('#result-badge');
        badge.className = 'badge badge-' + meta.class;
        badge.textContent = meta.label;
    }

    async function refreshTicket(token) {
        try {
            const res = await api.get('/api/tickets/' + encodeURIComponent(token));
            const t = res.ticket;
            setBadge(t.status);
            const paid = t.status === 'lunas';
            barrier.classList.toggle('open', paid);
            $('#barrier-label').textContent = paid ? 'PALANG TERBUKA · SILAKAN KELUAR' : 'PALANG TERTUTUP';
            hint.hidden = paid;
            if (paid) {
                $('#r-amount').textContent = rupiah(t.amount);
                $('#r-tariff-note').textContent = 'Lunas · ' + (t.paid_at || '');
                showAlert('Pembayaran dikonfirmasi. Palang keluar terbuka.', 'success');
            }
        } catch (e) { /* tiket bisa saja dihapus */ }
    }

    async function handleToken(rawToken) {
        const token = String(rawToken || '').trim().toUpperCase();
        if (!token) return;

        currentToken = token;
        $('#manual-token').value = token;
        resultEmpty.hidden = true;
        resultBody.hidden = false;

        try {
            const res = await api.postRaw('/api/exit/scan', { token });

            if (!res.ok) {
                showAlert(res.message, 'error');
                setBadge('ditolak');
                $('#r-token').textContent = token;
                $('#r-slot').textContent = '—';
                $('#r-entry').textContent = '—';
                $('#r-duration').textContent = '—';
                $('#r-amount').textContent = '—';
                barrier.classList.remove('open');
                hint.hidden = true;
                if (pollTimer) clearInterval(pollTimer);
                return;
            }

            const t = res.ticket;
            showAlert(res.message, 'success');
            setBadge(t.status);
            $('#r-token').textContent = t.token;
            $('#r-slot').textContent = t.slot;
            $('#r-entry').textContent = t.entry_at_label;
            $('#r-duration').textContent = t.duration_label || '—';
            $('#r-amount').textContent = rupiah(t.amount);
            $('#r-tariff-note').textContent = 'Dihitung otomatis oleh server';
            hint.hidden = t.status === 'lunas';
            barrier.classList.toggle('open', t.status === 'lunas');

            if (pollTimer) clearInterval(pollTimer);
            pollTimer = setInterval(() => refreshTicket(token), 2000);
        } catch (e) {
            showAlert(e.message, 'error');
        }
    }

    $('#manual-form').addEventListener('submit', event => {
        event.preventDefault();
        handleToken($('#manual-token').value);
    });

    $('#start-scan').addEventListener('click', async () => {
        if (typeof Html5Qrcode === 'undefined') {
            scanNote.textContent = 'Pustaka pemindai tidak tersedia. Gunakan input token manual.';
            return;
        }
        try {
            scanner = new Html5Qrcode('qr-reader', { verbose: false });
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                text => handleToken(text),
                () => {}
            );
            idle.hidden = true;
            scanState.textContent = 'Memindai…';
            scanState.className = 'badge badge-success';
            scanNote.textContent = 'Arahkan QR code ke dalam bingkai kamera.';
            $('#start-scan').disabled = true;
            $('#stop-scan').disabled = false;
        } catch (e) {
            scanNote.textContent = 'Kamera tidak dapat diakses: ' + e.message + '. Gunakan input token manual.';
        }
    });

    $('#stop-scan').addEventListener('click', async () => {
        if (!scanner) return;
        try { await scanner.stop(); scanner.clear(); } catch (e) { /* abaikan */ }
        scanner = null;
        idle.hidden = false;
        scanState.textContent = 'Belum aktif';
        scanState.className = 'badge badge-info';
        $('#start-scan').disabled = false;
        $('#stop-scan').disabled = true;
    });

    const initialToken = $('#manual-token').value.trim();
    if (initialToken) handleToken(initialToken);
})();
