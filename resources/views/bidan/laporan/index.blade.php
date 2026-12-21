@extends('layouts.app')

@section('title', 'Laporan Wilayah')

@section('content')
@php
    // Penggambar grafik batang berkelompok (dipakai semua tab, selalu di atas tabel).
    // Warna otomatis: rendah/normal hijau, sedang/waspada kuning, tinggi merah, pendek oranye.
    $gambarGrafik = function ($judul, $deskripsi, $labels, $seri, $kelas = '') {
        $palet = ['#C9517E', '#542D3D', '#E99AB7', '#F4A98B'];

        $pilihWarna = function (string $nama, int $i) use ($palet) {
            $n = strtolower($nama);

            return match (true) {
                str_contains($n, 'sangat')   => '#991B1B',
                str_contains($n, 'pendek')   => '#EA7A3A',
                str_contains($n, 'waspada')  => '#F59E0B',
                str_contains($n, 'tinggi')   => '#DC2626',
                str_contains($n, 'sedang')   => '#F59E0B',
                str_contains($n, 'rendah'),
                str_contains($n, 'normal')   => '#3E9B6B',
                str_contains($n, 'stunting') => '#542D3D',
                default                      => $palet[$i % count($palet)],
            };
        };

        $labels = collect($labels)->values()->all();

        $seri = collect($seri)->values()->map(fn ($s, $i) => [
            'nama'   => $s['nama'] ?? '',
            'values' => collect($s['values'] ?? [])->values()->map(fn ($v) => (int) $v)->all(),
            'warna'  => $s['warna'] ?? $pilihWarna((string) ($s['nama'] ?? ''), $i),
        ])->all();

        $maks = max(1, collect($seri)->map(fn ($s) => collect($s['values'])->max() ?? 0)->max() ?? 0);
        $jumlahSeri = count($seri);
        $atas = max(4, (int) (ceil($maks / 4) * 4));
        $garis = [$atas, $atas * 3 / 4, $atas / 2, $atas / 4, 0];
        $lebarGrup = max(76, $jumlahSeri * 30 + 28);
        $tinggi = 180;

        $legenda = '';

        if ($jumlahSeri > 1) {
            $legenda = '<ul class="mb-1 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-slate-700">';

            foreach ($seri as $s) {
                $legenda .= '<li class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm" style="background: ' . e($s['warna']) . '"></span>' . e($s['nama']) . '</li>';
            }

            $legenda .= '</ul>';
        }

        if (count($labels) === 0) {
            $isi = '<p class="py-6 text-center text-sm text-slate-500">Data grafik belum tersedia.</p>';
        } else {
            $sumbu = '';
            $kisi = '';

            foreach ($garis as $g) {
                $bawah = round(($g / $atas) * 100, 2);
                $sumbu .= '<span class="absolute right-1 translate-y-1/2" style="bottom: ' . $bawah . '%">' . ((int) $g) . '</span>';

                if ($g > 0) {
                    $kisi .= '<div class="absolute inset-x-0 border-t border-dashed border-slate-200" style="bottom: ' . $bawah . '%"></div>';
                }
            }

            $batang = '';
            $nama = '';

            foreach ($labels as $i => $label) {
                $batang .= '<div class="flex flex-1 items-end justify-center gap-1.5 px-1">';

                foreach ($seri as $s) {
                    $v = (int) ($s['values'][$i] ?? 0);
                    $h = $v > 0 ? max(3, (int) round($v / $atas * $tinggi)) : 0;

                    $batang .= '<div class="flex flex-col items-center justify-end" style="width: 24px">'
                        . '<span class="mb-0.5 text-[11px] font-bold leading-none text-[#542D3D]">' . $v . '</span>'
                        . '<div class="w-full rounded-t-md" style="height: ' . $h . 'px; background: ' . e($s['warna']) . '"></div>'
                        . '</div>';
                }

                $batang .= '</div>';
                $nama .= '<div class="flex-1 break-words px-1 text-center text-xs font-semibold leading-tight text-slate-700">' . e($label) . '</div>';
            }

            $isi = '<div class="flex" role="img" aria-label="' . e($judul) . '">'
                . '<div class="relative mt-5 w-8 shrink-0 text-[11px] text-slate-500" style="height: ' . $tinggi . 'px">' . $sumbu . '</div>'
                . '<div class="min-w-0 flex-1 overflow-x-auto pb-1 pt-5"><div style="min-width: ' . (count($labels) * $lebarGrup) . 'px">'
                . '<div class="relative border-b border-slate-300" style="height: ' . $tinggi . 'px">' . $kisi . '<div class="absolute inset-0 flex">' . $batang . '</div></div>'
                . '<div class="flex pt-2">' . $nama . '</div>'
                . '</div></div></div>';
        }

        $kepala = '<header class="bg-[#7A1038] px-4 py-3 sm:px-5"><h2 class="text-sm font-bold text-white sm:text-base">' . e($judul) . '</h2>'
            . ($deskripsi ? '<p class="mt-0.5 text-xs text-pink-100">' . e($deskripsi) . '</p>' : '')
            . '</header>';

        return '<section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm ' . e($kelas) . '">'
            . $kepala . '<div class="p-4 sm:p-5">' . $legenda . $isi . '</div></section>';
    };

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
        ['Ibu hamil', $ringkasan['ibu_hamil'], '#C9517E'],
        ['Anak', $ringkasan['anak'], '#542D3D'],
        ['Ibu risiko tinggi', $ringkasan['ibu_risiko_tinggi'], '#DC2626'],
        ['Anak stunting', $ringkasan['anak_stunting'], '#D97706'],
    ];

    // Kelas tabel (seragam di semua role).
    $thClass = 'whitespace-nowrap px-4 py-3 text-xs font-bold text-[#542D3D]';
    $tdClass = 'px-4 py-3 text-sm text-slate-800';
    $trClass = 'transition even:bg-[#FFF8FA] hover:bg-[#FCE7F0]/60';

    $badgeStunting = [
        'Sangat pendek' => 'bg-red-100 text-red-700',
        'Pendek' => 'bg-amber-100 text-amber-800',
    ];

    $badgeRisiko = [
        'Tinggi' => 'bg-red-100 text-red-700',
        'Sedang' => 'bg-amber-100 text-amber-800',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    <div class="flex items-start gap-3">
        <span class="mt-1 hidden h-10 w-1.5 shrink-0 rounded-full bg-[#C9517E] sm:block" aria-hidden="true"></span>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">{{ 'Laporan Wilayah' }}</h1>
            <p class="mt-1 text-sm font-medium text-slate-600">{{ $namaPosyandu }}</p>
        </div>
    </div>

    @php
        $kosongkan = collect(['page'])->mapWithKeys(fn ($k) => [$k => null])->all();
    @endphp

    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1.5 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('bidan.laporan.index', array_merge(request()->query(), $kosongkan, ['tab' => $key])) }}"
                    @if ($tabAktif === $key) aria-current="page" @endif
                    class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40
                        {{ $tabAktif === $key ? 'bg-[#C9517E] text-white shadow-sm' : 'text-[#542D3D] hover:bg-[#FCE7F0]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    @php
        $pdfUrlToolbar = $adaRutePdf ? route('bidan.laporan.pdf', $paramPdf) : null;
    @endphp

    <form method="GET" action="{{ route('bidan.laporan.index') }}" class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[14rem_minmax(0,1fr)_auto_auto] lg:items-end">
            <div>
                <label for="periode" class="mb-1 block text-xs font-bold text-[#542D3D]">Periode</label>
                <input id="periode" type="month" name="periode" value="{{ $periode }}" class="w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
            </div>

            <div>
                <label for="rw_id" class="mb-1 block text-xs font-bold text-[#542D3D]">Posyandu</label>
                <select id="rw_id" name="rw_id" class="w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
                    <option value="">Semua Posyandu</option>
        @foreach ($daftarRw as $rw)
            <option value="{{ $rw->id }}" @selected((string) $rwTerpilih === (string) $rw->id)>
                Posyandu RW {{ $rw->nomor_rw }}
            </option>
        @endforeach
    
                </select>
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 lg:w-auto">
                Tampilkan
            </button>

            @if ($pdfUrlToolbar)
                <button
                    type="button"
                    id="btnUnduhPdf"
                    data-url="{{ $pdfUrlToolbar }}"
                    data-jenis="{{ $tabs[$tabAktif] }}"
                    data-periode="{{ $labelPeriodePdf }}"
                    data-pilihan-label="Posyandu"
                    data-pilihan="{{ $namaPosyandu }}"
                    data-file="{{ 'laporan-' . $tabAktif . '-' . $periode . '.pdf' }}"
                    data-kosong="{{ ($kosong) ? '1' : '0' }}"
                    class="w-full rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-2.5 text-center text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:col-span-2 lg:col-span-1 lg:w-auto"
                >
                    Unduh PDF
                </button>
            @endif
        </div>
    </form>

    @if ($kosong)

        <div class="flex items-start gap-2.5 rounded-xl border-2 border-red-500 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
            </svg>
            <p>{{ $pesanKosong }} {{ 'Silakan pilih periode atau Posyandu lain.' }}</p>
        </div>

        <div class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-10 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/>
                </svg>
            </span>
            <p class="text-sm font-semibold text-slate-600">Tidak ada data untuk ditampilkan</p>
        </div>

    @else

        {{-- Kartu ringkasan: hanya tab Rekap Kesehatan --}}
        @if ($tabAktif === 'rekap-kesehatan')
            <div>
            <div class="grid grid-cols-2 gap-3 {{ count($kartu) >= 5 ? 'lg:grid-cols-5' : (count($kartu) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4') }}">
                @foreach ($kartu as [$labelKartu, $nilaiKartu, $warnaKartu])
                    <div
                        class="rounded-2xl border border-[#F1D5E0] border-l-4 bg-white p-4 shadow-sm {{ ($loop->last && count($kartu) % 2 === 1) ? 'col-span-2 lg:col-span-1' : '' }}"
                        style="border-left-color: {{ $warnaKartu }}"
                    >
                        <p class="text-xs font-semibold text-slate-600 sm:text-sm">{{ $labelKartu }}</p>
                        <p class="mt-2 text-2xl font-bold leading-none sm:text-3xl" style="color: {{ $warnaKartu }}">
                            {{ is_numeric($nilaiKartu) ? number_format($nilaiKartu) : $nilaiKartu }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- GRAFIK: selalu di atas tabel --}}
        @if (count($grupGrafik))
            <div class="grid gap-5 xl:grid-cols-2">
                @foreach ($grupGrafik as $grup)
                    {!! $gambarGrafik($grup['judul'], null, $grup['labels'], $grup['seri'], ($loop->last && $loop->count % 2 === 1) ? 'xl:col-span-2' : '') !!}
                @endforeach
            </div>
        @endif

        {{-- ====== 1. REKAP KESEHATAN ====== --}}
        @if ($tabAktif === 'rekap-kesehatan')

            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Rekap Ibu Hamil' }}</h2>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="bg-[#FCE7F0]">
                            <tr>
                                <th class="{{ $thClass }}">Puskesmas</th>
                                <th class="{{ $thClass }}">Ibu Hamil</th>
                                <th class="{{ $thClass }}">Risiko Rendah</th>
                                <th class="{{ $thClass }}">Risiko Sedang</th>
                                <th class="{{ $thClass }}">Risiko Tinggi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $namaPuskesmas ?? ($namaDesa ?? '-') }}</td>
                                <td class="{{ $tdClass }}">{{ $ringkasan['ibu_hamil'] ?? 0 }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_rendah') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_sedang') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapWilayah->sum('ibu_tinggi') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            </section>

            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Rekap Anak' }}</h2>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="bg-[#FCE7F0]">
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
                                <tr class="{{ $trClass }}">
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
                </div>

                @if ($pg)
                    <div class="border-t border-[#F1D5E0] px-4 py-3">
                        <x-pagination :paginator="$pg" satuan="data" />
                    </div>
                @endif
            </div>
            </section>

        {{-- ====== 3. DATA RISIKO ====== --}}
        @elseif ($tabAktif === 'data-risiko')

            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Data Risiko Ibu Hamil' }}</h2>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[32rem] text-left">
                        <thead class="bg-[#FCE7F0]">
                            <tr>
                                <th class="{{ $thClass }}">Nama</th>
                                <th class="{{ $thClass }}">Kelurahan/Desa</th>
                                <th class="{{ $thClass }}">Risiko</th>
                                <th class="{{ $thClass }}">Pemeriksaan Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse (($dataRisikoIbu ?? collect()) as $item)
                                <tr class="{{ $trClass }}">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeRisiko[$item->risiko] ?? 'bg-red-100 text-red-700' }}">{{ $item->risiko }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="{{ $tdClass }} py-8 text-center text-slate-500">Tidak ada ibu hamil berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            </section>

            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Data Risiko Anak' }}</h2>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left">
                        <thead class="bg-[#FCE7F0]">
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
                                <tr class="{{ $trClass }}">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->wilayah }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->posyandu ?? '-' }}</td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->risiko))
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeRisiko[$item->risiko] ?? 'bg-red-100 text-red-700' }}">{{ $item->risiko }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }}">
                                        @if (! empty($item->stunting))
                                            <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badgeStunting[$item->stunting] ?? 'bg-red-100 text-red-700' }}">{{ $item->stunting }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ $tdClass }} whitespace-nowrap">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="{{ $tdClass }} py-8 text-center text-slate-500">Tidak ada anak berisiko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pg)
                    <div class="border-t border-[#F1D5E0] px-4 py-3">
                        <x-pagination :paginator="$pg" satuan="data" />
                    </div>
                @endif
            </div>
            </section>

        {{-- ====== 4. REKAP KEGIATAN (12 bulan) ====== --}}
        @else

            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ $judulCard }}</h2>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[30rem] text-left">
                        <thead class="bg-[#FCE7F0]">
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
                                <tr class="{{ $trClass }}">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->bulan }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_ibu }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->pemeriksaan_anak }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->kegiatan_posyandu }}</td>
                                    <td class="{{ $tdClass }}">{{ $item->total_pemeriksaan }}</td>
                                </tr>
                            @endforeach

                            <tr class="bg-[#FCE7F0] font-bold text-[#542D3D]">
                                <td class="{{ $tdClass }}">Total</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('pemeriksaan_ibu') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('pemeriksaan_anak') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('kegiatan_posyandu') }}</td>
                                <td class="{{ $tdClass }}">{{ $rekapPemeriksaan->sum('total_pemeriksaan') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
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

// Jika server menolak PDF karena data kosong.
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