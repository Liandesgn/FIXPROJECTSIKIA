@php
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $bagian = [];
    $rapi = fn ($t) => is_string($t)
        ? preg_replace('/\b(Puskesmas|Kecamatan|Kelurahan|Desa|Posyandu|RW)(?:\s+\1\b)+/iu', '$1', $t)
        : $t;

    if ($tab === 'rekap-kesehatan') {
        $rekap = collect($rekapWilayah);
        $angka = fn ($r, $f) => (int) ($r->{$f} ?? 0);
        foreach ([
            'Tabel Rekap Risiko Ibu Hamil' => ['Rendah' => 'ibu_rendah', 'Sedang' => 'ibu_sedang', 'Tinggi' => 'ibu_tinggi'],
            'Tabel Rekap Risiko Anak' => ['Rendah' => 'anak_rendah', 'Sedang' => 'anak_sedang', 'Tinggi' => 'anak_tinggi'],
            'Tabel Rekap Status Stunting Anak' => ['Normal' => 'stunting_normal', 'Waspada' => 'stunting_waspada', 'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek'],
        ] as $nama => $kolom) {
            $untukIbu = str_contains($nama, 'Ibu');
            $bagian[] = [$nama, array_merge([$untukIbu ? 'Kelurahan/Desa' : 'Posyandu', 'Total diperiksa'], array_keys($kolom)), ($untukIbu ? collect([$rekapIbu]) : $rekap)->map(function ($r) use ($kolom, $angka) {
                $isi = array_map(fn ($f) => $angka($r, $f), array_values($kolom));

                return array_merge([$r->nama_wilayah, array_sum($isi)], $isi);
            })];
        }
    } elseif ($tab === 'data-risiko') {
        foreach (['Ibu Hamil' => $ibuRisiko, 'Anak' => $anakRisiko] as $nama => $daftar) {
            $kepala = ['Tanggal', 'Nama', 'Kelurahan/Desa', 'Posyandu', 'Risiko', 'Stunting', 'Indikator'];
            $baris = collect($daftar)->map(fn ($r) => [$tgl($r->tanggal), $r->nama, $r->wilayah, $r->posyandu, $r->risiko, $r->stunting, $r->indikator]);

            // Ibu hamil: per desa, tanpa kolom Posyandu dan Stunting.
            if ($nama === 'Ibu Hamil') {
                $kepala = ['Tanggal', 'Nama', 'Kelurahan/Desa', 'Risiko', 'Indikator'];
                $baris = collect($daftar)->map(fn ($r) => [$tgl($r->tanggal), $r->nama, $r->wilayah, $r->risiko, $r->indikator]);
            }

            $bagian[] = ['Tabel Data Risiko ' . $nama, $kepala, $baris];
        }
    } elseif ($tab === 'kegiatan-posyandu') {
        $bagian[] = ['Tabel Kegiatan Posyandu', ['Tanggal', 'Jenis', 'Posyandu', 'Lokasi', 'Anak diperiksa', 'Belum'],
            collect($kegiatanPosyandu)->map(fn ($r) => [$tgl($r->tanggal), $r->jenis_kegiatan, $r->posyandu, $r->lokasi, $r->anak_diperiksa, $r->anak_belum_diperiksa])];
    } else {
        $bulan = collect($rekapPemeriksaan);
        $kolom = ['pemeriksaan_ibu', 'pemeriksaan_anak', 'kegiatan_posyandu', 'total_pemeriksaan'];
        $baris = $bulan->map(fn ($r) => array_merge([$r->bulan], array_map(fn ($f) => $r->{$f}, $kolom)));
        $baris->push(array_merge(['Total'], array_map(fn ($f) => $bulan->sum($f), $kolom)));
        $bagian[] = ['Tabel Rekap Kegiatan', ['Bulan', 'Pemeriksaan Ibu Hamil', 'Pemeriksaan Anak', 'Kegiatan Posyandu', 'Total Pemeriksaan'], $baris];
    }

    $meta = ['Periode' => $periodeLabel, 'Desa' => $namaDesa, 'RW' => preg_match('/\d+/', $namaPosyandu, $m) ? $m[0] : 'Semua RW'];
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