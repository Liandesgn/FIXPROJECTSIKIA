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
    $periode          = $periode ?? now()->format('Y-m');
    $tahun            = $tahun ?? \Carbon\Carbon::createFromFormat('Y-m', $periode)->year;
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

    $periodeLabel    = \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y');
    $labelPeriodePdf = $tabAktif === 'rekap-pemeriksaan' ? 'Tahun ' . $tahun : $periodeLabel;
    $opsiRw          = $daftarRw->map(fn ($rw) => ['value' => $rw->id, 'label' => 'Posyandu RW ' . $rw->nomor_rw])->values()->all();
    $grupGrafik      = $grafikBidan[$tabAktif] ?? [];

    // Rekap Kesehatan: 3 grafik (Ibu Hamil, Anak, Stunting) per Posyandu (RW)
    if ($tabAktif === 'rekap-kesehatan') {
        $labelRw  = $semuaRekap->pluck('nama_wilayah')->all();
        $seriDari = fn (array $f) => collect($f)->map(fn ($nama, $k) => [
            'nama'   => $nama,
            'values' => $semuaRekap->map(fn ($r) => (int) ($r->{$k} ?? 0))->all(),
        ])->values()->all();

        $grupGrafik = [
            ['judul' => 'Grafik Risiko Ibu Hamil', 'deskripsi' => 'Jumlah ibu hamil per Posyandu (RW).', 'labels' => $labelRw,
             'seri' => $seriDari(['ibu_rendah' => 'Risiko rendah', 'ibu_sedang' => 'Risiko sedang', 'ibu_tinggi' => 'Risiko tinggi'])],
            ['judul' => 'Grafik Risiko Anak', 'deskripsi' => 'Jumlah anak per Posyandu (RW).', 'labels' => $labelRw,
             'seri' => $seriDari(['anak_rendah' => 'Risiko rendah', 'anak_sedang' => 'Risiko sedang', 'anak_tinggi' => 'Risiko tinggi'])],
            ['judul' => 'Grafik Status Stunting Anak', 'deskripsi' => 'Status stunting anak per Posyandu (RW).', 'labels' => $labelRw,
             'seri' => $seriDari(['stunting_normal' => 'Normal', 'stunting_waspada' => 'Normal (Waspada)', 'stunting_pendek' => 'Pendek', 'stunting_sangat_pendek' => 'Sangat pendek'])],
        ];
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
    $btnTampilkan = 'w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] lg:w-auto';
    $btnPdf       = 'inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#B7436D] transition hover:bg-[#FFF7FA] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:col-span-2 lg:col-span-1 lg:w-auto';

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

    $totalRisiko = $dataRisiko instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? $dataRisiko->total()
        : collect($dataRisiko)->count();

    $kosongkanHalaman = collect(['page', 'page_rekap', 'page_ibu', 'page_anak'])->mapWithKeys(fn ($k) => [$k => null])->all();

    // Data kosong per tab
    $kosong = match ($tabAktif) {
        'rekap-kesehatan' => (
            (int) $ringkasan['ibu_hamil'] + (int) $ringkasan['anak'] + (int) $ringkasan['ibu_risiko_tinggi']
            + (int) $ringkasan['anak_stunting'] + (int) $ringkasan['total_data']
        ) === 0,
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
            <p class="mt-1 text-sm font-medium text-slate-500">{{ $namaPosyandu }}</p>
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

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[14rem_minmax(0,1fr)_auto_auto] lg:items-end">
            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Periode</span>
                <x-periode-pink :value="$periode" />
            </div>

            <div>
                <span class="mb-1.5 block text-xs font-bold text-[#542D3D]">Posyandu</span>
                <x-filter-pink name="rw_id" label="Filter Posyandu" placeholder="Semua Posyandu" :options="$opsiRw" :selected="$rwTerpilih" />
            </div>

            <button type="submit" class="{{ $btnTampilkan }}">Tampilkan</button>

            @if ($adaRutePdf)
                <button type="button" id="btnUnduhPdf"
                        data-url="{{ route('bidan.laporan.pdf', $paramPdf) }}"
                        data-jenis="{{ $tabs[$tabAktif] }}"
                        data-periode="{{ $labelPeriodePdf }}"
                        data-pilihan-label="Posyandu"
                        data-pilihan="{{ $namaPosyandu }}"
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
                <p class="mt-1 text-sm text-slate-500">{{ $pesanKosong }} Coba pilih periode atau Posyandu lain.</p>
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
        @if (count($grupGrafik))
            <div class="grid gap-5 xl:grid-cols-2">
                @foreach ($grupGrafik as $grup)
                    <x-grafik-batang
                        :judul="$grup['judul']"
                        :deskripsi="$grup['deskripsi'] ?? null"
                        :labels="$grup['labels']"
                        :series="$grup['seri']"
                        :class="($loop->last && $loop->count % 2 === 1) ? 'xl:col-span-2' : ''"
                    />
                @endforeach
            </div>
        @endif

        {{-- ====== 1. REKAP KESEHATAN ====== --}}
        @if ($tabAktif === 'rekap-kesehatan')

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Rekap Ibu Hamil</h2>
                    <p class="{{ $descClass }}">Periode: {{ $periodeLabel }}</p>
                </header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 28rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Puskesmas</th>
                                <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                                <th class="{{ $thClass }} text-center">Risiko Rendah</th>
                                <th class="{{ $thClass }} text-center">Risiko Sedang</th>
                                <th class="{{ $thClass }} text-center">Risiko Tinggi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-semibold text-[#542D3D]">{{ $namaPuskesmas ?? ($namaDesa ?? '-') }}</td>
                                <td class="text-center font-bold text-[#542D3D]">{{ $ringkasan['ibu_hamil'] ?? 0 }}</td>
                                <td class="text-center">{{ $semuaRekap->sum('ibu_rendah') }}</td>
                                <td class="text-center">{{ $semuaRekap->sum('ibu_sedang') }}</td>
                                <td class="text-center">{{ $semuaRekap->sum('ibu_tinggi') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="{{ $cardClass }}">
                <header class="{{ $headClass }}">
                    <h2 class="{{ $titleClass }}">Rekap Anak</h2>
                    <p class="{{ $descClass }}">Jumlah anak per Posyandu (RW).</p>
                </header>

                <div class="overflow-x-auto">
                    <table class="{{ $tableClass }}" style="min-width: 30rem">
                        <thead>
                            <tr>
                                <th class="{{ $thClass }}">Posyandu</th>
                                <th class="{{ $thClass }} text-center">Anak</th>
                                <th class="{{ $thClass }} text-center">Risiko Rendah</th>
                                <th class="{{ $thClass }} text-center">Risiko Sedang</th>
                                <th class="{{ $thClass }} text-center">Risiko Tinggi</th>
                                <th class="{{ $thClass }} text-center">Stunting</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pgRekap as $item)
                                <tr>
                                    <td class="font-semibold text-[#542D3D]">{{ $item->nama_wilayah }}</td>
                                    <td class="text-center font-bold text-[#542D3D]">{{ $item->anak }}</td>
                                    <td class="text-center">{{ $item->anak_rendah }}</td>
                                    <td class="text-center">{{ $item->anak_sedang }}</td>
                                    <td class="text-center">{{ $item->anak_tinggi }}</td>
                                    <td class="text-center">{{ $item->stunting }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="{{ $kosongTd }}">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="{{ $footClass }}"><x-pagination :paginator="$pgRekap" satuan="data" /></div>
            </section>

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
                            @foreach ($rekapPemeriksaan as $item)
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