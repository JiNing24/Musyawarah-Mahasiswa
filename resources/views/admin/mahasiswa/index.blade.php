@extends('layout')
@section('judul', 'Mahasiswa')
@section('isi')
<h1>Mahasiswa</h1>
<table class="tabel">
    <thead><tr><th>No</th><th>Nama</th><th>NIM</th><th>Prodi</th><th>Dokumen</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
    <tbody id="isi-mahasiswa"><tr><td colspan="8">Memuat...</td></tr></tbody>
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
@endsection
@section('skrip')
<script>
// Tunggu ui.js (defer) selesai dimuat, karena memakai window.musmaBacaTeks.
document.addEventListener('DOMContentLoaded', function () {
    var token = document.querySelector('meta[name=csrf-token]').content;
    var tbody = document.getElementById('isi-mahasiswa');
    function muat() {
        fetch('/admin/mahasiswa/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(window.musmaBacaTeks)
            .then(function (h) { tbody.innerHTML = h || '<tr><td colspan="8">Belum ada pendaftar.</td></tr>'; })
            .catch(function (e) { tbody.innerHTML = '<tr><td colspan="8"></td></tr>'; tbody.querySelector('td').textContent = e.message; });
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
});
</script>
@endsection
