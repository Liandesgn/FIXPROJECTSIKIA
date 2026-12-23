@php
    $fmtTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';

    $ibuR      = collect($ibuRisiko ?? []);
    $anakR     = collect($anakRisiko ?? []);
    $bulan     = collect($rekapPemeriksaan ?? []);
    $rekapData = collect($rekapWilayah ?? []);

    $judulPdf = $judul;
    $metaPdf  = [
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

        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #444; }

        .kop { border-bottom: 2px solid #E99AB7; padding-bottom: 8px; margin-bottom: 4px; }
        .brand { font-size: 8px; font-weight: bold; color: #C9517E; letter-spacing: 1px; }
        h1 { margin: 3px 0 7px; font-size: 18px; color: #542D3D; }
        table.meta { width: auto; border-collapse: collapse; margin: 0; }
        table.meta td { border: 0; padding: 0 22px 0 0; background: none; vertical-align: top; color: #542D3D; }
        table.meta .k { font-size: 8px; color: #9A8190; }
        table.meta .v { font-size: 10px; font-weight: bold; }

        h2.bar { margin: 16px 0 6px; padding: 5px 9px; background: #FCE7F0; border-left: 4px solid #C9517E; color: #542D3D; font-size: 10.5px; }
        p.note { margin: 3px 0 0; font-size: 8px; color: #9A8190; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #F1D5E0; padding: 5px 6px; vertical-align: middle; }
        th { background: #FFF7FA; color: #542D3D; text-align: center; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        tbody tr:nth-child(even) td { background: #FFFBFC; }
        td.center, td.num { text-align: center; }
        td.bold { font-weight: bold; color: #542D3D; }
        td.empty { text-align: center; padding: 12px; color: #9A8190; }
        tr.total td { background: #FCE7F0; font-weight: bold; color: #542D3D; }

        .footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: right; font-size: 8px; color: #9A8190; }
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
                @forelse ($rekapData as $item)
                    <tr>
                        <td>{{ $item->kelurahan }}</td>
                        <td class="bold">{{ $item->posyandu }}</td>
                        <td class="num">{{ $item->ibu_hamil }}</td>
                        <td class="num">{{ $item->ibu_diperiksa }}</td>
                        <td class="num">{{ $item->ibu_belum }}</td>
                        <td class="num">{{ $item->ibu_perhatian }}</td>
                        <td class="num">{{ $item->ibu_rendah }}</td>
                        <td class="num">{{ $item->ibu_sedang }}</td>
                        <td class="num">{{ $item->ibu_tinggi }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Belum ada data rekap.</td></tr>
                @endforelse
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
                @forelse ($rekapData as $item)
                    <tr>
                        <td>{{ $item->kelurahan }}</td>
                        <td class="bold">{{ $item->posyandu }}</td>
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
                @empty
                    <tr><td colspan="13" class="empty">Belum ada data rekap.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="note">
            Perlu perhatian = jumlah status risiko sedang dan tinggi.
            Normal waspada = status stunting normal tetapi risiko sedang atau tinggi.
        </p>

    {{-- ===== 2. DATA RISIKO ===== --}}
    @elseif ($tab === 'data-risiko')

        @foreach ([
            'Data Risiko Ibu Hamil' => [$ibuR, 'Tidak ada data risiko Ibu hamil.'],
            'Data Risiko Anak'      => [$anakR, 'Tidak ada data risiko Anak.'],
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
                            <td class="bold">{{ $item->nama }}</td>
                            <td>{{ $item->wilayah }} - {{ $item->posyandu }}</td>
                            <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                            <td>{{ $item->indikator }}</td>
                            <td>{{ $item->penanda ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">{{ $pesanKosong }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        @endforeach

    {{-- ===== 3. REKAP KEGIATAN ===== --}}
    @elseif ($tab === 'rekap-pemeriksaan')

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
                @foreach ($bulan as $item)
                    <tr>
                        <td class="bold">{{ $item->bulan }}</td>
                        <td class="num">{{ $item->pemeriksaan_ibu }}</td>
                        <td class="num">{{ $item->pemeriksaan_anak }}</td>
                        <td class="num">{{ $item->kegiatan_posyandu }}</td>
                        <td class="num">{{ $item->total_pemeriksaan }}</td>
                    </tr>
                @endforeach

                <tr class="total">
                    <td>Total</td>
                    <td class="num">{{ $bulan->sum('pemeriksaan_ibu') }}</td>
                    <td class="num">{{ $bulan->sum('pemeriksaan_anak') }}</td>
                    <td class="num">{{ $bulan->sum('kegiatan_posyandu') }}</td>
                    <td class="num">{{ $bulan->sum('total_pemeriksaan') }}</td>
                </tr>
            </tbody>
        </table>

    @endif

    <div class="footer">SI-KIA | Sistem Informasi Kesehatan Ibu dan Anak</div>
</body>
</html>