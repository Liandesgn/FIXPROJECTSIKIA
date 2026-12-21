@extends('layouts.app')

@section('title', 'Laporan Super Admin')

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

    $tabs = [
        'rekap-kesehatan'  => 'Rekap Kesehatan',
        'laporan-kegiatan' => 'Laporan Kegiatan',
        'data-risiko'      => 'Data Risiko',
        'rekap-kegiatan'   => 'Rekap Kegiatan',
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

    $ringkasan = $ringkasan ?? [
        'ibu_hamil' => 0,
        'anak' => 0,
        'ibu_risiko_tinggi' => 0,
        'anak_stunting' => null,
    ];

    // Kelas tabel (seragam di semua role).
    $thClass = 'whitespace-nowrap px-4 py-3 text-xs font-bold text-[#542D3D]';
    $tdClass = 'px-4 py-3 text-sm text-slate-800';
    $trClass = 'transition even:bg-[#FFF8FA] hover:bg-[#FCE7F0]/60';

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

    <div class="flex items-start gap-3">
        <span class="mt-1 hidden h-10 w-1.5 shrink-0 rounded-full bg-[#C9517E] sm:block" aria-hidden="true"></span>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">{{ 'Laporan Super Admin' }}</h1>
            <p class="mt-1 text-sm font-medium text-slate-600">{{ 'Pantau rekap kesehatan dan kegiatan dari seluruh Puskesmas.' }}</p>
        </div>
    </div>

    @php
        $kosongkan = collect(['page'])->mapWithKeys(fn ($k) => [$k => null])->all();
    @endphp

    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="flex w-max gap-1.5 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-auto sm:flex-wrap" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('superadmin.laporan.index', array_merge(request()->query(), $kosongkan, ['tab' => $key])) }}"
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
        $pdfUrlToolbar = route('superadmin.laporan.pdf', request()->query());
    @endphp

    <form method="GET" action="{{ route('superadmin.laporan.index') }}" class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
        <input type="hidden" name="tab" value="{{ $tabAktif }}">

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[14rem_minmax(0,1fr)_auto_auto] lg:items-end">
            <div>
                <label for="periode" class="mb-1 block text-xs font-bold text-[#542D3D]">Periode</label>
                <input id="periode" type="month" name="periode" value="{{ $periode }}" class="w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
            </div>

            <div>
                <label for="puskesmas_id" class="mb-1 block text-xs font-bold text-[#542D3D]">Puskesmas</label>
                <select id="puskesmas_id" name="puskesmas_id" class="w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
                    <option value="">Semua Puskesmas</option>
        @foreach ($puskesmas as $item)
            <option value="{{ $item->id }}" @selected((string) $puskesmasId === (string) $item->id)>
                {{ $item->nama_puskesmas }} — {{ $item->kecamatan?->nama_kecamatan ?? '-' }}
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
                    data-jenis="{{ $tabs[$tabAktif] ?? 'Laporan' }}"
                    data-periode="{{ $periodeLabel }}"
                    data-pilihan-label="Puskesmas"
                    data-pilihan="{{ $namaPuskesmas }}"
                    data-file="{{ $namaFile }}"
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
            <p>{{ $pesanKosong ?? 'Belum ada data untuk laporan ini.' }} {{ 'Silakan pilih periode atau Puskesmas lain.' }}</p>
        </div>

        <div class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-10 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/>
                </svg>
            </span>
            <p class="text-sm font-semibold text-slate-600">Tidak ada data untuk ditampilkan</p>
        </div>

    {{-- ====== REKAP KESEHATAN: kartu, 3 grafik (Ibu, Anak, Stunting), lalu 3 tabel ====== --}}
    @elseif ($tabAktif === 'rekap-kesehatan')

        @php
            $pgRekap = $paginasi($rekapPuskesmas ?? []);
            $daftarPkm = collect($rekapPuskesmas ?? []);
            $labelPkm = $daftarPkm->pluck('nama_puskesmas')->all();

            $rekapIbu = [
                'judul' => 'Rekap Risiko Ibu Hamil',
                'total' => 'ibu_total_diperiksa',
                'kategori' => [
                    ['label' => 'Risiko Rendah', 'field' => 'ibu_risiko_rendah'],
                    ['label' => 'Risiko Sedang', 'field' => 'ibu_risiko_sedang'],
                    ['label' => 'Risiko Tinggi', 'field' => 'ibu_risiko_tinggi'],
                ],
            ];

            $rekapAnakRisiko = [
                'judul' => 'Rekap Risiko Anak',
                'total' => 'anak_total_diperiksa',
                'kategori' => [
                    ['label' => 'Risiko Rendah', 'field' => 'anak_risiko_rendah'],
                    ['label' => 'Risiko Sedang', 'field' => 'anak_risiko_sedang'],
                    ['label' => 'Risiko Tinggi', 'field' => 'anak_risiko_tinggi'],
                ],
            ];

            $rekapStunting = [
                'judul' => 'Rekap Status Stunting Anak',
                'total' => 'stunting_total_diperiksa',
                'kategori' => [
                    ['label' => 'Normal', 'field' => 'stunting_normal'],
                    ['label' => 'Normal (Waspada)', 'field' => 'stunting_waspada'],
                    ['label' => 'Pendek', 'field' => 'stunting_pendek'],
                    ['label' => 'Sangat Pendek', 'field' => 'stunting_sangat_pendek'],
                ],
            ];

            $daftarRekap = [$rekapIbu, $rekapAnakRisiko, $rekapStunting];

            // Seri grafik dari data per Puskesmas.
            $seriDari = fn (array $kategori) => collect($kategori)->map(fn ($k) => [
                'nama'   => $k['label'],
                'values' => $daftarPkm->map(fn ($r) => (int) ($r->{$k['field']} ?? 0))->all(),
            ])->all();

            // Kartu ringkasan dihitung dari data rekap yang tampil.
            $kartu = [
                ['Ibu hamil diperiksa', $daftarPkm->sum('ibu_total_diperiksa'), '#C9517E'],
                ['Anak diperiksa', $daftarPkm->sum('anak_total_diperiksa'), '#542D3D'],
                ['Ibu risiko tinggi', $daftarPkm->sum('ibu_risiko_tinggi'), '#DC2626'],
                ['Anak pendek / sangat pendek', $daftarPkm->sum('stunting_pendek') + $daftarPkm->sum('stunting_sangat_pendek'), '#D97706'],
            ];
        @endphp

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

        {{-- GRAFIK (semua di atas) --}}
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($daftarRekap as $rekap)
                {!! $gambarGrafik('Grafik ' . $rekap['judul'], 'Perbandingan jumlah berdasarkan Puskesmas.', $labelPkm, $seriDari($rekap['kategori']), ($loop->last && $loop->count % 2 === 1) ? 'xl:col-span-2' : '') !!}
            @endforeach
        </div>

        {{-- TABEL (di bawah grafik) --}}
        @foreach ($daftarRekap as $rekap)
            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ $rekap['judul'] }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Jumlah berdasarkan Kecamatan dan Puskesmas.' }}</p>
                </header>
                <div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-left">
                        <thead class="bg-[#FCE7F0]">
                            <tr>
                                <th class="{{ $thClass }}">Kecamatan</th>
                                <th class="{{ $thClass }}">Puskesmas</th>
                                <th class="{{ $thClass }} text-center">Total</th>
                                @foreach ($rekap['kategori'] as $kategori)
                                    <th class="{{ $thClass }} text-center">{{ $kategori['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F7E6ED]">
                            @forelse ($pgRekap as $item)
                                <tr class="{{ $trClass }}">
                                    <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                    <td class="{{ $tdClass }} font-bold text-[#542D3D]">{{ $item->nama_puskesmas }}</td>
                                    <td class="{{ $tdClass }} text-center font-semibold">{{ number_format($item->{$rekap['total']}) }}</td>

                                    @foreach ($rekap['kategori'] as $kategori)
                                        @php $jumlah = $item->{$kategori['field']} ?? null; @endphp
                                        <td class="{{ $tdClass }} text-center">{{ $jumlah === null ? '—' : number_format($jumlah) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + count($rekap['kategori']) }}" class="px-4 py-8 text-center text-sm text-slate-500">
                                        Belum ada data rekap.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-[#F1D5E0] px-4 py-3">
                    <x-pagination :paginator="$pgRekap" satuan="data" />
                </div>
            </div>
            </section>
        @endforeach

    {{-- ====== LAPORAN KEGIATAN ====== --}}
    @elseif ($tabAktif === 'laporan-kegiatan')

        @php
            $pgKegiatan = $paginasi($kegiatanPosyandu ?? []);
            $pgIbuHamil = $paginasi($jadwalPemeriksaanIbu ?? []);

            $daftarGrafik = collect($grafikLaporanKegiatan ?? []);
            $labelKegiatan = $daftarGrafik->map(
                fn ($i) => ($i->nama_puskesmas !== '-' ? $i->nama_puskesmas . ' - ' : '') . $i->nama_posyandu
            )->all();
        @endphp

        {{-- GRAFIK --}}
        <div class="grid gap-5 xl:grid-cols-2">
            {!! $gambarGrafik('Jumlah Kegiatan per Posyandu', 'Perbandingan jumlah kegiatan Posyandu berdasarkan Puskesmas dan Kecamatan.', $labelKegiatan, [['nama' => 'Jumlah kegiatan', 'warna' => '#C9517E', 'values' => $daftarGrafik->pluck('jumlah_kegiatan')->all()]], '') !!}

            {!! $gambarGrafik('Anak Diperiksa per Posyandu', 'Jumlah anak yang sudah diperiksa pada kegiatan Posyandu.', $labelKegiatan, [['nama' => 'Anak diperiksa', 'warna' => '#542D3D', 'values' => $daftarGrafik->pluck('anak_diperiksa')->all()]], '') !!}
        </div>

        {{-- TABEL PEMERIKSAAN IBU HAMIL --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Daftar Kegiatan Pemeriksaan Ibu Hamil' }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Jumlah Ibu Hamil berdasarkan wilayah pada setiap jadwal pemeriksaan.' }}</p>
                </header>
                <div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left">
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
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} whitespace-nowrap">
                                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_wilayah }}</td>
                                <td class="{{ $tdClass }}">{{ $item->lokasi }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->total_ibu_hamil) }}</td>
                                <td class="{{ $tdClass }} text-center font-bold text-[#C9517E]">{{ number_format($item->ibu_diperiksa_count) }}</td>
                                <td class="{{ $tdClass }} text-center font-bold text-red-600">{{ number_format($item->ibu_belum_diperiksa) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada jadwal pemeriksaan Ibu Hamil.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#F1D5E0] px-4 py-3">
                <x-pagination :paginator="$pgIbuHamil" satuan="data" />
            </div>
        </div>
            </section>

        {{-- TABEL PEMERIKSAAN ANAK --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Daftar Kegiatan Pemeriksaan Anak (Posyandu)' }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Jumlah Anak berdasarkan seluruh Anak terdaftar pada RW kegiatan Posyandu.' }}</p>
                </header>
                <div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left">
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
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} whitespace-nowrap">
                                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">{{ $item->jenis_kegiatan ?? '-' }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_posyandu }}</td>
                                <td class="{{ $tdClass }}">{{ $item->lokasi ?? '-' }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->total_anak) }}</td>
                                <td class="{{ $tdClass }} text-center font-bold text-[#C9517E]">{{ number_format($item->pemeriksaan_count) }}</td>
                                <td class="{{ $tdClass }} text-center font-bold text-red-600">{{ number_format($item->anak_belum_diperiksa) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#F1D5E0] px-4 py-3">
                <x-pagination :paginator="$pgKegiatan" satuan="data" />
            </div>
        </div>
            </section>

    {{-- ====== DATA RISIKO ====== --}}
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
            $risikoIbuHamil = $dataRisikoTerpilih->where('jenis', 'Ibu Hamil')->values();
            $risikoAnak     = $dataRisikoTerpilih->where('jenis', 'Anak')->values();

            // Pagination masing-masing tabel.
            $pgRisikoIbu  = $paginasi($risikoIbuHamil);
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

            $labelRisiko = $grafikDataRisiko->pluck('nama_puskesmas')->all();
        @endphp

        {{-- GRAFIK (di atas) --}}
        <div class="grid gap-5 xl:grid-cols-2">
            {!! $gambarGrafik('Grafik Risiko Ibu Hamil per Puskesmas', 'Ibu Hamil dengan risiko sedang dan tinggi berdasarkan pemeriksaan terakhir.', $labelRisiko, [['nama' => 'Ibu hamil berisiko', 'warna' => '#C9517E', 'values' => $grafikDataRisiko->pluck('ibu_hamil')->all()]], '') !!}

            {!! $gambarGrafik('Grafik Risiko Anak per Puskesmas', 'Anak dengan risiko sedang dan tinggi berdasarkan pemeriksaan terakhir.', $labelRisiko, [['nama' => 'Anak berisiko', 'warna' => '#542D3D', 'values' => $grafikDataRisiko->pluck('anak')->all()]], '') !!}
        </div>

        {{-- TABEL RISIKO IBU HAMIL --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Data Risiko Ibu Hamil' }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Daftar Ibu Hamil dengan status perlu perhatian berdasarkan pemeriksaan terakhir.' }}</p>
                </header>
                <div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[56rem] text-left">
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
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                                <td class="{{ $tdClass }}">
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Perlu Perhatian</span>
                                </td>
                                <td class="{{ $tdClass }}">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ strtolower($item->risiko) === 'tinggi' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $item->risiko }}
                                    </span>
                                </td>
                                <td class="{{ $tdClass }} whitespace-nowrap">
                                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data risiko Ibu Hamil.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#F1D5E0] px-4 py-3">
                <x-pagination :paginator="$pgRisikoIbu" satuan="data" />
            </div>
        </div>
            </section>

        {{-- TABEL RISIKO ANAK --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Data Risiko Anak' }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Daftar Anak dengan status perlu perhatian berdasarkan pemeriksaan terakhir.' }}</p>
                </header>
                <div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left">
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
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} font-semibold text-[#542D3D]">{{ $item->nama }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }}">{{ $item->kelurahan_desa }}</td>
                                <td class="{{ $tdClass }}">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $risikoAnakItem === 'tinggi' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $item->risiko }}
                                    </span>
                                </td>
                                <td class="{{ $tdClass }}">
                                    @if ($perluPerhatian)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Perlu Perhatian</span>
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
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data risiko Anak.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#F1D5E0] px-4 py-3">
                <x-pagination :paginator="$pgRisikoAnak" satuan="data" />
            </div>
        </div>
            </section>

    {{-- ====== REKAP KEGIATAN ====== --}}
    @elseif ($tabAktif === 'rekap-kegiatan')

        @php
            $daftarKegiatan = collect($rekapKegiatan ?? []);
            $seriKegiatan = [
                ['nama' => 'Pemeriksaan Ibu Hamil', 'values' => $daftarKegiatan->pluck('pemeriksaan_ibu')->all()],
                ['nama' => 'Pemeriksaan Anak', 'values' => $daftarKegiatan->pluck('pemeriksaan_anak')->all()],
                ['nama' => 'Kegiatan Posyandu', 'values' => $daftarKegiatan->pluck('kegiatan_posyandu')->all()],
            ];
            $labelRekap = $daftarKegiatan->map(fn ($i) => $i->nama_puskesmas . ' (' . $i->bulan . ')')->all();
        @endphp

        {!! $gambarGrafik('Perbandingan Kegiatan per Puskesmas', 'Jumlah pemeriksaan Ibu Hamil, pemeriksaan Anak, dan kegiatan Posyandu.', $labelRekap, $seriKegiatan, '') !!}

        <section class="min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <header class="bg-[#7A1038] px-4 py-3 sm:px-5">
                    <h2 class="text-sm font-bold text-white sm:text-base">{{ 'Rekap Kegiatan' }}</h2>
                    <p class="mt-0.5 text-xs text-pink-100">{{ 'Rekap jumlah pemeriksaan dan kegiatan Posyandu per Puskesmas.' }}</p>
                </header>
                <div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left">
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
                            <tr class="{{ $trClass }}">
                                <td class="{{ $tdClass }} font-bold text-[#542D3D]">{{ $item->nama_puskesmas }}</td>
                                <td class="{{ $tdClass }}">{{ $item->nama_kecamatan }}</td>
                                <td class="{{ $tdClass }}">{{ $item->bulan }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->pemeriksaan_ibu) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->pemeriksaan_anak) }}</td>
                                <td class="{{ $tdClass }} text-center">{{ number_format($item->kegiatan_posyandu) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada rekap kegiatan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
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