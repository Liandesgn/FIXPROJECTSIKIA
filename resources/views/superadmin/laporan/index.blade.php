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

    $ringkasanKegiatan = $ringkasanKegiatan ?? [
        'jumlah_kegiatan' => 0,
        'anak_diperiksa' => 0,
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- JUDUL HALAMAN --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Laporan Super Admin
        </h1>

        <p class="mt-1 text-sm font-medium text-slate-700">
            Pantau rekap kesehatan dan kegiatan dari seluruh Puskesmas.
        </p>
    </div>

    {{-- TAB LAPORAN --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav
            class="flex w-max gap-2 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap"
            aria-label="Jenis laporan"
        >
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

    {{-- FILTER PERIODE DAN PUSKESMAS --}}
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
            <select
                id="puskesmas_id"
                name="puskesmas_id"
                class="{{ $fieldClass }} lg:w-64"
            >
                <option value="">Semua Puskesmas</option>

                @foreach ($puskesmas as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected((string) $puskesmasId === (string) $item->id)
                    >
                        {{ $item->nama_puskesmas }}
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

        {{-- UNDUH PDF --}}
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

    {{-- PESAN ERROR --}}
    @if (session('error'))
        <div
            class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"
            role="alert"
        >
            {{ session('error') }}
        </div>
    @endif

    {{-- INFORMASI DATA KOSONG --}}
    @if ($kosong)
        <div
            class="flex items-start gap-2.5 rounded-xl border-2 border-red-500 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"
            role="alert"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
            </svg>

            <p>
                {{ $pesanKosong ?? 'Belum ada data untuk laporan ini.' }}
                Silakan pilih periode atau Puskesmas lain.
            </p>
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

    {{-- REKAP KESEHATAN --}}
    @elseif ($tabAktif === 'rekap-kesehatan')

        {{-- EMPAT KARTU RINGKASAN --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

            {{-- IBU HAMIL --}}
            <div class="flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="5" r="2.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 10h6l2 5-3 2v5m-4-7-2 5"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-semibold text-[#542D3D]">Ibu Hamil</p>
                    <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                        {{ number_format($ringkasan['ibu_hamil'] ?? 0) }}
                    </p>
                </div>
            </div>

            {{-- ANAK --}}
            <div class="flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="5" r="3"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21v-6l-2-4h14l-2 4v6"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-semibold text-[#542D3D]">Anak</p>
                    <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                        {{ number_format($ringkasan['anak'] ?? 0) }}
                    </p>
                </div>
            </div>

            {{-- IBU RISIKO TINGGI --}}
            <div class="flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2.8 20h18.4L12 3Z"/>
                        <path stroke-linecap="round" d="M12 9v5m0 3h.01"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-semibold text-[#542D3D]">Ibu Risiko Tinggi</p>
                    <p class="mt-0.5 text-2xl font-bold leading-none text-red-600">
                        {{ number_format($ringkasan['ibu_risiko_tinggi'] ?? 0) }}
                    </p>
                </div>
            </div>

            {{-- ANAK STUNTING --}}
            <div class="flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="5" r="3"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 21v-5l-2-4h12l-2 4v5m-4-9v9"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-semibold text-[#542D3D]">Anak Stunting</p>
                    <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                        {{ isset($ringkasan['anak_stunting']) ? number_format($ringkasan['anak_stunting']) : '—' }}
                    </p>
                </div>
            </div>

        </div>

        {{-- TABEL REKAP PER PUSKESMAS --}}
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">
                    Rekap per Puskesmas
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Ringkasan kondisi kesehatan berdasarkan Puskesmas.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[58rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Anak</th>
                            <th class="{{ $thClass }} text-center">Risiko Rendah</th>
                            <th class="{{ $thClass }} text-center">Risiko Sedang</th>
                            <th class="{{ $thClass }} text-center">Risiko Tinggi</th>
                            <th class="{{ $thClass }} text-center">Stunting</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($rekapPuskesmas as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                                    {{ $item->nama_puskesmas }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->ibu_hamil) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->anak) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->risiko_rendah) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->risiko_sedang) }}
                                </td>
                                <td class="{{ $tdClass }} text-center font-bold text-red-600">
                                    {{ number_format($item->risiko_tinggi) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ $item->anak_stunting !== null
                                        ? number_format($item->anak_stunting)
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada data rekap kesehatan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- LAPORAN KEGIATAN --}}
    @elseif ($tabAktif === 'laporan-kegiatan')

<<<<<<< Updated upstream
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">Laporan Kegiatan</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Daftar kegiatan Posyandu berdasarkan periode dan Puskesmas.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[54rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Tanggal</th>
                            <th class="{{ $thClass }}">Jenis Kegiatan</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Posyandu</th>
                            <th class="{{ $thClass }}">Lokasi</th>
                            <th class="{{ $thClass }} text-center">Anak Diperiksa</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($kegiatanPosyandu as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} whitespace-nowrap">
                                    {{ $item->tanggal
                                        ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                        : '-' }}
                                </td>
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                                    {{ $item->jenis_kegiatan ?? '-' }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->nama_puskesmas }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->nama_posyandu }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->lokasi ?? '-' }}
                                </td>
                                <td class="{{ $tdClass }} text-center font-bold text-[#C9517E]">
                                    {{ number_format($item->pemeriksaan_count ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada kegiatan Posyandu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- DATA RISIKO --}}
    @elseif ($tabAktif === 'data-risiko')

        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">Data Risiko</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Data ibu dan anak dengan risiko tinggi atau status stunting.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[58rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Nama</th>
                            <th class="{{ $thClass }}">Jenis</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Kelurahan/Desa</th>
                            <th class="{{ $thClass }}">Risiko</th>
                            <th class="{{ $thClass }}">Stunting</th>
                            <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($dataRisiko as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                                    {{ $item->nama }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->jenis }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->nama_puskesmas }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->kelurahan_desa }}
                                </td>
                                <td class="{{ $tdClass }}">
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-600">
                                        {{ $item->risiko }}
                                    </span>
                                </td>
                                <td class="{{ $tdClass }}">
                                    {{ $item->stunting }}
                                </td>
                                <td class="{{ $tdClass }} whitespace-nowrap">
                                    {{ $item->tanggal
                                        ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                        : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada data risiko.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- REKAP KEGIATAN --}}
    @elseif ($tabAktif === 'rekap-kegiatan')

        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">Rekap Kegiatan</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Rekap jumlah pemeriksaan dan kegiatan Posyandu.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Bulan</th>
                            <th class="{{ $thClass }} text-center">Pemeriksaan Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Pemeriksaan Anak</th>
                            <th class="{{ $thClass }} text-center">Kegiatan Posyandu</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($rekapKegiatan as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                                    {{ $item->bulan }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->pemeriksaan_ibu) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->pemeriksaan_anak) }}
                                </td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ number_format($item->kegiatan_posyandu) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada rekap kegiatan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
=======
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
            <table class="w-full min-w-[70rem] text-left">
    <thead class="bg-[#FCE7F0]">
        <tr>
            <th class="{{ $thClass }}">Nama Ibu</th>
            <th class="{{ $thClass }}">Puskesmas</th>
            <th class="{{ $thClass }}">Kecamatan</th>
            <th class="{{ $thClass }}">Kelurahan/Desa</th>
            <th class="{{ $thClass }}">Status Perhatian</th>
            <th class="{{ $thClass }}">Status Risiko</th>
            <th class="{{ $thClass }}">Tanggal Pemeriksaan</th>
        </tr>
    </thead>

    <tbody class="divide-y divide-[#F7E6ED]">
        @forelse ($pgRisikoIbu as $item)
            <tr class="transition hover:bg-[#FCE7F0]/50">
                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                <td class="{{ $tdClass }}">
                    <span class="rounded-lg bg-yellow-100 px-2.5 py-1 text-xs font-bold text-yellow-700">
                        Perlu Perhatian
                    </span>
                </td>
                <td class="{{ $tdClass }}">
                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold
                        {{ strtolower($item->risiko) === 'tinggi'
                            ? 'bg-red-100 text-red-700'
                            : 'bg-yellow-100 text-yellow-700' }}">
                        {{ $item->risiko }}
                    </span>
                </td>
                <td class="{{ $tdClass }} whitespace-nowrap">
                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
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
            <table class="w-full min-w-[80rem] text-left">
    <thead class="bg-[#FCE7F0]">
        <tr>
            <th class="{{ $thClass }}">Nama Anak</th>
            <th class="{{ $thClass }}">Puskesmas</th>
            <th class="{{ $thClass }}">Kecamatan</th>
            <th class="{{ $thClass }}">Kelurahan/Desa</th>
            <th class="{{ $thClass }}">Tingkat Risiko</th>
            <th class="{{ $thClass }}">Status Perhatian</th>
            <th class="{{ $thClass }}">Status Stunting</th>
            <th class="{{ $thClass }}">Tanggal Pemeriksaan</th>
        </tr>
    </thead>

    <tbody class="divide-y divide-[#F7E6ED]">
        @forelse ($pgRisikoAnak as $item)
            @php
                $risikoAnakItem = strtolower($item->risiko);
                $perluPerhatian = in_array($risikoAnakItem, ['sedang', 'tinggi']);
            @endphp
            <tr class="transition hover:bg-[#FCE7F0]/50">
                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                <td class="{{ $tdClass }}">
                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold
                        {{ $risikoAnakItem === 'tinggi' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700' }}">
                        {{ $item->risiko }}
                    </span>
                </td>
                <td class="{{ $tdClass }}">
                    @if ($perluPerhatian)
                        <span class="rounded-lg bg-yellow-100 px-2.5 py-1 text-xs font-bold text-yellow-700">
                            Perlu Perhatian
                        </span>
                    @else
                        <span class="text-slate-400">-</span>
                    @endif
                </td>
                <td class="{{ $tdClass }}">{{ $item->stunting }}</td>
                <td class="{{ $tdClass }} whitespace-nowrap">
                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">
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


{{-- TABEL REKAP KESEHATAN --}}
<div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
    <div class="border-b border-[#F1D5E0] px-4 py-4">
        <h2 class="font-bold text-[#542D3D]">Rekap Kesehatan per Puskesmas</h2>
        <p class="mt-1 text-xs text-slate-500">
            Rincian jumlah Ibu Hamil, Anak, tingkat risiko, dan status stunting berdasarkan pemeriksaan terakhir.
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[90rem] text-left">
            <thead class="bg-[#FCE7F0]">
                <tr>
                    <th rowspan="2" class="{{ $thClass }}">Puskesmas</th>
                    <th rowspan="2" class="{{ $thClass }}">Kecamatan</th>
                    <th rowspan="2" class="{{ $thClass }} text-center">Ibu Hamil</th>
                    <th rowspan="2" class="{{ $thClass }} text-center">Anak</th>
                    <th colspan="3" class="{{ $thClass }} text-center">Risiko Ibu Hamil</th>
                    <th colspan="3" class="{{ $thClass }} text-center">Risiko Anak</th>
                    <th colspan="4" class="{{ $thClass }} text-center">Status Stunting</th>
                </tr>
                <tr>
                    <th class="{{ $thClass }} text-center">Rendah</th>
                    <th class="{{ $thClass }} text-center">Sedang</th>
                    <th class="{{ $thClass }} text-center">Tinggi</th>
                    <th class="{{ $thClass }} text-center">Rendah</th>
                    <th class="{{ $thClass }} text-center">Sedang</th>
                    <th class="{{ $thClass }} text-center">Tinggi</th>
                    <th class="{{ $thClass }} text-center">Normal</th>
                    <th class="{{ $thClass }} text-center">Waspada</th>
                    <th class="{{ $thClass }} text-center">Pendek</th>
                    <th class="{{ $thClass }} text-center">Sangat Pendek</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#F7E6ED]">
                @forelse ($pgRekap as $item)
                    <tr class="transition hover:bg-[#FCE7F0]/50">
                        <td class="{{ $tdClass }} font-bold text-[#542D3D]">
                            {{ $item->nama_puskesmas }}
                        </td>
                        <td class="{{ $tdClass }}">
                            {{ $item->nama_kecamatan }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->ibu_hamil) }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->anak) }}
                        </td>

                        {{-- Risiko Ibu --}}
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->ibu_risiko_rendah) }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->ibu_risiko_sedang) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-red-600">
                            {{ number_format($item->ibu_risiko_tinggi) }}
                        </td>

                        {{-- Risiko Anak --}}
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->anak_risiko_rendah) }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ number_format($item->anak_risiko_sedang) }}
                        </td>
                        <td class="{{ $tdClass }} text-center font-bold text-red-600">
                            {{ number_format($item->anak_risiko_tinggi) }}
                        </td>

                        {{-- Status Stunting --}}
                        <td class="{{ $tdClass }} text-center">
                            {{ $item->stunting_normal !== null ? number_format($item->stunting_normal) : '—' }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ $item->stunting_waspada !== null ? number_format($item->stunting_waspada) : '—' }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ $item->stunting_pendek !== null ? number_format($item->stunting_pendek) : '—' }}
                        </td>
                        <td class="{{ $tdClass }} text-center">
                            {{ $item->stunting_sangat_pendek !== null ? number_format($item->stunting_sangat_pendek) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="px-4 py-8 text-center text-sm text-slate-500">
                            Belum ada data rekap kesehatan.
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
       </div>
>>>>>>> Stashed changes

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