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

    // Foto KTM dari kamera HP sering 3-8 MB, padahal batas unggah 2 MB. Foto besar dikecilkan otomatis
    // (sisi terpanjang maks. 1800 px, JPEG) sebelum dikirim; tulisan di KTM tetap terbaca.
    var BATAS = 2 * 1024 * 1024, AMAN = 1.5 * 1024 * 1024;
    function ukuran(b) { return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.round(b / 1024) + ' KB'; }
    function jadiBlob(kanvas, mutu) { return new Promise(function (ok) { kanvas.toBlob(ok, 'image/jpeg', mutu); }); }
    function kecilkanFoto(f) {
        return new Promise(function (ok, gagal) {
            var img = new Image(), alamat = URL.createObjectURL(f);
            img.onload = function () {
                URL.revokeObjectURL(alamat);
                var coba = [[1800, 0.85], [1600, 0.78], [1280, 0.72]], i = 0;
                (function lanjut() {
                    var sisi = coba[i][0], skala = Math.min(1, sisi / Math.max(img.naturalWidth, img.naturalHeight));
                    var k = document.createElement('canvas');
                    k.width = Math.round(img.naturalWidth * skala); k.height = Math.round(img.naturalHeight * skala);
                    var c = k.getContext('2d'); c.fillStyle = '#fff'; c.fillRect(0, 0, k.width, k.height); c.drawImage(img, 0, 0, k.width, k.height);
                    jadiBlob(k, coba[i][1]).then(function (b) {
                        if (b && (b.size <= AMAN || i === coba.length - 1)) { ok(b); } else { i++; lanjut(); }
                    });
                })();
            };
            img.onerror = function () { URL.revokeObjectURL(alamat); gagal(new Error('Foto tidak bisa dibaca.')); };
            img.src = alamat;
        });
    }
    Array.prototype.forEach.call(document.querySelectorAll('input[type=file][data-kecilkan]'), function (inp) {
        var form = inp.form, tombol = form ? form.querySelectorAll('button[type=submit], button:not([type])') : [];
        var info = document.createElement('small'); info.className = 'info-foto'; info.setAttribute('aria-live', 'polite');
        inp.insertAdjacentElement('afterend', info);
        function sibuk(ya) { Array.prototype.forEach.call(tombol, function (b) { b.disabled = ya; }); }
        inp.addEventListener('change', function () {
            var f = inp.files && inp.files[0];
            info.textContent = ''; info.classList.remove('galat');
            if (!f || !/^image\/(jpeg|png)$/.test(f.type) || f.size <= AMAN) { return; }
            if (typeof DataTransfer === 'undefined' || !window.HTMLCanvasElement) {
                if (f.size > BATAS) { info.textContent = 'Foto terlalu besar (' + ukuran(f.size) + '). Maksimal 2 MB: foto ulang KTM atau kirim tangkapan layarnya.'; info.classList.add('galat'); inp.value = ''; }
                return;
            }
            sibuk(true); info.textContent = 'Mengecilkan foto...';
            kecilkanFoto(f).then(function (b) {
                var baru = new File([b], (f.name.replace(/\.[^.]+$/, '') || 'ktm') + '.jpg', { type: 'image/jpeg' });
                var dt = new DataTransfer(); dt.items.add(baru); inp.files = dt.files;
                info.textContent = 'Foto dikecilkan otomatis: ' + ukuran(f.size) + ' menjadi ' + ukuran(baru.size) + '.';
                if (baru.size > BATAS) { info.textContent = 'Foto masih terlalu besar. Coba kirim tangkapan layar KTM.'; info.classList.add('galat'); inp.value = ''; }
            }).catch(function () {
                if (f.size > BATAS) { info.textContent = 'Foto terlalu besar (' + ukuran(f.size) + '). Maksimal 2 MB.'; info.classList.add('galat'); inp.value = ''; }
                else { info.textContent = ''; }
            }).then(function () { sibuk(false); });
        });
    });

    // Nama otomatis dari DPT (POST register/fetch, balasan teks).
    // Sinyal lambat: tiap ketikan memicu pengecekan, dan balasan bisa datang tidak berurutan. Hanya balasan
    // untuk NIM yang terakhir diketik yang dipakai, supaya balasan lama (mis. 10 digit pertama dari NIM
    // 12 digit: "tidak ditemukan") tidak menimpa hasil yang benar. Bila koneksi putus, dicoba ulang sekali.
    var nim = document.querySelector('input[data-nama-url]');
    var nama = document.getElementById('nama-otomatis');
    if (nim && nama) {
        var tunggu = null, urutanCek = 0, hasilCek = {}, petunjuk = nama.placeholder;
        var tampilNama = function (teks, ket) { nama.value = teks; nama.placeholder = ket || petunjuk; };
        var cekNama = function (ulang) {
            clearTimeout(tunggu);
            var v = nim.value.replace(/\D/g, ''), ke = ++urutanCek;
            if (v.length < 10 || v.length > 12) { tampilNama(''); return; }
            if (hasilCek[v]) { tampilNama(hasilCek[v]); return; }
            tampilNama('', 'Mengecek NIM...');
            tunggu = setTimeout(function () {
                kirimPost(nim.dataset.namaUrl, { query: v }).then(bacaTeks)
                    .then(function (t) { if (ke !== urutanCek) { return; } hasilCek[v] = t; tampilNama(t); })
                    .catch(function (e) {
                        if (ke !== urutanCek) { return; }
                        // fetch yang gagal karena jaringan -> TypeError; balasan server yang gagal -> Error berpesan.
                        if (e instanceof TypeError) {
                            if (!ulang) { cekNama(true); return; }
                            tampilNama('', 'Koneksi lambat, nama belum bisa dicek. Pendaftaran tetap bisa dikirim.');
                            return;
                        }
                        tampilNama('', e.message);
                    });
            }, ulang ? 1500 : 350);
        };
        nim.addEventListener('input', function () { cekNama(false); });
        nim.addEventListener('change', function () { cekNama(false); });
        // Kembali ke formulir setelah ada pesan kesalahan: NIM masih terisi, nama dicek lagi.
        if (nim.value) { cekNama(false); }
    }

    // Formulir berfoto dikirim sekali saja: di sinyal lambat, tombol yang ditekan dua kali membuat
    // pendaftaran kedua dibalas "NIM telah terdaftar" padahal yang pertama berhasil.
    Array.prototype.forEach.call(document.querySelectorAll('form[data-kirim-sekali]'), function (f) {
        var tombol = f.querySelectorAll('button[type=submit], button:not([type])');
        f.addEventListener('submit', function (ev) {
            if (f.dataset.terkirim) { ev.preventDefault(); return; }
            f.dataset.terkirim = '1';
            Array.prototype.forEach.call(tombol, function (b) { b.dataset.teks = b.textContent; b.textContent = 'Mengirim...'; b.disabled = true; });
        });
        // Tombol "kembali" di browser memulihkan halaman dari cache: aktifkan lagi tombolnya.
        window.addEventListener('pageshow', function () {
            delete f.dataset.terkirim;
            Array.prototype.forEach.call(tombol, function (b) { if (b.dataset.teks) { b.textContent = b.dataset.teks; } b.disabled = false; });
        });
    });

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
