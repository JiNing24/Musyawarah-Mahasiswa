@extends('layout')
@section('judul', 'Role')
@section('isi')
<h1>Role user</h1>
<table class="tabel">
    <thead><tr><th>Nama</th><th>NIM</th><th>Status</th><th>Tanggal verifikasi</th><th>Role</th></tr></thead>
    <tbody>
    @foreach ($mahasiswa as $item)
        <tr>
            <td>{{ $item->name }}</td><td>{{ $item->nim }}</td><td>{{ ['terdaftar' => 'Terdaftar', 'terverifikasi' => 'Terverifikasi', 'voted' => 'Sudah memilih'][$item->status] ?? ($item->status ?: '-') }}</td><td>{{ $item->verified_at ?: '-' }}</td>
            <td>
                <select name="role_id" class="roleSelect" data-id="{{ $item->model_id }}" aria-label="Role {{ $item->nim }}">
                    @foreach ($role as $r)
                        <option value="{{ $r->id }}" @selected($r->id == $item->role_id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
@section('skrip')
<script>
document.querySelectorAll('.roleSelect').forEach(function (s) {
    s.addEventListener('change', function () {
        fetch('/admin/role/update/' + s.dataset.id, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_method=PUT&role_id=' + encodeURIComponent(s.value)
        }).then(function (r) { alert(r.ok ? 'Role diperbarui' : 'Gagal memperbarui role'); });
    });
});
</script>
@endsection
