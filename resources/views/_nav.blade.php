@php
    $u = auth()->user();
    $staf = $u && $u->hasRole('superadmin|admin|sekre');
    $logo = '<img src="'.asset('img/logo-musma.png').'" alt="Logo Musyawarah Mahasiswa Fakultas Teknik Universitas Udayana">';
@endphp
<nav class="nav" aria-label="Menu utama">
    <a href="{{ route('home') }}" aria-label="Beranda Musyawarah Mahasiswa">{!! $logo !!}</a>
    @if ($mode === 'home')
        <a href="#" class="aktif">Home</a>
        <a href="#tentang">Tentang</a>
        <a href="#evoting">Polling</a>
        <a href="#kontak">Kontak</a>
        @if ($staf)<a href="{{ url('admin') }}">Admin</a>@elseif ($u)<a href="{{ url('ganti-sandi') }}">Ganti sandi</a>@endif
    @elseif ($mode === 'pemilih')
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ url('ganti-sandi') }}" class="aktif">Ganti sandi</a>
    @else
        <a href="{{ route('home') }}">Home</a>
        {{-- Menu yang sedang dibuka ditandai aktif. --}}
        <a href="{{ url('admin') }}" @class(['aktif' => request()->is('admin')])>Dashboard</a>
        <a href="{{ url('admin/mahasiswa') }}" @class(['aktif' => request()->is('admin/mahasiswa*')])>Mahasiswa</a>
        <a href="{{ url('admin/calon') }}" @class(['aktif' => request()->is('admin/calon*')])>Calon</a>
        <a href="{{ url('admin/absen') }}" @class(['aktif' => request()->is('admin/absen*')])>Absen</a>
        @if ($u->hasRole('superadmin|admin'))<a href="{{ url('admin/role') }}" @class(['aktif' => request()->is('admin/role*')])>Role</a>@endif
        <a href="{{ url('admin/sandi') }}" @class(['aktif' => request()->is('admin/sandi')])>Ganti sandi</a>
    @endif
    @auth
        <div class="akun">
            <span class="nama" title="NIM {{ $u->nim }}">&#9679; {{ $u->name }}</span>
            <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form>
        </div>
    @else
        <a href="{{ route('auth') }}" class="masuk-btn">Login</a>
    @endauth
</nav>
