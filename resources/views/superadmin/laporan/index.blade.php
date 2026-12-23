@extends('layouts.app')

@section('title', 'Laporan Super Admin')

@section('content')
@php
    $tabs = [
        'rekap-kesehatan'  => 'Rekap Kesehatan',
        'laporan-kegiatan' => 'Laporan Kegiatan',
        'data-risiko'      => 'Data Risiko',
        'rekap-kegiatan'   => 'Rekap Kegiatan',
    ];

    $tabAktif      = $tab ?? 'rekap-kesehatan';
    $periode       = $periode ?? null;
    $puskesmasId   = $puskesmasId ?? null;
    $namaPuskesmas = $namaPuskesmas ?? 'Semua Puskesmas';
    $kosong        = $kosong ?? false;

    $periodeLabel = $periode
        ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y')
        : 'Semua Periode';

    $namaFile = \Illuminate\Support\Str::slug(
        ($tabs[$tabAktif] ?? 'Laporan') . '_' . $namaPuskesmas . '_' . ($periode ?? 'Semua Periode')
    ) . '.pdf';

    $opsiPuskesmas = collect($puskesmas ?? [])->map(fn ($p) => [
        'value' => $p->id,
        'label' => $p->nama_puskesmas,
        'group' => $p->kecamatan?->nama_kecamatan ? 'Kec. ' . $p->kecamatan->nama_kecamatan : 'Tanpa Kecamatan',
    ])->sortBy(fn ($o) => $o['group'] . '|' . $o['label'], SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

    // Kelas tampilan (kalem, seragam di semua role)
    $cardClass   = 'min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm';
    $headClass   = 'border-b border-[#F7E6ED] px-4 py-3.5 sm:px-5';
    $titleClass  = 'border-l-4 border-[#E99AB7] pl-3 text-sm font-bold text-[#542D3D] sm:text-base';
    $descClass   = 'mt-0.5 pl-4 text-xs text-slate-500';
    $footClass   = 'border-t border-[#F7E6ED] bg-[#FFFBFC] px-4 py-3';
    $tableClass  = 'w-full text-left [&_tbody>tr:hover]:bg-[#FFF7FA] [&_tbody>tr]:border-t [&_tbody>tr]:border-[#F7E6ED] [&_td]:px-4 [&_td]:py-3 [&_td]:align-top [&_td]:text-sm [&_td]:text-slate-700';
    $thClass     = 'whitespace-nowrap bg-[#FFF7FA] px-4 py-3 text-xs font-bold text-[#7A4A60]';
    $kosongTd    = '!py-10 text-center text-slate-500';
    $btnTampilkan = 'w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] lg:w-auto';
    $btnPdf       = 'inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#B7436D] transition hover:bg-[#FFF7FA] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:col-span-2 lg:col-span-1 lg:w-auto';

    // Lencana risiko: warna mengikuti arti teksnya
    $lencanaDasar = 'inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset';
    $kelasLencana = function ($teks) {
        $n = strtolower((string) $teks);

        return match (true) {
            str_contains($n, 'sangat'), str_contains($n, 'tinggi')                          => 'bg-[#FDECEC] text-[#A94444] ring-[#F5C6C6]',
            str_contains($n, 'waspada'), str_contains($n, 'sedang'), str_contains($n, 'pendek') => 'bg-[#FEF4DC] text-[#8F6410] ring-[#F3DDA6]',
            str_contains($n, 'rendah'), str_contains($n, 'normal')                          => 'bg-[#E8F5EE] text-[#2F7A55] ring-[#BFE3CF]',
            default                                                                         => 'bg-[#FCE7F0] text-[#B7436D] ring-[#F1D5E0]',
        };
    };

    $fmtTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';

    // Ambil isi data, baik berupa paginator maupun koleksi biasa
    $semua = fn ($d) => $d instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? collect($d->items())
        : collect($d ?? []);

    // 3 teratas berdasarkan skor tertinggi (untuk grafik)
    $top3 = fn ($koleksi, callable $skor) => collect($koleksi)->sortByDesc($skor)->take(3)->values();

    // 10 baris per halaman. Tiap tabel punya nama halaman sendiri.
    $paginasi = function ($data, string $namaHalaman = 'page', int $perHalaman = 10) {
        if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $pg = $data;
        } else {
            $semua           = collect($data)->values();
            $total           = $semua->count();
            $halamanTerakhir = max(1, (int) ceil($total / $perHalaman));
            $halaman         = min(max(1, (int) request($namaHalaman, 1)), $halamanTerakhir);

            $pg = new \Illuminate\Pagination\LengthAwarePaginator(
                $semua->forPage($halaman, $perHalaman)->values(),
                $total,
                $perHalaman,
                $halaman,
                ['path' => url()->current(), 'pageName' => $namaHalaman]
            );
        }

        return $pg->appends(request()->except($namaHalaman));
    };

    $kosongkanHalaman = collect(['page', 'page_rekap', 'page_ibu', 'page_anak', 'page_risiko_ibu', 'page_risiko_anak', 'page_kegiatan'])
        ->mapWithKeys(fn ($k) => [$k => null])->all();

    $pdfUrl = route('superadmin.laporan.pdf', request()->query());
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- JUDUL --}}
    <div class="flex items-start gap-3">
        <span class="mt-1 hidden h-10 w-1.5 shrink-0 rounded-full bg-[#E99AB7] sm:block" aria-hidden="true"></span>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Laporan Super Admin</h1>
            <p class="mt-1 text-sm font-medium text-slate-500">Pantau rekap kesehatan dan kegiatan dari seluruh Puskesmas.</p>
        </div>
    </div>

    {{-- TAB --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('superadmin.laporan.index', array_merge(request()->query(), $kosongkanHalaman, ['tab' => $key])) }}"
                   @if ($tabAktif === $key) aria-current="page" @endif
                   class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40
                          {{ $tabAktif === $key ? 'bg-[#FCE7F0] text-[#9D3A62] ring-1 ring-inset ring-[#E99AB7]' : 'text-slate-600 hover:bg-[#FFF7FA] hover:text-[#542D3D]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route('superadmin.laporan.index') }}" class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm sm:p-5">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[14rem_minmax(0,1fr)_auto_auto] lg:items-end">
            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Periode</span>
                <x-periode-pink :value="$periode" :clearable="true" />
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Puskesmas</span>
                <x-filter-pink name="puskesmas_id" label="Filter Puskesmas" placeholder="Semua Puskesmas" :options="$opsiPuskesmas" :selected="$puskesmasId" />
            </div>

            <button type="submit" class="{{ $btnTampilkan }}">Tampilkan</button>

            <button type="button" id="btnUnduhPdf"
                    data-url="{{ $pdfUrl }}"
                    data-jenis="{{ $tabs[$tabAktif] ?? 'Laporan' }}"
                    data-periode="{{ $periodeLabel }}"
                    data-puskesmas="{{ $namaPuskesmas }}"
                    data-file="{{ $namaFile }}"
                    data-kosong="{{ $kosong ? '1' : '0' }}"
                    class="{{ $btnPdf }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                Unduh PDF
            </button>
        </div>
    </form>

    {{-- DATA KOSONG --}}
    @if ($kosong)
        <div class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-[#E99AB7] bg-[#FFFBFC] p-10 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/></svg>
            </span>
            <div>
                <p class="text-sm font-bold text-[#542D3D]">Belum ada data</p>
                <p class="mt-1 text-sm text-slate-500">{{ $pesanKosong ?? 'Belum ada data untuk laporan ini.' }} Coba pilih periode atau Puskesmas lain.</p>
            </div>
        </div>

    {{-- ====================== REKAP KESEHATAN ====================== --}}
    @elseif ($tabAktif === 'rekap-kesehatan')
        @php
            $pgRekap   = $paginasi($rekapPuskesmas ?? [], 'page_rekap');
            $daftarPkm = $semua($rekapPuskesmas ?? []);

            $daftarRekap = [
                [
                    'judul' => 'Risiko Ibu Hamil', 'satuan' => 'ibu', 'total' => 'ibu_total_diperiksa',
                    'deskripsi' => 'Jumlah ibu hamil per Puskesmas (3 teratas).',
                    'skor' => fn ($r) => (int) ($r->ibu_risiko_sedang ?? 0) + (int) ($r->ibu_risiko_tinggi ?? 0),
                    'kategori' => [
                        ['label' => 'Risiko Rendah', 'singkat' => 'Rendah', 'field' => 'ibu_risiko_rendah'],
                        ['label' => 'Risiko Sedang', 'singkat' => 'Sedang', 'field' => 'ibu_risiko_sedang'],
                        ['label' => 'Risiko Tinggi', 'singkat' => 'Tinggi', 'field' => 'ibu_risiko_tinggi'],
                    ],
                ],
                [
                    'judul' => 'Risiko Anak', 'satuan' => 'anak', 'total' => 'anak_total_diperiksa',
                    'deskripsi' => 'Jumlah anak per Puskesmas (3 teratas).',
                    'skor' => fn ($r) => (int) ($r->anak_risiko_sedang ?? 0) + (int) ($r->anak_risiko_tinggi ?? 0),
                    'kategori' => [
                        ['label' => 'Risiko Rendah', 'singkat' => 'Rendah', 'field' => 'anak_risiko_rendah'],
                        ['label' => 'Risiko Sedang', 'singkat' => 'Sedang', 'field' => 'anak_risiko_sedang'],
                        ['label' => 'Risiko Tinggi', 'singkat' => 'Tinggi', 'field' => 'anak_risiko_tinggi'],
                    ],
                ],
                [
                    'judul' => 'Status Stunting Anak', 'satuan' => 'anak', 'total' => 'stunting_total_diperiksa',
                    'deskripsi' => 'Status stunting anak per Puskesmas (3 teratas).',
                    'skor' => fn ($r) => (int) ($r->stunting_pendek ?? 0) + (int) ($r->stunting_sangat_pendek ?? 0),
                    'kategori' => [
                        ['label' => 'Normal', 'singkat' => 'Normal', 'field' => 'stunting_normal'],
                        ['label' => 'Normal (Waspada)', 'singkat' => 'Waspada', 'field' => 'stunting_waspada'],
                        ['label' => 'Pendek', 'singkat' => 'Pendek', 'field' => 'stunting_pendek'],
                        ['label' => 'Sangat Pendek', 'singkat' => 'Sangat Pendek', 'field' => 'stunting_sangat_pendek'],
                    ],
                ],
            ];

            $kartu = [
                ['Ibu hamil diperiksa', $daftarPkm->sum('ibu_total_diperiksa'), '#D9709B'],
                ['Anak diperiksa', $daftarPkm->sum('anak_total_diperiksa'), '#A56C8B'],
                ['Ibu risiko tinggi', $daftarPkm->sum('ibu_risiko_tinggi'), '#B23A36'],
                ['Anak pendek / sangat pendek', $daftarPkm->sum('stunting_pendek') + $daftarPkm->sum('stunting_sangat_pendek'), '#B4541A'],
            ];
        @endphp

        {{-- Kartu ringkasan --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($kartu as [$labelKartu, $nilaiKartu, $warnaKartu])
                <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md motion-reduce:transform-none">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $warnaKartu }}"></span>
                        <p class="text-xs font-semibold leading-snug text-slate-500 sm:text-sm">{{ $labelKartu }}</p>
                    </div>
                    <p class="mt-2 text-2xl font-bold leading-none text-[#542D3D] sm:text-3xl">{{ number_format($nilaiKartu) }}</p>
                </div>
            @endforeach
        </div>

        {{-- GRAFIK (3 grafik, 3 Puskesmas teratas) --}}
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($daftarRekap as $rekap)
                @php $teratas = $top3($daftarPkm, $rekap['skor']); @endphp
                <x-grafik-batang
                    :judul="'Grafik ' . $rekap['judul']"
                    :deskripsi="$rekap['deskripsi']"
                    :labels="$teratas->pluck('nama_puskesmas')->all()"
                    :series="collect($rekap['kategori'])->map(fn ($k) => [
                        'nama'   => $k['label'],
                        'values' => $teratas->map(fn ($r) => (int) ($r->{$k['field']} ?? 0))->all(),
                    ])->all()"
                    :satuan="$rekap['satuan']"
                    :class="($loop->last && $loop->count % 2 === 1) ? 'xl:col-span-2' : ''"
                />
            @endforeach
        </div>

        {{-- TABEL (di bawah grafik) --}}
        @foreach ($daftarRekap as $rekap)
            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Tabel Rekap {{ $rekap['judul'] }}</h2>
                    <p class="{{ $descClass }}">Periode: {{ $periodeLabel }}</p>
                </header>

                <table class="{{ $tableClass }}">
                    <thead>
                        <tr>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }} text-center">Total</th>
                            @foreach ($rekap['kategori'] as $kategori)
                                <th class="{{ $thClass }} text-center">{{ $kategori['singkat'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgRekap as $item)
                            <tr>
                                <td>
                                    <p class="font-semibold text-[#542D3D]">{{ $item->nama_puskesmas }}</p>
                                    <p class="text-xs text-slate-400">Kec. {{ $item->nama_kecamatan }}</p>
                                </td>
                                <td class="text-center font-bold text-[#542D3D]">{{ number_format($item->{$rekap['total']} ?? 0) }}</td>
                                @foreach ($rekap['kategori'] as $kategori)
                                    @php $jumlah = $item->{$kategori['field']} ?? null; @endphp
                                    <td class="text-center">{{ $jumlah === null ? '—' : number_format($jumlah) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ 2 + count($rekap['kategori']) }}" class="{{ $kosongTd }}">Belum ada data rekap.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($loop->last)
                    <div class="{{ $footClass }}"><x-pagination :paginator="$pgRekap" satuan="data" /></div>
                @endif
            </section>
        @endforeach

    {{-- ====================== LAPORAN KEGIATAN ====================== --}}
    @elseif ($tabAktif === 'laporan-kegiatan')
        @php
            $semuaIbuKegiatan  = $semua($jadwalPemeriksaanIbu ?? []);
            $semuaAnakKegiatan = collect($grafikLaporanKegiatan ?? []);

            $pgIbuHamil = $paginasi($jadwalPemeriksaanIbu ?? [], 'page_ibu');
            $pgKegiatan = $paginasi($kegiatanPosyandu ?? [], 'page_anak');

            // Grafik Ibu Hamil: jumlah kegiatan dan ibu diperiksa per Puskesmas, 3 teratas
            $grafikIbu = $semuaIbuKegiatan->groupBy('nama_puskesmas')->map(fn ($g, $nama) => [
                'nama'      => $nama,
                'kegiatan'  => $g->count(),
                'diperiksa' => (int) $g->sum('ibu_diperiksa_count'),
            ])->sortByDesc('kegiatan')->take(3)->values();

            // Grafik Anak: jumlah kegiatan Posyandu dan anak diperiksa per Puskesmas, 3 teratas
            $grafikAnak = $semuaAnakKegiatan->groupBy('nama_puskesmas')->map(fn ($g, $nama) => [
                'nama'      => $nama,
                'kegiatan'  => (int) $g->sum('jumlah_kegiatan'),
                'diperiksa' => (int) $g->sum('anak_diperiksa'),
            ])->sortByDesc('kegiatan')->take(3)->values();
        @endphp

        <div class="grid gap-5 xl:grid-cols-2">
            <x-grafik-batang
                judul="Grafik Kegiatan Pemeriksaan Ibu Hamil"
                deskripsi="Jumlah kegiatan dan ibu hamil diperiksa per Puskesmas (3 teratas)."
                :labels="$grafikIbu->pluck('nama')->all()"
                :series="[
                    ['nama' => 'Jumlah kegiatan', 'warna' => '#DB7FA4', 'values' => $grafikIbu->pluck('kegiatan')->all()],
                    ['nama' => 'Ibu diperiksa', 'warna' => '#A56C8B', 'values' => $grafikIbu->pluck('diperiksa')->all()],
                ]"
            />
            <x-grafik-batang
                judul="Grafik Kegiatan Pemeriksaan Anak (Posyandu)"
                deskripsi="Jumlah kegiatan dan anak diperiksa per Puskesmas (3 teratas)."
                :labels="$grafikAnak->pluck('nama')->all()"
                :series="[
                    ['nama' => 'Jumlah kegiatan', 'warna' => '#DB7FA4', 'values' => $grafikAnak->pluck('kegiatan')->all()],
                    ['nama' => 'Anak diperiksa', 'warna' => '#A56C8B', 'values' => $grafikAnak->pluck('diperiksa')->all()],
                ]"
            />
        </div>

        {{-- TABEL IBU HAMIL --}}
        <section class="{{ $cardClass }}">
            <header class="{{ $headClass }}">
                <h2 class="{{ $titleClass }}">Tabel Kegiatan Pemeriksaan Ibu Hamil</h2>
                <p class="{{ $descClass }}">Jumlah Ibu Hamil berdasarkan wilayah pada setiap jadwal pemeriksaan.</p>
            </header>

            <div class="overflow-x-auto">
                <table class="{{ $tableClass }}" style="min-width: 36rem">
                    <thead>
                        <tr>
                            <th class="{{ $thClass }}">Tanggal</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Wilayah &amp; Lokasi</th>
                            <th class="{{ $thClass }} text-center">Total</th>
                            <th class="{{ $thClass }} text-center">Sudah</th>
                            <th class="{{ $thClass }} text-center">Belum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgIbuHamil as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ $fmtTanggal($item->tanggal) }}</td>
                                <td>
                                    <p class="font-semibold text-[#542D3D]">{{ $item->nama_puskesmas }}</p>
                                    <p class="text-xs text-slate-400">Kec. {{ $item->nama_kecamatan }}</p>
                                </td>
                                <td>
                                    <p class="font-medium">{{ $item->nama_wilayah }}</p>
                                    <p class="text-xs text-slate-400">{{ $item->lokasi ?: '-' }}</p>
                                </td>
                                <td class="text-center font-semibold">{{ number_format($item->total_ibu_hamil) }}</td>
                                <td class="text-center font-bold text-[#B7436D]">{{ number_format($item->ibu_diperiksa_count) }}</td>
                                <td class="text-center font-bold text-[#B04A4A]">{{ number_format($item->ibu_belum_diperiksa) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada jadwal pemeriksaan Ibu Hamil.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="{{ $footClass }}"><x-pagination :paginator="$pgIbuHamil" satuan="data" /></div>
        </section>

        {{-- TABEL ANAK --}}
        <section class="{{ $cardClass }}">
            <header class="{{ $headClass }}">
                <h2 class="{{ $titleClass }}">Tabel Kegiatan Pemeriksaan Anak (Posyandu)</h2>
                <p class="{{ $descClass }}">Jumlah Anak berdasarkan seluruh Anak terdaftar pada RW kegiatan Posyandu.</p>
            </header>

            <div class="overflow-x-auto">
                <table class="{{ $tableClass }}" style="min-width: 36rem">
                    <thead>
                        <tr>
                            <th class="{{ $thClass }}">Tanggal</th>
                            <th class="{{ $thClass }}">Kegiatan</th>
                            <th class="{{ $thClass }}">Posyandu &amp; Lokasi</th>
                            <th class="{{ $thClass }} text-center">Total</th>
                            <th class="{{ $thClass }} text-center">Sudah</th>
                            <th class="{{ $thClass }} text-center">Belum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgKegiatan as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ $fmtTanggal($item->tanggal) }}</td>
                                <td class="font-semibold text-[#542D3D]">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                <td>
                                    <p class="font-medium">{{ $item->nama_posyandu }}</p>
                                    <p class="text-xs text-slate-400">{{ $item->lokasi ?? '-' }}</p>
                                </td>
                                <td class="text-center font-semibold">{{ number_format($item->total_anak) }}</td>
                                <td class="text-center font-bold text-[#B7436D]">{{ number_format($item->pemeriksaan_count) }}</td>
                                <td class="text-center font-bold text-[#B04A4A]">{{ number_format($item->anak_belum_diperiksa) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="{{ $footClass }}"><x-pagination :paginator="$pgKegiatan" satuan="data" /></div>
        </section>

    {{-- ====================== DATA RISIKO ====================== --}}
    @elseif ($tabAktif === 'data-risiko')
        @php
            // Hanya risiko Sedang dan Tinggi
            $dataRisikoTerpilih = $semua($dataRisiko ?? [])
                ->filter(fn ($item) => in_array(strtolower(trim($item->risiko ?? '')), ['sedang', 'tinggi']))
                ->values();

            $risikoIbuHamil = $dataRisikoTerpilih->where('jenis', 'Ibu Hamil')->values();
            $risikoAnak     = $dataRisikoTerpilih->where('jenis', 'Anak')->values();

            $pgRisikoIbu  = $paginasi($risikoIbuHamil, 'page_risiko_ibu');
            $pgRisikoAnak = $paginasi($risikoAnak, 'page_risiko_anak');

            // Grafik: jumlah risiko sedang dan tinggi per Puskesmas, 3 teratas
            $grafikRisiko = fn ($daftar) => collect($daftar)->groupBy('nama_puskesmas')->map(fn ($g, $nama) => [
                'nama'   => $nama,
                'sedang' => $g->filter(fn ($i) => strtolower(trim($i->risiko)) === 'sedang')->count(),
                'tinggi' => $g->filter(fn ($i) => strtolower(trim($i->risiko)) === 'tinggi')->count(),
            ])->sortByDesc(fn ($r) => $r['sedang'] + $r['tinggi'])->take(3)->values();

            $grafikRisikoIbu  = $grafikRisiko($risikoIbuHamil);
            $grafikRisikoAnak = $grafikRisiko($risikoAnak);
        @endphp

        <div class="grid gap-5 xl:grid-cols-2">
            <x-grafik-batang
                judul="Grafik Data Risiko Ibu Hamil"
                deskripsi="Ibu hamil dengan risiko sedang dan tinggi per Puskesmas (3 teratas)."
                :labels="$grafikRisikoIbu->pluck('nama')->all()"
                :series="[
                    ['nama' => 'Risiko sedang', 'values' => $grafikRisikoIbu->pluck('sedang')->all()],
                    ['nama' => 'Risiko tinggi', 'values' => $grafikRisikoIbu->pluck('tinggi')->all()],
                ]"
                satuan="ibu"
            />
            <x-grafik-batang
                judul="Grafik Data Risiko Anak"
                deskripsi="Anak dengan risiko sedang dan tinggi per Puskesmas (3 teratas)."
                :labels="$grafikRisikoAnak->pluck('nama')->all()"
                :series="[
                    ['nama' => 'Risiko sedang', 'values' => $grafikRisikoAnak->pluck('sedang')->all()],
                    ['nama' => 'Risiko tinggi', 'values' => $grafikRisikoAnak->pluck('tinggi')->all()],
                ]"
                satuan="anak"
            />
        </div>

        {{-- TABEL IBU HAMIL --}}
        <section class="{{ $cardClass }}">
            <header class="{{ $headClass }}">
                <h2 class="{{ $titleClass }}">Tabel Data Risiko Ibu Hamil</h2>
                <p class="{{ $descClass }}">Daftar Ibu Hamil dengan status perlu perhatian berdasarkan pemeriksaan terakhir.</p>
            </header>

            <div class="overflow-x-auto">
                <table class="{{ $tableClass }}" style="min-width: 34rem">
                    <thead>
                        <tr>
                            <th class="{{ $thClass }}">Nama Ibu</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Kelurahan/Desa</th>
                            <th class="{{ $thClass }}">Status Risiko</th>
                            <th class="{{ $thClass }}">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgRisikoIbu as $item)
                            <tr>
                                <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                <td>
                                    <p class="font-medium">{{ $item->nama_puskesmas }}</p>
                                    <p class="text-xs text-slate-400">Kec. {{ $item->nama_kecamatan }}</p>
                                </td>
                                <td>{{ $item->kelurahan_desa }}</td>
                                <td><span class="{{ $lencanaDasar }} {{ $kelasLencana($item->risiko) }}">{{ $item->risiko }}</span></td>
                                <td class="whitespace-nowrap">{{ $fmtTanggal($item->tanggal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="{{ $kosongTd }}">Belum ada data risiko Ibu Hamil.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="{{ $footClass }}"><x-pagination :paginator="$pgRisikoIbu" satuan="data" /></div>
        </section>

        {{-- TABEL ANAK --}}
        <section class="{{ $cardClass }}">
            <header class="{{ $headClass }}">
                <h2 class="{{ $titleClass }}">Tabel Data Risiko Anak</h2>
                <p class="{{ $descClass }}">Daftar Anak dengan status perlu perhatian berdasarkan pemeriksaan terakhir.</p>
            </header>

            <div class="overflow-x-auto">
                <table class="{{ $tableClass }}" style="min-width: 38rem">
                    <thead>
                        <tr>
                            <th class="{{ $thClass }}">Nama Anak</th>
                            <th class="{{ $thClass }}">Puskesmas</th>
                            <th class="{{ $thClass }}">Kelurahan/Desa</th>
                            <th class="{{ $thClass }}">Tingkat Risiko</th>
                            <th class="{{ $thClass }}">Stunting</th>
                            <th class="{{ $thClass }}">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgRisikoAnak as $item)
                            <tr>
                                <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                <td>
                                    <p class="font-medium">{{ $item->nama_puskesmas }}</p>
                                    <p class="text-xs text-slate-400">Kec. {{ $item->nama_kecamatan }}</p>
                                </td>
                                <td>{{ $item->kelurahan_desa }}</td>
                                <td><span class="{{ $lencanaDasar }} {{ $kelasLencana($item->risiko) }}">{{ $item->risiko }}</span></td>
                                <td>
                                    @if (! empty($item->stunting))
                                        <span class="{{ $lencanaDasar }} {{ $kelasLencana($item->stunting) }}">{{ $item->stunting }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $fmtTanggal($item->tanggal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada data risiko Anak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="{{ $footClass }}"><x-pagination :paginator="$pgRisikoAnak" satuan="data" /></div>
        </section>

    {{-- ====================== REKAP KEGIATAN ====================== --}}
    @elseif ($tabAktif === 'rekap-kegiatan')
        @php
            $daftarKegiatan  = $semua($rekapKegiatan ?? []);
            $pgKegiatanRekap = $paginasi($rekapKegiatan ?? [], 'page_kegiatan');
        @endphp

        {{-- Grafik hanya muncul setelah Periode (1 bulan) dipilih --}}
        @if ($periode)
            <x-grafik-batang
                judul="Grafik Perbandingan Kegiatan per Puskesmas"
                :deskripsi="'Jumlah pemeriksaan Ibu Hamil, pemeriksaan Anak, dan kegiatan Posyandu pada ' . $periodeLabel . '.'"
                :labels="$daftarKegiatan->pluck('nama_puskesmas')->all()"
                :series="[
                    ['nama' => 'Pemeriksaan Ibu Hamil', 'warna' => '#DB7FA4', 'values' => $daftarKegiatan->pluck('pemeriksaan_ibu')->all()],
                    ['nama' => 'Pemeriksaan Anak', 'warna' => '#F0B8CE', 'values' => $daftarKegiatan->pluck('pemeriksaan_anak')->all()],
                    ['nama' => 'Kegiatan Posyandu', 'warna' => '#A56C8B', 'values' => $daftarKegiatan->pluck('kegiatan_posyandu')->all()],
                ]"
            />
        @else
            <div class="flex items-center gap-3 rounded-2xl border border-dashed border-[#E99AB7] bg-[#FFFBFC] px-4 py-3.5 text-sm text-slate-600">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v5h1m-1 5a10 10 0 1 1 0-20 10 10 0 0 1 0 20Z"/></svg>
                </span>
                <p>Pilih <span class="font-semibold text-[#542D3D]">Periode</span> lalu klik Tampilkan untuk melihat grafik perbandingan satu bulan.</p>
            </div>
        @endif

        <section class="{{ $cardClass }}">
            <header class="{{ $headClass }}">
                <h2 class="{{ $titleClass }}">Tabel Rekap Kegiatan</h2>
                <p class="{{ $descClass }}">Rekap jumlah pemeriksaan dan kegiatan Posyandu per Puskesmas.</p>
            </header>

            <table class="{{ $tableClass }}">
                <thead>
                    <tr>
                        <th class="{{ $thClass }}">Puskesmas</th>
                        <th class="{{ $thClass }}">Bulan</th>
                        <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                        <th class="{{ $thClass }} text-center">Anak</th>
                        <th class="{{ $thClass }} text-center">Posyandu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pgKegiatanRekap as $item)
                        <tr>
                            <td>
                                <p class="font-semibold text-[#542D3D]">{{ $item->nama_puskesmas }}</p>
                                <p class="text-xs text-slate-400">Kec. {{ $item->nama_kecamatan }}</p>
                            </td>
                            <td>{{ $item->bulan }}</td>
                            <td class="text-center font-semibold">{{ number_format($item->pemeriksaan_ibu) }}</td>
                            <td class="text-center font-semibold">{{ number_format($item->pemeriksaan_anak) }}</td>
                            <td class="text-center font-semibold">{{ number_format($item->kegiatan_posyandu) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="{{ $kosongTd }}">Belum ada rekap kegiatan.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="{{ $footClass }}"><x-pagination :paginator="$pgKegiatanRekap" satuan="data" /></div>
        </section>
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
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const baris = [
        ['Jenis Laporan', btn.dataset.jenis],
        ['Periode', btn.dataset.periode],
        ['Puskesmas', btn.dataset.puskesmas],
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
        cancelButtonText: 'Batal',
        confirmButtonColor: '#C9517E',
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