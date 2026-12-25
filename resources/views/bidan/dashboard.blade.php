@extends('layouts.app')
@section('title', 'Dashboard Bidan')

@section('content')
@php
    $risiko = ['rendah' => ['Risiko Rendah', '#2F7049', 'Pantau rutin'], 'sedang' => ['Risiko Sedang', '#F2BC4B', 'Perlu perhatian'], 'tinggi' => ['Risiko Tinggi', '#B23A36', 'Tangani segera']];
    $stunting = ['normal' => ['Normal', '#2F7049', 'Sesuai usia'], 'waspada' => ['Waspada', '#F2BC4B', 'Mendekati batas'], 'pendek' => ['Pendek', '#B4541A', 'Stunting'], 'sangat_pendek' => ['Sangat Pendek', '#7F2222', 'Stunting berat']];
    $user = auth()->user();
    $wk = $wilayah ?? $user->bidan?->wilayahKerja;
    $lokasi = collect([$wk?->kelurahanDesa?->nama_kelurahan_desa, $wk?->masterKecamatan?->nama_kecamatan])->filter()->implode(', ') ?: 'Wilayah belum ditetapkan';
    $cards = [
        ['Ibu di Wilayah', $stats['ibu_melahirkan'] + $stats['ibu_hamil'], 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0', route('bidan.data-ibu.index')],
        ['Anak di Wilayah', $stats['anak'], 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6', route('bidan.data-anak.index')],
        ['Pemeriksaan Hari Ini', $stats['pemeriksaan_hari_ini'], 'M9 12h6m-6 4h6M5 3h9l5 5v13H5Z'],
        ['Ibu Risiko Tinggi', $stats['ibu_risiko_tinggi'], 'M12 9v4m0 4h.01M10.3 3.9 2.8 20h18.4L13.7 3.9a2 2 0 0 0-3.4 0Z'],
        ['Posyandu Hari Ini', $stats['kegiatan_posyandu'], 'M7 3v4m10-4v4M4 9h16M5 5h14v15H5Z'],
        ['Konsultasi Menunggu', $stats['konsultasi_menunggu'], 'M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.5A8.5 8.5 0 1 1 21 11.5Z'],
    ];
    $grafik = [
        ['Risiko Ibu Hamil', $risiko, $grafikRisikoIbuPerRw ?? [], 'ibu', ['tinggi']],
        ['Risiko Anak', $risiko, $grafikRisikoAnakPerRw ?? [], 'anak', ['tinggi']],
        ['Status Stunting Anak', $stunting, $grafikStuntingPerRw ?? [], 'anak', ['pendek', 'sangat_pendek']],
    ];
@endphp

<div class="mx-auto w-full max-w-6xl space-y-5">
    <h1 class="text-2xl font-bold text-[#542D3D] sm:text-3xl">Dashboard Bidan</h1>

    <section class="rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md sm:p-5">
        <h2 class="text-lg font-bold"><span data-greeting>Selamat datang</span>, {{ $user->name }}!</h2>
        <p class="mt-1.5 text-xs sm:text-sm">Pantau kondisi ibu dan anak di setiap RW pada wilayah tugas Anda.</p>
        <span class="mt-3 inline-block rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold">{{ $lokasi }}</span>
    </section>

    <section class="grid auto-rows-fr grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($cards as $card)
            @php $tag = isset($card[3]) ? 'a' : 'div'; @endphp
            @php $genting = $card[0] === 'Ibu Risiko Tinggi' && $card[1] > 0; @endphp
            <{{ $tag }} @if (isset($card[3])) href="{{ $card[3] }}" @endif class="group flex h-full min-h-24 items-center gap-2 sm:gap-3 rounded-2xl border p-3 sm:p-4 {{ $genting ? 'border-[#B23A36] bg-red-50' : 'border-[#E99AB7]/70 bg-white' }} shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#E99AB7] hover:shadow-lg">
                <span class="flex h-9 w-9 sm:h-12 sm:w-12 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition group-hover:-rotate-6 group-hover:scale-110 group-hover:bg-[#C9517E] group-hover:text-white">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $card[2] }}"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-semibold leading-snug text-slate-700">{{ $card[0] }}</p>
                    <p class="mt-0.5 break-words text-lg font-bold leading-tight text-[#B83265]">{{ number_format($card[1], 0, ',', '.') }}</p>
                </div>
            </{{ $tag }}>
        @endforeach
    </section>

    @php
        $grupJadwal = [['Jadwal Posyandu', $jadwalTerdekat ?? []], ['Pemeriksaan Ibu Hamil', $jadwalPemeriksaan ?? []]];
    @endphp
    <section aria-labelledby="judul-jadwal" class="grid items-start gap-5 {{ count($grupJadwal) > 1 ? 'lg:grid-cols-2' : '' }}">
        <h2 id="judul-jadwal" class="sr-only">Jadwal Terdekat</h2>
        @foreach ($grupJadwal as [$judulJadwal, $daftarJadwal])
            <div class="min-w-0">
                <h3 class="mb-3 text-lg font-bold text-[#542D3D]">{{ $judulJadwal }}</h3>
                <ul class="grid gap-3 {{ count($grupJadwal) > 1 ? '' : 'md:grid-cols-3' }}">
                    @forelse (collect($daftarJadwal)->take(5) as $j)
                @php $tgl = $j->tanggal ? \Carbon\Carbon::parse($j->tanggal) : null; @endphp
                <li class="flex gap-3 rounded-2xl border border-[#E99AB7]/70 bg-white p-4 shadow-sm">
                    <div class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $loop->first ? 'bg-[#B83265] text-white' : 'bg-[#FCE7F0] text-[#8E2059]' }}">
                        <span class="text-2xl font-bold leading-none">{{ $tgl?->format('d') ?? '-' }}</span>
                        <span class="mt-1 text-xs font-bold">{{ $tgl?->translatedFormat('M') }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="break-words text-base font-bold leading-snug text-[#542D3D]">{{ $j->nama_posyandu ?? $j->jenis_kegiatan ?? $judulJadwal }}</p>
                        <p class="mt-1 text-sm font-semibold text-[#8E2059]">{{ $tgl?->translatedFormat('l, Y') ?? '-' }}{{ ! empty($j->waktu) ? ', pukul ' . \Carbon\Carbon::parse($j->waktu)->format('H:i') : '' }}</p>
                        <p class="mt-0.5 break-words text-sm text-slate-600">{{ $j->lokasi ?? '-' }}</p>
                    </div>
                </li>
                    @empty
                        <li class="rounded-2xl border border-dashed border-[#E99AB7] bg-white p-6 text-center text-sm text-slate-600 md:col-span-3">Belum ada jadwal mendatang.</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-bold text-[#542D3D]">Grafik Kesehatan per RW</h2>
            <p class="text-sm text-slate-600">Hasil pemeriksaan terakhir di wilayah Anda.</p>
        </div>

        @foreach ($grafik as [$judul, $kategori, $data, $satuan, $kunci])
            @php
                $istilah = count($kunci) > 1 ? 'stunting' : 'risiko tinggi';
                $baris = collect($data)->map(function ($g) use ($kategori, $kunci) {
                    $items = collect($g['items'] ?? [])->keyBy('nilai');
                    $n = [];
                    foreach ($kategori as $k => $meta) {
                        $n[$k] = (int) ($items[$k]['jumlah'] ?? ($k === 'waspada' ? ($items['normal_waspada']['jumlah'] ?? 0) : 0));
                    }
                    $total = array_sum($n);
                    $gawat = collect($n)->only($kunci)->sum();
                    return ['nama' => $g['nama'] ?? $g['nama_rw'] ?? '-', 'n' => $n, 'total' => $total, 'gawat' => $gawat,
                        'persen' => $total ? round($gawat / $total * 100, 1) : -1];
                })->sortByDesc('persen')->values()->map(function ($b) {
                    [$b['label'], $b['gaya']] = $b['persen'] < 0 ? ['Belum ada data', 'bg-slate-100 text-slate-700']
                        : ($b['persen'] >= 20 ? ['Tinggi', 'bg-red-100 text-red-800']
                        : ($b['persen'] >= 10 ? ['Sedang', 'bg-amber-100 text-amber-900'] : ['Rendah', 'bg-green-100 text-green-800']));
                    return $b;
                });
            @endphp
            <article data-grafik class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="space-y-2.5 rounded-t-2xl border-b border-[#F1D5E0] bg-[#FCE7F0]/70 px-4 py-3">
                    <h3 class="font-bold text-[#542D3D]">{{ $judul }}</h3>
                    <p class="text-xs text-slate-700">Status dari persentase {{ $istilah }}: Rendah di bawah 10%, Sedang 10% sampai di bawah 20%, Tinggi 20% ke atas.</p>
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    @if ($baris->count())
                        <details data-filter data-awal="Pilih RW" class="relative w-full sm:w-80">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-xl border-2 border-[#C9517E] bg-white px-3.5 py-2.5 text-sm font-semibold text-[#542D3D] shadow-sm focus:ring-4 focus:ring-[#E99AB7]/40 [&::-webkit-details-marker]:hidden">
                                <span data-teks class="truncate">Pilih RW</span><span class="text-[#C9517E]" aria-hidden="true">▼</span>
                            </summary>
                            <div class="absolute inset-x-0 top-full z-40 mt-2 max-h-72 overflow-y-auto rounded-xl border border-[#E99AB7] bg-white p-1.5 shadow-xl">
                                <button type="button" data-pilih="semua" data-label="Tampilkan semua" class="w-full rounded-lg bg-[#C9517E] px-3 py-2 text-left text-sm font-bold text-white">Tampilkan semua</button>
                                @foreach ($baris as $o)
                                    <button type="button" data-pilih="{{ $loop->index }}" data-label="{{ $o['nama'] }}" class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm font-semibold text-[#542D3D] hover:bg-[#FCE7F0] aria-pressed:bg-[#FCE7F0] aria-pressed:font-bold">
                                        <span class="min-w-0 truncate">{{ $o['nama'] }}</span>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $o['gaya'] }}">{{ $o['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </details>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @foreach (['' => ['Semua', 'border-[#C9517E] text-[#9D3560]'], 'perlu' => ['Ada ' . $istilah, 'border-red-600 text-red-700'], 'aman' => ['Tanpa ' . $istilah, 'border-green-700 text-green-800']] as $v => [$teks, $warnaTombol])
                            <button type="button" data-status="{{ $v }}" aria-pressed="{{ $v === '' ? 'true' : 'false' }}" class="rounded-full border-2 bg-white px-3 py-1 text-xs font-bold aria-pressed:ring-4 aria-pressed:ring-[#C9517E]/40 {{ $warnaTombol }}">{{ $teks }}</button>
                        @endforeach
                    </div>
                    </div>
                    <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
                        @foreach ($kategori as [$label, $warna, $arti])
                            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $warna }}"></span><b>{{ $label }}:</b> {{ $arti }}</span>
                        @endforeach
                    </p>
                </header>

                <ul class="divide-y divide-[#F7E6ED]">
                    @forelse ($baris as $b)
                        <li data-id="{{ $loop->index }}" data-kondisi="{{ $b['total'] === 0 ? 'kosong' : ($b['gawat'] ? 'perlu' : 'aman') }}" class="grid gap-2 px-4 py-3 md:grid-cols-[13rem_minmax(0,1fr)] md:items-center md:gap-5" @if ($loop->index >= 3) hidden @endif>
                            <div class="flex flex-wrap items-center justify-between gap-2 md:flex-col md:items-start md:gap-1">
                                <p class="min-w-0 break-words text-sm font-bold text-[#542D3D]">{{ $b['nama'] }} <span class="text-xs font-normal text-slate-600">{{ $b['total'] }} {{ $satuan }}</span></p>
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $b['gaya'] }}">{{ $b['label'] }}{{ $b['total'] ? ' (' . $b['persen'] . '%)' : '' }}</span>
                            </div>
                            @if ($b['total'])
                                <div class="min-w-0 space-y-2">
                                    <div class="flex h-8 w-full gap-0.5 overflow-hidden rounded-lg bg-slate-100" aria-hidden="true">
                                        @foreach ($kategori as $k => [$label, $warna])
                                            @if ($b['n'][$k])
                                                @php $p = round($b['n'][$k] / $b['total'] * 100); @endphp
                                                <div class="flex min-w-[4px] items-center justify-center text-xs font-bold {{ in_array($k, ['sedang', 'waspada']) ? 'text-[#3B2A05]' : 'text-white' }}" style="flex: {{ $b['n'][$k] }} 1 0%; background: {{ $warna }}">{{ $p >= 8 ? $p . '%' : '' }}</div>
                                            @endif
                                        @endforeach
                                    </div>
                                    <ul class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-700">
                                        @foreach ($kategori as $k => [$label, $warna])
                                            <li class="flex items-center gap-1.5">
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-sm" style="background: {{ $warna }}"></span>
                                                {{ $label }} <b class="text-[#542D3D]">{{ $b['n'][$k] }} {{ $satuan }} ({{ round($b['n'][$k] / $b['total'] * 100) }}%)</b>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Belum ada pemeriksaan.</p>
                            @endif
                        </li>
                    @empty
                        <li class="p-8 text-center text-sm text-slate-500">Belum ada data RW.</li>
                    @endforelse
                </ul>
                <p data-kosong hidden class="p-4 text-center text-sm text-slate-500">Tidak ada data dengan status ini.</p>
            </article>
        @endforeach
    </section>
</div>

<script>
document.querySelectorAll('[data-grafik]').forEach(function (g) {
    var f = g.querySelector('[data-filter]'), baris = g.querySelectorAll('li[data-id]');
    var nama = g.querySelectorAll('[data-pilih]'), status = g.querySelectorAll('[data-status]');
    function tandai(daftar, aktif) {
        daftar.forEach(function (x) { x.setAttribute('aria-pressed', x === aktif); });
    }
    function tampilkan(cocok) {
        var ada = 0;
        baris.forEach(function (li, i) {
            li.hidden = !cocok(li, i);
            if (!li.hidden) ada++;
        });
        g.querySelector('[data-kosong]').hidden = ada > 0 || !baris.length;
    }
    nama.forEach(function (t) {
        t.onclick = function () {
            tampilkan(function (li) { return t.dataset.pilih === 'semua' || li.dataset.id === t.dataset.pilih; });
            tandai(nama, t);
            tandai(status, null);
            f.querySelector('[data-teks]').textContent = t.dataset.label;
            f.open = false;
        };
    });
    status.forEach(function (t) {
        t.onclick = function () {
            var s = t.dataset.status;
            tampilkan(function (li, i) { return s ? li.dataset.kondisi === s : i < 3; });
            tandai(status, t);
            tandai(nama, null);
            if (f) f.querySelector('[data-teks]').textContent = f.dataset.awal;
        };
    });
});
document.addEventListener('click', function (e) {
    document.querySelectorAll('[data-filter][open]').forEach(function (f) { if (!f.contains(e.target)) f.open = false; });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('[data-filter][open]').forEach(function (f) { f.open = false; });
});
</script>
@endsection