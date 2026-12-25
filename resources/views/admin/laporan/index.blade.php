@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi')

@section('content')
@php
    $judul    = 'Laporan & Rekapitulasi';
    $subjudul = $namaWilayah ?? 'Puskesmas';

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

    // Filter
    $periode         = $periode ?? request('periode');
    $wilayah         = collect($wilayah ?? []);
    $wilayahTerpilih = $wilayahTerpilih ?? request('wilayah_id');

    $periodeLabel = $periode
        ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y')
        : 'Semua Periode';

    $namaWilayahDipilih = $wilayah->firstWhere('id', $wilayahTerpilih)?->nama_wilayah ?? 'Semua Wilayah';
    $opsiWilayah        = $wilayah->map(fn ($w) => ['value' => $w->id, 'label' => $w->nama_wilayah])->values()->all();

    // Data
    $ringkasan = array_merge([
        'ibu_hamil' => 0, 'anak' => 0, 'ibu_risiko_tinggi' => 0, 'anak_stunting' => 0, 'total_data' => 0,
    ], $ringkasan ?? []);

    $rekapPemeriksaan = collect($rekapPemeriksaan ?? []);

    // ---------- Pembantu ----------
    $semua = fn ($d) => $d instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? collect($d->items())
        : collect($d ?? []);

    // Admin bekerja per Kelurahan/Desa: RW dan RT di belakang nama wilayah dibuang
    $desaSaja = function ($teks) {
        $n = trim((string) $teks);
        $n = preg_replace('/\s*[,\-–\/]?\s*\b(?:RW|RT)\b\.?\s*\d+.*$/iu', '', $n);

        return trim($n) !== '' ? trim($n) : '-';
    };

    $labelDesa = fn ($r) => $desaSaja($r->nama_wilayah ?? $r->kelurahan ?? $r->wilayah ?? '-');

    // Gabungkan baris menjadi per Kelurahan/Desa lalu ambil 3 teratas berdasarkan skor
    $topDesa = function ($koleksi, callable $labelFn, array $kolom, callable $skor) {
        return collect($koleksi)
            ->groupBy($labelFn)
            ->map(function ($g, $nama) use ($kolom) {
                $o = ['nama' => $nama];
                foreach ($kolom as $k) {
                    $o[$k] = (int) $g->sum($k);
                }

                return (object) $o;
            })
            ->sortByDesc($skor)->take(3)->values();
    };

    $seriDari = fn ($koleksi, array $peta) => collect($peta)
        ->map(fn ($nama, $k) => ['nama' => $nama, 'values' => collect($koleksi)->pluck($k)->map(fn ($v) => (int) $v)->all()])
        ->values()->all();

    $periode = $periode ?? request('periode');

    // ---------- Data lengkap (sebelum dipaginasi) ----------
    $semuaRekap   = collect($data ?? []);
    $semuaKegIbu  = collect($semuaKegiatanIbu ?? []);
    $semuaKegAnak = collect($semuaKegiatanAnak ?? []);
    $semuaRsIbu   = collect($semuaRisiko ?? [])->where('jenis', 'Ibu hamil')->values();
    $semuaRsAnak  = collect($semuaRisiko ?? [])->where('jenis', 'Anak')->values();

    $kolomRekap = [
        'ibu_rendah', 'ibu_sedang', 'ibu_tinggi',
        'anak_rendah', 'anak_sedang', 'anak_tinggi',
        'stunting_normal', 'stunting_waspada', 'stunting_pendek', 'stunting_sangat_pendek',
    ];

    $tampilGrafik = true;   // grafik Rekap Kegiatan hanya muncul setelah Periode dipilih
    $daftarGrafik = [];

    if ($tabAktif === 'rekap-kesehatan') {
        $dr = $semuaRekap->map(function ($r) use ($kolomRekap, $labelDesa) {
            $o = ['nama' => $labelDesa($r)];
            foreach ($kolomRekap as $k) {
                $o[$k] = (int) ($r->{$k} ?? 0);
            }

            return (object) $o;
        });

        $ibuTop      = $topDesa($dr, fn ($r) => $r->nama, $kolomRekap, fn ($r) => $r->ibu_sedang + $r->ibu_tinggi);
        $anakTop     = $topDesa($dr, fn ($r) => $r->nama, $kolomRekap, fn ($r) => $r->anak_sedang + $r->anak_tinggi);
        $stuntingTop = $topDesa($dr, fn ($r) => $r->nama, $kolomRekap, fn ($r) => $r->stunting_pendek + $r->stunting_sangat_pendek);

        $daftarGrafik = [
            ['judul' => 'Grafik Risiko Ibu Hamil', 'deskripsi' => 'Jumlah ibu hamil per Kelurahan/Desa (3 teratas).', 'labels' => $ibuTop->pluck('nama')->all(),
             'seri' => $seriDari($ibuTop, ['ibu_rendah' => 'Risiko rendah', 'ibu_sedang' => 'Risiko sedang', 'ibu_tinggi' => 'Risiko tinggi'])],
            ['judul' => 'Grafik Risiko Anak', 'deskripsi' => 'Jumlah anak per Kelurahan/Desa (3 teratas).', 'labels' => $anakTop->pluck('nama')->all(),
             'seri' => $seriDari($anakTop, ['anak_rendah' => 'Risiko rendah', 'anak_sedang' => 'Risiko sedang', 'anak_tinggi' => 'Risiko tinggi'])],
            ['judul' => 'Grafik Status Stunting Anak', 'deskripsi' => 'Status stunting anak per Kelurahan/Desa (3 teratas).', 'labels' => $stuntingTop->pluck('nama')->all(),
             'seri' => $seriDari($stuntingTop, ['stunting_normal' => 'Normal', 'stunting_waspada' => 'Normal (Waspada)', 'stunting_pendek' => 'Pendek', 'stunting_sangat_pendek' => 'Sangat pendek'])],
        ];
    } elseif ($tabAktif === 'kegiatan-posyandu') {
        $kegIbuDesa = $semuaKegIbu->map(fn ($r) => (object) [
            'nama' => $desaSaja($r->kelurahan ?? '-'), 'kegiatan' => 1, 'diperiksa' => (int) ($r->ibu_diperiksa ?? 0),
        ]);
        $kegAnakDesa = $semuaKegAnak->map(fn ($r) => (object) [
            'nama' => $desaSaja($r->kelurahan ?? '-'), 'kegiatan' => 1, 'diperiksa' => (int) ($r->anak_diperiksa ?? 0),
        ]);

        $ibuTop  = $topDesa($kegIbuDesa, fn ($r) => $r->nama, ['kegiatan', 'diperiksa'], fn ($r) => $r->kegiatan);
        $anakTop = $topDesa($kegAnakDesa, fn ($r) => $r->nama, ['kegiatan', 'diperiksa'], fn ($r) => $r->kegiatan);

        $daftarGrafik = [
            ['judul' => 'Grafik Kegiatan Pemeriksaan Ibu Hamil', 'deskripsi' => 'Jumlah kegiatan dan ibu hamil diperiksa per Kelurahan/Desa (3 teratas).', 'labels' => $ibuTop->pluck('nama')->all(),
             'seri' => $seriDari($ibuTop, ['kegiatan' => 'Jumlah kegiatan', 'diperiksa' => 'Ibu diperiksa'])],
            ['judul' => 'Grafik Kegiatan Pemeriksaan Anak (Posyandu)', 'deskripsi' => 'Jumlah kegiatan dan anak diperiksa per Kelurahan/Desa (3 teratas).', 'labels' => $anakTop->pluck('nama')->all(),
             'seri' => $seriDari($anakTop, ['kegiatan' => 'Jumlah kegiatan', 'diperiksa' => 'Anak diperiksa'])],
        ];
    } elseif ($tabAktif === 'data-risiko') {
        $risikoDesa = fn ($daftar) => $daftar
            ->filter(fn ($r) => in_array(strtolower(trim((string) ($r->risiko ?? $r->status ?? ''))), ['sedang', 'tinggi']))
            ->map(function ($r) use ($desaSaja) {
                $n = strtolower(trim((string) ($r->risiko ?? $r->status ?? '')));

                return (object) ['nama' => $desaSaja($r->wilayah ?? '-'), 'sedang' => $n === 'sedang' ? 1 : 0, 'tinggi' => $n === 'tinggi' ? 1 : 0];
            });

        $ibuTop  = $topDesa($risikoDesa($semuaRsIbu), fn ($r) => $r->nama, ['sedang', 'tinggi'], fn ($r) => $r->sedang + $r->tinggi);
        $anakTop = $topDesa($risikoDesa($semuaRsAnak), fn ($r) => $r->nama, ['sedang', 'tinggi'], fn ($r) => $r->sedang + $r->tinggi);

        $daftarGrafik = [
            ['judul' => 'Grafik Data Risiko Ibu Hamil', 'deskripsi' => 'Ibu hamil dengan risiko sedang dan tinggi per Kelurahan/Desa (3 teratas).', 'labels' => $ibuTop->pluck('nama')->all(),
             'seri' => $seriDari($ibuTop, ['sedang' => 'Risiko sedang', 'tinggi' => 'Risiko tinggi'])],
            ['judul' => 'Grafik Data Risiko Anak', 'deskripsi' => 'Anak dengan risiko sedang dan tinggi per Kelurahan/Desa (3 teratas).', 'labels' => $anakTop->pluck('nama')->all(),
             'seri' => $seriDari($anakTop, ['sedang' => 'Risiko sedang', 'tinggi' => 'Risiko tinggi'])],
        ];
    } else {
        $tampilGrafik = filled($periode);

        $daftarGrafik = [
            ['judul' => 'Grafik Perbandingan Kegiatan per Kelurahan/Desa',
             'deskripsi' => 'Jumlah pemeriksaan Ibu Hamil, pemeriksaan Anak, dan kegiatan Posyandu.',
             'labels' => $rekapPemeriksaan->map(fn ($r) => $r->nama_wilayah ?? $r->kelurahan ?? $r->wilayah ?? $r->bulan)->all(),
             'seri' => $seriDari($rekapPemeriksaan, ['pemeriksaan_ibu' => 'Pemeriksaan Ibu Hamil', 'pemeriksaan_anak' => 'Pemeriksaan Anak', 'kegiatan_posyandu' => 'Kegiatan Posyandu'])],
        ];
    }

    // Tabel Rekap Kesehatan: judul => [kolom => properti]
    $tabelRekap = [
        'Tabel Rekap Risiko Ibu Hamil' => [
            'Rendah' => 'ibu_rendah', 'Sedang' => 'ibu_sedang', 'Tinggi' => 'ibu_tinggi', 'Perlu Perhatian' => 'ibu_perhatian',
        ],
        'Tabel Rekap Risiko Anak' => [
            'Rendah' => 'anak_rendah', 'Sedang' => 'anak_sedang', 'Tinggi' => 'anak_tinggi', 'Perlu Perhatian' => 'anak_perhatian',
        ],
        'Tabel Rekap Status Stunting Anak' => [
            'Stunting' => 'stunting', 'Normal' => 'stunting_normal', 'Waspada' => 'stunting_waspada', 'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek',
        ],
    ];

    // Kolom jumlah per tabel: [judul kolom, properti, cadangan jika properti tidak ada]
    $totalRekap = [
        'Tabel Rekap Risiko Ibu Hamil'     => ['Jumlah Ibu Hamil', 'ibu_hamil', ['ibu_rendah', 'ibu_sedang', 'ibu_tinggi']],
        'Tabel Rekap Risiko Anak'          => ['Jumlah Anak', 'anak', ['anak_rendah', 'anak_sedang', 'anak_tinggi']],
        'Tabel Rekap Status Stunting Anak' => ['Jumlah Anak', 'anak', ['stunting_normal', 'stunting_waspada', 'stunting_pendek', 'stunting_sangat_pendek']],
    ];

    // Kelas tampilan (kalem, seragam di semua role)
    $cardClass   = 'min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm';
    $headClass   = 'border-b border-[#F7E6ED] px-4 py-3.5 sm:px-5';
    $titleClass  = 'border-l-4 border-[#E99AB7] pl-3 text-sm font-bold text-[#542D3D] sm:text-base';
    $descClass   = 'mt-0.5 pl-4 text-xs text-slate-500';
    $footClass   = 'border-t border-[#F7E6ED] bg-[#FFFBFC] px-4 py-3';
    $tableClass  = 'w-full text-left [&_tbody>tr:hover]:bg-[#FFF7FA] [&_tbody>tr]:border-t [&_tbody>tr]:border-[#F7E6ED] [&_td]:px-4 [&_td]:py-3 [&_td]:align-top [&_td]:text-sm [&_td]:text-slate-700';
    $thClass     = 'whitespace-nowrap bg-[#FFF7FA] px-4 py-3 text-xs font-bold text-[#7A4A60]';
    $kosongTd    = '!py-10 text-center text-slate-500';
    $btnTampilkan = 'min-h-11 w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] lg:w-auto';
    $btnPdf       = 'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#B7436D] transition hover:bg-[#FFF7FA] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] lg:w-auto';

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

    // 10 baris per halaman. Tiap tabel punya nama halaman sendiri.
    $paginasi = function ($data, string $namaHalaman, int $perHalaman = 10) {
        if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $pg = $data;
        } else {
            $semua           = collect($data)->values();
            $halamanTerakhir = max(1, (int) ceil($semua->count() / $perHalaman));
            $halaman         = min(max(1, (int) request($namaHalaman, 1)), $halamanTerakhir);

            $pg = new \Illuminate\Pagination\LengthAwarePaginator(
                $semua->forPage($halaman, $perHalaman)->values(),
                $semua->count(),
                $perHalaman,
                $halaman,
                ['path' => url()->current(), 'pageName' => $namaHalaman]
            );
        }

        return $pg->appends(request()->except($namaHalaman));
    };

    $rekapWilayah     = $paginasi($rekapWilayah ?? collect(), 'page_rekap');
    $kegiatanIbu      = $paginasi($kegiatanIbu ?? collect(), 'page_ibu_kegiatan');
    $kegiatanPosyandu = $paginasi($kegiatanPosyandu ?? collect(), 'page_posyandu');
    $dataRisikoIbu    = $paginasi($dataRisikoIbu ?? collect(), 'page_ibu');
    $dataRisikoAnak   = $paginasi($dataRisikoAnak ?? collect(), 'page_anak');

    $pgKegiatanRekap = $paginasi($rekapPemeriksaan, 'page_kegiatan');
    $kosongkanHalaman = collect(['page', 'page_rekap', 'page_ibu_kegiatan', 'page_posyandu', 'page_ibu', 'page_anak'])
        ->mapWithKeys(fn ($k) => [$k => null])->all();

    // Data kosong per tab
    $kosong = match ($tabAktif) {
        'rekap-kesehatan' => $semuaRekap->isEmpty() || $semuaRekap->sum(fn ($r) => collect(['ibu_hamil','anak','ibu_diperiksa','anak_diperiksa','ibu_rendah','ibu_sedang','ibu_tinggi','anak_rendah','anak_sedang','anak_tinggi','stunting_normal','stunting_waspada','stunting_pendek','stunting_sangat_pendek'])->sum(fn ($k) => (int) ($r->{$k} ?? 0))) === 0,
        'kegiatan-posyandu' => ($kegiatanPosyandu->total() + $kegiatanIbu->total()) === 0,
        'data-risiko'       => ($dataRisikoIbu->total() + $dataRisikoAnak->total()) === 0,
        'rekap-pemeriksaan' => (
            $rekapPemeriksaan->sum('pemeriksaan_ibu') + $rekapPemeriksaan->sum('pemeriksaan_anak') + $rekapPemeriksaan->sum('kegiatan_posyandu')
        ) === 0,
    };

    $pesanKosong = match ($tabAktif) {
        'rekap-kesehatan'   => 'Data rekap belum tersedia pada periode ini.',
        'kegiatan-posyandu' => 'Belum ada kegiatan Posyandu pada periode ini.',
        'data-risiko'       => 'Tidak ada ibu dan anak berisiko pada periode ini.',
        'rekap-pemeriksaan' => 'Belum ada pemeriksaan atau kegiatan pada periode ini.',
    };

    $adaRutePdf = \Illuminate\Support\Facades\Route::has('admin.laporan.pdf');

    $paramPdf = array_merge(request()->query(), [
        'tab' => $tabAktif, 'periode' => $periode, 'wilayah_id' => $wilayahTerpilih,
    ]);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- JUDUL --}}
    <div class="flex items-start gap-3">
        <span class="mt-1 hidden h-10 w-1.5 shrink-0 rounded-full bg-[#E99AB7] sm:block" aria-hidden="true"></span>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">{{ $judul }}</h1>
            <p class="mt-1 text-sm font-medium text-slate-500">{{ $subjudul }}</p>
        </div>
    </div>

    {{-- TAB --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.laporan.index', array_merge(request()->query(), $kosongkanHalaman, ['tab' => $key])) }}"
                   @if ($tabAktif === $key) aria-current="page" @endif
                   class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40
                          {{ $tabAktif === $key ? 'bg-[#FCE7F0] text-[#9D3A62] ring-1 ring-inset ring-[#E99AB7]' : 'text-slate-600 hover:bg-[#FFF7FA] hover:text-[#542D3D]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm sm:p-5">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,14rem)_minmax(0,18rem)_auto_auto] lg:items-end">
            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Periode</span>
                <x-periode-pink :value="$periode" :clearable="true" />
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Wilayah</span>
                <x-filter-pink name="wilayah_id" label="Filter wilayah" placeholder="Semua Wilayah" :options="$opsiWilayah" :selected="$wilayahTerpilih" />
            </div>

            <button type="submit" class="{{ $btnTampilkan }}">Tampilkan</button>

            @if ($adaRutePdf)
                <button type="button" id="btnUnduhPdf"
                        data-url="{{ route('admin.laporan.pdf', $paramPdf) }}"
                        data-jenis="{{ $tabs[$tabAktif] }}"
                        data-periode="{{ $periodeLabel }}"
                        data-pilihan-label="Wilayah"
                        data-pilihan="{{ $namaWilayahDipilih }}"
                        data-file="laporan-{{ $tabAktif }}-{{ $periode ?: 'semua-periode' }}.pdf"
                        data-kosong="{{ $kosong ? '1' : '0' }}"
                        class="{{ $btnPdf }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                    Unduh PDF
                </button>
            @endif
        </div>
    </form>

    @if ($kosong)

        <div class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-[#E99AB7] bg-[#FFFBFC] p-10 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/></svg>
            </span>
            <div>
                <p class="text-sm font-bold text-[#542D3D]">Belum ada data</p>
                <p class="mt-1 text-sm text-slate-500">{{ $pesanKosong }} Coba pilih periode atau wilayah lain.</p>
            </div>
        </div>

    @else

        {{-- Kartu ringkasan: hanya tab Rekap Kesehatan --}}
        @if ($tabAktif === 'rekap-kesehatan')
            @php
                $kartu = [
                    ['Ibu hamil', $ringkasan['ibu_hamil'], '#D9709B'],
                    ['Anak', $ringkasan['anak'], '#A56C8B'],
                    ['Ibu risiko tinggi', $ringkasan['ibu_risiko_tinggi'], '#B23A36'],
                    ['Anak stunting', $ringkasan['anak_stunting'], '#B4541A'],
                ];
            @endphp

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($kartu as [$labelKartu, $nilaiKartu, $warnaKartu])
                    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md motion-reduce:transform-none">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $warnaKartu }}"></span>
                            <p class="text-xs font-semibold leading-snug text-slate-500 sm:text-sm">{{ $labelKartu }}</p>
                        </div>
                        <p class="mt-2 text-2xl font-bold leading-none text-[#542D3D] sm:text-3xl">{{ number_format((int) $nilaiKartu) }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- GRAFIK (selalu di atas tabel) --}}
        @if ($tampilGrafik)
            <div class="grid gap-5 xl:grid-cols-2">
                @foreach ($daftarGrafik as $grup)
                    <x-grafik-batang
                        :judul="$grup['judul']"
                        :deskripsi="$grup['deskripsi']"
                        :labels="$grup['labels']"
                        :series="$grup['seri']"
                        :class="($loop->last && $loop->count % 2 === 1) ? 'xl:col-span-2' : ''"
                    />
                @endforeach
            </div>
        @else
            <div class="flex items-center gap-3 rounded-2xl border border-dashed border-[#E99AB7] bg-[#FFFBFC] px-4 py-3.5 text-sm text-slate-600">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v5h1m-1 5a10 10 0 1 1 0-20 10 10 0 0 1 0 20Z"/></svg>
                </span>
                <p>Pilih <span class="font-semibold text-[#542D3D]">Periode</span> lalu klik Tampilkan untuk melihat grafik perbandingan satu bulan.</p>
            </div>
        @endif

        {{-- 1. REKAP KESEHATAN --}}
        @if ($tabAktif === 'rekap-kesehatan')

            @foreach ($tabelRekap as $judulTabel => $kolom)
                <section class="{{ $cardClass }}">
                    <header class="{{ $headClass }}">
                        <h2 class="{{ $titleClass }}">{{ $judulTabel }}</h2>
                        <p class="{{ $descClass }}">Periode: {{ $periodeLabel }}</p>
                    </header>

                    <div class="overflow-x-auto">
                        <table class="{{ $tableClass }}" style="min-width: 36rem">
                            <thead>
                                <tr>
                                    <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                    <th class="{{ $thClass }} text-center">{{ $totalRekap[$judulTabel][0] }}</th>
                                    @foreach ($kolom as $namaKolom => $properti)
                                        <th class="{{ $thClass }} text-center">{{ $namaKolom }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekapWilayah as $item)
                                    <tr>
                                        <td class="font-semibold text-[#542D3D]">{{ $desaSaja($item->nama_wilayah ?? '-') }}</td>
                                        @php [, $propTotal, $cadangan] = $totalRekap[$judulTabel]; @endphp
                                        <td class="text-center font-bold text-[#542D3D]">{{ number_format((int) ($item->{$propTotal} ?? collect($cadangan)->sum(fn ($c) => (int) ($item->{$c} ?? 0)))) }}</td>
                                        @foreach ($kolom as $properti)
                                            <td class="text-center">{{ $item->{$properti} ?? 0 }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($kolom) + 2 }}" class="{{ $kosongTd }}">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="{{ $footClass }}"><x-pagination :paginator="$rekapWilayah" satuan="wilayah" /></div>
                </section>
            @endforeach

        {{-- 2. LAPORAN KEGIATAN --}}
        @elseif ($tabAktif === 'kegiatan-posyandu')

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Tabel Kegiatan Pemeriksaan Ibu Hamil</h2>
                    <p class="{{ $descClass }}">Jumlah Ibu Hamil berdasarkan Kelurahan/Desa pada setiap jadwal pemeriksaan.</p>
                </header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 36rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Tanggal</th>
                                <th class="{{ $thClass }}">Kegiatan</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa &amp; Lokasi</th>
                                <th class="{{ $thClass }} text-center">Total</th>
                                <th class="{{ $thClass }} text-center">Sudah</th>
                                <th class="{{ $thClass }} text-center">Belum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kegiatanIbu as $item)
                                @php
                                    $sudahIbu = (int) ($item->ibu_diperiksa ?? 0);
                                    $belumIbu = (int) ($item->ibu_belum ?? 0);
                                    $totalIbu = (int) ($item->total_ibu ?? $item->ibu_terdaftar ?? ($sudahIbu + $belumIbu));
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        {{ $fmtTanggal($item->tanggal) }}
                                        @if (! empty($item->waktu))
                                            <p class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($item->waktu)->format('H:i') }}</p>
                                        @endif
                                    </td>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                    <td>
                                        <p class="font-medium">{{ $desaSaja($item->kelurahan ?? '-') }}</p>
                                        <p class="text-xs text-slate-400">{{ $item->lokasi ?? '-' }}</p>
                                    </td>
                                    <td class="text-center font-semibold">{{ number_format($totalIbu) }}</td>
                                    <td class="text-center font-bold text-[#B7436D]">{{ number_format($sudahIbu) }}</td>
                                    <td class="text-center font-bold text-[#B04A4A]">{{ number_format($belumIbu) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada jadwal pemeriksaan Ibu Hamil.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$kegiatanIbu" satuan="data" /></div>
            </section>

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
                            @forelse ($kegiatanPosyandu as $item)
                                @php
                                    $sudahAnak = (int) ($item->anak_diperiksa ?? 0);
                                    $belumAnak = (int) ($item->anak_belum ?? 0);
                                    $totalAnak = (int) ($item->total_anak ?? $item->anak_terdaftar ?? ($sudahAnak + $belumAnak));
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        {{ $fmtTanggal($item->tanggal) }}
                                        @if (! empty($item->waktu))
                                            <p class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($item->waktu)->format('H:i') }}</p>
                                        @endif
                                    </td>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                    <td>
                                        <p class="font-medium">{{ $item->posyandu ?? '-' }}</p>
                                        <p class="text-xs text-slate-400">{{ $item->lokasi ?? '-' }}</p>
                                    </td>
                                    <td class="text-center font-semibold">{{ number_format($totalAnak) }}</td>
                                    <td class="text-center font-bold text-[#B7436D]">{{ number_format($sudahAnak) }}</td>
                                    <td class="text-center font-bold text-[#B04A4A]">{{ number_format($belumAnak) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$kegiatanPosyandu" satuan="data" /></div>
            </section>

        {{-- 3. DATA RISIKO --}}
        @elseif ($tabAktif === 'data-risiko')

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Tabel Data Risiko Ibu Hamil</h2>
                    <p class="{{ $descClass }}">Daftar Ibu Hamil dengan status perlu perhatian berdasarkan pemeriksaan terakhir.</p>
                </header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 30rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Nama Ibu</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Status Risiko</th>
                                <th class="{{ $thClass }}">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dataRisikoIbu as $item)
                                @php $risikoIbu = $item->risiko ?? $item->status ?? null; @endphp
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td>{{ $desaSaja($item->wilayah ?? '-') }}</td>
                                    <td>
                                        @if (! empty($risikoIbu))
                                            <span class="{{ $lencanaDasar }} {{ $kelasLencana($risikoIbu) }}">{{ $risikoIbu }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">{{ $fmtTanggal($item->tanggal) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="{{ $kosongTd }}">Tidak ada ibu hamil berisiko.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$dataRisikoIbu" satuan="data" /></div>
            </section>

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
                                <th class="{{ $thClass }}">Kelurahan/Desa &amp; Posyandu</th>
                                <th class="{{ $thClass }}">Tingkat Risiko</th>
                                <th class="{{ $thClass }}">Stunting</th>
                                <th class="{{ $thClass }}">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dataRisikoAnak as $item)
                                @php $risikoAnak = $item->risiko ?? $item->status ?? null; @endphp
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td>
                                        <p class="font-medium">{{ $desaSaja($item->wilayah ?? '-') }}</p>
                                        <p class="text-xs text-slate-400">{{ $item->posyandu ?? '-' }}</p>
                                    </td>
                                    <td>
                                        @if (! empty($risikoAnak))
                                            <span class="{{ $lencanaDasar }} {{ $kelasLencana($risikoAnak) }}">{{ $risikoAnak }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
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
                                <tr><td colspan="5" class="{{ $kosongTd }}">Tidak ada anak berisiko.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$dataRisikoAnak" satuan="data" /></div>
            </section>

        {{-- 4. REKAP KEGIATAN --}}
        @else
            @php $adaWilayahRekap = $rekapPemeriksaan->contains(fn ($r) => isset($r->nama_wilayah) || isset($r->kelurahan) || isset($r->wilayah)); @endphp

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Tabel Rekap Kegiatan</h2>
                    <p class="{{ $descClass }}">Rekap jumlah pemeriksaan dan kegiatan Posyandu per Kelurahan/Desa.</p>
                </header>

                <div class="overflow-x-auto">

                <table class="{{ $tableClass }}">
                    <thead>
                        <tr>
                            @if ($adaWilayahRekap)
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                            @endif
                            <th class="{{ $thClass }}">Bulan</th>
                            <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Anak</th>
                            <th class="{{ $thClass }} text-center">Kegiatan Posyandu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pgKegiatanRekap as $item)
                            <tr>
                                @if ($adaWilayahRekap)
                                    <td class="font-semibold text-[#542D3D]">{{ $labelDesa($item) }}</td>
                                @endif
                                <td class="{{ $adaWilayahRekap ? '' : 'font-semibold text-[#542D3D]' }}">{{ $item->bulan }}</td>
                                <td class="text-center font-semibold">{{ number_format((int) $item->pemeriksaan_ibu) }}</td>
                                <td class="text-center font-semibold">{{ number_format((int) $item->pemeriksaan_anak) }}</td>
                                <td class="text-center font-semibold">{{ number_format((int) $item->kegiatan_posyandu) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $adaWilayahRekap ? 5 : 4 }}" class="{{ $kosongTd }}">Belum ada rekap kegiatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                </div>
            <div class="{{ $footClass }}"><x-pagination :paginator="$pgKegiatanRekap" satuan="data" /></div>
            </section>

        @endif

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
            text: 'Belum ada data untuk laporan ini. Silakan pilih periode atau wilayah lain.',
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
        [btn.dataset.pilihanLabel || 'Wilayah', btn.dataset.pilihan],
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