<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>

    <style>
        @page { margin: 25px; }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #333;
        }

        h2 {
            text-align: center;
            margin-bottom: 5px;
            color: #C9517E;
            letter-spacing: 1px;
            font-size: 17px;
        }

        h3 {
            margin: 20px 0 8px;
            color: #542D3D;
            font-size: 12px;
        }

        p.sub {
            text-align: center;
            margin: 4px 0 18px;
            color: #542D3D;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th, td {
            border: 1px solid #E99AB7;
            padding: 6px;
            vertical-align: middle;
        }

        th {
            background: #FCE7F0;
            color: #542D3D;
            text-align: center;
            font-weight: bold;
        }

        tbody tr:nth-child(even) td { background: #FFF8FA; }

        td.center { text-align: center; }
        td.bold { font-weight: bold; color: #542D3D; }

        .badge-kuning { background: #FEF9C3; color: #A16207; font-weight: bold; }
        .badge-merah  { background: #FEE2E2; color: #B91C1C; font-weight: bold; }
        .merah  { color: #DC2626; font-weight: bold; }
        .pink   { color: #C9517E; font-weight: bold; }
    </style>
</head>

<body>

@php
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
@endphp

    <h2>LAPORAN {{ strtoupper($judul) }}</h2>

    <p class="sub">
        Periode: {{ $periode }} | Puskesmas: {{ $namaPuskesmas }}
    </p>

    {{-- 1. REKAP KESEHATAN --}}
    @if ($tab === 'rekap-kesehatan')

        @foreach ([$rekapIbu, $rekapAnak, $rekapStunting] as $rekap)
            <h3>{{ $rekap['judul'] }}</h3>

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
                            <td colspan="{{ 3 + count($rekap['kategori']) }}" class="center">
                                Belum ada data rekap.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- 2. LAPORAN KEGIATAN --}}
    @elseif ($tab === 'laporan-kegiatan')

        <h3>Daftar Kegiatan Pemeriksaan Ibu Hamil</h3>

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
                    <tr>
                        <td colspan="8" class="center">Belum ada jadwal pemeriksaan Ibu Hamil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3>Daftar Kegiatan Pemeriksaan Anak (Posyandu)</h3>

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
                    <tr>
                        <td colspan="7" class="center">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 3. DATA RISIKO --}}
    @elseif ($tab === 'data-risiko')

        <h3>Data Risiko Ibu Hamil</h3>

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
                        <td class="center {{ strtolower($item->risiko) === 'tinggi' ? 'badge-merah' : 'badge-kuning' }}">
                            {{ $item->risiko }}
                        </td>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center">Belum ada data risiko Ibu Hamil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3>Data Risiko Anak</h3>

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
                        <td class="center {{ $risiko === 'tinggi' ? 'badge-merah' : 'badge-kuning' }}">
                            {{ $item->risiko }}
                        </td>
                        <td class="center {{ $perluPerhatian ? 'badge-kuning' : '' }}">
                            {{ $perluPerhatian ? 'Perlu Perhatian' : '-' }}
                        </td>
                        <td class="center">{{ $item->stunting ?? '-' }}</td>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="center">Belum ada data risiko Anak.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 4. REKAP KEGIATAN --}}
    @elseif ($tab === 'rekap-kegiatan')

        <h3>Rekap Kegiatan</h3>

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
                    <tr>
                        <td colspan="6" class="center">Belum ada rekap kegiatan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @endif

</body>
</html>