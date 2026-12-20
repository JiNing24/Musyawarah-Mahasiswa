@extends('layout')
@section('judul', 'Ganti sandi')
@section('nav', $nav)
@section('isi')
<h1>Ganti sandi</h1>
@if (session('status'))
    <div class="card" role="status" style="border-left:4px solid #1e7b34;color:#1e7b34;font-weight:600">{{ session('status') }}</div>
@endif
<div class="card" style="max-width:520px">
    <p class="hint" style="margin-top:0">Akun: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->nim }}). Setelah sandi diganti, akun ini otomatis keluar dari perangkat lain.</p>
    <form action="{{ $aksi }}" method="post" class="form">
        @csrf @method('PUT')
        <label>Sandi lama <input type="password" name="sandi_lama" autocomplete="current-password" required></label>
        <label>Sandi baru (minimal 8 karakter) <input type="password" name="sandi_baru" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <label>Ulangi sandi baru <input type="password" name="sandi_baru_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        <p class="hint">Gunakan campuran huruf besar, huruf kecil, angka, dan simbol. Jangan pakai NIM, 0000, atau tanggal lahir.</p>
        <div class="aksi aksi-form"><button type="submit">Simpan sandi baru</button><a class="btn garis" href="{{ $kembali }}">Batal</a></div>
    </form>
</div>
@endsection
