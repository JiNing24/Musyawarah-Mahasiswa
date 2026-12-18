@extends('layout')
@section('judul', 'Mahasiswa')
@section('isi')
<h1>Mahasiswa</h1>
<table class="tabel">
    <thead><tr><th>No</th><th>Nama</th><th>NIM</th><th>Prodi</th><th>Dokumen</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
    <tbody id="isi-mahasiswa"><tr><td colspan="8">Memuat...</td></tr></tbody>
</table>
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
    tbody.addEventListener('click', function (e) {
        var v = e.target.closest('.btn-open-verif'), h = e.target.closest('.btn-open-delete'),
            b = e.target.closest('.btn-batal-verif'), r = e.target.closest('.btn-reset-sandi');
        if (v && confirm('Verifikasi mahasiswa ini?')) { kirim('/admin/mahasiswa/verif/' + v.dataset.id, 'PUT').then(muat); }
        if (h && confirm('Hapus pendaftaran ini? Mahasiswa harus mendaftar ulang.')) { kirim('/admin/mahasiswa/delete/' + h.dataset.id, 'DELETE').then(muat); }
        if (b && confirm('Batalkan verifikasi mahasiswa ini? Statusnya kembali "terdaftar" dan perlu diverifikasi ulang.')) {
            kirim('/admin/mahasiswa/batal-verif/' + b.dataset.id, 'PUT').then(tampilkan).then(muat);
        }
        if (r && confirm('Reset sandi NIM ' + r.dataset.nim + ' menjadi NIM-nya sendiri? Pastikan pemilik akun sudah dicek identitasnya.')) {
            kirim('/admin/mahasiswa/reset-sandi/' + r.dataset.id, 'PUT').then(tampilkan);
        }
    });
    muat();
});
</script>
@endsection
