/* Pembungkus fetch untuk API SmartPark */
const api = {
    async raw(path, options = {}) {
        const response = await fetch(path, {
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            ...options,
        });

        let data;
        try {
            data = await response.json();
        } catch (e) {
            throw new Error('Server mengembalikan respons yang tidak valid.');
        }

        if (!response.ok) {
            const error = new Error(data.message || 'Permintaan gagal (' + response.status + ')');
            error.data = data;
            error.status = response.status;
            throw error;
        }
        return data;
    },

    async request(path, options = {}) {
        const data = await this.raw(path, options);
        if (data.ok === false) {
            const error = new Error(data.message || 'Permintaan ditolak server.');
            error.data = data;
            throw error;
        }
        return data;
    },

    get(path) { return this.request(path); },
    post(path, body = {}) { return this.request(path, { method: 'POST', body: JSON.stringify(body) }); },
    postRaw(path, body = {}) { return this.raw(path, { method: 'POST', body: JSON.stringify(body) }); },
    put(path, body = {}) { return this.request(path, { method: 'PUT', body: JSON.stringify(body) }); },
};
