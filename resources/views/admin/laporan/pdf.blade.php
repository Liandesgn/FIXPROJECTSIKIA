@php
    $fmtTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';

    $tabelRekap = [
        'Tabel Rekap Risiko Ibu Hamil' => [
            'Risiko Rendah' => 'ibu_rendah', 'Risiko Sedang' => 'ibu_sedang', 'Risiko Tinggi' => 'ibu_tinggi', 'Perlu Perhatian' => 'ibu_perhatian',
        ],
        'Tabel Rekap Risiko Anak' => [
            'Risiko Rendah' => 'anak_rendah', 'Risiko Sedang' => 'anak_sedang', 'Risiko Tinggi' => 'anak_tinggi', 'Perlu Perhatian' => 'anak_perhatian',
        ],
        'Tabel Rekap Status Stunting Anak' => [
            'Stunting' => 'stunting', 'Normal' => 'stunting_normal', 'Normal (Waspada)' => 'stunting_waspada',
            'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek',
        ],
    ];

    $judulPdf = 'Laporan ' . $judul;
    $metaPdf  = [
        ['Periode', $periode ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y') : 'Semua Periode'],
        ['Wilayah', $namaWilayah],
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

        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #F1D5E0; padding: 5px 6px; vertical-align: middle; }
        th { background: #FFF7FA; color: #542D3D; text-align: center; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        tbody tr:nth-child(even) td { background: #FFFBFC; }
        td.center { text-align: center; }
        td.bold { font-weight: bold; color: #542D3D; }
        td.empty { text-align: center; padding: 12px; color: #9A8190; }

        .merah { color: #B04A4A; font-weight: bold; }
        .pink  { color: #B7436D; font-weight: bold; }

        .footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: right; font-size: 8px; color: #9A8190; }
    </style>
</head>

<body>
    <div class="kop">
        <div class="brand">SI-KIA | Sistem Monitoring Kesehatan Ibu &amp; Anak</div>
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

    {{-- 1. REKAP KESEHATAN --}}
    @if ($tab === 'rekap-kesehatan')

        @foreach ($tabelRekap as $judulTabel => $kolom)
            <h2 class="bar">{{ $judulTabel }}</h2>

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kelurahan/Desa</th>
                        @foreach ($kolom as $namaKolom => $properti)
                            <th>{{ $namaKolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="bold">{{ $item->wilayah }}</td>
                            @foreach ($kolom as $properti)
                                <td class="center">
                                    {{-- Stunting = Pendek + Sangat Pendek --}}
                                    {{ $properti === 'stunting'
                                        ? $item->stunting_pendek + $item->stunting_sangat_pendek
                                        : $item->{$properti} }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($kolom) + 2 }}" class="empty">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- 2. KEGIATAN POSYANDU --}}
    @elseif ($tab === 'kegiatan-posyandu')

        <h2 class="bar">Daftar Jadwal Pemeriksaan Ibu Hamil</h2>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Waktu</th>
                    <th>Jenis Kegiatan</th>
                    <th>Lokasi</th>
                    <th>Wilayah</th>
                    <th>Ibu Terdaftar</th>
                    <th>Ibu Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalPemeriksaan as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="center">{{ $fmtTanggal($item->jadwal?->tanggal) }}</td>
                        <td class="center">{{ $item->jadwal?->waktu ? \Carbon\Carbon::parse($item->jadwal->waktu)->format('H:i') : '-' }}</td>
                        <td>{{ $item->jadwal?->jenis_kegiatan ?? '-' }}</td>
                        <td>{{ $item->jadwal?->lokasi ?? '-' }}</td>
                        <td>{{ $item->wilayahKerja?->nama_wilayah ?? '-' }}</td>
                        <td class="center">{{ $item->ibu_terdaftar }}</td>
                        <td class="center pink">{{ $item->ibu_diperiksa }}</td>
                        <td class="center merah">{{ $item->ibu_belum }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Tidak ada jadwal pemeriksaan ibu hamil pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 class="bar">Daftar Kegiatan Posyandu</h2>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Jenis Kegiatan</th>
                    <th>Lokasi</th>
                    <th>Anak Terdaftar</th>
                    <th>Anak Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="bold">{{ $item->jenis_kegiatan }}</td>
                        <td>{{ $item->lokasi }}</td>
                        <td class="center">{{ $item->anak_terdaftar }}</td>
                        <td class="center pink">{{ $item->anak_diperiksa }}</td>
                        <td class="center merah">{{ $item->anak_belum }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Tidak ada kegiatan Posyandu pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 3. DATA RISIKO --}}
    @elseif ($tab === 'data-risiko')

        @foreach (['Ibu Hamil' => 'Nama Ibu', 'Anak' => 'Nama Anak'] as $jenis => $labelNama)
            <h2 class="bar">Data Risiko {{ $jenis }}</h2>

            <table style="table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="width: 4%;">No</th>
                        <th style="width: 12%;">{{ $labelNama }}</th>
                        <th style="width: 10%;">Wilayah</th>
                        <th style="width: 8%;">Tanggal</th>
                        <th style="width: 9%;">Status</th>
                        <th style="width: 12%;">Status Perhatian</th>
                        <th style="width: 20%;">Alasan Perhatian</th>
                        <th style="width: 25%;">Dampak Jika Tidak Ditangani</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data->where('jenis', $jenis) as $item)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="bold">{{ $item->nama }}</td>
                            <td>{{ $item->wilayah }}</td>
                            <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                            <td>{{ $item->status }}</td>
                            <td>{{ $item->status_perhatian }}</td>
                            <td>{{ $item->alasan }}</td>
                            <td>{{ $item->dampak }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Tidak ada data pemeriksaan {{ $jenis }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- 4. REKAP KEGIATAN --}}
    @elseif ($tab === 'rekap-pemeriksaan')

        <h2 class="bar">Ringkasan Rekap Kegiatan</h2>

        <table>
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Pemeriksaan Ibu Hamil</th>
                    <th>Pemeriksaan Anak</th>
                    <th>Kegiatan Posyandu</th>
                    <th>Total Pemeriksaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="bold">{{ $item->bulan }}</td>
                        <td class="center">{{ $item->ibu }}</td>
                        <td class="center">{{ $item->anak }}</td>
                        <td class="center">{{ $item->kegiatan }}</td>
                        <td class="center bold">{{ $item->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>

    @endif

    <div class="footer">SI-KIA | Sistem Monitoring Kesehatan Ibu &amp; Anak</div>
</body>
</html>