@extends('layout')
@section('judul', 'Mahasiswa')
@section('isi')
@php($superadmin = auth()->user()->hasRole('superadmin'))
<h1>Mahasiswa</h1>
{{-- Untuk semua panitia: rekap jumlah terverifikasi per hari selama masa registrasi. --}}
<div class="ekspor-harian">
    <a class="btn garis" href="{{ url('admin/mahasiswa/ekspor-harian') }}">Ekspor rekap verifikasi harian (Excel)</a>
    <span class="hint">Jumlah pendaftar yang diverifikasi tiap hari, 31 Desember sampai 4 Januari, beserta rinciannya.</span>
</div>
@if ($superadmin)
{{-- Otoritas superadmin: verifikasi tanpa bergantung pada admin, dan unduh daftar pemilih. --}}
<section class="alat-superadmin" aria-label="Alat superadmin">
    <div class="aksi">
        <button type="button" id="btn-impor">Impor daftar NIM</button>
        <a class="btn garis" href="{{ url('admin/mahasiswa/ekspor') }}">Ekspor pemilih (Excel)</a>
        <button type="button" class="garis" id="btn-pilih-semua">Pilih semua yang belum dicek</button>
        <button type="button" id="btn-verif-terpilih" disabled>Verifikasi yang dipilih (<span id="jumlah-terpilih">0</span>)</button>
    </div>
    <p class="hint">Khusus superadmin. Ekspor berisi NIM, nama, prodi, dan status pemilih, tanpa pilihan calon.</p>
</section>
@endif
<table class="tabel">
    <thead><tr>@if ($superadmin)<th>Pilih</th>@endif<th>No</th><th>Nama</th><th>NIM</th><th>Prodi</th><th>Dokumen</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
    <tbody id="isi-mahasiswa"><tr><td colspan="{{ $superadmin ? 9 : 8 }}">Memuat...</td></tr></tbody>
</table>

{{-- Tolak dengan alasan: mahasiswa melihat alasannya saat login lalu mengunggah ulang dokumen. --}}
<dialog id="dialog-tolak" class="dialog-tolak" aria-labelledby="judul-tolak">
    <form id="form-tolak">
        <h2 id="judul-tolak">Tolak pendaftaran <span id="tolak-nim"></span></h2>
        <p class="hint">Alasan ini dilihat mahasiswa saat login, lalu ia bisa mengunggah ulang dokumennya.</p>
        <fieldset class="pilihan-alasan">
            <legend>Alasan penolakan</legend>
            @foreach (['Foto buram atau tidak terbaca', 'Bukan KTM/KRM/UKT', 'Nama atau NIM tidak cocok', 'Dokumen milik orang lain'] as $alasan)
                <label><input type="radio" name="alasan" value="{{ $alasan }}" required> {{ $alasan }}</label>
            @endforeach
            <label><input type="radio" name="alasan" value="lainnya"> Lainnya</label>
            <textarea name="alasan_lain" rows="2" maxlength="200" placeholder="Tulis alasan singkat" aria-label="Alasan lainnya" hidden></textarea>
        </fieldset>
        <div class="aksi aksi-form"><button type="submit">Tolak pendaftaran</button><button type="button" class="garis" data-tutup>Batal</button></div>
    </form>
</dialog>
@if ($superadmin)
{{-- Impor dua langkah: periksa file dulu, verifikasi baru berjalan setelah dikonfirmasi. --}}
<dialog id="dialog-impor" class="dialog-tolak dialog-impor" aria-labelledby="judul-impor">
    <form id="form-impor">
        <h2 id="judul-impor">Impor daftar NIM</h2>
        <p class="hint">Unggah file .xlsx atau .csv (maks. 2 MB). NIM 10 digit dibaca dari kolom mana pun. Belum ada yang diubah sampai Anda menekan tombol verifikasi.</p>
        <label class="pilih-berkas">File daftar NIM <input type="file" name="berkas" accept=".xlsx,.csv" required></label>
        <div id="hasil-impor" class="hasil-impor" hidden></div>
        <div class="aksi aksi-form">
            <button type="submit" id="btn-periksa">Periksa file</button>
            <button type="button" id="btn-jalankan-impor" hidden>Verifikasi</button>
            <button type="button" class="garis" data-tutup>Batal</button>
        </div>
    </form>
</dialog>
@endif
@endsection
@section('skrip')
<script>
// Tunggu ui.js (defer) selesai dimuat, karena memakai window.musmaBacaTeks.
document.addEventListener('DOMContentLoaded', function () {
    var token = document.querySelector('meta[name=csrf-token]').content;
    var tbody = document.getElementById('isi-mahasiswa');
    var kolom = document.querySelectorAll('.tabel thead th').length;
    function muat() {
        fetch('/admin/mahasiswa/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(window.musmaBacaTeks)
            .then(function (h) { tbody.innerHTML = h || '<tr><td colspan="' + kolom + '">Belum ada pendaftar.</td></tr>'; })
            .catch(function (e) { tbody.innerHTML = '<tr><td colspan="' + kolom + '"></td></tr>'; tbody.querySelector('td').textContent = e.message; });
    }
    function kirim(url, metode) {
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'X-HTTP-Method-Override': metode, 'Content-Type': 'application/x-www-form-urlencoded' }, body: '_method=' + metode })
            .then(function (r) {
                if (r.status === 422) { return r.text().then(function (t) { alert(t); }); }
                return window.musmaBacaTeks(r);
            })
            .catch(function (e) { alert(e.message); });
    }
    function tampilkan(t) { if (t) { alert(t); } }

    var dialog = document.getElementById('dialog-tolak'), formTolak = document.getElementById('form-tolak'), idTolak = null;
    var lain = formTolak.elements.alasan_lain;
    formTolak.addEventListener('change', function () {
        var pilih = formTolak.querySelector('input[name=alasan]:checked');
        lain.hidden = !(pilih && pilih.value === 'lainnya');
        lain.required = !lain.hidden;
        if (!lain.hidden) { lain.focus(); }
    });
    dialog.querySelector('[data-tutup]').addEventListener('click', function () { dialog.close(); });
    formTolak.addEventListener('submit', function (e) {
        e.preventDefault();
        var pilih = formTolak.querySelector('input[name=alasan]:checked');
        var alasan = pilih.value === 'lainnya' ? lain.value.trim() : pilih.value;
        if (!alasan) { lain.focus(); return; }
        fetch('/admin/mahasiswa/tolak/' + idTolak, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_method=PUT&alasan=' + encodeURIComponent(alasan)
        }).then(function (r) {
            if (r.status === 422) {
                return r.text().then(function (t) { try { t = JSON.parse(t).message; } catch (x) {} alert(t); });
            }
            return window.musmaBacaTeks(r).then(function (t) { dialog.close(); tampilkan(t); muat(); });
        }).catch(function (x) { alert(x.message); });
    });
    tbody.addEventListener('click', function (e) {
        var v = e.target.closest('.btn-open-verif'), h = e.target.closest('.btn-open-delete'),
            b = e.target.closest('.btn-batal-verif'), r = e.target.closest('.btn-reset-sandi'), t = e.target.closest('.btn-tolak');
        if (t) {
            idTolak = t.dataset.id;
            formTolak.reset(); lain.hidden = true; lain.required = false;
            document.getElementById('tolak-nim').textContent = t.dataset.nim;
            dialog.showModal();
        }
        if (v && confirm('Verifikasi mahasiswa ini?')) { kirim('/admin/mahasiswa/verif/' + v.dataset.id, 'PUT').then(muat); }
        if (h && confirm('Hapus pendaftaran ini? Mahasiswa harus mendaftar ulang.')) { kirim('/admin/mahasiswa/delete/' + h.dataset.id, 'DELETE').then(muat); }
        if (b && confirm('Batalkan verifikasi mahasiswa ini? Statusnya kembali "terdaftar" dan perlu diverifikasi ulang.')) {
            kirim('/admin/mahasiswa/batal-verif/' + b.dataset.id, 'PUT').then(tampilkan).then(muat);
        }
        if (r && confirm('Reset sandi NIM ' + r.dataset.nim + ' menjadi 0000? Pastikan pemilik akun sudah dicek identitasnya.')) {
            kirim('/admin/mahasiswa/reset-sandi/' + r.dataset.id, 'PUT').then(tampilkan);
        }
    });
    muat();

    // ---- Otoritas superadmin: verifikasi massal dan impor daftar NIM ----
    var tombolVerif = document.getElementById('btn-verif-terpilih');
    if (!tombolVerif) { return; }
    var jumlahTerpilih = document.getElementById('jumlah-terpilih');
    function terpilih() { return Array.prototype.slice.call(tbody.querySelectorAll('.pilih-mhs:checked')); }
    function perbaruiJumlah() { var n = terpilih().length; jumlahTerpilih.textContent = n; tombolVerif.disabled = n === 0; }
    tbody.addEventListener('change', function (e) { if (e.target.classList.contains('pilih-mhs')) { perbaruiJumlah(); } });
    var muatAsli = muat;
    muat = function () { muatAsli(); tombolVerif.disabled = true; jumlahTerpilih.textContent = 0; };
    document.getElementById('btn-pilih-semua').addEventListener('click', function () {
        Array.prototype.forEach.call(tbody.querySelectorAll('.pilih-mhs'), function (c) { c.checked = c.dataset.ditolak !== '1'; });
        perbaruiJumlah();
    });
    tombolVerif.addEventListener('click', function () {
        var ids = terpilih().map(function (c) { return c.value; });
        if (!ids.length || !confirm('Verifikasi ' + ids.length + ' pendaftar yang dipilih? Pastikan data mereka sudah dicek.')) { return; }
        var isi = '_method=PUT&' + ids.map(function (id) { return 'ids[]=' + encodeURIComponent(id); }).join('&');
        fetch('/admin/mahasiswa/verif-massal', { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' }, body: isi })
            .then(window.musmaBacaTeks).then(function (t) { tampilkan(t); muat(); })
            .catch(function (x) { alert(x.message); });
    });

    var dImpor = document.getElementById('dialog-impor'), fImpor = document.getElementById('form-impor');
    var hasil = document.getElementById('hasil-impor'), tPeriksa = document.getElementById('btn-periksa'), tJalankan = document.getElementById('btn-jalankan-impor');
    var nimCocok = [];
    function aturUlangImpor() { fImpor.reset(); hasil.hidden = true; hasil.textContent = ''; tJalankan.hidden = true; tPeriksa.hidden = false; nimCocok = []; }
    document.getElementById('btn-impor').addEventListener('click', function () { aturUlangImpor(); dImpor.showModal(); });
    dImpor.querySelector('[data-tutup]').addEventListener('click', function () { dImpor.close(); });
    fImpor.elements.berkas.addEventListener('change', function () { hasil.hidden = true; tJalankan.hidden = true; tPeriksa.hidden = false; });
    function kelompok(judul, isi, terbuka) {
        var d = document.createElement('details'), s = document.createElement('summary'), ul = document.createElement('ul');
        s.textContent = judul + ' (' + isi.length + ')';
        d.appendChild(s);
        isi.forEach(function (baris) { var li = document.createElement('li'); li.textContent = baris; ul.appendChild(li); });
        if (isi.length) { d.appendChild(ul); } else { d.classList.add('kosong'); }
        d.open = !!terbuka && isi.length > 0 && isi.length <= 30;
        return d;
    }
    fImpor.addEventListener('submit', function (e) {
        e.preventDefault();
        var data = new FormData(fImpor);
        tPeriksa.disabled = true;
        fetch('/admin/mahasiswa/impor', { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: data })
            .then(function (r) {
                return r.json().catch(function () { return { message: 'Server tidak merespons dengan benar (kode ' + r.status + ').' }; })
                    .then(function (j) { if (!r.ok) { throw new Error(j.message || 'File tidak bisa diproses.'); } return j; });
            })
            .then(function (j) {
                nimCocok = j.cocok.map(function (c) { return c.nim; });
                hasil.textContent = '';
                hasil.appendChild(kelompok('Akan diverifikasi', j.cocok.map(function (c) { return c.nim + ' — ' + c.nama; }), true));
                hasil.appendChild(kelompok('Dilewati', j.dilewati.map(function (c) { return c.nim + ' — ' + c.nama + ' (' + c.alasan + ')'; })));
                hasil.appendChild(kelompok('Belum mendaftar (tidak diubah)', j.belum_daftar));
                hasil.appendChild(kelompok('Tidak ada di DPT (tidak diubah)', j.tidak_dikenal));
                hasil.hidden = false;
                tPeriksa.hidden = nimCocok.length > 0;
                tJalankan.hidden = nimCocok.length === 0;
                tJalankan.textContent = 'Verifikasi ' + nimCocok.length + ' pendaftar';
            })
            .catch(function (x) { hasil.hidden = false; hasil.textContent = x.message; })
            .then(function () { tPeriksa.disabled = false; });
    });
    tJalankan.addEventListener('click', function () {
        if (!nimCocok.length) { return; }
        tJalankan.disabled = true;
        var isi = '_method=PUT&' + nimCocok.map(function (n) { return 'nim[]=' + n; }).join('&');
        fetch('/admin/mahasiswa/impor', { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/x-www-form-urlencoded' }, body: isi })
            .then(window.musmaBacaTeks).then(function (t) { dImpor.close(); tampilkan(t); muat(); })
            .catch(function (x) { alert(x.message); })
            .then(function () { tJalankan.disabled = false; });
    });
});
</script>
@endsection
