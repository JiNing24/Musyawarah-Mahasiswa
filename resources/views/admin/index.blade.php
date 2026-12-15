@extends('layout')
@section('judul', 'Dashboard')
@section('isi')
<h1>Dashboard</h1>
<div class="grid dua" style="margin-bottom:1.2rem">
    <div class="card"><h3>Sudah memilih</h3><p style="font-size:2.2rem;font-weight:700;margin:0">{{ $data['jml_milih'] }}</p></div>
    <div class="card"><h3>Terverifikasi, belum memilih</h3><p style="font-size:2.2rem;font-weight:700;margin:0">{{ $data['jml_golput'] }}</p></div>
</div>
@foreach (['SMFT' => 'smft', 'BPMFT' => 'bpmft'] as $jenis => $k)
    @php($total = max(1, $data[$k]->sum('voted')))
    <div class="card">
        <h2>Perolehan suara {{ $jenis }}</h2>
        <table class="tabel tetap">
            <tr><th>Calon</th><th class="angka">Suara</th><th>Persentase</th></tr>
            @forelse ($data[$k] as $r)
                <tr><td>{{ $r->nama_panggilan }}</td><td class="angka">{{ $r->voted }}</td>
                    <td><div class="batang" role="img" aria-label="{{ number_format($r->voted / $total * 100, 1) }} persen"><i style="width:{{ $r->voted / $total * 100 }}%"></i><span>{{ number_format($r->voted / $total * 100, 1) }}%</span></div></td></tr>
            @empty
                <tr><td colspan="3">Belum ada calon.</td></tr>
            @endforelse
        </table>
    </div>
@endforeach
@endsection
