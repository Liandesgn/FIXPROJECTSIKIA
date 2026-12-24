@php
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $bagian = [];
    // Hapus kata yang tertulis dobel, mis. "Kecamatan Kecamatan"
    $rapi = fn ($t) => is_string($t)
        ? preg_replace('/\b(Puskesmas|Kecamatan|Kelurahan|Desa|Posyandu|RW)(?:\s+\1\b)+/iu', '$1', $t)
        : $t;

    $pkm = fn ($r) => [$r->nama_puskesmas ?? '-', $r->nama_kecamatan ?? '-'];

    if ($tab === 'rekap-kesehatan') {
        foreach ([
            'Tabel Rekap Risiko Ibu Hamil' => ['ibu_total_diperiksa', ['Rendah' => 'ibu_risiko_rendah', 'Sedang' => 'ibu_risiko_sedang', 'Tinggi' => 'ibu_risiko_tinggi']],
            'Tabel Rekap Risiko Anak' => ['anak_total_diperiksa', ['Rendah' => 'anak_risiko_rendah', 'Sedang' => 'anak_risiko_sedang', 'Tinggi' => 'anak_risiko_tinggi']],
            'Tabel Rekap Status Stunting Anak' => ['stunting_total_diperiksa', ['Normal' => 'stunting_normal', 'Waspada' => 'stunting_waspada', 'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek']],
        ] as $nama => [$total, $kolom]) {
            $bagian[] = [$nama, array_merge(['Puskesmas', 'Kecamatan', 'Total diperiksa'], array_keys($kolom)),
                collect($data)->map(fn ($r) => array_merge($pkm($r), [$r->{$total}], array_map(fn ($f) => $r->{$f}, array_values($kolom))))];
        }
    } elseif ($tab === 'laporan-kegiatan') {
        $bagian[] = ['Tabel Kegiatan Pemeriksaan Ibu Hamil', ['Tanggal', 'Puskesmas', 'Kecamatan', 'Wilayah', 'Lokasi', 'Total', 'Diperiksa', 'Belum'],
            collect($jadwalPemeriksaanIbu)->map(fn ($r) => array_merge([$tgl($r->tanggal)], $pkm($r), [collect([$r->kelurahan_desa ?? null, $r->nama_wilayah])->filter()->unique()->implode(', '), $r->lokasi, $r->total_ibu_hamil, $r->ibu_diperiksa_count, $r->ibu_belum_diperiksa]))];
        $bagian[] = ['Tabel Kegiatan Pemeriksaan Anak (Posyandu)', ['Tanggal', 'Puskesmas', 'Kecamatan', 'Posyandu', 'Lokasi', 'Total', 'Diperiksa', 'Belum'],
            collect($kegiatanPosyandu)->map(fn ($r) => array_merge([$tgl($r->tanggal)], $pkm($r), [$r->nama_posyandu, $r->lokasi, $r->total_anak, $r->pemeriksaan_count, $r->anak_belum_diperiksa]))];
    } elseif ($tab === 'data-risiko') {
        foreach (['Ibu Hamil' => $dataRisikoIbu, 'Anak' => $dataRisikoAnak] as $nama => $daftar) {
            $bagian[] = ['Tabel Data Risiko ' . $nama, ['Tanggal', 'Nama', 'Puskesmas', 'Kecamatan', 'Kelurahan/Desa', ...($nama === 'Anak' ? ['Risiko', 'Stunting'] : ['Risiko'])],
                collect($daftar)->map(fn ($r) => array_merge([$tgl($r->tanggal), $r->nama], $pkm($r), [$r->kelurahan_desa, $r->risiko, ...($nama === 'Anak' ? [$r->stunting] : [])]))];
        }
    } else {
        $bagian[] = ['Tabel Rekap Kegiatan', ['Puskesmas', 'Kecamatan', 'Bulan', 'Pemeriksaan Ibu Hamil', 'Pemeriksaan Anak', 'Kegiatan Posyandu'],
            collect($data)->map(fn ($r) => array_merge($pkm($r), [$r->bulan, $r->pemeriksaan_ibu, $r->pemeriksaan_anak, $r->kegiatan_posyandu]))];
    }

    $meta = ['Periode' => $periode, 'Puskesmas' => $namaPuskesmas];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ preg_replace('/^(?:Laporan\s+)+/i', '', $judul) }}</title>
    <style>
        @page { size: A4 landscape; margin: 34px 40px 48px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.4; color: #2E262B; }
        .kop { text-align: center; padding-bottom: 9px; border-bottom: 2px solid #8E2059; }
        .brand { font-size: 9px; color: #8E2059; }
        h1 { margin: 3px 0 0; font-size: 16px; color: #2E262B; }
        table.meta { margin-top: 10px; border-collapse: collapse; }
        table.meta td { padding: 1px 0; font-size: 9.5px; vertical-align: top; }
        table.meta td.label { width: 70px; color: #6B5A63; }
        table.meta td.titik { width: 10px; color: #6B5A63; }
        h2 { margin: 18px 0 6px; font-size: 10.5px; color: #8E2059; page-break-after: avoid; }
        table.data { width: 100%; border-collapse: collapse; }
        .data th, .data td { border: 0.6px solid #B9A7B0; padding: 5px 7px; word-wrap: break-word; }
        .data th { background: #F9E3EC; color: #2E262B; font-weight: bold; text-align: center; vertical-align: middle; }
        .data td { text-align: left; vertical-align: top; }
        .data td.angka, .data td.no { text-align: center; }
        .data th.no { width: 24px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; padding-top: 4px; border-top: 0.6px solid #B9A7B0; text-align: right; font-size: 8px; color: #6B5A63; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="brand">SI-KIA | Sistem Monitoring Kesehatan Ibu &amp; Anak</div>
        <h1>Laporan {{ preg_replace('/^(?:Laporan\s+)+/i', '', $judul) }}</h1>
    </div>

    <table class="meta">
        @foreach ($meta as $k => $v)
            <tr>
                <td class="label">{{ $k }}</td>
                <td class="titik">:</td>
                <td><strong>{{ preg_replace('/^(?:' . preg_quote($k, '/') . '\s+)+/iu', '', $rapi((string) $v)) }}</strong></td>
            </tr>
        @endforeach
    </table>

    @foreach ($bagian as [$judulTabel, $kepala, $baris])
        <h2 class="{{ str_contains($judulTabel, 'Anak') && ! str_contains($judulTabel, 'Ibu') ? 'anak' : '' }}">{{ $judulTabel }}</h2>
        @php $anak = str_contains($judulTabel, 'Anak') && ! str_contains($judulTabel, 'Ibu'); @endphp
        <table class="data {{ $anak ? 'anak' : '' }}">
            <thead><tr>@foreach ($kepala as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($baris as $kolom)
                    <tr>@foreach ($kolom as $isi)<td class="{{ is_numeric($isi) ? 'angka' : '' }}">{{ $rapi($isi ?? '-') }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($kepala) }}">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <div class="footer">SI-KIA | Dicetak {{ now()->translatedFormat('d F Y') }}</div>
</body>
</html>