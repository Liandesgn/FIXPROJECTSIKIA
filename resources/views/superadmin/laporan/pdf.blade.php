@php
    // Penggambar grafik batang horizontal untuk PDF (aman untuk DomPDF).
    $gambarGrafikPdf = function ($judul, $labels, $seri) {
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

        $legenda = '';

        if ($jumlahSeri > 1) {
            $legenda = '<div class="legend">';

            foreach ($seri as $s) {
                $legenda .= '<span class="lg-i"><span class="lg-c" style="background: ' . e($s['warna']) . '"></span> ' . e($s['nama']) . '</span>';
            }

            $legenda .= '</div>';
        }

        if (count($labels) === 0) {
            $isi = '<div style="text-align: center; padding: 8px; color: #806C76;">Data grafik belum tersedia.</div>';
        } else {
            $isi = '<table class="chart-table">';

            foreach ($labels as $i => $label) {
                $isi .= '<tbody>';

                foreach ($seri as $j => $s) {
                    $v = (int) ($s['values'][$i] ?? 0);

                    $isi .= '<tr>'
                        . ($j === 0 ? '<td class="cl" rowspan="' . $jumlahSeri . '">' . e($label) . '</td>' : '')
                        . '<td class="bn">' . e($s['nama']) . '</td>'
                        . '<td class="bt"><div class="trk"><div class="fil" style="width: ' . round($v / $maks * 100, 1) . '%; background: ' . e($s['warna']) . ';"></div></div></td>'
                        . '<td class="bv">' . number_format($v) . '</td>'
                        . '</tr>';
                }

                $isi .= '</tbody>';
            }

            $isi .= '</table>';
        }

        return '<h2 class="bar">' . e($judul) . '</h2><div class="chart-body">' . $legenda . $isi . '</div>';
    };

    $fmtTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $angka = fn ($v) => $v === null ? '—' : number_format((int) $v);

    $rekapIbu = [
        'judul' => 'Rekap Risiko Ibu Hamil',
        'total' => 'ibu_total_diperiksa',
        'kategori' => [
            ['label' => 'Risiko Rendah', 'field' => 'ibu_risiko_rendah'],
            ['label' => 'Risiko Sedang', 'field' => 'ibu_risiko_sedang'],
            ['label' => 'Risiko Tinggi', 'field' => 'ibu_risiko_tinggi'],
        ],
    ];
    $rekapAnak = [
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

    $baris = collect($data ?? []);

    // Seri grafik dari data per Puskesmas.
    $seriDari = fn (array $kategori) => collect($kategori)->map(fn ($k) => [
        'nama'   => $k['label'],
        'values' => $baris->map(fn ($r) => (int) ($r->{$k['field']} ?? 0))->all(),
    ])->all();

    // Tab Laporan Kegiatan: ringkasan jumlah pemeriksaan.
    $jadwalIbu = collect($jadwalPemeriksaanIbu ?? []);
    $kegiatanAnak = collect($kegiatanPosyandu ?? []);
    $seriKegiatan = [
        ['nama' => 'Total', 'warna' => '#542D3D', 'values' => [$jadwalIbu->sum('total_ibu_hamil'), $kegiatanAnak->sum('total_anak')]],
        ['nama' => 'Sudah diperiksa', 'warna' => '#3E9B6B', 'values' => [$jadwalIbu->sum('ibu_diperiksa_count'), $kegiatanAnak->sum('pemeriksaan_count')]],
        ['nama' => 'Belum diperiksa', 'warna' => '#DC2626', 'values' => [$jadwalIbu->sum('ibu_belum_diperiksa'), $kegiatanAnak->sum('anak_belum_diperiksa')]],
    ];

    // Tab Data Risiko: jumlah per Puskesmas.
    $risikoIbuPdf = collect($dataRisikoIbu ?? []);
    $risikoAnakPdf = collect($dataRisikoAnak ?? []);
    $puskesmasRisiko = $risikoIbuPdf->pluck('nama_puskesmas')->merge($risikoAnakPdf->pluck('nama_puskesmas'))->unique()->values();
    $seriRisiko = [
        ['nama' => 'Ibu hamil berisiko', 'warna' => '#C9517E', 'values' => $puskesmasRisiko->map(fn ($p) => $risikoIbuPdf->where('nama_puskesmas', $p)->count())->all()],
        ['nama' => 'Anak berisiko', 'warna' => '#542D3D', 'values' => $puskesmasRisiko->map(fn ($p) => $risikoAnakPdf->where('nama_puskesmas', $p)->count())->all()],
    ];

    // Tab Rekap Kegiatan: total per Puskesmas.
    $perPuskesmas = $baris->groupBy('nama_puskesmas');
    $seriPemeriksaan = [
        ['nama' => 'Pemeriksaan Ibu Hamil', 'values' => $perPuskesmas->map(fn ($g) => $g->sum('pemeriksaan_ibu'))->values()->all()],
        ['nama' => 'Pemeriksaan Anak', 'values' => $perPuskesmas->map(fn ($g) => $g->sum('pemeriksaan_anak'))->values()->all()],
        ['nama' => 'Kegiatan Posyandu', 'values' => $perPuskesmas->map(fn ($g) => $g->sum('kegiatan_posyandu'))->values()->all()],
    ];
@endphp

@php
    $judulPdf = 'Laporan ' . $judul;
    $metaPdf = [
        ['Periode', $periode ?: 'Semua Periode'],
        ['Puskesmas', $namaPuskesmas],
        ['Tanggal cetak', now()->translatedFormat('d F Y')],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judulPdf }}</title>

    <style>
        @page { size: A4 landscape; margin: 26px 28px 42px 28px; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #333; }

        /* Kop */
        .kop { border-bottom: 3px solid #C9517E; padding-bottom: 8px; margin-bottom: 4px; }
        .brand { font-size: 8px; font-weight: bold; color: #C9517E; }
        h1 { margin: 3px 0 7px; font-size: 19px; color: #7A1038; }
        table.meta { width: auto; border-collapse: collapse; margin: 0; }
        table.meta td { border: 0; padding: 0 22px 0 0; background: none; vertical-align: top; color: #542D3D; }
        table.meta .k { font-size: 8px; color: #806C76; }
        table.meta .v { font-size: 10px; font-weight: bold; }

        /* Judul bagian: sama dengan header kartu di layar */
        h2.bar { margin: 16px 0 0; padding: 6px 10px; background: #7A1038; color: #fff; font-size: 10.5px; }
        p.note { margin: 3px 0 0; font-size: 8px; color: #806C76; }

        /* Tabel */
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #F1D5E0; padding: 5px 6px; vertical-align: middle; }
        th { background: #FCE7F0; color: #542D3D; text-align: center; font-weight: bold; }
        tbody tr:nth-child(even) td { background: #FFF8FA; }
        td.center, td.num { text-align: center; }
        td.bold { font-weight: bold; color: #542D3D; }
        td.empty { text-align: center; padding: 12px; color: #806C76; }
        tr.total td { background: #FCE7F0; font-weight: bold; color: #542D3D; }

        .badge-kuning { background: #FEF9C3; color: #A16207; font-weight: bold; }
        .badge-merah  { background: #FEE2E2; color: #B91C1C; font-weight: bold; }
        .merah { color: #DC2626; font-weight: bold; }
        .pink  { color: #C9517E; font-weight: bold; }

        /* Grafik */
        .chart-body { border: 1px solid #F1D5E0; border-top: 0; padding: 8px 10px; margin-bottom: 4px; }
        .legend { margin-bottom: 6px; }
        .lg-i { margin-right: 14px; font-size: 8.5px; color: #333; }
        .lg-c { display: inline-block; width: 8px; height: 8px; }
        table.chart-table { table-layout: fixed; margin: 0; }
        table.chart-table td { border: 0; padding: 2px 4px; }
        table.chart-table td.cl { width: 20%; border-bottom: 1px solid #F7E6ED; font-weight: bold; color: #542D3D; }
        table.chart-table td.bn { width: 17%; color: #555; }
        table.chart-table td.bt { width: 54%; }
        table.chart-table td.bv { width: 9%; text-align: right; font-weight: bold; color: #542D3D; }
        table.chart-table tbody tr:nth-child(even) td { background: none; }
        .trk { width: 100%; height: 9px; background: #FCE7F0; }
        .fil { height: 9px; }

        .footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: right; font-size: 8px; color: #806C76; }
    </style>
</head>

<body>
    <div class="kop">
        <div class="brand">SI-KIA | Sistem Informasi Kesehatan Ibu dan Anak</div>
        <h1>{{ $judulPdf }}</h1>

        <table class="meta">
            <tr>
                @foreach ($metaPdf as [$k, $v])
                    <td>
                        <div class="k">{{ $k }}</div>
                        <div class="v">{{ $v }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    </div>

    

    {{-- ===== 1. REKAP KESEHATAN: semua grafik dulu, lalu tabel ===== --}}
    @if ($tab === 'rekap-kesehatan')

        @foreach ([$rekapIbu, $rekapAnak, $rekapStunting] as $rekap)
            {!! $gambarGrafikPdf('Grafik ' . $rekap['judul'], $baris->pluck('nama_puskesmas')->all(), $seriDari($rekap['kategori'])) !!}
        @endforeach

        @foreach ([$rekapIbu, $rekapAnak, $rekapStunting] as $rekap)
            <h2 class="bar">{{ $rekap['judul'] }}</h2>

            <table>
                <thead>
                    <tr>
                        <th>Kecamatan</th>
                        <th>Puskesmas</th>
                        <th>Total</th>
                        @foreach ($rekap['kategori'] as $kategori)
                            <th>{{ $kategori['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td>{{ $item->nama_kecamatan }}</td>
                            <td class="bold">{{ $item->nama_puskesmas }}</td>
                            <td class="center">{{ $angka($item->{$rekap['total']} ?? 0) }}</td>
                            @foreach ($rekap['kategori'] as $kategori)
                                <td class="center">{{ $angka($item->{$kategori['field']} ?? null) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + count($rekap['kategori']) }}" class="empty">Belum ada data rekap.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- ===== 2. LAPORAN KEGIATAN ===== --}}
    @elseif ($tab === 'laporan-kegiatan')

        {!! $gambarGrafikPdf('Grafik Ringkasan Pemeriksaan Ibu Hamil dan Anak', ['Ibu Hamil', 'Anak'], $seriKegiatan) !!}

        <h2 class="bar">Daftar Kegiatan Pemeriksaan Ibu Hamil</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Wilayah</th>
                    <th>Lokasi</th>
                    <th>Total Ibu Hamil</th>
                    <th>Sudah Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalPemeriksaanIbu as $item)
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td>{{ $item->nama_puskesmas ?? '-' }}</td>
                        <td>{{ $item->nama_kecamatan ?? '-' }}</td>
                        <td>{{ $item->nama_wilayah ?? '-' }}</td>
                        <td>{{ $item->lokasi ?? '-' }}</td>
                        <td class="center">{{ number_format($item->total_ibu_hamil ?? 0) }}</td>
                        <td class="center pink">{{ number_format($item->ibu_diperiksa_count ?? 0) }}</td>
                        <td class="center merah">{{ number_format($item->ibu_belum_diperiksa ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada jadwal pemeriksaan Ibu Hamil.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 class="bar">Daftar Kegiatan Pemeriksaan Anak (Posyandu)</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis Kegiatan</th>
                    <th>Posyandu</th>
                    <th>Lokasi</th>
                    <th>Total Anak</th>
                    <th>Sudah Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kegiatanPosyandu as $item)
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="bold">{{ $item->jenis_kegiatan ?? '-' }}</td>
                        <td>{{ $item->nama_posyandu ?? '-' }}</td>
                        <td>{{ $item->lokasi ?? '-' }}</td>
                        <td class="center">{{ number_format($item->total_anak ?? 0) }}</td>
                        <td class="center pink">{{ number_format($item->pemeriksaan_count ?? 0) }}</td>
                        <td class="center merah">{{ number_format($item->anak_belum_diperiksa ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- ===== 3. DATA RISIKO ===== --}}
    @elseif ($tab === 'data-risiko')

        {!! $gambarGrafikPdf('Grafik Ibu Hamil dan Anak Berisiko per Puskesmas', $puskesmasRisiko->all(), $seriRisiko) !!}

        <h2 class="bar">Data Risiko Ibu Hamil</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama Ibu</th>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Kelurahan/Desa</th>
                    <th>Status Perhatian</th>
                    <th>Status Risiko</th>
                    <th>Tanggal Pemeriksaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataRisikoIbu as $item)
                    <tr>
                        <td class="bold">{{ $item->nama }}</td>
                        <td>{{ $item->nama_puskesmas }}</td>
                        <td>{{ $item->nama_kecamatan }}</td>
                        <td>{{ $item->kelurahan_desa }}</td>
                        <td class="center badge-kuning">Perlu Perhatian</td>
                        <td class="center {{ strtolower($item->risiko) === 'tinggi' ? 'badge-merah' : 'badge-kuning' }}">{{ $item->risiko }}</td>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada data risiko Ibu Hamil.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 class="bar">Data Risiko Anak</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama Anak</th>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Kelurahan/Desa</th>
                    <th>Tingkat Risiko</th>
                    <th>Status Perhatian</th>
                    <th>Status Stunting</th>
                    <th>Tanggal Pemeriksaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataRisikoAnak as $item)
                    @php
                        $risiko = strtolower($item->risiko);
                        $perluPerhatian = in_array($risiko, ['sedang', 'tinggi']);
                    @endphp
                    <tr>
                        <td class="bold">{{ $item->nama }}</td>
                        <td>{{ $item->nama_puskesmas }}</td>
                        <td>{{ $item->nama_kecamatan }}</td>
                        <td>{{ $item->kelurahan_desa }}</td>
                        <td class="center {{ $risiko === 'tinggi' ? 'badge-merah' : 'badge-kuning' }}">{{ $item->risiko }}</td>
                        <td class="center {{ $perluPerhatian ? 'badge-kuning' : '' }}">{{ $perluPerhatian ? 'Perlu Perhatian' : '-' }}</td>
                        <td class="center">{{ $item->stunting ?? '-' }}</td>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada data risiko Anak.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- ===== 4. REKAP KEGIATAN ===== --}}
    @elseif ($tab === 'rekap-kegiatan')

        {!! $gambarGrafikPdf('Grafik Perbandingan Kegiatan per Puskesmas', $perPuskesmas->keys()->all(), $seriPemeriksaan) !!}

        <h2 class="bar">Rekap Kegiatan</h2>
        <table>
            <thead>
                <tr>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Bulan</th>
                    <th>Pemeriksaan Ibu Hamil</th>
                    <th>Pemeriksaan Anak</th>
                    <th>Kegiatan Posyandu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="bold">{{ $item->nama_puskesmas ?? '-' }}</td>
                        <td>{{ $item->nama_kecamatan ?? '-' }}</td>
                        <td class="center">{{ $item->bulan }}</td>
                        <td class="center">{{ number_format($item->pemeriksaan_ibu ?? 0) }}</td>
                        <td class="center">{{ number_format($item->pemeriksaan_anak ?? 0) }}</td>
                        <td class="center">{{ number_format($item->kegiatan_posyandu ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada rekap kegiatan.</td></tr>
                @endforelse
            </tbody>
        </table>

    @endif



    <div class="footer">SI-KIA | Sistem Informasi Kesehatan Ibu dan Anak</div>
</body>
</html>