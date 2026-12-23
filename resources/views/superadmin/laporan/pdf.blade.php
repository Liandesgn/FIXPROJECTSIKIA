@php
    $fmtTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $angka      = fn ($v) => $v === null ? '—' : number_format((int) $v);
    $fmtWaktu   = fn ($w) => $w ? \Carbon\Carbon::parse($w)->format('H:i') : '-';
    $kelasRisiko = fn ($r) => in_array(strtolower((string) $r), ['tinggi', 'sangat pendek']) ? 'b-merah' : 'b-kuning';

    // Nama kecamatan yang menempel di nama Puskesmas dibuang, supaya tidak tampil dua kali.
    $tanpaKec = function ($nama, $kec = null) {
        $n = (string) $nama;
        $k = trim((string) $kec);

        if ($k !== '') {
            $n = preg_replace('/\s*(?:[\(\-–,]\s*|kec(?:amatan)?\.?\s+)' . preg_quote($k, '/') . '\)?\s*$/iu', '', $n);
        }

        $n = preg_replace('/\s*[\(\-–,]\s*kec(?:amatan)?\.?\s+[^)]*\)?\s*$/iu', '', $n);

        return trim($n) !== '' ? trim($n) : (string) $nama;
    };

    // Tabel 1: Ibu Hamil
    $kolomIbu = [
        'Total Ibu Hamil' => 'ibu_total_diperiksa',
        'Risiko Rendah'   => 'ibu_risiko_rendah',
        'Risiko Sedang'   => 'ibu_risiko_sedang',
        'Risiko Tinggi'   => 'ibu_risiko_tinggi',
    ];

    // Tabel 2: Anak (risiko + stunting)
    $kolomAnak = [
        'Total Anak'       => 'anak_total_diperiksa',
        'Risiko Rendah'    => 'anak_risiko_rendah',
        'Risiko Sedang'    => 'anak_risiko_sedang',
        'Risiko Tinggi'    => 'anak_risiko_tinggi',
        'Stunting Normal'  => 'stunting_normal',
        'Normal (Waspada)' => 'stunting_waspada',
        'Pendek'           => 'stunting_pendek',
        'Sangat Pendek'    => 'stunting_sangat_pendek',
    ];

    $tabelRekap = [
        'Tabel Rekap Risiko Ibu Hamil'               => $kolomIbu,
        'Tabel Rekap Risiko Anak dan Status Stunting' => $kolomAnak,
    ];

    $judulPdf = 'Laporan ' . $judul;
    $metaPdf  = [
        ['Periode', $periode ?: 'Semua Periode'],
        ['Puskesmas', $tanpaKec($namaPuskesmas)],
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

        .b-merah  { background: #FDECEC; color: #A94444; font-weight: bold; }
        .b-kuning { background: #FEF4DC; color: #8F6410; font-weight: bold; }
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

    {{-- ===== 1. REKAP KESEHATAN ===== --}}
    @if ($tab === 'rekap-kesehatan')

        @foreach ($tabelRekap as $judulTabel => $kolom)
            <h2 class="bar">{{ $judulTabel }}</h2>

            <table>
                <thead>
                    <tr>
                        <th>Kecamatan</th>
                        <th>Puskesmas</th>
                        @foreach ($kolom as $namaKolom => $properti)
                            <th>{{ $namaKolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td>{{ $item->nama_kecamatan ?? '-' }}</td>
                            <td class="bold">{{ $tanpaKec($item->nama_puskesmas, $item->nama_kecamatan ?? null) }}</td>
                            @foreach ($kolom as $properti)
                                <td class="center">{{ $angka($item->{$properti} ?? null) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($kolom) + 2 }}" class="empty">Belum ada data rekap.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

    {{-- ===== 2. LAPORAN KEGIATAN ===== --}}
    @elseif ($tab === 'laporan-kegiatan')

        <h2 class="bar">Tabel Kegiatan Pemeriksaan Ibu Hamil</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Lokasi</th>
                    <th>Ibu Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalPemeriksaanIbu as $item)
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="bold">{{ $tanpaKec($item->nama_puskesmas ?? '-', $item->nama_kecamatan ?? null) }}</td>
                        <td>{{ $item->nama_kecamatan ?? '-' }}</td>
                        <td>{{ $item->lokasi ?? '-' }}</td>
                        <td class="center pink">{{ number_format($item->ibu_diperiksa_count ?? 0) }}</td>
                        <td class="center merah">{{ number_format($item->ibu_belum_diperiksa ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada jadwal pemeriksaan Ibu Hamil.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 class="bar">Tabel Kegiatan Pemeriksaan Anak (Posyandu)</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Waktu</th>
                    <th>Jenis Kegiatan</th>
                    <th>Puskesmas</th>
                    <th>Posyandu</th>
                    <th>Lokasi</th>
                    <th>Total Ibu Hamil</th>
                    <th>Total Anak</th>
                    <th>Anak Diperiksa</th>
                    <th>Belum Diperiksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kegiatanPosyandu as $item)
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="center">{{ $fmtWaktu($item->waktu ?? null) }}</td>
                        <td class="bold">{{ $item->jenis_kegiatan ?? '-' }}</td>
                        <td>{{ $tanpaKec($item->nama_puskesmas ?? '-', $item->nama_kecamatan ?? null) }}</td>
                        <td>{{ $item->nama_posyandu ?? '-' }}</td>
                        <td>{{ $item->lokasi ?? '-' }}</td>
                        <td class="center">{{ number_format($item->total_ibu_hamil ?? 0) }}</td>
                        <td class="center">{{ number_format($item->total_anak ?? 0) }}</td>
                        <td class="center pink">{{ number_format($item->pemeriksaan_count ?? 0) }}</td>
                        <td class="center merah">{{ number_format($item->anak_belum_diperiksa ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">Belum ada kegiatan pemeriksaan Anak (Posyandu).</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- ===== 3. DATA RISIKO ===== --}}
    @elseif ($tab === 'data-risiko')

        <h2 class="bar">Tabel Data Risiko Ibu Hamil</h2>
        <table style="table-layout: fixed;">
            <thead>
                <tr>
                    <th style="width: 7%;">Tanggal Periksa</th>
                    <th style="width: 11%;">Nama Ibu</th>
                    <th style="width: 10%;">Puskesmas</th>
                    <th style="width: 12%;">Kelurahan/Desa, RW, RT</th>
                    <th style="width: 7%;">Status Risiko</th>
                    <th style="width: 8%;">Status Perhatian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataRisikoIbu as $item)
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="bold">{{ $item->nama }}</td>
                        <td>{{ $tanpaKec($item->nama_puskesmas, $item->nama_kecamatan ?? null) }}<br><span style="color:#9A8190">Kec. {{ $item->nama_kecamatan ?? '-' }}</span></td>
                        <td>{{ $item->kelurahan_desa }}</td>
                        <td class="center {{ $kelasRisiko($item->risiko) }}">{{ $item->risiko }}</td>
                        <td class="center b-kuning">{{ $item->status_perhatian ?? 'Perlu Perhatian' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada data risiko Ibu Hamil.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 class="bar">Tabel Data Risiko Anak</h2>
        <table style="table-layout: fixed;">
            <thead>
                <tr>
                    <th style="width: 7%;">Tanggal Periksa</th>
                    <th style="width: 10%;">Nama Anak</th>
                    <th style="width: 10%;">Puskesmas</th>
                    <th style="width: 11%;">Wilayah Posyandu</th>
                    <th style="width: 6%;">Status Risiko</th>
                    <th style="width: 7%;">Status Stunting</th>
                    <th style="width: 8%;">Status Perhatian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataRisikoAnak as $item)
                    @php $perluPerhatian = in_array(strtolower((string) $item->risiko), ['sedang', 'tinggi']); @endphp
                    <tr>
                        <td class="center">{{ $fmtTanggal($item->tanggal) }}</td>
                        <td class="bold">{{ $item->nama }}</td>
                        <td>{{ $tanpaKec($item->nama_puskesmas, $item->nama_kecamatan ?? null) }}<br><span style="color:#9A8190">Kec. {{ $item->nama_kecamatan ?? '-' }}</span></td>
                        <td>{{ $item->kelurahan_desa }}@if (! empty($item->posyandu)) <br>{{ $item->posyandu }}@endif</td>
                        <td class="center {{ $kelasRisiko($item->risiko) }}">{{ $item->risiko }}</td>
                        <td class="center">{{ $item->stunting ?? '-' }}</td>
                        <td class="center {{ $perluPerhatian ? 'b-kuning' : '' }}">{{ $perluPerhatian ? ($item->status_perhatian ?? 'Perlu Perhatian') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Belum ada data risiko Anak.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- ===== 4. REKAP KEGIATAN ===== --}}
    @elseif ($tab === 'rekap-kegiatan')

        <h2 class="bar">Tabel Rekap Kegiatan</h2>
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Puskesmas</th>
                    <th>Kecamatan</th>
                    <th>Pemeriksaan Ibu Hamil</th>
                    <th>Pemeriksaan Anak</th>
                    <th>Kegiatan Posyandu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td class="center">{{ $item->bulan }}</td>
                        <td class="bold">{{ $tanpaKec($item->nama_puskesmas ?? '-', $item->nama_kecamatan ?? null) }}</td>
                        <td>{{ $item->nama_kecamatan ?? '-' }}</td>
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

    <div class="footer">SI-KIA | Sistem Monitoring Kesehatan Ibu &amp; Anak</div>
</body>
</html>