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

    $rekap = collect($rekapWilayah ?? []);
    $ibuR = collect($ibuRisiko ?? []);
    $anakR = collect($anakRisiko ?? []);
    $bulan = collect($rekapPemeriksaan ?? []);

    $ambil = fn ($kunci) => $rekap->map(fn ($r) => (int) ($r->{$kunci} ?? 0))->all();
    $labelPosyandu = $rekap->map(fn ($r) => $r->kelurahan . ' - ' . $r->posyandu)->all();

    $seriIbu = [
        ['nama' => 'Risiko rendah', 'values' => $ambil('ibu_rendah')],
        ['nama' => 'Risiko sedang', 'values' => $ambil('ibu_sedang')],
        ['nama' => 'Risiko tinggi', 'values' => $ambil('ibu_tinggi')],
    ];

    $seriAnak = [
        ['nama' => 'Risiko rendah', 'values' => $ambil('anak_rendah')],
        ['nama' => 'Risiko sedang', 'values' => $ambil('anak_sedang')],
        ['nama' => 'Risiko tinggi', 'values' => $ambil('anak_tinggi')],
    ];

    $seriStunting = [
        ['nama' => 'Normal', 'values' => $ambil('stunting_normal')],
        ['nama' => 'Normal (Waspada)', 'values' => $ambil('stunting_waspada')],
        ['nama' => 'Pendek', 'values' => $ambil('stunting_pendek')],
        ['nama' => 'Sangat pendek', 'values' => $ambil('stunting_sangat_pendek')],
    ];

    // Data risiko: jumlah per Posyandu.
    $posyanduRisiko = $ibuR->pluck('posyandu')->merge($anakR->pluck('posyandu'))->unique()->values();
    $seriRisiko = [
        ['nama' => 'Ibu hamil berisiko', 'warna' => '#C9517E', 'values' => $posyanduRisiko->map(fn ($p) => $ibuR->where('posyandu', $p)->count())->all()],
        ['nama' => 'Anak berisiko', 'warna' => '#542D3D', 'values' => $posyanduRisiko->map(fn ($p) => $anakR->where('posyandu', $p)->count())->all()],
    ];

    // Rekap kegiatan per bulan.
    $seriPemeriksaan = [
        ['nama' => 'Pemeriksaan Ibu Hamil', 'values' => $bulan->map(fn ($r) => (int) $r->pemeriksaan_ibu)->all()],
        ['nama' => 'Pemeriksaan Anak', 'values' => $bulan->map(fn ($r) => (int) $r->pemeriksaan_anak)->all()],
        ['nama' => 'Kegiatan Posyandu', 'values' => $bulan->map(fn ($r) => (int) $r->kegiatan_posyandu)->all()],
    ];
@endphp

@php
    $judulPdf = $judul;
    $metaPdf = [
        ['Wilayah', $namaDesa],
        ['Posyandu', $namaPosyandu],
        ['Periode', $periodeLabel],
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

    

    {{-- ===== 1. REKAP KESEHATAN ===== --}}
    @if ($tab === 'rekap-kesehatan')

        {!! $gambarGrafikPdf('Grafik Ibu Hamil: Status Risiko per Posyandu', $labelPosyandu, $seriIbu) !!}
        {!! $gambarGrafikPdf('Grafik Anak: Status Risiko per Posyandu', $labelPosyandu, $seriAnak) !!}
        {!! $gambarGrafikPdf('Grafik Status Stunting Anak per Posyandu', $labelPosyandu, $seriStunting) !!}

        <h2 class="bar">Ringkasan</h2>
        <table>
            <tbody>
                <tr>
                    <td class="bold">Total Ibu Hamil</td>
                    <td class="center">{{ $ringkasan['ibu_hamil'] }}</td>
                    <td class="bold">Total Anak</td>
                    <td class="center">{{ $ringkasan['anak'] }}</td>
                </tr>
                <tr>
                    <td class="bold">Ibu Perlu Perhatian</td>
                    <td class="center">{{ $ringkasan['ibu_perhatian'] }}</td>
                    <td class="bold">Anak Stunting</td>
                    <td class="center">{{ $ringkasan['anak_stunting'] }}</td>
                </tr>
            </tbody>
        </table>

        <h2 class="bar">Rekap Ibu Hamil</h2>
        <table>
            <thead>
                <tr>
                    <th>Kelurahan/Desa</th>
                    <th>Posyandu</th>
                    <th>Jumlah Terdaftar</th>
                    <th>Sudah Diperiksa</th>
                    <th>Belum Diperiksa</th>
                    <th>Perlu Perhatian</th>
                    <th>Risiko Rendah</th>
                    <th>Risiko Sedang</th>
                    <th>Risiko Tinggi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapWilayah as $item)
                    <tr>
                        <td>{{ $item->kelurahan }}</td>
                        <td>{{ $item->posyandu }}</td>
                        <td class="num">{{ $item->ibu_hamil }}</td>
                        <td class="num">{{ $item->ibu_diperiksa }}</td>
                        <td class="num">{{ $item->ibu_belum }}</td>
                        <td class="num">{{ $item->ibu_perhatian }}</td>
                        <td class="num">{{ $item->ibu_rendah }}</td>
                        <td class="num">{{ $item->ibu_sedang }}</td>
                        <td class="num">{{ $item->ibu_tinggi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="note">Perlu perhatian = jumlah status risiko sedang dan tinggi.</p>

        <h2 class="bar">Rekap Anak</h2>
        <table>
            <thead>
                <tr>
                    <th>Kelurahan/Desa</th>
                    <th>Posyandu</th>
                    <th>Jumlah Terdaftar</th>
                    <th>Sudah Diperiksa</th>
                    <th>Belum Diperiksa</th>
                    <th>Perlu Perhatian</th>
                    <th>Risiko Rendah</th>
                    <th>Risiko Sedang</th>
                    <th>Risiko Tinggi</th>
                    <th>Stunting Normal</th>
                    <th>Normal Waspada</th>
                    <th>Pendek</th>
                    <th>Sangat Pendek</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapWilayah as $item)
                    <tr>
                        <td>{{ $item->kelurahan }}</td>
                        <td>{{ $item->posyandu }}</td>
                        <td class="num">{{ $item->anak }}</td>
                        <td class="num">{{ $item->anak_diperiksa }}</td>
                        <td class="num">{{ $item->anak_belum }}</td>
                        <td class="num">{{ $item->anak_perhatian }}</td>
                        <td class="num">{{ $item->anak_rendah }}</td>
                        <td class="num">{{ $item->anak_sedang }}</td>
                        <td class="num">{{ $item->anak_tinggi }}</td>
                        <td class="num">{{ $item->stunting_normal }}</td>
                        <td class="num">{{ $item->stunting_waspada }}</td>
                        <td class="num">{{ $item->stunting_pendek }}</td>
                        <td class="num">{{ $item->stunting_sangat_pendek }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="note">
            Perlu perhatian = jumlah status risiko sedang dan tinggi.
            Normal waspada = status stunting normal tetapi risiko sedang atau tinggi.
        </p>

    {{-- ===== 3. DATA RISIKO ===== --}}
    @elseif ($tab === 'data-risiko')

        {!! $gambarGrafikPdf('Grafik Ibu Hamil dan Anak Berisiko per Posyandu', $posyanduRisiko->all(), $seriRisiko) !!}

        @foreach ([
            'Data Risiko Ibu Hamil' => [$ibuRisiko, 'Tidak ada data risiko Ibu hamil.'],
            'Data Risiko Anak'      => [$anakRisiko, 'Tidak ada data risiko Anak.'],
        ] as $judulTabel => [$daftar, $pesanKosong])

            <h2 class="bar">{{ $judulTabel }}</h2>

            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Wilayah</th>
                        <th>Tanggal Pemeriksaan</th>
                        <th>Indikator</th>
                        <th>Penanda Risiko</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $item)
                        <tr>
                            <td>{{ $item->nama }}</td>
                            <td>{{ $item->wilayah }} - {{ $item->posyandu }}</td>
                            <td class="center">{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                            <td>{{ $item->indikator }}</td>
                            <td>{{ $item->penanda ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">{{ $pesanKosong }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        @endforeach

    {{-- ===== 4. REKAP KEGIATAN ===== --}}
    @elseif ($tab === 'rekap-pemeriksaan')

        {!! $gambarGrafikPdf('Grafik Rekap Kegiatan dan Pemeriksaan per Bulan', $bulan->pluck('bulan')->all(), $seriPemeriksaan) !!}

        <h2 class="bar">Rekap Kegiatan dan Pemeriksaan Periode {{ $tanggalMulai->translatedFormat('F Y') }}</h2>

        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Pemeriksaan Ibu Hamil</th>
                    <th>Pemeriksaan Anak</th>
                    <th>Kegiatan Posyandu</th>
                    <th>Total Pemeriksaan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapPemeriksaan as $item)
                    <tr>
                        <td>{{ $item->bulan }}</td>
                        <td class="num">{{ $item->pemeriksaan_ibu }}</td>
                        <td class="num">{{ $item->pemeriksaan_anak }}</td>
                        <td class="num">{{ $item->kegiatan_posyandu }}</td>
                        <td class="num">{{ $item->total_pemeriksaan }}</td>
                    </tr>
                @endforeach

                <tr class="total">
                    <td>Total</td>
                    <td class="num">{{ $rekapPemeriksaan->sum('pemeriksaan_ibu') }}</td>
                    <td class="num">{{ $rekapPemeriksaan->sum('pemeriksaan_anak') }}</td>
                    <td class="num">{{ $rekapPemeriksaan->sum('kegiatan_posyandu') }}</td>
                    <td class="num">{{ $rekapPemeriksaan->sum('total_pemeriksaan') }}</td>
                </tr>
            </tbody>
        </table>

    @endif



    <div class="footer">SI-KIA | Sistem Informasi Kesehatan Ibu dan Anak</div>
</body>
</html>