<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>

    <style>
        @page {
            margin: 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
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

        p {
            text-align: center;
            margin: 4px 0 18px;
            color: #542D3D;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        th,
        td {
            border: 1px solid #E99AB7;
            padding: 8px;
            vertical-align: middle;
        }

        th {
            background: #FCE7F0;
            color: #542D3D;
            text-align: center;
            font-weight: bold;
        }

        tbody tr:nth-child(even) td {
            background: #FFF8FA;
        }

        td.center {
            text-align: center;
        }

        td.bold {
            font-weight: bold;
            color: #542D3D;
        }

        .ringkasan {
            width: 100%;
            margin-bottom: 18px;
        }

        .ringkasan td {
            width: 25%;
            text-align: center;
            background: #FFF8FA;
        }

        .ringkasan .label {
            display: block;
            color: #542D3D;
            font-size: 9px;
            margin-bottom: 6px;
        }

        .ringkasan .angka {
            display: block;
            color: #C9517E;
            font-size: 19px;
            font-weight: bold;
        }

        .info {
            margin-bottom: 18px;
            padding: 9px;
            border: 1px solid #E99AB7;
            background: #FFF8FA;
            color: #542D3D;
            text-align: left;
        }
    </style>
</head>

<body>

    <h2>LAPORAN {{ strtoupper($judul) }}</h2>

    <p>
        Periode: {{ $periode }}
        |
        Puskesmas: {{ $namaPuskesmas }}
    </p>

    {{-- 1. REKAP KESEHATAN --}}
    @if ($tab === 'rekap-kesehatan')

        <table class="ringkasan">
            <tbody>
                <tr>
                    <td>
                        <span class="label">Ibu Hamil</span>
                        <span class="angka">
                            {{ number_format($ringkasan['ibu_hamil'] ?? 0) }}
                        </span>
                    </td>

                    <td>
                        <span class="label">Anak</span>
                        <span class="angka">
                            {{ number_format($ringkasan['anak'] ?? 0) }}
                        </span>
                    </td>

                    <td>
                        <span class="label">Ibu Risiko Tinggi</span>
                        <span class="angka">
                            {{ number_format($ringkasan['ibu_risiko_tinggi'] ?? 0) }}
                        </span>
                    </td>

                    <td>
                        <span class="label">Anak Stunting</span>
                        <span class="angka">
                            {{ isset($ringkasan['anak_stunting'])
                                ? number_format($ringkasan['anak_stunting'])
                                : '—' }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>

        <h3>Rekap per Puskesmas</h3>

        <table>
            <thead>
                <tr>
                    <th>Puskesmas</th>
                    <th>Ibu Hamil</th>
                    <th>Anak</th>
                    <th>Risiko Rendah</th>
                    <th>Risiko Sedang</th>
                    <th>Risiko Tinggi</th>
                    <th>Stunting</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="bold">
                            {{ $item->nama_puskesmas }}
                        </td>

                        <td class="center">
                            {{ number_format($item->ibu_hamil) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->anak) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->risiko_rendah) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->risiko_sedang) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->risiko_tinggi) }}
                        </td>

                        <td class="center">
                            {{ $item->anak_stunting !== null
                                ? number_format($item->anak_stunting)
                                : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center">
                            Belum ada data.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 2. LAPORAN KEGIATAN --}}
    @elseif ($tab === 'laporan-kegiatan')

        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis Kegiatan</th>
                    <th>Puskesmas</th>
                    <th>Posyandu</th>
                    <th>Lokasi</th>
                    <th>Anak Diperiksa</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="center">
                            {{ $item->tanggal
                                ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                : '-' }}
                        </td>

                        <td>{{ $item->jenis_kegiatan ?? '-' }}</td>

                        <td>{{ $item->nama_puskesmas ?? '-' }}</td>

                        <td>{{ $item->nama_posyandu ?? '-' }}</td>

                        <td>{{ $item->lokasi ?? '-' }}</td>

                        <td class="center">
                            {{ number_format($item->pemeriksaan_count ?? 0) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="center">
                            Belum ada data kegiatan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 3. DATA RISIKO --}}
    @elseif ($tab === 'data-risiko')

        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Puskesmas</th>
                    <th>Kelurahan/Desa</th>
                    <th>Risiko</th>
                    <th>Stunting</th>
                    <th>Pemeriksaan Terakhir</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="bold">
                            {{ $item->nama }}
                        </td>

                        <td>{{ $item->jenis }}</td>

                        <td>{{ $item->nama_puskesmas }}</td>

                        <td>{{ $item->kelurahan_desa }}</td>

                        <td>{{ $item->risiko }}</td>

                        <td>{{ $item->stunting }}</td>

                        <td class="center">
                            {{ $item->tanggal
                                ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center">
                            Belum ada data risiko.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- 4. REKAP KEGIATAN --}}
    @elseif ($tab === 'rekap-kegiatan')

        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Pemeriksaan Ibu Hamil</th>
                    <th>Pemeriksaan Anak</th>
                    <th>Kegiatan Posyandu</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="bold">
                            {{ $item->bulan }}
                        </td>

                        <td class="center">
                            {{ number_format($item->pemeriksaan_ibu) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->pemeriksaan_anak) }}
                        </td>

                        <td class="center">
                            {{ number_format($item->kegiatan_posyandu) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center">
                            Belum ada rekap kegiatan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @endif

</body>
</html>