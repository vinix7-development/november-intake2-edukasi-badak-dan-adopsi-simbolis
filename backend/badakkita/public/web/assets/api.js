/*
 * api.js -- satu-satunya tempat frontend ini bicara dengan API Laravel.
 *
 * Dipakai di kelas untuk tiga hal:
 *   1. Semua URL relatif ("/api/v1/..."), karena frontend dan API satu origin.
 *      Tidak ada CORS yang perlu diurus.
 *   2. Token Sanctum disimpan di localStorage dan dikirim sebagai header
 *      Authorization: Bearer <token>.
 *   3. Tiga keadaan yang selalu dilupakan -- loading, kosong, error --
 *      dibuat eksplisit lewat Api.state(el).
 */
(function (global) {
    'use strict';

    var BASE = '/api/v1';
    var TOKEN_KEY = 'badakkita_token';

    function getToken() {
        try {
            return localStorage.getItem(TOKEN_KEY);
        } catch (e) {
            return null;
        }
    }

    function setToken(value) {
        try {
            if (value) {
                localStorage.setItem(TOKEN_KEY, value);
            } else {
                localStorage.removeItem(TOKEN_KEY);
            }
        } catch (e) {
            /* localStorage bisa diblokir; abaikan saja */
        }
    }

    /**
     * Semua request lewat sini. Error dilempar sebagai objek yang seragam
     * supaya pemanggilnya tidak perlu menebak bentuknya.
     */
    async function request(method, path, body) {
        var headers = { Accept: 'application/json' };
        var token = getToken();

        if (token) {
            headers.Authorization = 'Bearer ' + token;
        }

        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        var response;

        try {
            response = await fetch(BASE + path, {
                method: method,
                headers: headers,
                body: body === undefined ? undefined : JSON.stringify(body)
            });
        } catch (e) {
            // Server mati, jaringan putus, DNS gagal -- belum ada respons apa pun.
            throw { status: 0, message: 'Tidak bisa menghubungi server. Pastikan API berjalan.', errors: {} };
        }

        var payload = null;

        try {
            payload = await response.json();
        } catch (e) {
            payload = null;
        }

        if (!response.ok) {
            throw {
                status: response.status,
                message: (payload && payload.message) || 'Permintaan gagal (HTTP ' + response.status + ').',
                errors: (payload && payload.errors) || {}
            };
        }

        return payload;
    }

    /**
     * Pembungkus tiga keadaan. Dipakai begini:
     *
     *   var ui = Api.state(document.querySelector('#daftar'));
     *   ui.loading();
     *   try {
     *       var res = await Api.get('/species');
     *       if (!res.data.length) return ui.empty('Belum ada data spesies.');
     *       el.innerHTML = res.data.map(kartu).join('');
     *   } catch (err) {
     *       ui.error(err);
     *   }
     */
    function state(element) {
        return {
            loading: function (text) {
                element.innerHTML = '<p class="state state--loading">' + (text || 'Memuat data...') + '</p>';
            },
            empty: function (text) {
                element.innerHTML = '<p class="state state--empty">' + (text || 'Belum ada data.') + '</p>';
            },
            error: function (err) {
                var message = (err && err.message) || 'Terjadi kesalahan.';
                element.innerHTML =
                    '<p class="state state--error"><strong>Gagal memuat.</strong><br>' +
                    escapeHtml(message) +
                    '</p>';
            }
        };
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function rupiah(amount) {
        var number = Number(amount) || 0;

        return 'Rp' + number.toLocaleString('id-ID');
    }

    function tanggal(value) {
        if (!value) {
            return '-';
        }

        var date = new Date(value);

        if (isNaN(date.getTime())) {
            return '-';
        }

        return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    global.Api = {
        get: function (path) {
            return request('GET', path);
        },
        post: function (path, body) {
            return request('POST', path, body === undefined ? {} : body);
        },
        patch: function (path, body) {
            return request('PATCH', path, body === undefined ? {} : body);
        },
        getToken: getToken,
        setToken: setToken,
        clearToken: function () {
            setToken(null);
        },
        isLoggedIn: function () {
            return !!getToken();
        },
        state: state,
        escapeHtml: escapeHtml,
        rupiah: rupiah,
        tanggal: tanggal
    };
})(window);
