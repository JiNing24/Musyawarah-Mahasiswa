@extends('layout')
@section('judul', 'Calon')
@section('isi')
<h1>Calon</h1>
@php $kelola = auth()->user()->hasRole('superadmin'); @endphp
@if ($kelola)<p><a class="btn" href="{{ url('admin/calon/create') }}">Tambah calon</a></p>@else<p class="hint">Calon hanya dapat ditambah dan diubah oleh superadmin.</p>@endif
<table class="tabel">
    <thead><tr><th>Foto</th><th>Nama panggilan</th><th>Jenis</th><th>NIM</th>@if ($kelola)<th>Aksi</th>@endif</tr></thead>
    <tbody>
    @forelse ($calon as $c)
        <tr>
            <td>@if (\Illuminate\Support\Facades\Storage::disk('public')->exists($c->photo_url))<img src="{{ asset('storage/'.$c->photo_url) }}" alt="Foto {{ $c->nama_panggilan }}">@endif</td>
            <td>{{ $c->nama_panggilan }}</td><td>{{ $c->jenis_calon }}</td><td>{{ optional($c->user)->nim }}</td>
            @if ($kelola)
            <td>
                <a class="btn garis kecil" href="{{ url('admin/calon/edit/'.$c->id) }}">Ubah</a>
                <form action="{{ url('admin/calon/delete/'.$c->id) }}" method="post" style="display:inline" onsubmit="return confirm('Hapus calon ini?')">@csrf @method('DELETE')<button class="garis kecil" type="submit">Hapus</button></form>
            </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $kelola ? 5 : 4 }}">Belum ada calon.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
