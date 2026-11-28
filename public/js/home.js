/* Beranda: sinkronisasi ringkasan slot */
(function () {
    async function refresh() {
        try {
            const res = await api.get('/api/slots');
            const classes = { kosong: '', dipesan: 'reserved', terisi: 'occupied' };
            const emptySlots = res.slots.filter(slot => slot.status === 'kosong').length;
            const emptyCount = document.getElementById('home-empty-count');
            if (emptyCount) emptyCount.textContent = emptySlots;
            $$('#home-lot .mini-slot').forEach((el, index) => {
                const slot = res.slots[index];
                if (!slot) return;
                el.className = 'mini-slot ' + (classes[slot.status] || '');
                el.title = 'Slot ' + slot.number + ' — ' + slot.status;
            });
        } catch (e) { /* diamkan saat server belum aktif */ }
    }
    refresh();
    setInterval(refresh, 2000);
})();
