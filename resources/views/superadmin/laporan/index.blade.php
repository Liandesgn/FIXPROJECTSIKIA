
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

    // Membuat tombol pagination.
    $paginasiHtml = function ($pg) {
        $awal = max($pg->currentPage() - 1, 1);
        $akhir = min($pg->currentPage() + 1, $pg->lastPage());

        $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
        $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
        $titik = '<span class="px-1 text-slate-400">…</span>';

        $tautan = fn ($url, $label, $kelas, $aria = null) =>
            '<a href="'.e($url).'"'
            .($aria ? ' aria-label="'.e($aria).'"' : '')
            .' class="'.$kelas.'">'.$label.'</a>';

        $tombol = '';

        if ($pg->hasPages()) {
            $tombol .= '<div class="inline-flex items-center gap-1">';

            $tombol .= $pg->onFirstPage()
                ? '<span class="'.$btnOff.'" aria-disabled="true">‹</span>'
                : $tautan($pg->previousPageUrl(), '‹', $btn.' text-lg text-[#C9517E]', 'Halaman sebelumnya');

            if ($awal > 1) {
                $tombol .= $tautan($pg->url(1), '1', $btn);

                if ($awal > 2) {
                    $tombol .= $titik;
                }
            }

            for ($i = $awal; $i <= $akhir; $i++) {
                $tombol .= $i === $pg->currentPage()
                    ? '<span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">'.$i.'</span>'
                    : $tautan($pg->url($i), $i, $btn);
            }

            if ($akhir < $pg->lastPage()) {
                if ($akhir < $pg->lastPage() - 1) {
                    $tombol .= $titik;
                }

                $tombol .= $tautan($pg->url($pg->lastPage()), $pg->lastPage(), $btn);
            }

            $tombol .= $pg->hasMorePages()
                ? $tautan($pg->nextPageUrl(), '›', $btn.' text-lg text-[#C9517E]', 'Halaman berikutnya')
                : '<span class="'.$btnOff.'" aria-disabled="true">›</span>';

            $tombol .= '</div>';
        }

        return new \Illuminate\Support\HtmlString(
            '<div class="border-t border-[#F1D5E0] bg-white px-4 py-3">'
            .'<nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Navigasi halaman">'
            .'<p class="text-xs font-medium text-slate-600">Menampilkan '
            .($pg->firstItem() ?? 0).'–'.($pg->lastItem() ?? 0)
            .' dari '.$pg->total().' data</p>'
            .$tombol
            .'</nav></div>'
        );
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
            $maksRisiko = max(1, collect($rekapPuskesmas)->max('risiko_tinggi') ?? 0);
        @endphp

        {{-- KARTU RINGKASAN --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Ibu Hamil', $ringkasan['ibu_hamil'] ?? 0, 'bg-[#FCE7F0]', 'text-[#C9517E]'],
                ['Anak', $ringkasan['anak'] ?? 0, 'bg-[#FCE7F0]', 'text-[#C9517E]'],
                ['Ibu Risiko Tinggi', $ringkasan['ibu_risiko_tinggi'] ?? 0, 'bg-red-50', 'text-red-600'],
                ['Anak Stunting', $ringkasan['anak_stunting'] ?? null, 'bg-[#FCE7F0]', 'text-[#C9517E]'],
            ] as $card)
                <div class="flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $card[2] }} {{ $card[3] }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <circle cx="12" cy="5" r="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21v-6l-2-4h14l-2 4v6"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-[#542D3D]">{{ $card[0] }}</p>
                        <p class="mt-0.5 text-2xl font-bold leading-none {{ $card[3] }}">
                            {{ $card[1] === null ? '—' : number_format($card[1]) }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- GRAFIK RISIKO TINGGI --}}
        <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
            <h2 class="font-bold text-[#542D3D]">Puskesmas Berdasarkan Risiko Tinggi</h2>
            <p class="mt-1 text-xs text-slate-500">
                Puskesmas dengan jumlah kasus risiko tinggi terbanyak ditampilkan lebih dahulu.
            </p>

            <div class="mt-5 space-y-4">
                @foreach ($rekapPuskesmas as $item)
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                            <span class="font-semibold text-[#542D3D]">
                                {{ $item->nama_puskesmas }}
                            </span>
                            <span class="font-bold text-red-600">
                                {{ number_format($item->risiko_tinggi) }}
                            </span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-[#FCE7F0]">
                            <div
                                class="h-full rounded-full bg-red-500"
                                style="width: {{ ($item->risiko_tinggi / $maksRisiko) * 100 }}%"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TABEL REKAP --}}
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] px-4 py-4">
                <h2 class="font-bold text-[#542D3D]">Rekap per Puskesmas</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Ringkasan kondisi kesehatan berdasarkan Puskesmas dan Kecamatan.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[66rem] text-left">
                    <thead class="bg-[#FCE7F0]">
                        <tr>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Kecamatan</th>
                            <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Anak</th>
                            <th class="{{ $thClass }} text-center">Risiko Rendah</th>
                            <th class="{{ $thClass }} text-center">Risiko Sedang</th>
                            <th class="{{ $thClass }} text-center">Risiko Tinggi</th>
                            <th class="{{ $thClass }} text-center">Stunting</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($pgRekap as $item)
                            <tr class="transition hover:bg-[#FCE7F0]/50">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->ibu_hamil) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->anak) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->risiko_rendah) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->risiko_sedang) }}</td>
                                <td class="{{ $tdClass }} text-center font-bold text-red-600">{{ number_format($item->risiko_tinggi) }}</td>
                                <td class="{{ $tdClass }} text-center">
                                    {{ $item->anak_stunting !== null ? number_format($item->anak_stunting) : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data rekap kesehatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $paginasiHtml($pgRekap) }}
        </div>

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

    {{ $paginasiHtml($pgIbuHamil) }}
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

    {{ $paginasiHtml($pgKegiatan) }}
</div>

  
{{-- DATA RISIKO --}}
@elseif ($tabAktif === 'data-risiko')

    @php
        $grafikDataRisiko = collect($grafikDataRisiko ?? []);

        $maksRisiko = max(
            1,
            (int) ($grafikDataRisiko->max(function ($item) {
                return max($item->ibu_hamil, $item->anak);
            }) ?? 0)
        );
    @endphp

    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-5 shadow-sm">

        <div class="border-b border-[#F1D5E0] pb-4">
            <h2 class="font-bold text-[#542D3D]">
                Grafik Data Risiko per Puskesmas
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Jumlah Ibu Hamil dan Anak dengan tingkat risiko sedang dan tinggi
                berdasarkan pemeriksaan terakhir.
            </p>

            {{-- LEGENDA --}}
            <div class="mt-4 flex flex-wrap gap-5 text-sm">
                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-sm bg-[#C9517E]"></span>
                    <span class="text-slate-600">Ibu Hamil</span>
                </div>

                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-sm bg-[#542D3D]"></span>
                    <span class="text-slate-600">Anak</span>
                </div>
            </div>
        </div>

        {{-- GRAFIK --}}
        <div class="mt-6 overflow-x-auto">
            <div
                class="min-w-max"
                style="width: {{ max(100, $grafikDataRisiko->count() * 150) }}px;"
            >
                {{-- AREA GRAFIK --}}
                <div class="relative h-64 border-b border-l border-slate-300">

                    {{-- GARIS HORIZONTAL --}}
                    @foreach ([0, 1, 2, 3, 4] as $garis)
                        <div
                            class="absolute left-0 right-0 border-t border-dashed border-[#F1D5E0]"
                            style="bottom: {{ $garis * 25 }}%;"
                        >
                            <span class="absolute -left-7 -top-2 text-xs text-slate-500">
                                {{ (int) round($maksRisiko * $garis / 4) }}
                            </span>
                        </div>
                    @endforeach

                    {{-- BATANG --}}
                    <div class="absolute inset-0 flex items-end justify-around px-2">
                        @foreach ($grafikDataRisiko as $item)
                            @php
                                $tinggiIbu = ($item->ibu_hamil / $maksRisiko) * 90;
                                $tinggiAnak = ($item->anak / $maksRisiko) * 90;
                            @endphp

                            <div class="flex h-full w-[150px] shrink-0 items-end justify-center gap-3">

                                {{-- IBU HAMIL --}}
                                <div class="flex h-full w-10 flex-col justify-end">
                                    <span class="mb-1 text-center text-xs font-bold text-[#C9517E]">
                                        {{ $item->ibu_hamil }}
                                    </span>

                                    <div
                                        class="w-full rounded-t-md bg-[#C9517E]"
                                        style="height: {{ $tinggiIbu }}%;"
                                        title="Ibu Hamil: {{ $item->ibu_hamil }}"
                                    ></div>
                                </div>

                                {{-- ANAK --}}
                                <div class="flex h-full w-10 flex-col justify-end">
                                    <span class="mb-1 text-center text-xs font-bold text-[#542D3D]">
                                        {{ $item->anak }}
                                    </span>

                                    <div
                                        class="w-full rounded-t-md bg-[#542D3D]"
                                        style="height: {{ $tinggiAnak }}%;"
                                        title="Anak: {{ $item->anak }}"
                                    ></div>
                                </div>

                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- NAMA PUSKESMAS --}}
                <div class="flex justify-around">
                    @foreach ($grafikDataRisiko as $item)
                        <div class="w-[150px] shrink-0 px-2 pt-3 text-center">
                            <p class="text-xs font-semibold text-[#542D3D]">
                                {{ $item->nama_puskesmas }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <p class="mt-5 text-center text-xs text-slate-500">
            Tinggi batang menunjukkan jumlah Ibu Hamil dan Anak
            dengan risiko sedang atau tinggi.
        </p>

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
