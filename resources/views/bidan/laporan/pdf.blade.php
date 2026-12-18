<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>

    <style>
        body { font-family: sans-serif; font-size: 10px; color: #542D3D; }
        h1 { font-size: 19px; margin-bottom: 5px; color: #542D3D; }
        h2 { font-size: 13px; margin-top: 22px; margin-bottom: 8px; color: #542D3D; }
        p { margin: 4px 0; }

        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #FCE7F0; color: #542D3D; font-weight: bold; }
        th, td { border: 1px solid #E5C5D2; padding: 5px; text-align: left; vertical-align: top; }

        .center { text-align: center; }
        .num { text-align: center; }
        .meta { margin-bottom: 16px; color: #6B5360; }
        .note { margin-top: 6px; font-size: 9px; color: #806C76; }

        .summary { margin-top: 12px; margin-bottom: 15px; }
        .summary td { background: #FFF8FA; font-weight: bold; }
        .total td { background: #FFF8FA; font-weight: bold; }

        .footer { margin-top: 25px; font-size: 9px; color: #806C76; text-align: right; }
    </style>
</head>

<body>

    <h1>{{ $judul }}</h1>

    <div class="meta">
        <p>Wilayah: {{ $namaDesa }}</p>
        <p>Posyandu: {{ $namaPosyandu }}</p>
        <p>Periode: {{ $periodeLabel }}</p>
        <p>Tanggal cetak: {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    {{-- 1. REKAP KESEHATAN --}}
    @if ($tab === 'rekap-kesehatan')

        <h2>Rekap Ibu Hamil</h2>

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

        <h2>Rekap Anak</h2>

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

        <h2>Ringkasan</h2>

        <table class="summary">
            <tr>
                <td>Total Ibu Hamil</td>
                <td>{{ $ringkasan['ibu_hamil'] }}</td>
                <td>Total Anak</td>
                <td>{{ $ringkasan['anak'] }}</td>
            </tr>
            <tr>
                <td>Ibu Perlu Perhatian</td>
                <td>{{ $ringkasan['ibu_perhatian'] }}</td>
                <td>Anak Stunting</td>
                <td>{{ $ringkasan['anak_stunting'] }}</td>
            </tr>
        </table>

   

    {{-- 3. DATA RISIKO --}}
    @elseif ($tab === 'data-risiko')

        @foreach ([
            'Data Risiko Ibu Hamil' => [$ibuRisiko, 'Tidak ada data risiko Ibu hamil.'],
            'Data Risiko Anak'      => [$anakRisiko, 'Tidak ada data risiko Anak.'],
        ] as $judulTabel => [$daftar, $pesanKosong])

            <h2>{{ $judulTabel }}</h2>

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
                            <td>{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                            <td>{{ $item->indikator }}</td>
                            <td>{{ $item->penanda ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="center">{{ $pesanKosong }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @endforeach

    {{-- 4. REKAP KEGIATAN --}}
    @elseif ($tab === 'rekap-pemeriksaan')

        <h2>Rekap Kegiatan dan Pemeriksaan Periode {{ $tanggalMulai->translatedFormat('F Y') }}</h2>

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

    <div class="footer">
        Laporan Wilayah Bidan - SI-KIA
    </div>

</body>
</html>