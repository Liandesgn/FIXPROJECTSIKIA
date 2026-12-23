@php
    // true = daftar cukup sampai desa/kelurahan (tanpa RW)
    $tanpaRw = $tanpaRw ?? false;

    $bersihDesa = function ($kd) {
        if (! $kd) {
            return null;
        }

        $jenis = ucfirst(strtolower($kd->jenis ?? 'Desa'));
        $nama  = preg_replace('/^(?:(?:Desa|Kelurahan)\s*)+/i', '', trim($kd->nama_kelurahan_desa ?? ''));

        return trim($jenis . ' ' . $nama);
    };

    $bersihPkm = function ($nama) {
        $nama = preg_replace('/^(?:Puskesmas\s*)+/i', '', trim($nama ?? ''));

        return $nama === '' ? 'Tanpa Puskesmas' : 'Puskesmas ' . $nama;
    };

    $ambilNomorRw = function ($w) {
        $rw = $w->relationLoaded('rw')
            ? $w->getRelation('rw')
            : (method_exists($w, 'rw') ? $w->rw()->first() : null);

        return $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null;
    };

    $sumber = collect($listWilayah ?? []);

    // Satu desa/kelurahan cukup muncul sekali
    if ($tanpaRw) {
        $sumber = $sumber->unique(fn ($w) => $w->kelurahan_desa_id ?? $w->id);
    }

    $opsiWilayah = $sumber
        ->map(fn ($w) => [
            'value' => $w->id,
            'label' => $bersihDesa($w->kelurahanDesa) ?? 'Wilayah #' . $w->id,
            'badge' => $tanpaRw ? null : $ambilNomorRw($w),
            'group' => $bersihPkm($w->puskesmas?->nama_puskesmas),
        ])
        ->sort(fn ($a, $b) => strnatcasecmp(
            $a['group'] . '|' . $a['label'] . '|' . $a['badge'],
            $b['group'] . '|' . $b['label'] . '|' . $b['badge']
        ))
        ->values()
        ->all();
@endphp

<x-filter-pink
    name="wilayah_kerja_id"
    label="Filter wilayah kerja"
    :placeholder="$placeholder ?? 'Semua wilayah kerja'"
    :options="$opsiWilayah"
    :selected="request('wilayah_kerja_id')"
    panel-class="sm:min-w-[22rem]"
    submit
/>