@php
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $bagian = [];
    $rapi = fn ($t) => is_string($t)
        ? preg_replace('/\b(Puskesmas|Kecamatan|Kelurahan|Desa|Posyandu|RW)(?:\s+\1\b)+/iu', '$1', $t)
        : $t;

    if ($tab === 'rekap-kesehatan') {
        $rekap = collect($data);
        $angka = fn ($r, $f) => (int) ($r->{$f} ?? 0);
        foreach ([
            'Tabel Rekap Risiko Ibu Hamil' => ['Rendah' => 'ibu_rendah', 'Sedang' => 'ibu_sedang', 'Tinggi' => 'ibu_tinggi'],
            'Tabel Rekap Risiko Anak' => ['Rendah' => 'anak_rendah', 'Sedang' => 'anak_sedang', 'Tinggi' => 'anak_tinggi'],
            'Tabel Rekap Status Stunting Anak' => ['Normal' => 'stunting_normal', 'Waspada' => 'stunting_waspada', 'Pendek' => 'stunting_pendek', 'Sangat Pendek' => 'stunting_sangat_pendek'],
        ] as $nama => $kolom) {
            $bagian[] = [$nama, array_merge(['Kelurahan/Desa', 'Total diperiksa'], array_keys($kolom)), $rekap->map(function ($r) use ($kolom, $angka) {
                $isi = array_map(fn ($f) => $angka($r, $f), array_values($kolom));

                return array_merge([$r->nama_wilayah, array_sum($isi)], $isi);
            })];
        }
    } elseif ($tab === 'kegiatan-posyandu') {
        foreach (['Ibu Hamil' => [$semuaKegiatanIbu, 'ibu'], 'Anak (Posyandu)' => [$semuaKegiatanAnak, 'anak']] as $nama => [$daftar, $p]) {
            $bagian[] = ['Tabel Kegiatan Pemeriksaan ' . $nama, $p === 'ibu' ? ['Tanggal', 'Kelurahan/Desa', 'Lokasi', 'Diperiksa', 'Belum'] : ['Tanggal', 'Kelurahan/Desa', 'Posyandu', 'Lokasi', 'Diperiksa', 'Belum'],
                collect($daftar)->map(fn ($r) => [$tgl($r->tanggal), $r->kelurahan, ...($p === 'anak' ? [$r->posyandu] : []), $r->lokasi, $r->{$p . '_diperiksa'}, $r->{$p . '_belum'}])];
        }
    } elseif ($tab === 'data-risiko') {
        foreach (['Ibu Hamil' => 'Ibu hamil', 'Anak' => 'Anak'] as $nama => $jenis) {
            $bagian[] = ['Tabel Data Risiko ' . $nama, ['Tanggal', 'Nama', 'Kelurahan/Desa', ...($jenis === 'Anak' ? ['Risiko', 'Stunting'] : ['Risiko']), 'Alasan', 'Dampak jika tidak ditangani'],
                collect($semuaRisiko)->where('jenis', $jenis)->map(fn ($r) => [$tgl($r->tanggal), $r->nama, $r->wilayah, $r->risiko, ...($jenis === 'Anak' ? [$r->stunting] : []), $r->alasan, $r->dampak])];
        }
    } else {
        $bagian[] = ['Tabel Rekap Kegiatan', ['Kelurahan/Desa', 'Bulan', 'Pemeriksaan Ibu Hamil', 'Pemeriksaan Anak', 'Kegiatan Posyandu'],
            collect($rekapPemeriksaan)->map(fn ($r) => [$r->nama_wilayah, $r->bulan, $r->pemeriksaan_ibu, $r->pemeriksaan_anak, $r->kegiatan_posyandu])];
    }

    $meta = ['Periode' => $labelPeriode, 'Wilayah' => $namaCakupan];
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