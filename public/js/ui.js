/* Interaksi ringan: popup, pratinjau dokumen, nama otomatis, kirim suara. */
(function () {
    var meta = document.querySelector('meta[name=csrf-token]');
    var token = meta ? meta.content : '';

    function tutupan(dlg) {
        Array.prototype.forEach.call(dlg.querySelectorAll('[data-tutup]'), function (b) {
            b.addEventListener('click', function () { dlg.close(); });
        });
    }
    function kirimPost(url, data) {
        var body = new URLSearchParams(data);
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: body.toString()
        });
    }

    // Balasan server -> teks; status gagal diubah jadi pesan yang jelas (bukan halaman HTML mentah).
    function bacaTeks(r) {
        if (r.status === 401 || (r.redirected && /\/login(\?|$)/.test(r.url))) { throw new Error('Sesi Anda berakhir. Silakan login kembali.'); }
        if (r.status === 419) { throw new Error('Sesi telah habis. Muat ulang halaman, lalu coba lagi.'); }
        if (r.status === 429) { throw new Error('Terlalu banyak percobaan. Tunggu sekitar satu menit, lalu coba lagi.'); }
        if (r.status === 403) { throw new Error('Akun ini tidak punya akses untuk tindakan ini.'); }
        if (!r.ok) { throw new Error('Terjadi kesalahan di server. Silakan coba lagi.'); }
        return r.text();
    }
    window.musmaBacaTeks = bacaTeks;

    // Tabel responsif: tiap sel diberi label kolom (dipakai tampilan kartu di HP), termasuk baris yang dimuat belakangan.
    function labelTabel(t) {
        var judul = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
        Array.prototype.forEach.call(t.querySelectorAll('tbody tr'), function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) {
                if (!td.hasAttribute('data-label')) { td.setAttribute('data-label', td.colSpan > 1 ? '' : (judul[i] || '')); }
            });
        });
    }
    Array.prototype.forEach.call(document.querySelectorAll('table.tabel:not(.tetap)'), function (t) {
        labelTabel(t);
        if (window.MutationObserver) { new MutationObserver(function () { labelTabel(t); }).observe(t, { childList: true, subtree: true }); }
    });

    // Popup alur: terbuka otomatis sekali per sesi.
    var alur = document.getElementById('alur');
    if (alur && typeof alur.showModal === 'function') {
        tutupan(alur);
        Array.prototype.forEach.call(document.querySelectorAll('[data-buka-alur]'), function (b) {
            b.addEventListener('click', function () { alur.showModal(); });
        });
        try {
            if (!sessionStorage.getItem('alur-dibuka')) { sessionStorage.setItem('alur-dibuka', '1'); alur.showModal(); }
        } catch (e) { alur.showModal(); }
    }

    // Visi dan misi (POST visi-misi, balasan berupa potongan HTML).
    var vm = document.getElementById('visimisi');
    if (vm) {
        tutupan(vm);
        Array.prototype.forEach.call(document.querySelectorAll('.btn-visimisi'), function (b) {
            b.addEventListener('click', function () {
                var isi = document.getElementById('isi-visimisi');
                kirimPost(b.dataset.url, { id: b.dataset.id })
                    .then(bacaTeks)
                    .then(function (h) { isi.innerHTML = h; vm.showModal(); })
                    .catch(function (e) { isi.textContent = e.message; vm.showModal(); });
            });
        });
    }

    // Kirim suara (POST vote, balasan berupa teks pesan dari server).
    var kirim = document.getElementById('kirim-suara');
    var pesan = document.getElementById('pesan-vote');
    if (kirim && pesan) {
        tutupan(pesan);
        kirim.addEventListener('click', function () {
            var s = document.querySelector('input[data-pilih=smft]:checked');
            var b = document.querySelector('input[data-pilih=bpmft]:checked');
            function tampil(t, muat) {
                document.getElementById('isi-pesan-vote').textContent = t;
                if (muat) { pesan.addEventListener('close', function () { location.reload(); }, { once: true }); }
                pesan.showModal();
            }
            if (!s || !b) { tampil('Silahkan pilih salah satu calon ketua SMFT dan BPMFT'); return; }
            if (!confirm('Kirim pilihan ini? Suara tidak dapat diubah.')) { return; }
            kirim.disabled = true;
            kirimPost(kirim.dataset.url, { smft: s.value, bpmft: b.value })
                .then(bacaTeks)
                .then(function (t) { kirim.disabled = false; tampil(t, /^Vote Disimpan/.test(t)); })
                .catch(function (e) { kirim.disabled = false; tampil(e && e.message ? e.message : 'Terjadi kesalahan saat menyimpan vote. Silahkan coba lagi.'); });
        });
    }

    // Pratinjau dokumen dengan tombol Hapus.
    var file = document.querySelector('input[type=file][data-pratinjau]');
    var kotak = document.getElementById('pratinjau');
    if (file && kotak) {
        var gambar = kotak.querySelector('img');
        file.addEventListener('change', function () {
            var f = file.files && file.files[0];
            if (f && /^image\//.test(f.type)) { gambar.src = URL.createObjectURL(f); kotak.hidden = false; } else { kotak.hidden = true; }
        });
        kotak.querySelector('button').addEventListener('click', function () { file.value = ''; kotak.hidden = true; });
    }

    // Nama otomatis dari DPT (POST register/fetch, balasan teks).
    var nim = document.querySelector('input[data-nama-url]');
    var nama = document.getElementById('nama-otomatis');
    if (nim && nama) {
        var tunggu = null;
        nim.addEventListener('input', function () {
            clearTimeout(tunggu);
            var v = nim.value.replace(/\D/g, '');
            if (v.length < 10) { nama.value = ''; return; }
            tunggu = setTimeout(function () {
                kirimPost(nim.dataset.namaUrl, { query: v }).then(bacaTeks)
                    .then(function (t) { nama.value = t; })
                    .catch(function (e) { nama.value = ''; nama.placeholder = e.message; });
            }, 300);
        });
    }

    // Formulir calon: cari nama berdasarkan NIM.
    var cari = document.getElementById('nim');
    var daftar = document.getElementById('nimList');
    if (cari && daftar && cari.dataset.cari) {
        cari.addEventListener('input', function () {
            if (cari.value.length < 10) { daftar.innerHTML = ''; return; }
            kirimPost(cari.dataset.cari, { query: cari.value }).then(bacaTeks)
                .then(function (h) { daftar.innerHTML = h; })
                .catch(function (e) { daftar.textContent = e.message; });
        });
    }

    // Isi halaman utama muncul perlahan saat di-scroll. Tanpa JavaScript, atau bila pengguna
    // memilih "kurangi animasi" di perangkatnya, semua isi langsung tampil seperti biasa.
    var target = document.querySelectorAll('#tentang .judul-bagian, #tentang .sub-bagian, .dua-kartu > div, #evoting .judul-bagian, #evoting .sub-bagian, #evoting .hitung, #evoting .notif, .judul-jenis, .deret > .calon, .kaki');
    var hemat = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (target.length && 'IntersectionObserver' in window && !hemat) {
        Array.prototype.forEach.call(target, function (el) {
            el.classList.add('muncul');
            // Kartu yang sederet muncul bergantian, kiri ke kanan.
            var urutan = Array.prototype.indexOf.call(el.parentNode.children, el);
            if (el.parentNode.classList.contains('deret') || el.parentNode.classList.contains('dua-kartu')) {
                el.style.setProperty('--tunda', (urutan * 110) + 'ms');
            }
        });
        document.documentElement.classList.add('muncul-aktif');
        var pengamat = new IntersectionObserver(function (isi) {
            isi.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('terlihat'); pengamat.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
        Array.prototype.forEach.call(target, function (el) { pengamat.observe(el); });
    }
})();
