/* Kios gerbang masuk */
(function () {
    let selectedSlot = null;

    const modal = $('#reserve-modal');
    const success = $('#success-modal');

    function renderSlots(slots) {
        slots.forEach(slot => {
            const el = $(`.slot[data-slot="${slot.number}"]`);
            if (!el) return;
            el.className = 'slot slot-' + slot.status;
            el.dataset.status = slot.status;
            el.disabled = slot.status !== 'kosong';
            const statusText = slot.status === 'kosong' ? 'Kosong, pilih untuk memesan'
                : slot.status === 'dipesan' ? 'Dipesan' : 'Penuh';
            el.setAttribute('aria-label', `Slot ${slot.number}, ${statusText}`);
            const label = $('.slot-status', el);
            if (label) {
                label.textContent = slot.status === 'kosong' ? 'Kosong · Pilih'
                    : slot.status === 'dipesan' ? 'Dipesan' : 'Penuh';
            }
        });

        const counts = slots.reduce((acc, s) => {
            acc[s.status] = (acc[s.status] || 0) + 1;
            return acc;
        }, { kosong: 0, dipesan: 0, terisi: 0 });

        $('#sum-kosong').textContent = counts.kosong;
        $('#sum-dipesan').textContent = counts.dipesan;
        $('#sum-terisi').textContent = counts.terisi;
    }

    async function refresh() {
        try {
            const res = await api.get('/api/slots');
            renderSlots(res.slots);
            $('#kios-conn').textContent = 'Sinkron ' + waktuSingkat();
        } catch (e) {
            $('#kios-conn').textContent = 'Koneksi terputus';
        }
    }

    $$('.slot').forEach(button => {
        button.addEventListener('click', () => {
            if (button.disabled) return;
            selectedSlot = button.dataset.slot;
            $('#modal-slot').textContent = selectedSlot;
            modal.hidden = false;
        });
    });

    $('#modal-cancel').addEventListener('click', () => { modal.hidden = true; selectedSlot = null; });

    $('#modal-confirm').addEventListener('click', async () => {
        if (!selectedSlot) return;
        const button = $('#modal-confirm');
        button.disabled = true;
        button.textContent = 'Memesan…';
        try {
            const res = await api.post('/api/tickets', { slot: selectedSlot });
            $('#success-token').textContent = res.ticket.token;
            $('#success-link').href = '/tiket/' + res.ticket.token;
            modal.hidden = true;
            success.hidden = false;
            toast('Slot ' + res.ticket.slot + ' berhasil dipesan.', 'success');
            refresh();
        } catch (e) {
            toast(e.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = 'Pesan';
        }
    });

    $('#success-close').addEventListener('click', () => { success.hidden = true; selectedSlot = null; refresh(); });
    refresh();
    setInterval(refresh, 1000);
})();
