@extends('layouts.app')

@section('title', 'Laporan Wilayah')

@section('content')
@php
    $base = 'bidan';

    $tabs = [
        'rekap-kesehatan'   => 'Rekap Kesehatan',
        'data-risiko'       => 'Data Risiko',
        'rekap-pemeriksaan' => 'Rekap Kegiatan',
    ];

    $tabAktif = request('tab', 'rekap-kesehatan');

    if (! array_key_exists($tabAktif, $tabs)) {
        $tabAktif = 'rekap-kesehatan';
    }

    // Data dari controller.
    $periode          = $periode ?? now()->format('Y-m');
    $tahun            = $tahun ?? \Carbon\Carbon::createFromFormat('Y-m', $periode)->year;
    $daftarRw         = $daftarRw ?? collect();
    $rwTerpilih       = $rwTerpilih ?? request('rw_id');
    $namaPosyandu     = $namaPosyandu ?? 'Semua Posyandu';
    $grafikBidan      = $grafikBidan ?? [];
    $rekapWilayah     = $rekapWilayah ?? collect();
    $kegiatanPosyandu = $kegiatanPosyandu ?? collect();
    $dataRisiko       = $dataRisiko ?? collect();
    $rekapPemeriksaan = $rekapPemeriksaan ?? collect();

    $ringkasan = array_merge([
        'ibu_hamil' => 0,
        'anak' => 0,
        'ibu_risiko_tinggi' => 0,
        'anak_stunting' => 0,
        'total_data' => 0,
    ], $ringkasan ?? []);

    $periodeLabel = \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y');

    // Grafik per tab.
    $grupGrafik = $grafikBidan[$tabAktif] ?? [];
    $warnaSeri = ['#C9517E', '#E99AB7', '#542D3D'];

    $lebarGrafik = fn ($nilai, $maksimal) => $maksimal > 0
        ? max(0, min(100, ($nilai / $maksimal) * 100))
        : 0;

    // Pagination sisi tampilan.
    $perHalaman = 10;

    $jadikanPaginator = function ($data) use ($perHalaman) {
        if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            return $data;
        }

        $semua = collect($data)->values();
        $halamanTerakhir = max(1, (int) ceil($semua->count() / $perHalaman));
        $halaman = min(max(1, (int) request('page', 1)), $halamanTerakhir);

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $semua->forPage($halaman, $perHalaman)->values(),
            $semua->count(),
            $perHalaman,
            $halaman,
            ['path' => url()->current()]
        );
    };

    $rekapWilayah     = $jadikanPaginator($rekapWilayah);
    $kegiatanPosyandu = $jadikanPaginator($kegiatanPosyandu);
    $dataRisiko       = $jadikanPaginator($dataRisiko);

    $adaRutePdf = \Illuminate\Support\Facades\Route::has('bidan.laporan.pdf');

    // Data kosong per tab.
    $kosong = match ($tabAktif) {
        'rekap-kesehatan' => (
            (int) $ringkasan['ibu_hamil']
            + (int) $ringkasan['anak']
            + (int) $ringkasan['ibu_risiko_tinggi']
            + (int) $ringkasan['anak_stunting']
            + (int) $ringkasan['total_data']
        ) === 0,

        'kegiatan-posyandu' => $kegiatanPosyandu->total() === 0,
        'data-risiko'       => $dataRisiko->total() === 0,

        'rekap-pemeriksaan' => (
            collect($rekapPemeriksaan)->sum('pemeriksaan_ibu')
            + collect($rekapPemeriksaan)->sum('pemeriksaan_anak')
            + collect($rekapPemeriksaan)->sum('kegiatan_posyandu')
        ) === 0,
    };

    $pesanKosong = match ($tabAktif) {
        'rekap-kesehatan'   => 'Data rekap belum tersedia pada periode ini.',
        'kegiatan-posyandu' => 'Belum ada kegiatan Posyandu pada periode ini.',
        'data-risiko'       => 'Tidak ada pasien berisiko pada periode ini.',
        'rekap-pemeriksaan' => 'Belum ada pemeriksaan atau kegiatan pada tahun ini.',
    };

    $judulCard = match ($tabAktif) {
        'rekap-kesehatan'   => 'Rekap per Posyandu (RW)',
        'data-risiko'       => 'Data Risiko Ibu Hamil dan Anak',
        'rekap-pemeriksaan' => 'Rekap Kegiatan per Bulan Tahun ' . $tahun,
    };

    $pg = match ($tabAktif) {
        'rekap-kesehatan'   => $rekapWilayah,
        'kegiatan-posyandu' => $kegiatanPosyandu,
        'data-risiko'       => $dataRisiko,
        default             => null,
    };

    if ($pg) {
        $pg->appends(request()->query());
    }

    // Parameter PDF.
    $paramPdf = array_merge(request()->query(), [
        'tab' => $tabAktif,
        'periode' => $periode,
        'rw_id' => $rwTerpilih,
    ]);

    $labelPeriodePdf = $tabAktif === 'rekap-pemeriksaan'
        ? 'Tahun ' . $tahun
        : $periodeLabel;

    $kartu = [
        ['Ibu hamil', $ringkasan['ibu_hamil']],
        ['Anak', $ringkasan['anak']],
        ['Ibu risiko tinggi', $ringkasan['ibu_risiko_tinggi']],
        ['Anak stunting', $ringkasan['anak_stunting']],
    ];

    // Kelas CSS.
    $fieldClass = 'w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnTampilkan = 'w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnPdf = 'w-full rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-2.5 text-center text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
    $thClass = 'whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wide text-slate-500';
    $tdClass = 'px-4 py-3 text-sm text-slate-800';

    $badgeStunting = [
        'Sangat pendek' => 'bg-red-100 text-red-600',
        'Pendek' => 'bg-amber-100 text-amber-700',
    ];

    $badgeRisiko = [
        'Tinggi' => 'bg-red-100 text-red-600',
        'Sedang' => 'bg-amber-100 text-amber-700',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Laporan Wilayah
        </h1>

        <p class="mt-1 text-sm font-medium text-slate-500">
            {{ $namaPosyandu }}
        </p>
    </div>

    {{-- Tab laporan --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1 sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('bidan.laporan.index', array_merge(request()->query(), ['tab' => $key, 'page' => null])) }}"
                    @if ($tabAktif === $key) aria-current="page" @endif
                    class="whitespace-nowrap rounded-lg px-3.5 py-1.5 text-sm font-semibold transition
                        {{ $tabAktif === $key
                            ? 'bg-[#C9517E] text-white shadow-sm'
                            : 'text-[#542D3D] hover:bg-[#FCE7F0]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Filter: periode dan Posyandu --}}
    <form method="GET" action="{{ route('bidan.laporan.index') }}">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:items-center">

            <div class="w-full lg:w-56">
                <label for="periode" class="sr-only">Periode</label>
                <input
                    id="periode"
                    type="month"
                    name="periode"
                    value="{{ $periode }}"
                    class="{{ $fieldClass }}"
                >
            </div>

            <div class="w-full lg:w-64">
                <label for="rw_id" class="sr-only">Posyandu</label>
                <select id="rw_id" name="rw_id" class="{{ $fieldClass }}">
                    <option value="">Semua Posyandu</option>
                    @foreach ($daftarRw as $rw)
                        <option
                            value="{{ $rw->id }}"
                            @selected((string) $rwTerpilih === (string) $rw->id)
                        >
                            Posyandu RW {{ $rw->nomor_rw }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="{{ $btnTampilkan }} lg:w-auto">
                Tampilkan
            </button>

            @if ($adaRutePdf)
                <button
                    type="button"
                    id="btnUnduhPdf"
                    data-url="{{ route('bidan.laporan.pdf', $paramPdf) }}"
                    data-jenis="{{ $tabs[$tabAktif] }}"
                    data-periode="{{ $labelPeriodePdf }}"
                    data-wilayah="{{ $namaPosyandu }}"
                    data-file="laporan-{{ $tabAktif }}-{{ $periode }}.pdf"
                    data-kosong="{{ $kosong ? '1' : '0' }}"
                    class="{{ $btnPdf }} sm:col-span-2 lg:w-auto"
                >
                    Unduh PDF
                </button>
            @endif

        </div>
    </form>

    @if ($kosong)

        <div
            class="flex items-start gap-2.5 rounded-xl border-2 border-red-500 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"
            role="alert"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
            </svg>

            <p>{{ $pesanKosong }} Silakan pilih periode atau Posyandu lain.</p>
        </div>

        <div class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-10 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/>
                </svg>
            </span>

            <p class="text-sm font-semibold text-slate-600">
                Tidak ada data untuk ditampilkan
            </p>
        </div>

    @else

        {{-- Kartu ringkasan: hanya tab Rekap Kesehatan --}}
        @if ($tabAktif === 'rekap-kesehatan')
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($kartu as [$labelKartu, $nilai])
                    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                        <p class="text-sm font-semibold text-[#542D3D]">{{ $labelKartu }}</p>
                        <p class="mt-2 text-2xl font-bold leading-none text-[#C9517E]">{{ $nilai }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

            <h2 class="px-4 pb-1 pt-4 text-sm font-bold text-[#542D3D]">
                {{ $judulCard }}
            </h2>

            {{-- Grafik batang --}}
            @foreach ($grupGrafik as $grup)
                @php
                    $maksGrafik = max(
                        1,
                        collect($grup['seri'])->map(fn ($s) => collect($s['values'])->max() ?? 0)->max() ?? 1
                    );
                    $tunggal = count($grup['seri']) === 1;
                @endphp

                <div class="mx-4 mb-4 mt-3 rounded-xl border border-[#F1D5E0] bg-white p-4">
                    <h3 class="mb-4 text-sm font-bold text-[#542D3D]">{{ $grup['judul'] }}</h3>

                    @if (! $tunggal)
                        <div class="mb-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                            @foreach ($grup['seri'] as $s => $seri)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $warnaSeri[$s % 3] }}"></span>
                                    {{ $seri['nama'] }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @forelse ($grup['labels'] as $i => $labelGrafik)
                        <div class="mb-4">
                            @unless ($tunggal)
                                <p class="mb-2 text-sm font-bold text-[#542D3D]">{{ $labelGrafik }}</p>
                            @endunless

                            @foreach ($grup['seri'] as $s => $seri)
                                @php $nilai = $seri['values'][$i] ?? 0; @endphp

                                <div class="mb-2">
                                    <div class="mb-1 flex justify-between text-xs text-slate-600">
                                        <span>{{ $tunggal ? $labelGrafik : $seri['nama'] }}</span>
                                        <span class="font-semibold">{{ $nilai }}</span>
                                    </div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                        <div
                                            class="h-full rounded-full"
                                            style="width: {{ $lebarGrafik($nilai, $maksGrafik) }}%; background: {{ $warnaSeri[$s % 3] }}"
                                        ></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Data grafik belum tersedia.</p>
                    @endforelse
                </div>
            @endforeach

            <div class="overflow-x-auto">

                {{-- 1. REKAP KESEHATAN --}}
                @if ($tabAktif === 'rekap-kesehatan')

                    <h3 class="px-4 pb-2 pt-2 text-sm font-bold text-[#542D3D]">Rekap Ibu Hamil</h3>
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Puskesmas</th>
                                <th class="{{ $thClass }}">Ibu Hamil</th>
                                <th class="{{ $thClass }}">Risiko Rendah</th>
                                <th class="{{ $thClass }}">Risiko Sedang</th>
                                <th class="{{ $thClass }}">Risiko Tinggi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $namaPuskesmas ?? ($namaDesa ?? '-') }}</td>
                                <td class="{{ $tdClass }}">{{ $ringkasan['ibu_hamil'] ?? 0 }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_rendah') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_sedang') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_tinggi') }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <h3 class="px-4 pb-2 pt-6 text-sm font-bold text-[#542D3D]">Rekap Anak</h3>
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Anak</th>
                                <th class="{{ $thClass }}">Risiko Rendah</th>
                                <th class="{{ $thClass }}">Risiko Sedang</th>
                                <th class="{{ $thClass }}">Risiko Tinggi</th>
                                <th class="{{ $thClass }}">Stunting</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($rekapWilayah as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama_wilayah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_rendah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_sedang }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_tinggi }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->stunting }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                {{-- 3. DATA RISIKO --}}
                @elseif ($tabAktif === 'data-risiko')

                    <h3 class="px-4 pb-2 pt-2 text-sm font-bold text-[#542D3D]">Data Risiko Ibu Hamil</h3>
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse (($dataRisikoIbu ?? collect()) as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeRisiko[$item->risiko] ?? 'bg-red-100 text-red-600' }}">{{ $item->risiko }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="{{ $tdClass }} text-center text-slate-500">Tidak ada ibu hamil berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <h3 class="px-4 pb-2 pt-6 text-sm font-bold text-[#542D3D]">Data Risiko Anak</h3>
                    <table class="w-full min-w-[44rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Stunting</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse (($dataRisikoAnak ?? collect()) as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeRisiko[$item->risiko] ?? 'bg-red-100 text-red-600' }}">{{ $item->risiko }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->stunting))
                                            <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeStunting[$item->stunting] ?? 'bg-red-100 text-red-600' }}">{{ $item->stunting }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="{{ $tdClass }} text-center text-slate-500">Tidak ada anak berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                {{-- 4. REKAP KEGIATAN (12 bulan) --}}
                @else

                    <table class="w-full min-w-[30rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Bulan</th>
                                <th class="{{ $thClass }}">Pemeriksaan Ibu Hamil</th>
                                <th class="{{ $thClass }}">Pemeriksaan Anak</th>
                                <th class="{{ $thClass }}">Kegiatan Posyandu</th>
                                <th class="{{ $thClass }}">Total Pemeriksaan</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($rekapPemeriksaan as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->bulan }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_ibu }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_anak }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kegiatan_posyandu }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->total_pemeriksaan }}</td>
                                </tr>
                            @endforeach

                            <tr class="bg-[#FFF8FA] font-bold text-[#542D3D]">
                                <td class="{{ $tdClass }}">Total</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('pemeriksaan_ibu') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('pemeriksaan_anak') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('kegiatan_posyandu') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('total_pemeriksaan') }}</td>
                            </tr>
                        </tbody>
                    </table>

                @endif
            </div>

            {{-- Pagination --}}
            @if ($pg)
                @php
                    $awal = max($pg->currentPage() - 1, 1);
                    $akhir = min($pg->currentPage() + 1, $pg->lastPage());

                    $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
                    $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
                @endphp

                <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
                    <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Navigasi halaman">
                        <p class="text-xs font-medium text-slate-500">
                            Menampilkan
                            {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }}
                            dari {{ $pg->total() }} data
                        </p>

                        @if ($pg->hasPages())
                            <div class="inline-flex items-center gap-1">

                                @if ($pg->onFirstPage())
                                    <span class="{{ $btnOff }}" aria-disabled="true">‹</span>
                                @else
                                    <a href="{{ $pg->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $btn }} text-lg text-[#C9517E]">‹</a>
                                @endif

                                @if ($awal > 1)
                                    <a href="{{ $pg->url(1) }}" class="{{ $btn }}">1</a>

                                    @if ($awal > 2)
                                        <span class="px-1 text-slate-400">…</span>
                                    @endif
                                @endif

                                @for ($i = $awal; $i <= $akhir; $i++)
                                    @if ($i === $pg->currentPage())
                                        <span
                                            aria-current="page"
                                            class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm"
                                        >{{ $i }}</span>
                                    @else
                                        <a href="{{ $pg->url($i) }}" class="{{ $btn }}">{{ $i }}</a>
                                    @endif
                                @endfor

                                @if ($akhir < $pg->lastPage())
                                    @if ($akhir < $pg->lastPage() - 1)
                                        <span class="px-1 text-slate-400">…</span>
                                    @endif

                                    <a href="{{ $pg->url($pg->lastPage()) }}" class="{{ $btn }}">{{ $pg->lastPage() }}</a>
                                @endif

                                @if ($pg->hasMorePages())
                                    <a href="{{ $pg->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $btn }} text-lg text-[#C9517E]">›</a>
                                @else
                                    <span class="{{ $btnOff }}" aria-disabled="true">›</span>
                                @endif

                            </div>
                        @endif
                    </nav>
                </div>
            @endif
        </div>

    @endif

</div>
@endsection

@push('scripts')
<script>
document.getElementById('btnUnduhPdf')?.addEventListener('click', function () {
    const btn = this;

    if (btn.dataset.kosong === '1') {
        SikiaSwal.fire({
            icon: 'warning',
            title: 'Belum Ada Data',
            text: 'Belum ada data untuk laporan ini. Silakan pilih periode atau Posyandu lain.',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#C9517E',
        });

        return;
    }

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));

    const baris = [
        ['Jenis Laporan', btn.dataset.jenis],
        ['Periode', btn.dataset.periode],
        ['Posyandu', btn.dataset.wilayah],
        ['Nama File', btn.dataset.file],
    ];

    SikiaSwal.fire({
        title: 'Unduh Laporan PDF',
        html: '<dl class="mt-2 space-y-2 text-left text-sm">' + baris.map(function (b) {
            return '<div class="flex flex-col gap-0.5 sm:flex-row sm:gap-4">'
                 + '<dt class="w-32 shrink-0 text-slate-500">' + esc(b[0]) + '</dt>'
                 + '<dd class="break-all font-semibold text-[#542D3D]">' + esc(b[1]) + '</dd></div>';
        }).join('') + '</dl>',
        showCancelButton: true,
        confirmButtonText: 'Unduh PDF',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (r.isConfirmed) {
            window.open(btn.dataset.url, '_blank');
        }
    });
});

@if (session('error'))
    SikiaSwal.fire({
        icon: 'warning',
        title: 'Belum Ada Data',
        text: @json(session('error')),
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#C9517E',
    });
@endif
</script>
@endpush