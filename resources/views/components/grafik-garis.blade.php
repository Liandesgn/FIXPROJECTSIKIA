{{--
    Komponen grafik garis SI-KIA (dipakai di detail anak dan detail ibu).
    Letakkan di: resources/views/components/grafik-garis.blade.php
    Pemakaian : <x-grafik-garis :titik="$titik" :median="$median" ... />

    titik  : [['x' => 6, 'y' => 7.2, 'tooltip' => 'teks', 'warna' => '#hex (opsional)'], ...]
    median : [['x' => 0, 'y' => 3.3], ...]   (garis putus-putus pembanding, opsional)
--}}
@props([
    'titik'        => [],
    'median'       => [],
    'xTicks'       => [],
    'xMin'         => 0,
    'xMax'         => 1,
    'xTitle'       => '',
    'yTitle'       => '',
    'satuan'       => '',
    'warna'        => '#C9517E',
    'mulaiDariNol' => false,
    'labelHasil'   => 'Hasil pengukuran',
    'labelMedian'  => 'Kurva standar WHO',
    'legendaTitik' => [],   // contoh: [['warna' => '#16a34a', 'teks' => 'Normal']]
    'aria'         => 'Grafik',
])

@php
    // Ukuran kanvas. Sengaja mendekati persegi panjang 3:2 supaya tetap terbaca di layar HP.
    $W = 560; $H = 370;
    $kiri = 66; $kanan = 24; $atas = 26; $bawah = 74;
    $lebar  = $W - $kiri - $kanan;
    $tinggi = $H - $atas - $bawah;

    $titik  = collect($titik)->sortBy('x')->values();
    $median = collect($median)->filter(fn ($m) => $m['y'] !== null && $m['x'] >= $xMin && $m['x'] <= $xMax)->sortBy('x')->values();

    // Skala sumbu Y: pilih langkah "bulat" (1, 2, 5, 10, ...) agar angkanya mudah dibaca
    $semuaY = $titik->pluck('y')->merge($median->pluck('y'))->map(fn ($v) => (float) $v);
    $lo = (float) ($semuaY->min() ?? 0);
    $hi = (float) ($semuaY->max() ?? 1);

    // Beri ruang di atas dan bawah supaya titik berada di tengah area grafik,
    // bukan menempel pada garis sumbu (juga untuk data tunggal)
    $selisih = $hi - $lo;
    $ruang   = max($selisih * 0.18, abs($hi) * 0.06, 0.5);
    $hi     += $ruang;
    $lo      = $mulaiDariNol ? 0 : $lo - $ruang;
    $kasar = max($hi - $lo, 0.0001) / 4;
    $mag   = 10 ** floor(log10($kasar));
    $res   = $kasar / $mag;
    $langkah = $mag * ($res <= 1 ? 1 : ($res <= 2 ? 2 : ($res <= 5 ? 5 : 10)));
    $yMin = floor($lo / $langkah) * $langkah;
    $yMax = ceil($hi / $langkah) * $langkah;
    if ($yMax <= $yMin) $yMax = $yMin + $langkah;

    $yTicks = [];
    for ($v = $yMin; $v <= $yMax + 1e-9; $v += $langkah) $yTicks[] = round($v, 4);
    $desimalTick = $langkah < 1 ? 1 : 0;

    $rentangX = max($xMax - $xMin, 0.0001);
    $ruangX = 22; // jarak dalam agar titik pertama/terakhir tidak menempel sumbu
    $sx = fn ($v) => round($kiri + $ruangX + (($v - $xMin) / $rentangX) * ($lebar - 2 * $ruangX), 1);
    $sy = fn ($v) => round($atas + $tinggi - (($v - $yMin) / ($yMax - $yMin)) * $tinggi, 1);
    $fmt = fn ($v, $d = 1) => number_format((float) $v, $d, ',', '.');

    $jumlah  = $titik->count();
    $garisY0 = $atas + $tinggi;
    $idGrad  = 'gr' . \Illuminate\Support\Str::random(6);

    $jalur = $titik->map(fn ($t, $i) => ($i === 0 ? 'M' : 'L') . $sx($t['x']) . ' ' . $sy($t['y']))->implode(' ');
    $area  = $jumlah > 1
        ? $jalur . ' L' . $sx($titik->last()['x']) . ' ' . $garisY0 . ' L' . $sx($titik->first()['x']) . ' ' . $garisY0 . ' Z'
        : null;
    $jalurMedian = $median->map(fn ($t, $i) => ($i === 0 ? 'M' : 'L') . $sx($t['x']) . ' ' . $sy($t['y']))->implode(' ');
@endphp

<div class="w-full">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="block h-auto w-full" role="img" aria-label="{{ $aria }}">
        <defs>
            <linearGradient id="{{ $idGrad }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="{{ $warna }}" stop-opacity="0.20"/>
                <stop offset="100%" stop-color="{{ $warna }}" stop-opacity="0.02"/>
            </linearGradient>
        </defs>

        {{-- Garis bantu mendatar + angka sumbu Y --}}
        @foreach ($yTicks as $tv)
            <line x1="{{ $kiri }}" y1="{{ $sy($tv) }}" x2="{{ $W - $kanan }}" y2="{{ $sy($tv) }}"
                  stroke="#F1D5E0" stroke-width="1"/>
            <text x="{{ $kiri - 10 }}" y="{{ $sy($tv) + 5 }}" font-size="15" text-anchor="end" fill="#475569">{{ $fmt($tv, $desimalTick) }}</text>
        @endforeach

        {{-- Garis bantu tegak + angka sumbu X --}}
        @foreach ($xTicks as $tx)
            <line x1="{{ $sx($tx) }}" y1="{{ $atas }}" x2="{{ $sx($tx) }}" y2="{{ $garisY0 }}" stroke="#F8E4EC" stroke-width="1"/>
            <text x="{{ $sx($tx) }}" y="{{ $garisY0 + 24 }}" font-size="15" text-anchor="middle" fill="#475569">{{ $tx }}</text>
        @endforeach

        {{-- Sumbu --}}
        <line x1="{{ $kiri }}" y1="{{ $atas }}" x2="{{ $kiri }}" y2="{{ $garisY0 }}" stroke="#94A3B8" stroke-width="1.5"/>
        <line x1="{{ $kiri }}" y1="{{ $garisY0 }}" x2="{{ $W - $kanan }}" y2="{{ $garisY0 }}" stroke="#94A3B8" stroke-width="1.5"/>

        {{-- Judul sumbu --}}
        <text transform="rotate(-90 16 {{ $atas + $tinggi / 2 }})" x="16" y="{{ $atas + $tinggi / 2 }}"
              font-size="15" font-weight="700" text-anchor="middle" fill="#542D3D">{{ $yTitle }}</text>
        <text x="{{ $kiri + $lebar / 2 }}" y="{{ $H - 12 }}" font-size="15" font-weight="700" text-anchor="middle" fill="#542D3D">{{ $xTitle }}</text>

        {{-- Kurva standar (putus-putus) --}}
        @if ($median->count() > 1)
            <path d="{{ $jalurMedian }}" fill="none" stroke="#8B7A85" stroke-width="2" stroke-dasharray="7 6"
                  stroke-linecap="round" stroke-linejoin="round" opacity="0.9"/>
        @endif

        {{-- Area di bawah garis + garis hasil pengukuran --}}
        @if ($area)
            <path d="{{ $area }}" fill="url(#{{ $idGrad }})"/>
            <path d="{{ $jalur }}" fill="none" stroke="{{ $warna }}" stroke-width="3.5"
                  stroke-linecap="round" stroke-linejoin="round"/>
        @endif

        {{-- Titik, angka, dan area sentuh --}}
        @foreach ($titik as $i => $t)
            @php
                $cx = $sx($t['x']);
                $cy = $sy($t['y']);
                $warnaTitik = $t['warna'] ?? $warna;
                $terakhir = $i === $jumlah - 1;
                $tampilAngka = $jumlah <= 7 || $i === 0 || $terakhir;
                $yAngka = max($cy - 15, $atas + 10);
                $anchor = $cx > $W - $kanan - 14 ? 'end' : 'middle';
            @endphp

            @if ($terakhir)
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="13" fill="{{ $warnaTitik }}" opacity="0.18"/>
            @endif
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $terakhir ? 7.5 : 6 }}" fill="{{ $warnaTitik }}" stroke="white" stroke-width="2.5"/>

            @if ($tampilAngka)
                <text x="{{ $cx }}" y="{{ $yAngka }}" font-size="{{ $terakhir ? 16 : 14 }}" font-weight="700"
                      text-anchor="{{ $anchor }}" fill="#542D3D"
                      stroke="white" stroke-width="4" paint-order="stroke">{{ $fmt($t['y']) }}</text>
            @endif

            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="16" fill="transparent">
                <title>{{ $t['tooltip'] ?? ($fmt($t['y']) . ' ' . $satuan) }}</title>
            </circle>
        @endforeach
    </svg>

    {{-- Legenda --}}
    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-700">
        <span class="inline-flex items-center gap-2">
            <span class="inline-flex items-center">
                <span class="h-0.5 w-4 rounded" style="background-color: {{ $warna }}"></span>
                <span class="h-3 w-3 rounded-full" style="background-color: {{ $warna }}"></span>
                <span class="h-0.5 w-4 rounded" style="background-color: {{ $warna }}"></span>
            </span>
            {{ $labelHasil }}
        </span>

        @if ($median->count() > 1)
            <span class="inline-flex items-center gap-2">
                <svg width="32" height="8" viewBox="0 0 32 8" aria-hidden="true"><line x1="0" y1="4" x2="32" y2="4" stroke="#8B7A85" stroke-width="2" stroke-dasharray="6 5"/></svg>
                {{ $labelMedian }}
            </span>
        @endif

        @foreach ($legendaTitik as $lg)
            <span class="inline-flex items-center gap-2">
                <span class="h-3 w-3 rounded-full" style="background-color: {{ $lg['warna'] }}"></span>
                {{ $lg['teks'] }}
            </span>
        @endforeach
    </div>
</div>