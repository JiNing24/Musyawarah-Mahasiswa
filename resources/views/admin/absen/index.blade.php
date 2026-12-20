@extends('layout')
@section('judul', 'Absen')
@section('isi')
<h1>Absen pemilih</h1>
<table class="tabel">
    <thead><tr><th>NIM</th><th>Nama</th><th>Prodi</th><th>SMFT</th><th>BPMFT</th><th>Waktu memilih</th>@if (auth()->user()->hasRole('superadmin|admin'))<th>Aksi</th>@endif</tr></thead>
    <tbody>
    @forelse ($absen as $a)
        <tr>
            <td>{{ $a['nim'] }}</td><td>{{ $a['name'] }}</td><td>{{ $a['nama_prodi'] }}</td>
            <td>{{ $a['smft'] ?? '-' }}</td><td>{{ $a['bpmft'] ?? '-' }}</td><td>{{ $a['waktu_memilih'] }}</td>
            @if (auth()->user()->hasRole('superadmin|admin'))
                <td><div class="aksi"><form action="{{ url('admin/absen/reset/'.$a['mahasiswa_id']) }}" method="post" onsubmit="return confirm('Reset suara mahasiswa ini?')">@csrf @method('DELETE')<button class="garis" type="submit">Reset</button></form></div></td>
            @endif
        </tr>
    @empty
        <tr><td colspan="7">Belum ada yang memilih.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
