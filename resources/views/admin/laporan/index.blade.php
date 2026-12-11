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

    // Kunci tab tetap (dipakai route & PDF), hanya label yang berubah.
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

    $wilayahLabel = $namaWilayah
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

    $rekapWilayah = $rekapWilayah ?? collect();
    $kegiatanPosyandu = $kegiatanPosyandu ?? collect();
    $dataRisiko = $dataRisiko ?? collect();
    $rekapPemeriksaan = $rekapPemeriksaan ?? collect();

    // Pagination sisi tampilan: bila data dari controller belum berupa paginator,
    // dipotong 10 baris per halaman (parameter ?page=). Data dan filter tidak berubah.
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

        'kegiatan-posyandu' => $hitung($kegiatanPosyandu) === 0,

        'data-risiko' => $hitung($dataRisiko) === 0,

        'rekap-pemeriksaan' => (
            collect($rekapPemeriksaan)->sum('pemeriksaan_ibu')
            + collect($rekapPemeriksaan)->sum('pemeriksaan_anak')
            + collect($rekapPemeriksaan)->sum('kegiatan_posyandu')
        ) === 0,
    };

    $pesanKosong = match ($tabAktif) {
        'rekap-kesehatan' => 'Data rekap belum tersedia pada periode ini.',
        'kegiatan-posyandu' => 'Belum ada kegiatan Posyandu pada periode ini.',
        'data-risiko' => 'Tidak ada pasien berisiko pada periode ini.',
        'rekap-pemeriksaan' => 'Belum ada pemeriksaan atau kegiatan pada periode ini.',
    };

    // Judul card per tab.
    $judulCard = match ($tabAktif) {
        'rekap-kesehatan'   => $isBidan ? 'Rekap per Posyandu (RW)' : 'Rekap per kelurahan/desa',
        'kegiatan-posyandu' => 'Laporan Kegiatan Posyandu',
        'data-risiko'       => 'Data Risiko Ibu dan Anak',
        'rekap-pemeriksaan' => 'Rekap Kegiatan per Bulan',
    };

    // Pagination (rekap kesehatan, laporan kegiatan, data risiko).
    $pg = match ($tabAktif) {
        'rekap-kesehatan' => $rekapWilayah,
        'kegiatan-posyandu' => $kegiatanPosyandu,
        'data-risiko' => $dataRisiko,
        default => null,
    };

    $pg = $pg instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? $pg
        : null;

    if ($pg) {
        $pg->appends(request()->query());
    }

    $fieldClass = 'w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $lockedClass = 'flex w-full items-center gap-2 rounded-xl border border-[#E99AB7] bg-slate-100 px-3.5 py-2.5 text-sm font-semibold text-slate-700';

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
                    href="{{ route($base . '.laporan.index', array_merge(request()->query(), ['tab' => $key, 'page' => null])) }}"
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

    @if ($isBidan)

        {{-- Filter Bidan: periode dan Posyandu/RW --}}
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
                <select
                    id="rw_id"
                    name="rw_id"
                    class="{{ $fieldClass }}"
                >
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
                    data-url="{{ route($base . '.laporan.pdf', array_merge(request()->query(), [
                        'tab' => $tabAktif,
                        'periode' => $periode,
                        'rw_id' => $rwTerpilih,
                    ])) }}"
                    data-jenis="{{ $tabs[$tabAktif] }}"
                    data-periode="{{ $periodeLabel }}"
                    data-wilayah="{{ $namaPosyandu ?? 'Semua Posyandu' }}"
                    data-file="laporan-{{ $tabAktif }}-{{ $periode ?: 'semua-periode' }}.pdf"
                    data-kosong="{{ $kosong ? '1' : '0' }}"
                    class="{{ $btnPdf }} sm:col-span-2 lg:w-auto"
                >
                    Unduh PDF
                </button>
            @endif

        </div>

    @else

        {{-- Filter Admin: tetap menggunakan wilayah seperti sebelumnya --}}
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
                <label for="wilayah_id" class="sr-only">Wilayah</label>
                <select
                    id="wilayah_id"
                    name="wilayah_id"
                    class="{{ $fieldClass }}"
                >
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
            </div>

            <button type="submit" class="{{ $btnTampilkan }} lg:w-auto">
                Tampilkan
            </button>

            @if ($adaRutePdf)
                <button
                    type="button"
                    id="btnUnduhPdf"
                    data-url="{{ route($base . '.laporan.pdf', array_merge(request()->query(), [
                        'tab' => $tabAktif,
                        'periode' => $periode,
                        'wilayah_id' => $wilayahTerpilih,
                    ])) }}"
                    data-jenis="{{ $tabs[$tabAktif] }}"
                    data-periode="{{ $periodeLabel }}"
                    data-wilayah="{{ $wilayahLabel }}"
                    data-file="laporan-{{ $tabAktif }}-{{ $periode ?: 'semua-periode' }}.pdf"
                    data-kosong="{{ $kosong ? '1' : '0' }}"
                    class="{{ $btnPdf }} sm:col-span-2 lg:w-auto"
                >
                    Unduh PDF
                </button>
            @endif

        </div>

    @endif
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

        {{-- Kartu ringkasan: hanya tab Rekap Kesehatan --}}
        @if ($tabAktif === 'rekap-kesehatan')
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($kartu as [$labelKartu, $nilai])
                    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                        <p class="text-sm font-semibold text-[#542D3D]">
                            {{ $labelKartu }}
                        </p>

                        <p class="mt-2 text-2xl font-bold leading-none text-[#C9517E]">
                            {{ $nilai }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

            <h2 class="px-4 pb-1 pt-4 text-sm font-bold text-[#542D3D]">
                {{ $judulCard }}
            </h2>

            <div class="overflow-x-auto">

                {{-- 1. REKAP KESEHATAN --}}
                @if ($tabAktif === 'rekap-kesehatan')

                    <table class="w-full min-w-[40rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                              <th class="{{ $thClass }}">
                                    {{ $isBidan ? 'Posyandu' : 'Kelurahan/Desa' }}
                                </th>
                                <th class="{{ $thClass }}">Ibu Hamil</th>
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
                                    <td class="{{ $tdClass }}">{{ $item->ibu_hamil }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->risiko_rendah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->risiko_sedang }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->risiko_tinggi }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->stunting }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                {{-- 2. LAPORAN KEGIATAN --}}
                @elseif ($tabAktif === 'kegiatan-posyandu')

                    <table class="w-full min-w-[44rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Tanggal</th>
                                <th class="{{ $thClass }}">Jenis Kegiatan</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Lokasi</th>
                                <th class="{{ $thClass }}">Anak Diperiksa</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($kegiatanPosyandu as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} whitespace-nowrap">
                                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="{{ $tdClass }}">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kelurahan ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->lokasi ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->anak_diperiksa ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                {{-- 3. DATA RISIKO --}}
                @elseif ($tabAktif === 'data-risiko')

                    <table class="w-full min-w-[52rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Jenis</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Stunting</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($dataRisiko as $item)
                                <tr class="transition hover:bg-[#FCE7F0]/50">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->jenis }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>

                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-600">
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
                            @endforeach
                        </tbody>
                    </table>

                {{-- 4. REKAP KEGIATAN --}}
                @else

                    <table class="w-full min-w-[30rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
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