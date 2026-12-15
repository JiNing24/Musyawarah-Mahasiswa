/* Hitung mundur: memakai jam SERVER (data-sekarang) sebagai acuan, bukan jam perangkat. */
(function () {
    var daftar = document.querySelectorAll('[data-hitung]');
    function dua(n) { return n < 10 ? '0' + n : '' + n; }

    Array.prototype.forEach.call(daftar, function (el) {
        var target = Date.parse(el.getAttribute('data-target'));
        var server = Date.parse(el.getAttribute('data-sekarang'));
        if (isNaN(target) || isNaN(server)) { return; }
        var selisih = server - Date.now(); // koreksi jam perangkat

        function isi(u, v) {
            var n = el.querySelector('[data-u="' + u + '"]');
            if (n) { n.textContent = v; }
        }

        function tik() {
            var s = Math.max(0, Math.floor((target - (Date.now() + selisih)) / 1000));
            isi('d', s >= 86400 ? Math.floor(s / 86400) : 0);
            isi('h', dua(Math.floor((s % 86400) / 3600)));
            isi('m', dua(Math.floor((s % 3600) / 60)));
            isi('s', dua(s % 60));

            if (s <= 0) {
                // Tahap berganti: muat ulang sekali agar halaman mengikuti fase baru.
                var kunci = 'hitung-muat-' + el.getAttribute('data-target');
                try {
                    if (!sessionStorage.getItem(kunci)) {
                        sessionStorage.setItem(kunci, '1');
                        setTimeout(function () { location.reload(); }, 1500);
                    }
                } catch (e) { /* penyimpanan dimatikan: abaikan */ }
                return;
            }
            setTimeout(tik, 1000 - (Date.now() % 1000));
        }
        tik();
    });
})();
