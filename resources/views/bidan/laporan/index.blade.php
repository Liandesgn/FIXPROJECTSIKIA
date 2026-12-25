@extends('layouts.app')

@section('title', 'Laporan Wilayah')

@section('content')
@php
    $tabs = [
        'rekap-kesehatan'   => 'Rekap Kesehatan',
        'data-risiko'       => 'Data Risiko',
        'rekap-pemeriksaan' => 'Rekap Kegiatan',
    ];

    $tabAktif = request('tab', 'rekap-kesehatan');

    if (! array_key_exists($tabAktif, $tabs)) {
        $tabAktif = 'rekap-kesehatan';
    }

    // Data dari controller
    $periode          = $periode ?? null;
    $tahun            = $tahun ?? now()->year;
    $daftarRw         = collect($daftarRw ?? []);
    $rwTerpilih       = $rwTerpilih ?? request('rw_id');
    $namaPosyandu     = $namaPosyandu ?? 'Semua Posyandu';
    $grafikBidan      = $grafikBidan ?? [];
    $semuaRekap       = ($rekapWilayah ?? null) instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? collect($rekapWilayah->items())
        : collect($rekapWilayah ?? []);   // untuk total dan grafik (sebelum dipaginasi)
    $dataRisiko       = $dataRisiko ?? collect();
    $rekapPemeriksaan = collect($rekapPemeriksaan ?? []);

    $ringkasan = array_merge([
        'ibu_hamil' => 0, 'anak' => 0, 'ibu_risiko_tinggi' => 0, 'anak_stunting' => 0, 'total_data' => 0,
    ], $ringkasan ?? []);

    $periodeLabel    = $periode
        ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y')
        : 'Tahun ' . $tahun;
    $labelPeriodePdf = $periodeLabel;
    $opsiRw          = $daftarRw->map(fn ($rw) => ['value' => $rw->id, 'label' => 'RW ' . str_pad((string) $rw->nomor_rw, 3, '0', STR_PAD_LEFT)])->values()->all();
    $grupGrafik      = $grafikBidan[$tabAktif] ?? [];

    // 3 Posyandu (RW) teratas. $skor = jumlah risiko yang dipakai untuk mengurutkan.
    $buatGrafik = function ($judul, $deskripsi, $baris, array $peta, array $skor) {
        $atas = collect($baris)->sortByDesc(fn ($r) => collect($skor)->sum(fn ($f) => (int) ($r->{$f} ?? 0)))->take(3)->values();

        return ['judul' => $judul, 'deskripsi' => $deskripsi, 'labels' => $atas->pluck('nama_wilayah')->all(),
            'seri' => collect($peta)->map(fn ($nama, $f) => ['nama' => $nama, 'values' => $atas->map(fn ($r) => (int) ($r->{$f} ?? 0))->all()])->values()->all()];
    };

    if ($tabAktif === 'rekap-kesehatan') {
        $risiko = fn ($p) => [$p . '_rendah' => 'Risiko rendah', $p . '_sedang' => 'Risiko sedang', $p . '_tinggi' => 'Risiko tinggi'];
        $grupGrafik = [
            $buatGrafik('Grafik Risiko Ibu Hamil', 'Seluruh ibu hamil di Kelurahan/Desa.', [$rekapIbu], $risiko('ibu'), ['ibu_sedang', 'ibu_tinggi']),
            $buatGrafik('Grafik Risiko Anak', '3 Posyandu dengan risiko terbanyak.', $semuaRekap, $risiko('anak'), ['anak_sedang', 'anak_tinggi']),
            $buatGrafik('Grafik Status Stunting Anak', '3 Posyandu dengan stunting terbanyak.', $semuaRekap,
                ['stunting_normal' => 'Normal', 'stunting_waspada' => 'Normal (Waspada)', 'stunting_pendek' => 'Pendek', 'stunting_sangat_pendek' => 'Sangat pendek'],
                ['stunting_pendek', 'stunting_sangat_pendek']),
        ];
    } elseif ($tabAktif === 'data-risiko') {
        $grupGrafik = collect(['Ibu Hamil', 'Anak'])->map(function ($jenis) use ($dataRisiko, $buatGrafik) {
            $baris = collect($dataRisiko)->where('jenis', $jenis)->groupBy($jenis === 'Ibu Hamil' ? 'wilayah' : 'posyandu')->map(fn ($g, $nama) => (object) [
                'nama_wilayah' => $nama,
                'sedang' => $g->where('risiko', 'Sedang')->count(),
                'tinggi' => $g->where('risiko', 'Tinggi')->count(),
            ]);

            return $buatGrafik('Grafik Data Risiko ' . $jenis, $jenis === 'Ibu Hamil' ? 'Risiko sedang dan tinggi se-Kelurahan/Desa.' : 'Risiko sedang dan tinggi, 3 Posyandu teratas.', $baris,
                ['sedang' => 'Risiko sedang', 'tinggi' => 'Risiko tinggi'], ['sedang', 'tinggi']);
        })->all();
    } elseif (! $periode) {
        $grupGrafik = [];
    }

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

    $pgRekap = $paginasi($semuaRekap, 'page_rekap');
    $pgIbu   = $paginasi($dataRisikoIbu ?? [], 'page_ibu');
    $pgAnak  = $paginasi($dataRisikoAnak ?? [], 'page_anak');

    $pgKeg = $paginasi($rekapPemeriksaan, 'page_kegiatan');
    $totalRisiko = $dataRisiko instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? $dataRisiko->total()
        : collect($dataRisiko)->count();

    $kosongkanHalaman = collect(['page', 'page_rekap', 'page_ibu', 'page_anak'])->mapWithKeys(fn ($k) => [$k => null])->all();

    // Data kosong per tab
    $kosong = match ($tabAktif) {
        'rekap-kesehatan' => $semuaRekap->concat([$rekapIbu])->sum(fn ($r) => collect(['ibu_hamil','anak','ibu_diperiksa','anak_diperiksa','ibu_rendah','ibu_sedang','ibu_tinggi','anak_rendah','anak_sedang','anak_tinggi','stunting_normal','stunting_waspada','stunting_pendek','stunting_sangat_pendek'])->sum(fn ($k) => (int) ($r->{$k} ?? 0))) === 0,
        'data-risiko'       => $totalRisiko === 0,
        'rekap-pemeriksaan' => (
            $rekapPemeriksaan->sum('pemeriksaan_ibu') + $rekapPemeriksaan->sum('pemeriksaan_anak') + $rekapPemeriksaan->sum('kegiatan_posyandu')
        ) === 0,
    };

    $pesanKosong = match ($tabAktif) {
        'rekap-kesehatan'   => 'Data rekap belum tersedia pada periode ini.',
        'data-risiko'       => 'Tidak ada pasien berisiko pada periode ini.',
        'rekap-pemeriksaan' => 'Belum ada pemeriksaan atau kegiatan pada tahun ini.',
    };

    $adaRutePdf = \Illuminate\Support\Facades\Route::has('bidan.laporan.pdf');
    $paramPdf   = array_merge(request()->query(), ['tab' => $tabAktif, 'periode' => $periode, 'rw_id' => $rwTerpilih]);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- JUDUL --}}
    <div class="flex items-start gap-3">
        <span class="mt-1 hidden h-10 w-1.5 shrink-0 rounded-full bg-[#E99AB7] sm:block" aria-hidden="true"></span>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Laporan Wilayah</h1>
            <p class="mt-1 text-sm font-medium text-slate-500">Anak: {{ $namaPosyandu }} · Ibu hamil: {{ $namaDesa }} (seluruh RW)</p>
        </div>
    </div>

    {{-- TAB --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('bidan.laporan.index', array_merge(request()->query(), $kosongkanHalaman, ['tab' => $key])) }}"
                   @if ($tabAktif === $key) aria-current="page" @endif
                   class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40
                          {{ $tabAktif === $key ? 'bg-[#FCE7F0] text-[#9D3A62] ring-1 ring-inset ring-[#E99AB7]' : 'text-slate-600 hover:bg-[#FFF7FA] hover:text-[#542D3D]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route('bidan.laporan.index') }}" class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm sm:p-5">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,14rem)_minmax(0,18rem)_auto_auto] lg:items-end">
            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Periode</span>
                <x-periode-pink :value="$periode" :clearable="true" />
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">RW</span>
                <x-filter-pink name="rw_id" label="Filter RW" placeholder="Semua RW" :options="$opsiRw" :selected="$rwTerpilih" />
            </div>

            <button type="submit" class="{{ $btnTampilkan }}">Tampilkan</button>

            @if ($adaRutePdf)
                <button type="button" id="btnUnduhPdf"
                        data-url="{{ route('bidan.laporan.pdf', $paramPdf) }}"
                        data-jenis="{{ $tabs[$tabAktif] }}"
                        data-periode="{{ $labelPeriodePdf }}"
                        data-pilihan-label="RW"
                        data-pilihan="{{ preg_match('/\d+/', $namaPosyandu, $angkaRw) ? $angkaRw[0] : 'Semua RW' }}"
                        data-file="laporan-{{ $tabAktif }}-{{ $periode }}.pdf"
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
                <p class="mt-1 text-sm text-slate-500">{{ $pesanKosong }} Coba pilih periode atau RW lain.</p>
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
        @if ($tabAktif === 'rekap-pemeriksaan' && ! $periode)
            <p class="rounded-2xl border border-dashed border-[#E99AB7] bg-[#FFFBFC] px-4 py-3.5 text-sm text-slate-600">Pilih Periode lalu klik Tampilkan untuk melihat grafik satu bulan.</p>
        @endif
        @if (count($grupGrafik))
            <div class="grid gap-5 lg:grid-cols-2">
                @foreach ($grupGrafik as $grup)
                    <x-grafik-batang
                        :judul="$grup['judul']"
                        :deskripsi="$grup['deskripsi'] ?? null"
                        :labels="$grup['labels']"
                        :series="$grup['seri']"
                        :class="($loop->last && $loop->count % 2 === 1) ? 'lg:col-span-2' : ''"
                    />
                @endforeach
            </div>
        @endif

        {{-- ====== 1. REKAP KESEHATAN ====== --}}
        @if ($tabAktif === 'rekap-kesehatan')
            @foreach ([
                'Tabel Rekap Risiko Ibu Hamil' => ['Rendah' => 'ibu_rendah', 'Sedang' => 'ibu_sedang', 'Tinggi' => 'ibu_tinggi'],
                'Tabel Rekap Risiko Anak' => ['Rendah' => 'anak_rendah', 'Sedang' => 'anak_sedang', 'Tinggi' => 'anak_tinggi'],
                'Tabel Rekap Status Stunting Anak' => ['Normal' => 'stunting_normal', 'Waspada' => 'stunting_waspada', 'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek'],
            ] as $judulTabel => $kolom)
                @php $untukIbu = str_contains($judulTabel, 'Ibu'); @endphp
                <section class="{{ $cardClass }}">
                    <header class="{{ $headClass }}">
                        <h2 class="{{ $titleClass }}">{{ $judulTabel }}</h2>
                        <p class="{{ $descClass }}">Periode: {{ $periodeLabel }}</p>
                    </header>
                    <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">{{ $untukIbu ? 'Kelurahan/Desa' : 'Posyandu' }}</th>
                                <th class="{{ $thClass }} text-center">Total</th>
                                @foreach ($kolom as $namaKolom => $f)
                                    <th class="{{ $thClass }} text-center">{{ $namaKolom }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($untukIbu ? [$rekapIbu] : $pgRekap as $item)
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama_wilayah }}</td>
                                    <td class="text-center font-bold">{{ collect($kolom)->sum(fn ($f) => $item->{$f}) }}</td>
                                    @foreach ($kolom as $f)
                                        <td class="text-center">{{ $item->{$f} }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($kolom) + 2 }}" class="{{ $kosongTd }}">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                    <div class="{{ $footClass }}"><x-pagination :paginator="$pgRekap" satuan="data" /></div>
                </section>
            @endforeach

        {{-- ====== 2. DATA RISIKO ====== --}}
        @elseif ($tabAktif === 'data-risiko')

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}"><h2 class="{{ $titleClass }}">Data Risiko Ibu Hamil</h2></header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 30rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pgIbu as $item)
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td>{{ $item->wilayah }}</td>
                                    <td>
                                        @if (! empty($item->risiko))
                                            <span class="{{ $lencanaDasar }} {{ $kelasLencana($item->risiko) }}">{{ $item->risiko }}</span>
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

                <div class="{{ $footClass }}"><x-pagination :paginator="$pgIbu" satuan="data" /></div>
            </section>

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}"><h2 class="{{ $titleClass }}">Data Risiko Anak</h2></header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 38rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Stunting</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pgAnak as $item)
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td>{{ $item->wilayah }}</td>
                                    <td>{{ $item->posyandu ?? '-' }}</td>
                                    <td>
                                        @if (! empty($item->risiko))
                                            <span class="{{ $lencanaDasar }} {{ $kelasLencana($item->risiko) }}">{{ $item->risiko }}</span>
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
                                <tr><td colspan="6" class="{{ $kosongTd }}">Tidak ada anak berisiko.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$pgAnak" satuan="data" /></div>
            </section>

        {{-- ====== 3. REKAP KEGIATAN (12 bulan) ====== --}}
        @else

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}"><h2 class="{{ $titleClass }}">Rekap Kegiatan per Bulan Tahun {{ $tahun }}</h2></header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 28rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Bulan</th>
                                <th class="{{ $thClass }} text-center">Pemeriksaan Ibu Hamil</th>
                                <th class="{{ $thClass }} text-center">Pemeriksaan Anak</th>
                                <th class="{{ $thClass }} text-center">Kegiatan Posyandu</th>
                                <th class="{{ $thClass }} text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pgKeg as $item)
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->bulan }}</td>
                                    <td class="text-center">{{ $item->pemeriksaan_ibu }}</td>
                                    <td class="text-center">{{ $item->pemeriksaan_anak }}</td>
                                    <td class="text-center">{{ $item->kegiatan_posyandu }}</td>
                                    <td class="text-center font-bold text-[#542D3D]">{{ $item->total_pemeriksaan }}</td>
                                </tr>
                            @endforeach

                            <tr class="!bg-[#FCE7F0] font-bold text-[#542D3D]">
                                <td>Total</td>
                                <td class="text-center">{{ $rekapPemeriksaan->sum('pemeriksaan_ibu') }}</td>
                                <td class="text-center">{{ $rekapPemeriksaan->sum('pemeriksaan_anak') }}</td>
                                <td class="text-center">{{ $rekapPemeriksaan->sum('kegiatan_posyandu') }}</td>
                                <td class="text-center">{{ $rekapPemeriksaan->sum('total_pemeriksaan') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <div class="{{ $footClass }}"><x-pagination :paginator="$pgKeg" satuan="data" /></div>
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
            text: 'Belum ada data untuk laporan ini. Silakan pilih periode atau filter lain.',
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