@extends('layout')
@section('judul', 'Tambah calon')
@section('isi')
<h1>Tambah calon</h1>
<div class="card">
<form action="/admin/calon/store" method="post" enctype="multipart/form-data" class="form">
    @csrf 
    <label>NIM <input name="nim" id="nim" value="{{ old('nim') }}" inputmode="numeric" placeholder="NIM mahasiswa" data-cari="{{ route('calon.fetch') }}" required></label>
    <div id="nimList" class="hint"></div>
    <label>Nama panggilan <input name="nama_panggilan" value="{{ old('nama_panggilan', $calon->nama_panggilan ?? '') }}" required></label>
    <label>Visi <textarea name="visi" rows="6" required>{{ old('visi', $calon->visi ?? '') }}</textarea></label>
    <label>Misi <textarea name="misi" rows="6" required>{{ old('misi', $calon->misi ?? '') }}</textarea></label>
    <label>Jenis calon
        <select name="jenis_calon" required>
            @foreach (['SMFT', 'BPMFT'] as $j)
                <option value="{{ $j }}" @selected(old('jenis_calon', $calon->jenis_calon ?? '') === $j)>{{ $j }}</option>
            @endforeach
        </select>
    </label>
    <label>Foto (maks. 2 MB) <input type="file" name="photo_url" accept="image/*" @if(! isset($calon)) required @endif></label>
    <div class="aksi aksi-form"><button type="submit">Simpan</button><a class="btn garis" href="{{ url('admin/calon') }}">Batal</a></div>
</form>
</div>
@endsection
