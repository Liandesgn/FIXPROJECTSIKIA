@extends('layouts.app')

@section('title', 'Laporan Super Admin')

@section('content')
@php
    $tabs = [
        'rekap-kesehatan' => 'Rekap Kesehatan',
        'laporan-kegiatan' => 'Laporan Kegiatan',
        'data-risiko' => 'Data Risiko',
        'rekap-kegiatan' => 'Rekap Kegiatan',
    ];

    $tabAktif = $tab ?? 'rekap-kesehatan';
    $periode = $periode ?? null;
    $puskesmasId = $puskesmasId ?? null;
    $namaPuskesmas = $namaPuskesmas ?? 'Semua Puskesmas';
    $kosong = $kosong ?? false;

    $periodeLabel = $periode
        ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y')
        : 'Semua Periode';

    $namaFile = \Illuminate\Support\Str::slug(
        ($tabs[$tabAktif] ?? 'Laporan')
        .'_'.$namaPuskesmas
        .'_'.($periode ?? 'Semua Periode')
    ).'.pdf';

    $fieldClass = 'w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $thClass = 'whitespace-nowrap px-4 py-3 text-xs font-bold uppercase tracking-wide text-[#542D3D]';
    $tdClass = 'px-4 py-3.5 text-sm text-slate-800';

    $ringkasan = $ringkasan ?? [
        'ibu_hamil' => 0,
        'anak' => 0,
        'ibu_risiko_tinggi' => 0,
        'anak_stunting' => null,
    ];

    // Membagi data menjadi 10 baris per halaman.
    $paginasi = function ($data, int $perHalaman = 10) {
        if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $pg = $data;
        } else {
            $semua = collect($data)->values();
            $total = $semua->count();
            $halamanTerakhir = max(1, (int) ceil($total / $perHalaman));
            $halaman = min(max(1, (int) request('page', 1)), $halamanTerakhir);

            $pg = new \Illuminate\Pagination\LengthAwarePaginator(
                $semua->forPage($halaman, $perHalaman)->values(),
                $total,
                $perHalaman,
                $halaman,
                ['path' => url()->current()]
            );
        }

        return $pg->appends(request()->except('page'));
    };

@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- JUDUL --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Laporan Super Admin
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Pantau rekap kesehatan dan kegiatan dari seluruh Puskesmas.
        </p>
    </div>

    {{-- TAB --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-2 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('superadmin.laporan.index', array_merge(request()->query(), ['tab' => $key, 'page' => null])) }}"
                    @if ($tabAktif === $key) aria-current="page" @endif
                    class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition
                    {{ $tabAktif === $key
                        ? 'bg-[#C9517E] text-white shadow-sm'
                        : 'text-[#542D3D] hover:bg-[#FCE7F0]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- FILTER --}}
    <form
        method="GET"
        action="{{ route('superadmin.laporan.index') }}"
        class="grid gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm sm:grid-cols-2 lg:flex lg:items-center"
    >
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div>
            <label for="periode" class="sr-only">Periode</label>
            <input
                id="periode"
                type="month"
                name="periode"
                value="{{ $periode }}"
                class="{{ $fieldClass }} lg:w-52"
            >
        </div>

        <div>
            <label for="puskesmas_id" class="sr-only">Puskesmas</label>
            <select id="puskesmas_id" name="puskesmas_id" class="{{ $fieldClass }} lg:w-72">
                <option value="">Semua Puskesmas</option>

                @foreach ($puskesmas as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected((string) $puskesmasId === (string) $item->id)
                    >
                        {{ $item->nama_puskesmas }}
                        — {{ $item->kecamatan?->nama_kecamatan ?? '-' }}
                    </option>
                @endforeach
            </select>
        </div>

        <button
            type="submit"
            class="rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40"
        >
            Tampilkan
        </button>

        <button
            type="button"
            id="btnUnduhPdf"
            data-url="{{ route('superadmin.laporan.pdf', request()->query()) }}"
            data-jenis="{{ $tabs[$tabAktif] ?? 'Laporan' }}"
            data-periode="{{ $periodeLabel }}"
            data-puskesmas="{{ $namaPuskesmas }}"
            data-file="{{ $namaFile }}"
            data-kosong="{{ $kosong ? '1' : '0' }}"
            class="w-full rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-2.5 text-center text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:col-span-2 lg:ml-auto lg:w-auto"
        >
            Unduh PDF
        </button>
    </form>

    {{-- PESAN DATA KOSONG --}}
    @if ($kosong)
        <div class="rounded-xl border-2 border-red-500 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            {{ $pesanKosong ?? 'Belum ada data untuk laporan ini.' }}
            Silakan pilih periode atau Puskesmas lain.
        </div>

        <div class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-10 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/>
                </svg>
            </span>
            <p class="text-sm font-semibold text-slate-600">
                Tidak ada data untuk ditampilkan
            </p>
        </div>

  {{-- REKAP KESEHATAN --}}
@elseif ($tabAktif === 'rekap-kesehatan')

    @php
        $pgRekap = $paginasi($rekapPuskesmas ?? []);

       // Rekap Risiko Ibu Hamil.
$rekapIbu = [
    'judul' => 'Rekap Risiko Ibu Hamil',
    'total' => 'ibu_total_diperiksa',
    'kategori' => [
        ['label' => 'Risiko Rendah', 'field' => 'ibu_risiko_rendah', 'warna' => 'bg-green-500'],
        ['label' => 'Risiko Sedang', 'field' => 'ibu_risiko_sedang', 'warna' => 'bg-yellow-500'],
        ['label' => 'Risiko Tinggi', 'field' => 'ibu_risiko_tinggi', 'warna' => 'bg-red-500'],
    ],
];

// Rekap Risiko Anak.
$rekapAnakRisiko = [
    'judul' => 'Rekap Risiko Anak',
    'total' => 'anak_total_diperiksa',
    'kategori' => [
        ['label' => 'Risiko Rendah', 'field' => 'anak_risiko_rendah', 'warna' => 'bg-green-500'],
        ['label' => 'Risiko Sedang', 'field' => 'anak_risiko_sedang', 'warna' => 'bg-yellow-500'],
        ['label' => 'Risiko Tinggi', 'field' => 'anak_risiko_tinggi', 'warna' => 'bg-red-500'],
    ],
];

// Rekap Status Stunting Anak.
$rekapStunting = [
    'judul' => 'Rekap Status Stunting Anak',
    'total' => 'stunting_total_diperiksa',
    'kategori' => [
        ['label' => 'Normal', 'field' => 'stunting_normal', 'warna' => 'bg-green-500'],
        ['label' => 'Normal (Waspada)', 'field' => 'stunting_waspada', 'warna' => 'bg-yellow-500'],
        ['label' => 'Pendek', 'field' => 'stunting_pendek', 'warna' => 'bg-orange-500'],
        ['label' => 'Sangat Pendek', 'field' => 'stunting_sangat_pendek', 'warna' => 'bg-red-500'],
    ],
];

        $daftarRekap = [
            $rekapIbu,
            $rekapAnakRisiko,
            $rekapStunting,
        ];
    @endphp

 


    {{-- GRAFIK DAN TABEL TERPISAH --}}
    @foreach ($daftarRekap as $rekap)
        @php
            $maksGrafik = max(
                1,
                collect($rekapPuskesmas)->max(function ($item) use ($rekap) {
                    return max(array_map(
                        fn ($kategori) => (int) ($item->{$kategori['field']} ?? 0),
                        $rekap['kategori']
                    ));
                }) ?? 0
            );
        @endphp

        {{-- GRAFIK --}}
        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
            <h2 class="font-bold text-[#542D3D]">
                Grafik {{ $rekap['judul'] }}
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Perbandingan jumlah berdasarkan Kecamatan dan Puskesmas.
            </p>

            {{-- LEGENDA --}}
            <div class="mt-4 flex flex-wrap gap-4">
                @foreach ($rekap['kategori'] as $kategori)
                    <div class="flex items-center gap-2 text-xs text-slate-600">
                        <span class="h-3 w-3 rounded-sm {{ $kategori['warna'] }}"></span>
                        {{ $kategori['label'] }}
                    </div>
                @endforeach
            </div>

            <div class="mt-5 space-y-5">
                @forelse ($rekapPuskesmas as $item)
                    <div>
                        <p class="mb-3 text-sm font-bold text-[#542D3D]">
                            {{ $item->nama_kecamatan }} — {{ $item->nama_puskesmas }}
                        </p>

                        @foreach ($rekap['kategori'] as $kategori)
                            @php
                                $jumlah = $item->{$kategori['field']} ?? null;
                                $nilai = (int) ($jumlah ?? 0);
                            @endphp

                            <div class="mb-3 last:mb-0">
                                <div class="mb-1 flex justify-between gap-3 text-xs">
                                    <span class="text-slate-600">{{ $kategori['label'] }}</span>
                                    <span class="font-bold text-[#542D3D]">
                                        {{ $jumlah === null ? '—' : number_format($nilai) }}
                                    </span>
                                </div>

                                <div class="h-3 overflow-hidden rounded-full bg-[#FCE7F0]">
                                    <div
                                        class="h-full rounded-full {{ $kategori['warna'] }}"
                                        style="width: {{ ($nilai / $maksGrafik) * 100 }}%"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-slate-500">
                        Belum ada data untuk grafik.
                    </p>
                @endforelse
            </div>
        </div>

        {{-- TABEL --}}
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">
                    {{ $rekap['judul'] }}
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Jumlah berdasarkan Kecamatan dan Puskesmas.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[65rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Kecamatan</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }} text-center">Total</th>

                            @foreach ($rekap['kategori'] as $kategori)
                                <th class="{{ $thClass }} text-center">
                                    {{ $kategori['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($pgRekap as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }}">
                                    {{ $item->nama_kecamatan }}
                                </td>

                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                                    {{ $item->nama_puskesmas }}
                                </td>

                                <td class="{{ $tdClass }} text-center font-semibold">
                                    {{ number_format($item->{$rekap['total']}) }}
                                </td>

                                @foreach ($rekap['kategori'] as $kategori)
                                    @php
                                        $jumlah = $item->{$kategori['field']} ?? null;
                                    @endphp

                                    <td class="{{ $tdClass }} text-center">
                                        {{ $jumlah === null ? '—' : number_format($jumlah) }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="{{ 3 + count($rekap['kategori']) }}"
                                    class="px-4 py-8 text-center text-sm text-slate-500"
                                >
                                    Belum ada data rekap.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
                <x-pagination :paginator="$pgRekap" satuan="data" />
            </div>
        </div>
    @endforeach

    {{-- LAPORAN KEGIATAN --}}
    @elseif ($tabAktif === 'laporan-kegiatan')

        @php
            $pgKegiatan = $paginasi($kegiatanPosyandu ?? []);
            $maksKegiatan = max(1, collect($grafikLaporanKegiatan ?? [])->max('jumlah_kegiatan') ?? 0);
        @endphp

        {{-- GRAFIK JUMLAH KEGIATAN PER POSYANDU --}}
        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
            <h2 class="font-bold text-[#542D3D]">Jumlah Kegiatan per Posyandu</h2>
            <p class="mt-1 text-xs text-slate-500">
                Perbandingan jumlah kegiatan Posyandu berdasarkan Puskesmas dan Kecamatan.
            </p>

            <div class="mt-5 space-y-4">
                @foreach ($grafikLaporanKegiatan as $item)
                    <div>
                        <div class="mb-1 flex flex-col justify-between gap-1 text-sm sm:flex-row">
                            <span class="font-semibold text-[#542D3D]">
                                                                {{ $item->nama_puskesmas !== '-' ? $item->nama_puskesmas.' - ' : '' }}{{ $item->nama_posyandu }}
                                @if ($item->nama_kecamatan !== '-')
                                    <span class="font-normal text-slate-500">({{ $item->nama_kecamatan }})</span>
                                @endif
                            </span>
                            <span class="font-bold text-[#C9517E]">
                                {{ $item->jumlah_kegiatan }} kegiatan
                            </span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-[#FCE7F0]">
                            <div
                                class="h-full rounded-full bg-[#C9517E]"
                                style="width: {{ ($item->jumlah_kegiatan / $maksKegiatan) * 100 }}%"
                            ></div>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $item->anak_diperiksa }} anak diperiksa
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

      

{{-- TABEL PEMERIKSAAN IBU HAMIL --}}
@php
    $pgIbuHamil = $paginasi($jadwalPemeriksaanIbu ?? []);
@endphp

<div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
    <div class="border-b border-[#F1D5E0] px-4 py-4">
        <h2 class="font-bold text-[#542D3D]">
            Daftar Kegiatan Pemeriksaan Ibu Hamil
        </h2>
        <p class="mt-1 text-xs text-slate-500">
            Jumlah Ibu Hamil berdasarkan wilayah pada setiap jadwal pemeriksaan.
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[75rem] text-left">
            <thead class="bg-[#FCE7F0]">
                <tr>
                    <th class="{{ $thClass }}">Tanggal</th>
                    <th class="{{ $thClass }}">Puskesmas</th>
                    <th class="{{ $thClass }}">Kecamatan</th>
                    <th class="{{ $thClass }}">Wilayah</th>
                    <th class="{{ $thClass }}">Lokasi</th>
                    <th class="{{ $thClass }} text-center">Total Ibu Hamil</th>
                    <th class="{{ $thClass }} text-center">Sudah Diperiksa</th>
                    <th class="{{ $thClass }} text-center">Belum Diperiksa</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#F7E6ED]">
                @forelse ($pgIbuHamil as $item)
                    <tr class="transition hover:bg-[#FCE7F0]/50">
                        <td class="{{ $tdClass }} whitespace-nowrap">
                            {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                        <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                        <td class="{{ $tdClass }}">{{ $item->nama_wilayah }}</td>
                        <td class="{{ $tdClass }}">{{ $item->lokasi }}</td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->total_ibu_hamil) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-[#C9517E]">
                            {{ number_format($item->ibu_diperiksa_count) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-red-600">
                            {{ number_format($item->ibu_belum_diperiksa) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">
                            Belum ada jadwal pemeriksaan Ibu Hamil.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
                <x-pagination :paginator="$pgIbuHamil" satuan="data" />
            </div>
</div>

{{-- TABEL PEMERIKSAAN ANAK --}}
@php
    $pgKegiatan = $paginasi($kegiatanPosyandu ?? []);
@endphp

<div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
    <div class="border-b border-[#F1D5E0] px-4 py-4">
        <h2 class="font-bold text-[#542D3D]">
            Daftar Kegiatan Pemeriksaan Anak (Posyandu)
        </h2>
        <p class="mt-1 text-xs text-slate-500">
            Jumlah Anak berdasarkan seluruh Anak terdaftar pada RW kegiatan Posyandu.
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[75rem] text-left">
            <thead class="bg-[#FCE7F0]">
                <tr>
                    <th class="{{ $thClass }}">Tanggal</th>
                    <th class="{{ $thClass }}">Jenis Kegiatan</th>
                    <th class="{{ $thClass }}">Posyandu</th>
                    <th class="{{ $thClass }}">Lokasi</th>
                    <th class="{{ $thClass }} text-center">Total Anak</th>
                    <th class="{{ $thClass }} text-center">Sudah Diperiksa</th>
                    <th class="{{ $thClass }} text-center">Belum Diperiksa</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#F7E6ED]">
                @forelse ($pgKegiatan as $item)
                    <tr class="transition hover:bg-[#FCE7F0]/50">
                        <td class="{{ $tdClass }} whitespace-nowrap">
                            {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                            {{ $item->jenis_kegiatan ?? '-' }}
                        </td>
                        <td class="{{ $tdClass }}">{{ $item->nama_posyandu }}</td>
                        <td class="{{ $tdClass }}">{{ $item->lokasi ?? '-' }}</td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->total_anak) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-[#C9517E]">
                            {{ number_format($item->pemeriksaan_count) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-red-600">
                            {{ number_format($item->anak_belum_diperiksa) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-500">
                            Belum ada kegiatan pemeriksaan Anak (Posyandu).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
                <x-pagination :paginator="$pgKegiatan" satuan="data" />
            </div>
</div>

  

{{-- DATA RISIKO --}}
@elseif ($tabAktif === 'data-risiko')

    @php
       // Ambil data risiko yang hanya berstatus Sedang dan Tinggi.
$dataRisikoTerpilih = collect($dataRisiko ?? [])
    ->filter(function ($item) {
        return in_array(
            strtolower(trim($item->risiko ?? '')),
            ['sedang', 'tinggi']
        );
    })
    ->values();

// Pisahkan data Ibu Hamil dan Anak.
$risikoIbuHamil = $dataRisikoTerpilih
    ->where('jenis', 'Ibu Hamil')
    ->values();

$risikoAnak = $dataRisikoTerpilih
    ->where('jenis', 'Anak')
    ->values();

// Pagination masing-masing tabel.
$pgRisikoIbu = $paginasi($risikoIbuHamil);
$pgRisikoAnak = $paginasi($risikoAnak);

// Hitung ulang grafik berdasarkan data Sedang dan Tinggi saja.
$grafikDataRisiko = collect($grafikDataRisiko ?? [])
    ->map(function ($item) use ($risikoIbuHamil, $risikoAnak) {
        $item->ibu_hamil = $risikoIbuHamil
            ->where('nama_puskesmas', $item->nama_puskesmas)
            ->count();

        $item->anak = $risikoAnak
            ->where('nama_puskesmas', $item->nama_puskesmas)
            ->count();

        return $item;
    });

$maksIbu = max(1, (int) ($grafikDataRisiko->max('ibu_hamil') ?? 0));
$maksAnak = max(1, (int) ($grafikDataRisiko->max('anak') ?? 0));
    @endphp

    {{-- GRAFIK RISIKO IBU HAMIL --}}
    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-5 shadow-sm">
        <div class="border-b border-[#F1D5E0] pb-4">
            <h2 class="font-bold text-[#542D3D]">
                Grafik Risiko Ibu Hamil per Puskesmas
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Jumlah Ibu Hamil dengan risiko sedang dan tinggi berdasarkan pemeriksaan terakhir.
            </p>
        </div>

        <div class="mt-5 space-y-4">
            @forelse ($grafikDataRisiko as $item)
                @php
                    $jumlah = (int) $item->ibu_hamil;
                @endphp

                <div>
                    <div class="mb-1 flex justify-between gap-3 text-sm">
                        <span class="font-semibold text-[#542D3D]">
                            {{ $item->nama_puskesmas }}
                        </span>
                        <span class="font-bold text-[#C9517E]">
                            {{ number_format($jumlah) }} Ibu
                        </span>
                    </div>

                    <div class="h-4 overflow-hidden rounded-full bg-[#FCE7F0]">
                        <div
                            class="h-full rounded-full bg-[#C9517E]"
                            style="width: {{ ($jumlah / $maksIbu) * 100 }}%"
                        ></div>
                    </div>
                </div>
            @empty
                <p class="py-5 text-center text-sm text-slate-500">
                    Belum ada data risiko Ibu Hamil.
                </p>
            @endforelse
        </div>
    </div>

    {{-- TABEL RISIKO IBU HAMIL --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] px-4 py-4">
            <h2 class="font-bold text-[#542D3D]">
                Data Risiko Ibu Hamil
            </h2>
            <p class="mt-1 text-xs text-slate-500">
               Daftar Ibu Hamil dengan status perlu perhatian berdasarkan pemeriksaan terakhir.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[65rem] text-left">
                <thead class="bg-[#FCE7F0]">
                    <tr>
                        <th class="{{ $thClass }}">Nama Ibu</th>
                        <th class="{{ $thClass }}">Puskesmas</th>
                        <th class="{{ $thClass }}">Kecamatan</th>
                        <th class="{{ $thClass }}">Kelurahan/Desa</th>
                        <th class="{{ $thClass }}">Status</th>
                        <th class="{{ $thClass }}">Tanggal Pemeriksaan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($pgRisikoIbu as $item)
                        <tr class="transition hover:bg-[#FCE7F0]/50">
                            <td class="{{ $tdClass }} font-semibold text-[#542D3D]">
                                {{ $item->nama }}
                            </td>
                            <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                            <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                            <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                           <td class="{{ $tdClass }}">
                                <span class="rounded-lg bg-yellow-100 px-2.5 py-1 text-xs font-bold text-yellow-700">
                                    Perlu Perhatian
                                </span>
                            </td>
                            <td class="{{ $tdClass }} whitespace-nowrap">
                                {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                Belum ada data risiko Ibu Hamil.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
            <x-pagination :paginator="$pgRisikoIbu" satuan="data" />
        </div>
    </div>

    {{-- GRAFIK RISIKO ANAK --}}
    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-5 shadow-sm">
        <div class="border-b border-[#F1D5E0] pb-4">
            <h2 class="font-bold text-[#542D3D]">
                Grafik Risiko Anak per Puskesmas
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Jumlah Anak dengan risiko sedang dan tinggi berdasarkan pemeriksaan terakhir.
            </p>
        </div>

        <div class="mt-5 space-y-4">
            @forelse ($grafikDataRisiko as $item)
                @php
                    $jumlah = (int) $item->anak;
                @endphp

                <div>
                    <div class="mb-1 flex justify-between gap-3 text-sm">
                        <span class="font-semibold text-[#542D3D]">
                            {{ $item->nama_puskesmas }}
                        </span>
                        <span class="font-bold text-[#542D3D]">
                            {{ number_format($jumlah) }} Anak
                        </span>
                    </div>

                    <div class="h-4 overflow-hidden rounded-full bg-[#FCE7F0]">
                        <div
                            class="h-full rounded-full bg-[#542D3D]"
                            style="width: {{ ($jumlah / $maksAnak) * 100 }}%"
                        ></div>
                    </div>
                </div>
            @empty
                <p class="py-5 text-center text-sm text-slate-500">
                    Belum ada data risiko Anak.
                </p>
            @endforelse
        </div>
    </div>

    {{-- TABEL RISIKO ANAK --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] px-4 py-4">
            <h2 class="font-bold text-[#542D3D]">
                Data Risiko Anak
            </h2>
            <p class="mt-1 text-xs text-slate-500">
              Daftar Anak dengan status perlu perhatian berdasarkan pemeriksaan terakhir.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[75rem] text-left">
                <thead class="bg-[#FCE7F0]">
                    <tr>
                        <th class="{{ $thClass }}">Nama Anak</th>
                        <th class="{{ $thClass }}">Puskesmas</th>
                        <th class="{{ $thClass }}">Kecamatan</th>
                        <th class="{{ $thClass }}">Kelurahan/Desa</th>
                        <th class="{{ $thClass }}">Tingkat Risiko</th>
                        <th class="{{ $thClass }}">Status Stunting</th>
                        <th class="{{ $thClass }}">Tanggal Pemeriksaan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($pgRisikoAnak as $item)
                        <tr class="transition hover:bg-[#FCE7F0]/50">
                            <td class="{{ $tdClass }} font-semibold text-[#542D3D]">
                                {{ $item->nama }}
                            </td>
                            <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                            <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                            <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                            <td class="{{ $tdClass }}">
                                <span class="rounded-lg px-2.5 py-1 text-xs font-bold
                                    {{ strtolower($item->risiko) === 'tinggi'
                                        ? 'bg-red-100 text-red-700'
                                        : 'bg-yellow-100 text-yellow-700' }}">
                                    {{ $item->risiko }}
                                </span>
                            </td>
                            <td class="{{ $tdClass }}">
                                {{ $item->stunting }}
                            </td>
                            <td class="{{ $tdClass }} whitespace-nowrap">
                                {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                Belum ada data risiko Anak.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
            <x-pagination :paginator="$pgRisikoAnak" satuan="data" />
        </div>
    </div>


    {{-- REKAP KEGIATAN --}}
    @elseif ($tabAktif === 'rekap-kegiatan')

        @php
            $maksRekap = max(
                1,
                collect($rekapKegiatan)->max(function ($item) {
                    return max($item->pemeriksaan_ibu, $item->pemeriksaan_anak, $item->kegiatan_posyandu);
                }) ?? 0
            );
        @endphp

        {{-- GRAFIK REKAP --}}
        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
            <h2 class="font-bold text-[#542D3D]">Perbandingan Kegiatan per Puskesmas</h2>
            <p class="mt-1 text-xs text-slate-500">
                Jumlah pemeriksaan Ibu Hamil, pemeriksaan Anak, dan kegiatan Posyandu.
            </p>

            <div class="mt-5 space-y-5">
                @foreach ($rekapKegiatan as $item)
                    <div class="rounded-xl border border-[#F1D5E0] p-3">
                        <p class="mb-3 font-bold text-[#542D3D]">
                            {{ $item->nama_puskesmas }}
                            <span class="font-normal text-slate-500">
                                — {{ $item->nama_kecamatan }}
                            </span>
                        </p>

                        @foreach ([
                            ['Pemeriksaan Ibu Hamil', $item->pemeriksaan_ibu, 'bg-[#C9517E]'],
                            ['Pemeriksaan Anak', $item->pemeriksaan_anak, 'bg-[#E99AB7]'],
                            ['Kegiatan Posyandu', $item->kegiatan_posyandu, 'bg-[#542D3D]'],
                        ] as $bar)
                            <div class="mb-3 last:mb-0">
                                <div class="mb-1 flex justify-between gap-3 text-xs">
                                    <span class="text-slate-600">{{ $bar[0] }}</span>
                                    <span class="font-bold text-[#542D3D]">{{ number_format($bar[1]) }}</span>
                                </div>
                                <div class="h-3 overflow-hidden rounded-full bg-[#FCE7F0]">
                                    <div
                                        class="h-full rounded-full {{ $bar[2] }}"
                                        style="width: {{ ($bar[1] / $maksRekap) * 100 }}%"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TABEL REKAP --}}
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">Rekap Kegiatan</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Rekap jumlah pemeriksaan dan kegiatan Posyandu per Puskesmas.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[55rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Kecamatan</th>
                            <th class="{{ $thClass }}">Bulan</th>
                            <th class="{{ $thClass }} text-center">Pemeriksaan Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Pemeriksaan Anak</th>
                            <th class="{{ $thClass }} text-center">Kegiatan Posyandu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($rekapKegiatan as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }}">{{ $item->bulan }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->pemeriksaan_ibu) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->pemeriksaan_anak) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->kegiatan_posyandu) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada rekap kegiatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
            text: 'Belum ada data untuk laporan ini. Silakan pilih periode atau Puskesmas lain.',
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
        ['Puskesmas', btn.dataset.puskesmas],
        ['Nama File', btn.dataset.file],
    ];

    SikiaSwal.fire({
        title: 'Unduh Laporan PDF',
        html: '<dl class="mt-2 space-y-2 text-left text-sm">' +
            baris.map(function (b) {
                return '<div class="flex flex-col gap-0.5 sm:flex-row sm:gap-4">' +
                    '<dt class="w-32 shrink-0 text-slate-500">' + esc(b[0]) + '</dt>' +
                    '<dd class="break-all font-semibold text-[#542D3D]">' + esc(b[1]) + '</dd>' +
                    '</div>';
            }).join('') +
            '</dl>',
        showCancelButton: true,
        confirmButtonText: 'Unduh PDF',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#C9517E',
    }).then(function (result) {
        if (result.isConfirmed) {
            window.open(btn.dataset.url, '_blank');
        }
    });
});
</script>
@endpush