@php
    $sekarang = now();
    [$label, $target] = match (true) {
        $sekarang < $registrasiMulai => ['Registrasi dibuka', $registrasiMulai],
        $sekarang <= $registrasiTutup => ['Registrasi ditutup', $registrasiTutup],
        $sekarang < $votingMulai => ['Voting dimulai', $votingMulai],
        $sekarang <= $votingTutup => ['Voting ditutup', $votingTutup],
        default => [null, null],
    };
    $sisa = $target ? max(0, (int) $sekarang->diffInSeconds($target, false)) : 0;
@endphp
<section class="hitung {{ ($gelap ?? false) ? 'hitung-gelap' : 'card' }}" aria-label="Hitung mundur voting">
    @if ($target)
        <p class="hitung-label">{{ $label }} dalam</p>
        <div class="hitung-waktu" data-hitung role="timer" aria-live="off"
             data-target="{{ $target->utc()->format('Y-m-d\TH:i:s\Z') }}"
             data-sekarang="{{ $sekarang->copy()->utc()->format('Y-m-d\TH:i:s\Z') }}">
            <div><b data-u="d">{{ intdiv($sisa, 86400) }}</b><span>hari</span></div>
            <div><b data-u="h">{{ sprintf('%02d', intdiv($sisa % 86400, 3600)) }}</b><span>jam</span></div>
            <div><b data-u="m">{{ sprintf('%02d', intdiv($sisa % 3600, 60)) }}</b><span>menit</span></div>
            <div><b data-u="s">{{ sprintf('%02d', $sisa % 60) }}</b><span>detik</span></div>
        </div>
        <p class="hint">{{ $target->translatedFormat('l, j F Y \p\u\k\u\l H:i') }} WITA</p>
    @else
        <p class="hitung-label">Voting telah ditutup.</p>
    @endif
</section>
