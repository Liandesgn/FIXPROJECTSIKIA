<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>

    <style>
        @page { size: A4 portrait; margin: 25px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #333; }
        h2 { text-align: center; margin-bottom: 5px; color: #C9517E; letter-spacing: 1px; font-size: 15px; }
        h3 { margin: 17px 0 7px; color: #542D3D; font-size: 11px; }
        p { text-align: center; margin: 4px 0 18px; color: #542D3D; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #E99AB7; padding: 6px; vertical-align: top; }
        th { background: #FCE7F0; color: #542D3D; text-align: center; }
        tbody tr:nth-child(even) td { background: #FFF8FA; }
        td.center { text-align: center; vertical-align: middle; }
        .empty { text-align: center; padding: 12px; }
        .risk-table { font-size: 6.5px; table-layout: fixed; }
        .risk-table th, .risk-table td { padding: 5px; overflow-wrap: break-word; }
        .risk-table .number { width: 4%; }
        .risk-table .name { width: 11%; }
        .risk-table .region { width: 9%; }
        .risk-table .date { width: 8%; }
        .risk-table .status { width: 10%; }
        .risk-table .attention { width: 13%; }
        .risk-table .reason { width: 17%; }
        .risk-table .impact { width: 28%; }
        .footer { margin-top: 20px; text-align: right; font-size: 8px; color: #777; }
    </style>
</head>

<body>

    <h2>LAPORAN {{ strtoupper($judul) }}</h2>

    <p>
        Periode:
        {{ $periode ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y') : 'Semua Periode' }}
        |
        Wilayah: {{ $namaWilayah }}
    </p>

    {{-- 1. REKAP KESEHATAN (sama dengan tabel di halaman index) --}}
    @if ($tab === 'rekap-kesehatan')

        @php
            $tabelRekap = [
                'Tabel Rekap Risiko Ibu Hamil' => [
                    'Risiko Rendah'   => 'ibu_rendah',
                    'Risiko Sedang'   => 'ibu_sedang',
                    'Risiko Tinggi'   => 'ibu_tinggi',
                    'Perlu Perhatian' => 'ibu_perhatian',
                ],
                'Tabel Rekap Risiko Anak' => [
                    'Risiko Rendah'   => 'anak_rendah',
                    'Risiko Sedang'   => 'anak_sedang',
                    'Risiko Tinggi'   => 'anak_tinggi',
                    'Perlu Perhatian' => 'anak_perhatian',
                ],
                'Tabel Rekap Status Stunting Anak' => [
                    'Stunting'         => 'stunting',
                    'Normal'           => 'stunting_normal',
                    'Normal (Waspada)' => 'stunting_waspada',
                    'Pendek'           => 'stunting_pendek',
                    'Sangat Pendek'    => 'stunting_sangat_pendek',
                ],
            ];
        @endphp

        @foreach ($tabelRekap as $judulTabel => $kolom)
            <h3>{{ $judulTabel }}</h3>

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
                            <td>{{ $item->wilayah }}</td>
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
                        <tr>
                            <td colspan="{{ count($kolom) + 2 }}" class="empty">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- 2. KEGIATAN POSYANDU --}}
    @elseif ($tab === 'kegiatan-posyandu')

        <h3>Daftar Jadwal Pemeriksaan Ibu Hamil</h3>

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
                        <td class="center">
                            {{ $item->jadwal?->tanggal ? \Carbon\Carbon::parse($item->jadwal->tanggal)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="center">
                            {{ $item->jadwal?->waktu ? \Carbon\Carbon::parse($item->jadwal->waktu)->format('H:i') : '-' }}
                        </td>
                        <td>{{ $item->jadwal?->jenis_kegiatan ?? '-' }}</td>
                        <td>{{ $item->jadwal?->lokasi ?? '-' }}</td>
                        <td>{{ $item->wilayahKerja?->nama_wilayah ?? '-' }}</td>
                        <td class="center">{{ $item->ibu_terdaftar }}</td>
                        <td class="center">{{ $item->ibu_diperiksa }}</td>
                        <td class="center">{{ $item->ibu_belum }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty">Tidak ada jadwal pemeriksaan ibu hamil pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3>Daftar Kegiatan Posyandu</h3>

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
                        <td class="center">
                            {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                        </td>
                        <td>{{ $item->jenis_kegiatan }}</td>
                        <td>{{ $item->lokasi }}</td>
                        <td class="center">{{ $item->anak_terdaftar }}</td>
                        <td class="center">{{ $item->anak_diperiksa }}</td>
                        <td class="center">{{ $item->anak_belum }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Tidak ada kegiatan Posyandu pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 3. DATA RISIKO --}}
    @elseif ($tab === 'data-risiko')

        @foreach (['Ibu Hamil' => 'Nama Ibu', 'Anak' => 'Nama Anak'] as $jenis => $labelNama)
            <h3>Data Risiko {{ $jenis }}</h3>

            <table class="risk-table">
                <thead>
                    <tr>
                        <th class="number">No</th>
                        <th class="name">{{ $labelNama }}</th>
                        <th class="region">Wilayah</th>
                        <th class="date">Tanggal</th>
                        <th class="status">Status</th>
                        <th class="attention">Status Perhatian</th>
                        <th class="reason">Alasan Perhatian</th>
                        <th class="impact">Dampak Jika Tidak Ditangani</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data->where('jenis', $jenis) as $item)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>{{ $item->nama }}</td>
                            <td>{{ $item->wilayah }}</td>
                            <td class="center">
                                {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                            </td>
                            <td>{{ $item->status }}</td>
                            <td>{{ $item->status_perhatian }}</td>
                            <td>{{ $item->alasan }}</td>
                            <td>{{ $item->dampak }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">Tidak ada data pemeriksaan {{ $jenis }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- 4. REKAP KEGIATAN --}}
    @elseif ($tab === 'rekap-pemeriksaan')

        <h3>Ringkasan Rekap Kegiatan</h3>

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
                        <td>{{ $item->bulan }}</td>
                        <td class="center">{{ $item->ibu }}</td>
                        <td class="center">{{ $item->anak }}</td>
                        <td class="center">{{ $item->kegiatan }}</td>
                        <td class="center">{{ $item->total }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @endif

    <div class="footer">
        SI-KIA | Sistem Informasi Kesehatan Ibu dan Anak
    </div>

</body>
</html>