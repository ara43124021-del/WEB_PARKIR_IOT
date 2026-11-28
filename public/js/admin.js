/* Dashboard admin */
(function () {
    const page = window.adminPage || 'dashboard';

    async function refreshDashboard() {
        try {
            const [statsRes, slotsRes, deviceRes] = await Promise.all([
                api.get('/api/stats'),
                api.get('/api/slots'),
                api.get('/api/device/status'),
            ]);

            const s = statsRes.stats;
            const values = {
                '.admin-stat:nth-child(1) strong': s.slots.kosong,
                '.admin-stat:nth-child(2) strong': s.slots.dipesan,
                '.admin-stat:nth-child(3) strong': s.slots.terisi,
            };
            Object.entries(values).forEach(([selector, value]) => {
                const el = $(selector);
                if (el) el.textContent = value;
            });
            const revenue = $$('.admin-stat')[3]?.querySelector('strong');
            if (revenue) revenue.textContent = rupiah(s.revenue.today);

            slotsRes.slots.forEach(slot => {
                const target = $$('.admin-slot').find(node => $('strong', node)?.textContent === slot.number);
                if (target) {
                    target.className = 'admin-slot slot-' + slot.status;
                    const small = $('small', target);
                    if (small) small.textContent = statusMeta(slot.status).label;
                }
            });

            const device = deviceRes;
            const badge = $('#device-badge');
            if (badge) {
                badge.className = 'badge badge-' + (device.online ? 'success' : 'danger');
                badge.textContent = device.online ? 'Online' : 'Offline';
            }
            const pill = $('#device-pill');
            if (pill) {
                pill.textContent = device.online ? 'Perangkat: Online' : 'Perangkat: Offline';
                const statusPill = pill.closest('.live-pill');
                if (statusPill) {
                    statusPill.classList.toggle('is-online', device.online);
                    statusPill.classList.toggle('is-offline', !device.online);
                }
            }
            $('#device-sync').textContent = device.last_sync_label || 'Belum ada data';
            $('#gate-in').textContent = device.gate.in.toUpperCase();
            $('#gate-out').textContent = device.gate.out.toUpperCase();
            $('#gate-pending').textContent = device.pending_out ? 'Ya' : 'Tidak';
        } catch (e) { /* server belum siap */ }
    }

    function ticketRow(t) {
        const paidOrNot = t.status === 'menunggu_bayar'
            ? `<button type="button" class="btn btn-primary btn-xs pay-btn" data-id="${t.id}">✓ Konfirmasi Lunas</button>`
            : `<a href="/tiket/${encodeURIComponent(t.token)}" class="table-link">Lihat struk</a>`;
        return `<tr data-status="${escapeHtml(t.status)}">
            <td><code>${escapeHtml(t.token)}</code></td>
            <td><strong>${escapeHtml(t.slot)}</strong></td>
            <td>${escapeHtml(t.entry_at_label || '—')}</td>
            <td>${escapeHtml(t.exit_at || '—')}</td>
            <td>${escapeHtml(t.duration_label || '—')}</td>
            <td>${t.amount ? escapeHtml(t.amount_label) : '—'}</td>
            <td><span class="badge badge-${statusMeta(t.status).class}">${escapeHtml(t.status_label)}</span></td>
            <td>${paidOrNot}</td>
        </tr>`;
    }

    function bindPayButtons() {
        $$('.pay-btn').forEach(button => {
            button.onclick = async () => {
                button.disabled = true;
                button.textContent = 'Memproses…';
                try {
                    const res = await api.post('/api/tickets/' + button.dataset.id + '/pay');
                    toast(res.message, 'success');
                    await refreshTickets();
                } catch (e) {
                    toast(e.message, 'error');
                    button.disabled = false;
                    button.textContent = '✓ Konfirmasi Lunas';
                }
            };
        });
    }

    async function refreshTickets() {
        try {
            const res = await api.get('/api/tickets');
            const body = $('#tickets-body');
            if (!body) return;
            if (!res.tickets.length) {
                body.innerHTML = '<tr><td colspan="8" class="table-empty">Belum ada tiket.</td></tr>';
                return;
            }
            body.innerHTML = res.tickets.map(ticketRow).join('');
            bindPayButtons();
            applyFilter();
        } catch (e) { /* server belum siap */ }
    }

    function applyFilter() {
        const active = $('.filter-chip.active')?.dataset.filter || 'all';
        $$('#tickets-body tr').forEach(row => {
            row.hidden = active !== 'all' && row.dataset.status !== active;
        });
    }

    $$('.filter-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            $$('.filter-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            applyFilter();
        });
    });

    const form = $('#settings-form');
    if (form) {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const status = $('#settings-status');
            status.textContent = 'Menyimpan…';
            try {
                const res = await api.put('/api/settings', {
                    tarif_jam_pertama: Number($('#tarif_jam_pertama').value),
                    tarif_jam_berikutnya: Number($('#tarif_jam_berikutnya').value),
                    batas_pesan_menit: Number($('#batas_pesan_menit').value),
                });
                status.textContent = res.message;
                toast(res.message, 'success');
            } catch (e) {
                status.textContent = e.message;
                toast(e.message, 'error');
            }
        });
    }

    if (page === 'dashboard') {
        refreshDashboard();
        setInterval(refreshDashboard, 2000);
    }

    if (page === 'tickets') {
        bindPayButtons();
        refreshTickets();
        setInterval(refreshTickets, 3000);
    }
})();
