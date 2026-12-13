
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
        }

        h3 {
            margin: 18px 0 7px;
            color: #542D3D;
            font-size: 11px;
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

        th, td {
            border: 1px solid #E99AB7;
            padding: 7px;
            vertical-align: middle;
        }

        th {
            background: #FCE7F0;
            color: #542D3D;
            text-align: center;
        }

        tbody tr:nth-child(even) td {
            background: #FFF8FA;
        }

        td.center {
            text-align: center;
        }

        .summary td {
            font-weight: bold;
            font-size: 13px;
            text-align: center;
        }

        .empty {
            text-align: center;
            padding: 12px;
        }

        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 8px;
            color: #777;
        }
    </style>
</head>

<body>

    <h2>LAPORAN {{ strtoupper($judul) }}</h2>

    <p>
        Periode: {{ $periode }}
        |
        Wilayah: {{ $namaWilayah }}
    </p>

    {{-- =====================================================
         1. REKAP KESEHATAN
    ====================================================== --}}

    @if ($tab === 'rekap-kesehatan')

        @php
            $baris = collect($data);

            $jumlahIbuHamil = $baris->sum('ibu_hamil');
            $jumlahAnak = $baris->sum('anak');
            $jumlahPerhatian = $baris->sum(function ($item) {
                return $item->risiko
                    ?? $item->perlu_perhatian
                    ?? 0;
            });
        @endphp

        <h3>Ringkasan Kesehatan Wilayah</h3>

        <table class="summary">
            <thead>
                <tr>
                    <th>Ibu Hamil</th>
                    <th>Anak Terdaftar</th>
                    <th>Perlu Perhatian</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>{{ $jumlahIbuHamil }}</td>
                    <td>{{ $jumlahAnak }}</td>
                    <td>{{ $jumlahPerhatian }}</td>
                </tr>
            </tbody>
        </table>

        <h3>Rekap Kesehatan per Wilayah</h3>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kelurahan / Desa</th>
                    <th>Ibu Hamil</th>
                    <th>Anak</th>
                    <th>Diperiksa</th>
                    <th>Perlu Perhatian</th>
                    <th>Persentase</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $item->wilayah ?? $item->nama_wilayah ?? '-' }}</td>
                        <td class="center">{{ $item->ibu_hamil ?? 0 }}</td>
                        <td class="center">{{ $item->anak ?? 0 }}</td>
                        <td class="center">{{ $item->diperiksa ?? 0 }}</td>
                        <td class="center">
                            {{ $item->risiko ?? $item->perlu_perhatian ?? 0 }}
                        </td>
                        <td class="center">
                            {{ $item->persentase ?? 0 }}%
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @isset($grafikStatus)
            <h3>Status Pemeriksaan Ibu dan Anak</h3>

            <table>
                <thead>
                    <tr>
                        <th>Kelompok</th>
                        <th>Normal</th>
                        <th>Perlu Perhatian</th>
                        <th>Total</th>
                        <th>Normal (%)</th>
                    </tr>
                </thead>

                <tbody>
                    @php
                        $status = [
                            [
                                'Ibu Hamil',
                                (int) ($grafikStatus['ibu_normal'] ?? 0),
                                (int) ($grafikStatus['ibu_perhatian'] ?? 0),
                            ],
                            [
                                'Anak',
                                (int) ($grafikStatus['anak_normal'] ?? 0),
                                (int) ($grafikStatus['anak_perhatian'] ?? 0),
                            ],
                        ];
                    @endphp

                    @foreach ($status as [$kelompok, $normal, $perhatian])
                        @php
                            $total = $normal + $perhatian;
                        @endphp

                        <tr>
                            <td>{{ $kelompok }}</td>
                            <td class="center">{{ $normal }}</td>
                            <td class="center">{{ $perhatian }}</td>
                            <td class="center">{{ $total }}</td>
                            <td class="center">
                                {{ $total > 0 ? round(($normal / $total) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endisset

    {{-- =====================================================
         2. KEGIATAN POSYANDU
    ====================================================== --}}

    @elseif ($tab === 'kegiatan-posyandu')

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Jenis Kegiatan</th>
                    <th>Lokasi</th>
                    <th>Anak Diperiksa</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>

                        <td>
                            {{ $item->tanggal
                                ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                : '-' }}
                        </td>

                        <td>{{ $item->jenis_kegiatan ?? '-' }}</td>

                        <td>{{ $item->lokasi ?? '-' }}</td>

                        <td class="center">
                            {{ $item->pemeriksaan_count
                                ?? $item->anak_diperiksa
                                ?? 0 }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- =====================================================
         3. DATA RISIKO
    ====================================================== --}}

    @elseif ($tab === 'data-risiko')

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Wilayah</th>
                    <th>Tanggal Pemeriksaan</th>
                    <th>Indikator</th>
                    <th>Penanda Risiko</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($data as $item)
                    @php
                        $penanda = $item->penanda ?? [];

                        $penanda = $penanda instanceof \Illuminate\Support\Collection
                            ? $penanda->all()
                            : \Illuminate\Support\Arr::wrap($penanda);
                    @endphp

                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $item->nama ?? '-' }}</td>
                        <td>{{ $item->jenis ?? '-' }}</td>
                        <td>{{ $item->wilayah ?? '-' }}</td>

                        <td>
                            {{ $item->tanggal
                                ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y')
                                : '-' }}
                        </td>

                        <td>{{ $item->indikator ?? '-' }}</td>

                        <td>
                            {{ implode(', ', array_filter($penanda)) ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    {{-- =====================================================
         4. REKAP PEMERIKSAAN
    ====================================================== --}}

    @elseif ($tab === 'rekap-pemeriksaan')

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
                @forelse ($data as $item)
                    <tr>
                        <td>{{ $item->bulan ?? '-' }}</td>

                        <td class="center">
                            {{ $item->ibu ?? $item->pemeriksaan_ibu ?? 0 }}
                        </td>

                        <td class="center">
                            {{ $item->anak ?? $item->pemeriksaan_anak ?? 0 }}
                        </td>

                        <td class="center">
                            {{ $item->kegiatan ?? $item->kegiatan_posyandu ?? 0 }}
                        </td>

                        <td class="center">
                            {{ $item->total
                                ?? (($item->ibu ?? 0) + ($item->anak ?? 0)) }}
                        </td>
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
