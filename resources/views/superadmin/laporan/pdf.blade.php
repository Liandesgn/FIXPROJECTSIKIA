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

    <h3>A. Rekap Kesehatan Ibu Hamil</h3>

    <table>
        <thead>
            <tr>
                <th>Puskesmas</th>
                <th>Jumlah Ibu Hamil</th>
                <th>Risiko Rendah</th>
                <th>Risiko Sedang</th>
                <th>Risiko Tinggi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
                <tr>
                    <td>{{ $item->nama_puskesmas }}</td>
                    <td class="center">{{ number_format($item->ibu_hamil) }}</td>
                    <td class="center">{{ number_format($item->ibu_risiko_rendah) }}</td>
                    <td class="center">{{ number_format($item->ibu_risiko_sedang) }}</td>
                    <td class="center">{{ number_format($item->ibu_risiko_tinggi) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>B. Rekap Kesehatan Anak</h3>

    <table>
        <thead>
            <tr>
                <th rowspan="2">Puskesmas</th>
                <th rowspan="2">Jumlah Anak</th>
                <th colspan="3">Tingkat Risiko</th>
                <th colspan="4">Status Stunting</th>
            </tr>
            <tr>
                <th>Rendah</th>
                <th>Sedang</th>
                <th>Tinggi</th>
                <th>Normal</th>
                <th>Waspada</th>
                <th>Pendek</th>
                <th>Sangat Pendek</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
                <tr>
                    <td>{{ $item->nama_puskesmas }}</td>
                    <td class="center">{{ number_format($item->anak) }}</td>
                    <td class="center">{{ number_format($item->anak_risiko_rendah) }}</td>
                    <td class="center">{{ number_format($item->anak_risiko_sedang) }}</td>
                    <td class="center">{{ number_format($item->anak_risiko_tinggi) }}</td>
                    <td class="center">{{ $item->stunting_normal ?? '—' }}</td>
                    <td class="center">{{ $item->stunting_waspada ?? '—' }}</td>
                    <td class="center">{{ $item->stunting_pendek ?? '—' }}</td>
                    <td class="center">{{ $item->stunting_sangat_pendek ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>


{{-- 2. LAPORAN KEGIATAN --}}
@elseif ($tab === 'laporan-kegiatan')

    {{-- A. Pemeriksaan Ibu Hamil --}}
    <h3>A. Pemeriksaan Ibu Hamil</h3>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jenis Kegiatan</th>
                <th>Puskesmas</th>
                <th>Lokasi</th>
                <th>Ibu Hadir</th>
                <th>Ibu Tidak Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($jadwalPemeriksaanIbu as $item)
                <tr>
                    <td class="center">
                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                    </td>
                    <td>Pemeriksaan Ibu Hamil</td>
                    <td>{{ $item->nama_puskesmas ?? '-' }}</td>
                    <td>{{ $item->lokasi ?? '-' }}</td>
                    <td class="center">
                        {{ number_format($item->ibu_diperiksa_count ?? 0) }}
                    </td>
                    <td class="center">
                        {{ number_format($item->ibu_belum_diperiksa ?? 0) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">
                        Belum ada kegiatan pemeriksaan Ibu Hamil.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- B. Kegiatan Posyandu --}}
    <h3>B. Kegiatan Posyandu</h3>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jenis Kegiatan</th>
                <th>Posyandu</th>
                <th>Lokasi</th>
                <th>Anak Hadir</th>
                <th>Anak Tidak Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kegiatanPosyandu as $item)
                <tr>
                    <td class="center">
                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                    </td>
                    <td>Kegiatan Posyandu</td>
                    <td>{{ $item->nama_posyandu ?? '-' }}</td>
                    <td>{{ $item->lokasi ?? '-' }}</td>
                    <td class="center">
                        {{ number_format($item->pemeriksaan_count ?? 0) }}
                    </td>
                    <td class="center">
                        {{ number_format($item->anak_belum_diperiksa ?? 0) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">
                        Belum ada kegiatan Posyandu.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>


   
{{-- 3. DATA RISIKO --}}
@elseif ($tab === 'data-risiko')

    {{-- A. Data Risiko Ibu Hamil --}}
    <h3>A. Data Risiko Ibu Hamil</h3>

    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Puskesmas</th>
                <th>Kelurahan/Desa</th>
                <th>Risiko</th>
                <th>Pemeriksaan Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dataRisikoIbu as $item)
                <tr>
                    <td class="bold">{{ $item->nama }}</td>
                    <td>{{ $item->nama_puskesmas }}</td>
                    <td>{{ $item->kelurahan_desa }}</td>
                    <td>{{ $item->risiko }}</td>
                    <td class="center">
                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        Belum ada data risiko Ibu Hamil.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- B. Data Risiko Anak --}}
    <h3>B. Data Risiko Anak</h3>

    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Puskesmas</th>
                <th>Kelurahan/Desa</th>
                <th>Risiko</th>
                <th>Stunting</th>
                <th>Pemeriksaan Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dataRisikoAnak as $item)
                <tr>
                    <td class="bold">{{ $item->nama }}</td>
                    <td>{{ $item->nama_puskesmas }}</td>
                    <td>{{ $item->kelurahan_desa }}</td>
                    <td>{{ $item->risiko }}</td>
                    <td>{{ $item->stunting }}</td>
                    <td class="center">
                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center">
                        Belum ada data risiko Anak.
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
                    <td class="bold">{{ $item->bulan }}</td>
                    <td class="center">{{ number_format($item->pemeriksaan_ibu) }}</td>
                    <td class="center">{{ number_format($item->pemeriksaan_anak) }}</td>
                    <td class="center">{{ number_format($item->kegiatan_posyandu) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="center">Belum ada rekap kegiatan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endif


</body>
</html>