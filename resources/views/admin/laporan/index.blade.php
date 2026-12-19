@extends('layouts.app')

@section('title', ($base ?? 'admin') === 'bidan' ? 'Laporan Wilayah' : 'Laporan & Rekapitulasi')

@section('content')
@php
    $base = $base ?? 'admin';
    $isBidan = $base === 'bidan';

    $judul = $isBidan ? 'Laporan Wilayah' : 'Laporan & Rekapitulasi';

    $subjudul = $isBidan
        ? ($namaPosyandu ?? 'Semua Posyandu')
        : ($namaWilayah ?? 'Puskesmas');

    // Kunci tab dipakai untuk route dan PDF.
    $tabs = [
        'rekap-kesehatan'   => 'Rekap Kesehatan',
        'kegiatan-posyandu' => 'Laporan Kegiatan',
        'data-risiko'       => 'Data Risiko',
        'rekap-pemeriksaan' => 'Rekap Kegiatan',
    ];

    $tabAktif = request('tab', 'rekap-kesehatan');

    if (! array_key_exists($tabAktif, $tabs)) {
        $tabAktif = 'rekap-kesehatan';
    }

    // Data grafik (default kosong).
    $grafikRekapKesehatan = $grafikRekapKesehatan ?? [
        'labels' => [], 'ibu_hamil' => [], 'anak' => [], 'risiko_tinggi' => [], 'stunting' => [],
    ];

    $grafikKegiatan = $grafikKegiatan ?? [
        'labels' => [], 'jumlah_kegiatan' => [], 'anak_diperiksa' => [],
    ];

    $grafikRisiko = $grafikRisiko ?? [
        'labels' => [], 'risiko_sedang' => [], 'risiko_tinggi' => [],
    ];

    $grafikPemeriksaan = $grafikPemeriksaan ?? [
        'labels' => [], 'pemeriksaan_ibu' => [], 'pemeriksaan_anak' => [], 'kegiatan_posyandu' => [],
    ];

        $grafikRekapIbu = $grafikRekapIbu ?? [
        'labels' => [], 'risiko_rendah' => [], 'risiko_sedang' => [], 'risiko_tinggi' => [],
    ];

    $grafikRekapAnak = $grafikRekapAnak ?? [
        'labels' => [], 'risiko_rendah' => [], 'risiko_sedang' => [], 'risiko_tinggi' => [], 'stunting' => [],
    ];

    // Grafik tab Rekap Kesehatan: dipisah Ibu Hamil dan Anak.
    $grupRekap = [
        [
            'judul' => 'Grafik Ibu Hamil: Status Risiko per Kelurahan/Desa',
            'data'  => $grafikRekapIbu,
            'seri'  => [
                'risiko_rendah' => 'Risiko rendah',
                'risiko_sedang' => 'Risiko sedang',
                'risiko_tinggi' => 'Risiko tinggi',
            ],
        ],
        [
            'judul' => 'Grafik Anak: Status Risiko dan Stunting per Kelurahan/Desa',
            'data'  => $grafikRekapAnak,
            'seri'  => [
                'risiko_rendah' => 'Risiko rendah',
                'risiko_sedang' => 'Risiko sedang',
                'risiko_tinggi' => 'Risiko tinggi',
                'stunting'      => 'Stunting',
            ],
        ],
    ];

    $warnaRekap = [
        'risiko_rendah' => '#E99AB7',
        'risiko_sedang' => '#F59E0B',
        'risiko_tinggi' => '#DC2626',
        'stunting'      => '#542D3D',
    ];

    // Konfigurasi grafik per tab: judul, sumber data, dan seri (kunci => label).
    $grafikConfig = match ($tabAktif) {
        'rekap-kesehatan' => [
            'judul' => 'Grafik Rekap Kesehatan',
            'data'  => $grafikRekapKesehatan,
            'seri'  => [
                'ibu_hamil'     => 'Ibu hamil',
                'anak'          => 'Anak',
                'risiko_tinggi' => 'Risiko tinggi',
                'stunting'      => 'Stunting',
            ],
        ],
        'kegiatan-posyandu' => [
            'judul' => 'Grafik Kegiatan Posyandu',
            'data'  => $grafikKegiatan,
            'seri'  => [
                'jumlah_kegiatan' => 'Jumlah kegiatan',
                'anak_diperiksa'  => 'Anak diperiksa',
            ],
        ],
        'data-risiko' => [
            'judul' => 'Grafik Risiko Ibu dan Anak',
            'data'  => $grafikRisiko,
            'seri'  => [
                'risiko_sedang' => 'Risiko sedang',
                'risiko_tinggi' => 'Risiko tinggi',
            ],
        ],
        'rekap-pemeriksaan' => [
            'judul' => 'Grafik Rekap Pemeriksaan',
            'data'  => $grafikPemeriksaan,
            'seri'  => [
                'pemeriksaan_ibu'   => 'Pemeriksaan Ibu',
                'pemeriksaan_anak'  => 'Pemeriksaan Anak',
                'kegiatan_posyandu' => 'Kegiatan Posyandu',
            ],
        ],
    };

    $maksGrafik = collect(array_keys($grafikConfig['seri']))
        ->map(fn ($k) => collect($grafikConfig['data'][$k] ?? [])->max() ?? 0)
        ->push(1)
        ->max();

    $lebarGrafik = fn ($nilai, $maksimal) => $maksimal > 0
        ? max(0, min(100, ($nilai / $maksimal) * 100))
        : 0;

    // Filter.
    $periode = $periode ?? request('periode');
    $periodeOptions = $periodeOptions ?? collect();
    $wilayah = $wilayah ?? collect();
    $wilayahTerpilih = $wilayahTerpilih ?? request('wilayah_id');
    $rwTerpilih = $rwTerpilih ?? request('rw_id');
    $daftarRw = $daftarRw ?? collect();

    $periodeLabel = $periode
        ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y')
        : 'Semua Periode';

    $wilayahLabel = ($namaWilayah ?? null)
        ?? auth()->user()->admin?->wilayahKerja?->nama_wilayah
        ?? auth()->user()->bidan?->wilayahKerja?->nama_wilayah
        ?? 'Wilayah belum ditetapkan';

    // Data.
    $ringkasan = array_merge([
        'ibu_hamil' => 0,
        'anak' => 0,
        'ibu_risiko_tinggi' => 0,
        'anak_stunting' => 0,
        'total_data' => 0,
    ], $ringkasan ?? []);

    $rekapWilayah     = $rekapWilayah ?? collect();
    $kegiatanPosyandu = $kegiatanPosyandu ?? collect();
    $kegiatanIbu      = $kegiatanIbu ?? collect();
    $dataRisiko       = $dataRisiko ?? collect();
    $dataRisikoIbu    = $dataRisikoIbu ?? collect();
    $dataRisikoAnak   = $dataRisikoAnak ?? collect();
    $rekapPemeriksaan = $rekapPemeriksaan ?? collect();

    // Pagination sisi tampilan (dipakai jika controller belum mengirim paginator).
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
    $kegiatanIbu      = $jadikanPaginator($kegiatanIbu);
    $dataRisiko       = $jadikanPaginator($dataRisiko);
    $dataRisikoIbu    = $jadikanPaginator($dataRisikoIbu);
    $dataRisikoAnak   = $jadikanPaginator($dataRisikoAnak);

    $adaRutePdf = \Illuminate\Support\Facades\Route::has($base . '.laporan.pdf');

    $hitung = fn ($x) => $x instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? $x->total()
        : collect($x)->count();

    $kartu = [
        ['Ibu hamil', $ringkasan['ibu_hamil']],
        ['Anak', $ringkasan['anak']],
        ['Ibu risiko tinggi', $ringkasan['ibu_risiko_tinggi']],
        ['Anak stunting', $ringkasan['anak_stunting']],
    ];

    // Data kosong per tab.
    $kosong = match ($tabAktif) {
        'rekap-kesehatan' => (
            (int) $ringkasan['ibu_hamil']
            + (int) $ringkasan['anak']
            + (int) $ringkasan['ibu_risiko_tinggi']
            + (int) $ringkasan['anak_stunting']
            + (int) $ringkasan['total_data']
        ) === 0,

        'kegiatan-posyandu' => ($hitung($kegiatanPosyandu) + $hitung($kegiatanIbu)) === 0,
        'data-risiko'       => ($hitung($dataRisikoIbu) + $hitung($dataRisikoAnak)) === 0,

        'rekap-pemeriksaan' => (
            collect($rekapPemeriksaan)->sum('pemeriksaan_ibu')
            + collect($rekapPemeriksaan)->sum('pemeriksaan_anak')
            + collect($rekapPemeriksaan)->sum('kegiatan_posyandu')
        ) === 0,
    };

    $pesanKosong = match ($tabAktif) {
        'rekap-kesehatan'   => 'Data rekap belum tersedia pada periode ini.',
        'kegiatan-posyandu' => 'Belum ada kegiatan Posyandu pada periode ini.',
        'data-risiko'       => 'Tidak ada ibu dan anak berisiko pada periode ini.',
        'rekap-pemeriksaan' => 'Belum ada pemeriksaan atau kegiatan pada periode ini.',
    };

    // Judul card per tab.
    $judulCard = match ($tabAktif) {
        'rekap-kesehatan'   => $isBidan ? 'Rekap per Posyandu (RW)' : 'Rekap per kelurahan/desa',
        'kegiatan-posyandu' => 'Laporan Kegiatan Posyandu',
        'data-risiko'       => 'Data Risiko Ibu dan Anak',
        'rekap-pemeriksaan' => 'Rekap Kegiatan per Bulan',
    };

    // Parameter dan label PDF (berbeda untuk Bidan dan Admin).
    $paramPdf = array_merge(request()->query(), [
        'tab' => $tabAktif,
        'periode' => $periode,
    ]);

    if ($isBidan) {
        $paramPdf['rw_id'] = $rwTerpilih;
        $labelWilayahPdf = $namaPosyandu ?? 'Semua Posyandu';
    } else {
        $paramPdf['wilayah_id'] = $wilayahTerpilih;
        $labelWilayahPdf = $wilayahLabel;
    }

    // Kelas CSS.
    $fieldClass = 'w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnTampilkan = 'w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnPdf = 'w-full rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-2.5 text-center text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
    $thClass = 'whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wide text-slate-500';
    $tdClass = 'px-4 py-3 text-sm text-slate-800';

    // Badge tabel Data Risiko.
    $badgeStunting = [
        'Sangat pendek' => 'bg-red-100 text-red-600',
        'Pendek' => 'bg-amber-100 text-amber-700',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            {{ $judul }}
        </h1>

        <p class="mt-1 text-sm font-medium text-slate-500">
            {{ $subjudul }}
        </p>
    </div>

    {{-- Tab laporan --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1 sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route($base . '.laporan.index', array_merge(request()->query(), [
                        'tab' => $key,
                        'page' => null,
                        'page_ibu' => null,
                        'page_anak' => null,
                        'page_posyandu' => null,
                        'page_ibu_kegiatan' => null,
                    ])) }}"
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

    {{-- Filter laporan --}}
    <form method="GET" action="{{ route($base . '.laporan.index') }}">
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
                @if ($isBidan)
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
                @else
                    <label for="wilayah_id" class="sr-only">Wilayah</label>
                    <select id="wilayah_id" name="wilayah_id" class="{{ $fieldClass }}">
                        <option value="">Semua Wilayah</option>
                        @foreach ($wilayah as $itemWilayah)
                            <option
                                value="{{ $itemWilayah->id }}"
                                @selected((string) $wilayahTerpilih === (string) $itemWilayah->id)
                            >
                                {{ $itemWilayah->nama_wilayah }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <button type="submit" class="{{ $btnTampilkan }} lg:w-auto">
                Tampilkan
            </button>

            @if ($adaRutePdf)
                <button
                    type="button"
                    id="btnUnduhPdf"
                    data-url="{{ route($base . '.laporan.pdf', $paramPdf) }}"
                    data-jenis="{{ $tabs[$tabAktif] }}"
                    data-periode="{{ $periodeLabel }}"
                    data-wilayah="{{ $labelWilayahPdf }}"
                    data-file="laporan-{{ $tabAktif }}-{{ $periode ?: 'semua-periode' }}.pdf"
                    data-kosong="{{ $kosong ? '1' : '0' }}"
                    class="{{ $btnPdf }} sm:col-span-2 lg:w-auto"
                >
                    Unduh PDF
                </button>
            @endif

        </div>
    </form>

    @if ($kosong)

        {{-- Data belum tersedia --}}
        <div
            class="flex items-start gap-2.5 rounded-xl border-2 border-red-500 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"
            role="alert"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
            </svg>

            <p>{{ $pesanKosong }} Silakan pilih periode atau wilayah lain.</p>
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

              {{-- Kartu ringkasan: hanya tab Rekap Kesehatan, dipisah Ibu Hamil dan Anak --}}
        @if ($tabAktif === 'rekap-kesehatan')

            <div>
                <h2 class="mb-2 text-sm font-bold text-[#542D3D]">Ibu Hamil</h2>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @foreach ([
                        ['Ibu hamil terdaftar', $ringkasan['ibu_hamil']],
                        ['Risiko rendah', $ringkasan['ibu_rendah'] ?? 0],
                        ['Risiko sedang', $ringkasan['ibu_sedang'] ?? 0],
                        ['Risiko tinggi', $ringkasan['ibu_tinggi'] ?? 0],
                    ] as [$labelKartu, $nilai])
                        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                            <p class="text-sm font-semibold text-[#542D3D]">{{ $labelKartu }}</p>
                            <p class="mt-2 text-2xl font-bold leading-none text-[#C9517E]">{{ $nilai }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h2 class="mb-2 text-sm font-bold text-[#542D3D]">Anak</h2>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    @foreach ([
                        ['Anak terdaftar', $ringkasan['anak']],
                        ['Risiko rendah', $ringkasan['anak_rendah'] ?? 0],
                        ['Risiko sedang', $ringkasan['anak_sedang'] ?? 0],
                        ['Risiko tinggi', $ringkasan['anak_tinggi'] ?? 0],
                        ['Stunting', $ringkasan['anak_stunting']],
                    ] as [$labelKartu, $nilai])
                        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                            <p class="text-sm font-semibold text-[#542D3D]">{{ $labelKartu }}</p>
                            <p class="mt-2 text-2xl font-bold leading-none text-[#C9517E]">{{ $nilai }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

        @endif


        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

            <h2 class="px-4 pb-1 pt-4 text-sm font-bold text-[#542D3D]">
                {{ $judulCard }}
            </h2>

                       {{-- Grafik --}}
            @if ($tabAktif === 'rekap-kesehatan')

                @foreach ($grupRekap as $grup)
                    @php
                        $maksRekap = collect(array_keys($grup['seri']))
                            ->map(fn ($k) => collect($grup['data'][$k] ?? [])->max() ?? 0)
                            ->push(1)
                            ->max();
                    @endphp

                    <div class="mx-4 mb-4 mt-3 rounded-xl border border-[#F1D5E0] bg-white p-4">
                        <h3 class="mb-4 text-sm font-bold text-[#542D3D]">{{ $grup['judul'] }}</h3>

                        @forelse ($grup['data']['labels'] as $i => $labelGrafik)
                            <div class="mb-5">
                                <p class="mb-2 text-sm font-bold text-[#542D3D]">{{ $labelGrafik }}</p>

                                @foreach ($grup['seri'] as $kunci => $namaSeri)
                                    @php $nilai = $grup['data'][$kunci][$i] ?? 0; @endphp

                                    <div class="mb-2">
                                        <div class="mb-1 flex justify-between text-xs text-slate-600">
                                            <span>{{ $namaSeri }}</span>
                                            <span class="font-semibold">{{ $nilai }}</span>
                                        </div>
                                        <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                            <div
                                                class="h-full rounded-full"
                                                style="width: {{ $lebarGrafik($nilai, $maksRekap) }}%; background: {{ $warnaRekap[$kunci] ?? '#C9517E' }}"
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

            @else

                <div class="mx-4 mb-4 mt-3 rounded-xl border border-[#F1D5E0] bg-white p-4">
                    <h3 class="mb-4 text-sm font-bold text-[#542D3D]">
                        {{ $grafikConfig['judul'] }}
                    </h3>

                    @forelse ($grafikConfig['data']['labels'] as $i => $labelGrafik)
                        <div class="mb-5">
                            <p class="mb-2 text-sm font-bold text-[#542D3D]">{{ $labelGrafik }}</p>

                            @foreach ($grafikConfig['seri'] as $kunci => $namaSeri)
                                @php $nilai = $grafikConfig['data'][$kunci][$i] ?? 0; @endphp

                                <div class="mb-2">
                                    <div class="mb-1 flex justify-between text-xs text-slate-600">
                                        <span>{{ $namaSeri }}</span>
                                        <span class="font-semibold">{{ $nilai }}</span>
                                    </div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                        <div
                                            class="h-full rounded-full bg-[#C9517E]"
                                            style="width: {{ $lebarGrafik($nilai, $maksGrafik) }}%"
                                        ></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Data grafik belum tersedia.</p>
                    @endforelse
                </div>

            @endif

            {{-- 1. REKAP KESEHATAN: hanya kartu dan grafik, tabel dihapus --}}
            @if ($tabAktif === 'rekap-kesehatan')

                <div class="pb-1"></div>

            {{-- 2. LAPORAN KEGIATAN --}}
            @elseif ($tabAktif === 'kegiatan-posyandu')

                <h3 class="px-4 pb-2 pt-4 text-sm font-bold text-[#542D3D]">Jadwal Kegiatan Ibu Hamil</h3>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left">
                        <thead class="border-y border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Tanggal</th>
                                <th class="{{ $thClass }}">Jenis Kegiatan</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Lokasi</th>
                                <th class="{{ $thClass }}">Ibu Sudah Diperiksa</th>
                                <th class="{{ $thClass }}">Ibu Belum Diperiksa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse ($kegiatanIbu as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="{{ $tdClass }}">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kelurahan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->lokasi ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->ibu_diperiksa ?? 0 }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->ibu_belum ?? 0 }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="{{ $tdClass }} text-center text-slate-500">Belum ada jadwal kegiatan ibu hamil.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('admin.laporan._pagination', ['pg' => $kegiatanIbu])

                <h3 class="px-4 pb-2 pt-6 text-sm font-bold text-[#542D3D]">Jadwal Kegiatan Posyandu (Anak)</h3>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead class="border-y border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Tanggal</th>
                                <th class="{{ $thClass }}">Jenis Kegiatan</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Lokasi</th>
                                <th class="{{ $thClass }}">Anak Sudah Diperiksa</th>
                                <th class="{{ $thClass }}">Anak Belum Diperiksa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse ($kegiatanPosyandu as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="{{ $tdClass }}">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kelurahan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->lokasi ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_diperiksa ?? 0 }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_belum ?? 0 }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="{{ $tdClass }} text-center text-slate-500">Belum ada jadwal kegiatan Posyandu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('admin.laporan._pagination', ['pg' => $kegiatanPosyandu])

            {{-- 3. DATA RISIKO --}}
            @elseif ($tabAktif === 'data-risiko')

                <h3 class="px-4 pb-2 pt-4 text-sm font-bold text-[#542D3D]">Data Risiko Ibu Hamil</h3>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-left">
                        <thead class="border-y border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse ($dataRisikoIbu as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $item->risiko === 'Sedang' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-600' }}">
                                                {{ $item->risiko }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="{{ $tdClass }} text-center text-slate-500">Tidak ada ibu hamil berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('admin.laporan._pagination', ['pg' => $dataRisikoIbu])

                <h3 class="px-4 pb-2 pt-6 text-sm font-bold text-[#542D3D]">Data Risiko Anak (Posyandu)</h3>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left">
                        <thead class="border-y border-[#F1D5E0]">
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
                            @forelse ($dataRisikoAnak as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $item->risiko === 'Sedang' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-600' }}">
                                                {{ $item->risiko }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->stunting))
                                            <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeStunting[$item->stunting] ?? 'bg-red-100 text-red-600' }}">
                                                {{ $item->stunting }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="{{ $tdClass }} text-center text-slate-500">Tidak ada anak berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('admin.laporan._pagination', ['pg' => $dataRisikoAnak])

            {{-- 4. REKAP KEGIATAN --}}
            @else

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[30rem] text-left">
                        <thead class="border-y border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Bulan</th>
                                <th class="{{ $thClass }}">Pemeriksaan Ibu Hamil</th>
                                <th class="{{ $thClass }}">Pemeriksaan Anak</th>
                                <th class="{{ $thClass }}">Kegiatan Posyandu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($rekapPemeriksaan as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->bulan }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_ibu }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_anak }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kegiatan_posyandu }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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

    // Jika data kosong, tampilkan notifikasi tanpa pindah halaman.
    if (btn.dataset.kosong === '1') {
        SikiaSwal.fire({
            icon: 'warning',
            title: 'Belum Ada Data',
            text: 'Belum ada data untuk laporan ini. Silakan pilih periode atau wilayah lain.',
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
        ['Wilayah', btn.dataset.wilayah],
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

// Notifikasi jika pengguna membuka URL PDF langsung dan server menolak data kosong.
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