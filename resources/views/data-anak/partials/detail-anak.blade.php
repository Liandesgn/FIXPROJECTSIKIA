@php
    $ibu = $anak->ibu;

    $riwayatPemeriksaan  = $riwayatPemeriksaan ?? collect();
    $pemeriksaanTerakhir = $pemeriksaanTerakhir ?? null;

    $isAdmin = $base === 'admin';
    $isIbu   = $base === 'ibu';
    $isBidan = $base === 'bidan';
    $isKader = $base === 'kader';
    $isStaf  = $isBidan || $isKader; // Kader memakai tampilan yang sama dengan Bidan

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $angka = fn ($v) => ($v === null || $v === '') ? '-' : number_format((float) $v, 1, ',', '.');
    $satuan = fn ($v, $s) => ($v === null || $v === '') ? '-' : number_format((float) $v, 1, ',', '.') . ' ' . $s;

    // Mengambil kolom secara aman: bila kolom tidak ada, hasilnya null
    $ambil = function ($model, array $kolom) {
        if (! $model) return null;

        $atribut = $model->getAttributes();

        foreach ($kolom as $k) {
            if (array_key_exists($k, $atribut) && $atribut[$k] !== null && $atribut[$k] !== '') {
                return $atribut[$k];
            }
        }

        return null;
    };

    $relasi = function ($model, string $nama) {
        if (! $model) return null;
        if ($model->relationLoaded($nama)) return $model->getRelation($nama);
        return method_exists($model, $nama) ? $model->{$nama}()->first() : null;
    };

    // Alamat ibu
    $alamatDari = function ($w, $rtLangsung = null, $catatan = null) use ($relasi) {
        $rtIbu = $rtLangsung;
        $rwIbu = $rtIbu?->rw;
        $desaIbu = $rwIbu?->kelurahanDesa;
        $kecIbu = $desaIbu?->kecamatan;

        $bersih = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

        $bagian = [];

        if ($rtIbu && $rwIbu && $desaIbu) {
            if ($kecIbu?->nama_kecamatan) $bagian[] = $kecIbu->nama_kecamatan;
            $jenis = strtolower((string) $desaIbu->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ';
            $bagian[] = $jenis . $bersih($desaIbu->nama_kelurahan_desa);
            $nomor = array_filter([
                $rtIbu?->nomor_rt ? 'RT ' . $rtIbu->nomor_rt : null,
                $rwIbu?->nomor_rw ? 'RW ' . $rwIbu->nomor_rw : null,
            ]);
            if ($nomor) $bagian[] = implode('/', $nomor);
        } elseif ($w) {
            $kec  = $relasi($w, 'kecamatan');
            $desa = $relasi($w, 'kelurahanDesa');
            $rw   = $relasi($w, 'rw');
            $rt   = $relasi($w, 'rt');

            $kolomKec  = $w->getAttribute('kecamatan');
            $kolomDesa = $w->getAttribute('kelurahan');
            $namaKec   = $kec?->nama_kecamatan ?? (is_string($kolomKec) && $kolomKec !== '' ? $kolomKec : null);

            if ($namaKec) $bagian[] = $namaKec;

            if ($desa?->nama_kelurahan_desa) {
                $bagian[] = (strtolower((string) $desa->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ') . $bersih($desa->nama_kelurahan_desa);
            } elseif (is_string($kolomDesa) && $kolomDesa !== '') {
                $bagian[] = 'Desa ' . $bersih($kolomDesa);
            }

            $nomor = array_filter([
                $rt?->nomor_rt ? 'RT ' . $rt->nomor_rt : null,
                $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null,
            ]);
            if ($nomor) $bagian[] = implode('/', $nomor);
        }

        return $bagian ? implode(', ', $bagian) : ($w?->getAttribute('nama_wilayah') ?: '-');
    };

    // Status kesehatan umum
    $labelStatus = fn ($s) => match ($s) {
        'normal' => 'Normal',
        'perlu_perhatian' => 'Perlu Perhatian',
        default => 'Belum ada status',
    };

    $badge = fn ($s) => match ($s) {
        'normal' => 'bg-green-100 text-green-700',
        'perlu_perhatian' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    // Status gizi: Normal, Normal (Waspada), Pendek (Stunting), Sangat Pendek (Stunting Berat)
    $kunciStatus = function ($s) {
        $t = strtolower(str_replace('_', ' ', (string) $s));

        return match (true) {
            $t === '' => '',
            str_contains($t, 'sangat') => 'sangat_pendek',
            str_contains($t, 'waspada') => 'waspada',
            str_contains($t, 'pendek') => 'pendek',
            str_contains($t, 'normal') => 'normal',
            default => $t,
        };
    };

    $labelStunting = fn ($s) => match ($kunciStatus($s)) {
        'normal' => 'Normal',
        'waspada' => 'Normal (Waspada)',
        'pendek' => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
        '' => 'Belum ada status',
        default => \Illuminate\Support\Str::headline((string) $s),
    };

    $warnaStunting = fn ($s) => match ($kunciStatus($s)) {
        'normal' => 'bg-green-100 text-green-700',
        'waspada' => 'bg-yellow-100 text-yellow-700',
        'pendek' => 'bg-orange-100 text-orange-700',
        'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $labelRisiko = fn ($s) => match ($s) {
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        default => null,
    };

    $warnaRisiko = fn ($s) => match ($s) {
        'rendah' => 'bg-green-100 text-green-700',
        'sedang' => 'bg-yellow-100 text-yellow-700',
        'tinggi' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    // Sama dengan BE: status normal + (risiko sedang ATAU TB tidak bertambah) = Normal (Waspada).
    $kunciPemeriksaan = function ($item) use ($riwayatPemeriksaan) {
        if ($item?->status_stunting !== 'normal') return $item?->status_stunting;
        if ($item->tingkat_risiko === 'sedang') return 'waspada';
        if (! $item->tgl_pemeriksaan || $item->tinggi_badan === null) return 'normal';

        $tanggal = \Carbon\Carbon::parse($item->tgl_pemeriksaan)->toDateString();

        // Pemeriksaan terakhir sebelum tanggal ini.
        $sebelumnya = $riwayatPemeriksaan
            ->filter(fn ($p) => $p->tgl_pemeriksaan
                && \Carbon\Carbon::parse($p->tgl_pemeriksaan)->toDateString() < $tanggal)
            ->sortBy(fn ($p) => \Carbon\Carbon::parse($p->tgl_pemeriksaan)->toDateString()
                . '-' . str_pad((string) $p->getKey(), 20, '0', STR_PAD_LEFT))
            ->last();

        return $sebelumnya && (float) $item->tinggi_badan <= (float) $sebelumnya->tinggi_badan
            ? 'waspada'
            : 'normal';
    };

    // Status untuk Admin, Bidan, dan Kader: status gizi bila ada, jika tidak status kesehatan
    $statusGizi = function ($item) use ($kunciPemeriksaan, $labelStunting, $warnaStunting, $labelStatus, $badge) {
        if ($item && $item->status_stunting) {
            return [$labelStunting($kunciPemeriksaan($item)), $warnaStunting($kunciPemeriksaan($item))];
        }

        if ($item && $item->status_kesehatan) {
            return [$labelStatus($item->status_kesehatan), $badge($item->status_kesehatan)];
        }

        return [null, null];
    };

    // Pemeriksaan terakhir
    $statusTerakhir  = $pemeriksaanTerakhir?->status_kesehatan;
    $beratTerakhir   = $pemeriksaanTerakhir?->berat_badan;
    $tinggiTerakhir  = $pemeriksaanTerakhir?->tinggi_badan;
    $tanggalTerakhir = $pemeriksaanTerakhir?->tgl_pemeriksaan ?? $pemeriksaanTerakhir?->kegiatan?->tanggal;

    $statusStunting = $pemeriksaanTerakhir?->status_stunting;
    $zScoreTbu      = $pemeriksaanTerakhir?->z_score_tbu;
    $risikoTerakhir = $pemeriksaanTerakhir?->tingkat_risiko;

    $alasanStatusAnak = fn ($status) => match ($kunciStatus($status)) {
        'waspada' => 'Pertumbuhan perlu dipantau',
        'pendek' => 'Tinggi badan di bawah standar',
        'sangat_pendek' => 'Tinggi badan jauh di bawah standar',
        default => '-',
    };

    [$statusGiziLabel, $statusGiziWarna] = $statusGizi($pemeriksaanTerakhir);

    // Semua imunisasi dan vitamin anak: dari Admin (tanpa pemeriksaan) dan dari Posyandu.
    $idPemeriksaan = $riwayatPemeriksaan->map(fn ($item) => $item->getKey())->all();
    $milikAnak = fn ($q) => $q->where('anak_id', $anak->id)
        ->orWhereIn('id_pemeriksaan', $idPemeriksaan);

    $semuaImun = \App\Models\ImunisasiAnak::query()
        ->with('jadwalImunisasi')
        ->where($milikAnak)
        ->get();

    $semuaVit = \App\Models\PemberianVitaminAnak::query()
        ->with('jadwalVitamin')
        ->where($milikAnak)
        ->get();

    $imunTerakhir = $semuaImun
        ->map(fn ($item) => $item->jadwalImunisasi?->jenis_vaksin)
        ->filter()->unique()->implode(', ');

    $vitTerakhir = $semuaVit
        ->map(fn ($item) => $item->jadwalVitamin?->jenis_vitamin)
        ->filter()->unique()->implode(', ');

    // Identitas anak
    $nikAnak          = $ambil($anak, ['nik_anak', 'nik']);
    $tanggalLahirAnak = $ambil($anak, ['tanggal_lahir', 'tgl_lahir']);

    $tempatLahirAnak  = $ambil($anak, ['tempat_lahir']);
    $jenisKelaminAnak = match (strtoupper((string) $ambil($anak, ['jenis_kelamin', 'jk']))) {
        'L', 'LAKI-LAKI' => 'Laki-laki',
        'P', 'PEREMPUAN' => 'Perempuan',
        default => '-',
    };

    // Usia anak saat ini
    $tglLahir  = $tanggalLahirAnak ? \Carbon\Carbon::parse($tanggalLahirAnak) : null;
    $labelUsia = '-';

    if ($tglLahir) {
        $lahir = $tglLahir->copy()->startOfDay();
        $hariIni = now()->startOfDay();

        if ($lahir->lte($hariIni)) {
            $selisih = $lahir->diff($hariIni);
            $bagian = [];

            if ($selisih->y > 0 || $selisih->m > 0) {
                // 1 bulan ke atas: tahun, bulan, hari.
                if ($selisih->y > 0) $bagian[] = $selisih->y . ' tahun';
                if ($selisih->m > 0) $bagian[] = $selisih->m . ' bulan';
                if ($selisih->d > 0) $bagian[] = $selisih->d . ' hari';
            } else {
                // Di bawah 1 bulan: minggu dan sisa hari.
                $minggu = intdiv($selisih->d, 7);
                $hari = $selisih->d % 7;

                if ($minggu > 0) $bagian[] = $minggu . ' minggu';
                if ($hari > 0) $bagian[] = $hari . ' hari';
            }

            $labelUsia = implode(' ', $bagian) ?: '0 hari';
        }
    }

    // Usia dalam bulan penuh (untuk jadwal jatuh tempo dan subjudul riwayat)
    $usiaBulanAnak = ($tglLahir && $tglLahir->lte(now())) ? (int) $tglLahir->diffInMonths(now()) : 0;

    // Usia dalam hari (Hepatitis B hanya sampai 7 hari setelah lahir)
    $usiaHariAnak = ($tglLahir && $tglLahir->lte(now()))
        ? (int) $tglLahir->copy()->startOfDay()->diffInDays(now()->startOfDay())
        : 0;

    // Identitas ibu
    $nikIbu          = $ambil($ibu, ['nik']);
    $tanggalLahirIbu = $ambil($ibu, ['tanggal_lahir', 'tgl_lahir']);
    $keysHp          = ['nomor_hp', 'no_hp', 'no_telepon', 'telepon', 'phone'];
    $nomorHp         = $ambil($ibu, $keysHp) ?? $ambil($ibu?->user, $keysHp);

    // Identitas Anak untuk semua role
    $judulIdentitas = 'Data Anak';

    $dataIdentitas = [
        'NIK'           => $nikAnak ?: '-',
        'Nama'          => $anak->nama_anak ?: '-',
        'Tanggal Lahir' => $formatTanggal($tanggalLahirAnak),
        'Usia'          => $labelUsia ?: '-',
        'Tempat Lahir'  => $tempatLahirAnak ?: '-',
        'Jenis Kelamin' => $jenisKelaminAnak,
        'Nama Ayah'     => filled($anak->nama_ayah) ? $anak->nama_ayah : '-',
    ];

    $dataIbu = [
        'NIK'           => $nikIbu ?: '-',
        'Nama'          => $ibu?->user?->name ?? '-',
        'Tanggal Lahir' => $formatTanggal($tanggalLahirIbu),
        'Nomor HP'      => $nomorHp ?: '-',
        'Alamat'        => $alamatDari($ibu?->wilayahKerja, $ibu?->rt),
        'Catatan Alamat' => filled($ibu?->alamat_lengkap) ? $ibu->alamat_lengkap : '-',
    ];

    // ------------------------------------------------------------------
    // Riwayat Imunisasi dan Vitamin (tampilan sama untuk semua role)
    // ------------------------------------------------------------------
    $pemeriksaanById = $riwayatPemeriksaan->keyBy(fn ($item) => $item->getKey());

    // Nama petugas pencatat: "Bidan Ratna", "Kader Sari", atau "Admin".
    $pencatatDari = function ($p) {
        if (! $p) return 'Admin';

        if ($p->bidan?->user?->name) return 'Bidan ' . $p->bidan->user->name;
        if ($p->kader?->user?->name) return  'Kader ' . $p->kader->user->name;
        if ($p->pencatat?->name)     return $p->pencatat->name;

        return '-';
    };

    // Dosis dan cara pemberian dari data jadwal.
    $dosisDari = function ($jadwal) use ($ambil) {
        $teks = collect([
            $ambil($jadwal, ['dosis']),
            $ambil($jadwal, ['cara_pemberian', 'rute_pemberian', 'rute']),
        ])->filter()->implode(', ');

        return $teks !== '' ? $teks : '-';
    };

    // Menyusun baris riwayat pemberian (imunisasi atau vitamin), terbaru di atas.
    $susunBaris = function ($koleksi, string $relasiJadwal, string $kolomNama) use ($pemeriksaanById, $pencatatDari, $dosisDari) {
        return $koleksi->map(function ($item) use ($pemeriksaanById, $pencatatDari, $dosisDari, $relasiJadwal, $kolomNama) {
            $p      = $item->id_pemeriksaan ? $pemeriksaanById->get($item->id_pemeriksaan) : null;
            $jadwal = $item->{$relasiJadwal};

            return [
                'tanggal'  => $item->tanggal_pemberian,
                'kegiatan' => $p?->kegiatan?->jenis_kegiatan,
                'lokasi'   => $p?->kegiatan?->lokasi,
                'nama'     => $jadwal?->{$kolomNama} ?? '-',
                'dosis'    => $dosisDari($jadwal),
                'sumber'   => $p ? 'Posyandu' : 'Admin',
                'petugas'  => $pencatatDari($p),
                'tempat'   => $item->tempat_pemberian,
            ];
        })->sortByDesc('tanggal')->values();
    };

    // Jadwal yang sudah jatuh tempo menurut usia anak tetapi belum tercatat.
    $susunBelum = function ($modelJadwal, $sudahId) use ($ambil, $usiaBulanAnak, $usiaHariAnak) {
        return $modelJadwal::query()
            ->orderBy('usia_min_bulan')
            ->get()
            ->filter(function ($j) use ($ambil, $usiaBulanAnak, $usiaHariAnak, $sudahId) {
                if ((int) ($ambil($j, ['usia_min_bulan']) ?? 0) > $usiaBulanAnak) return false;
                if ($sudahId->contains($j->getKey())) return false;

                // Hepatitis B tidak lagi dihitung "belum" setelah anak lebih dari 7 hari.
                $namaVaksin = (string) ($ambil($j, ['jenis_vaksin']) ?? '');
                if (preg_match('/^\s*(hepatitis|hb[\s\-]*0)/i', $namaVaksin) && $usiaHariAnak > 7) return false;

                return true;
            })
            ->values();
    };

    // Kalimat: "DPT-HB-Hib 1, PCV 1 - jatuh tempo pada usia 2 bulan"
    $teksBelum = function ($belum, string $kolomNama) use ($ambil) {
        return $belum
            ->groupBy(fn ($j) => (int) ($ambil($j, ['usia_min_bulan']) ?? 0))
            ->map(fn ($grup, $usia) => $grup->map(fn ($j) => $j->{$kolomNama})->filter()->implode(', ')
                . ' - jatuh tempo pada usia ' . $usia . ' bulan')
            ->implode('; ');
    };

    $barisImun = $susunBaris($semuaImun, 'jadwalImunisasi', 'jenis_vaksin');
    $barisVit  = $susunBaris($semuaVit, 'jadwalVitamin', 'jenis_vitamin');

    $belumImun = $susunBelum(\App\Models\JadwalImunisasi::class, $semuaImun->pluck('id_jadwal_imunisasi')->filter()->unique());
    $belumVit  = $susunBelum(\App\Models\JadwalVitamin::class, $semuaVit->pluck('id_jadwal_vitamin')->filter()->unique());

    $panelPemberian = [
        'imunisasi' => [
            'kolomNama'   => 'Jenis Vaksin',
            'atributNama' => 'jenis_vaksin',
            'baris'       => $barisImun,
            'belum'       => $belumImun,
            'teksBelum'   => $teksBelum($belumImun, 'jenis_vaksin'),
            'kosong'      => 'Belum ada riwayat pemberian imunisasi.',
            'semuaSudah'  => 'Semua imunisasi yang jatuh tempo sudah diberikan.',
        ],
        'vitamin' => [
            'kolomNama'   => 'Jenis Vitamin',
            'atributNama' => 'jenis_vitamin',
            'baris'       => $barisVit,
            'belum'       => $belumVit,
            'teksBelum'   => $teksBelum($belumVit, 'jenis_vitamin'),
            'kosong'      => 'Belum ada riwayat pemberian vitamin.',
        ],
    ];

    // Data grafik
    $standarMedian = $standarMedian ?? [];

    $kolomGrafik = [
        'berat_badan'  => ['label' => 'Berat Badan', 'satuan' => 'kg', 'warna' => '#C9517E'],
        'tinggi_badan' => ['label' => 'Tinggi Badan', 'satuan' => 'cm', 'warna' => '#3F8F8B'],
    ];

    // Grafik Lingkar Kepala tersedia untuk semua role.
    $kolomGrafik['lingkar_kepala'] = [
        'label' => 'Lingkar Kepala',
        'satuan' => 'cm',
        'warna' => '#8B6BB5',
    ];

    $adaPengukuran = $riwayatPemeriksaan->contains(
        fn ($item) =>
            $item->berat_badan !== null
            || $item->tinggi_badan !== null
            || $item->lingkar_kepala !== null
    );

    $dataGrafik = [];

    foreach ($kolomGrafik as $kolom => $konfigurasi) {
        $data = $riwayatPemeriksaan
            ->filter(fn ($item) => $item->{$kolom} !== null)
            ->values()
            ->take(-12)
            ->values();

        $standarKolom = $standarMedian[$kolom] ?? collect();
        $standarKolom = $standarKolom instanceof \Illuminate\Support\Collection ? $standarKolom : collect($standarKolom);

        $titik = [];
        $medianTitik = [];

        foreach ($data as $item) {
            $tgl   = $item->tgl_pemeriksaan ?? $item->kegiatan?->tanggal;
            $umur  = $item->umur_bulan;

            // Usia untuk sumbu X dihitung dari tanggal (boleh pecahan, mis. 2,5 bulan)
            // agar beberapa pemeriksaan di bulan yang sama tidak bertumpuk di satu titik.
            $umurX = ($tglLahir && $tgl)
                ? max(0, $tglLahir->diffInDays(\Carbon\Carbon::parse($tgl)) / 30.4375)
                : $umur;

            if ($umur === null && $umurX !== null) $umur = (int) floor($umurX);
            if ($umur === null) continue;
            $umurX = $umurX ?? (float) $umur;

            [$statusGrafik] = $statusGizi($item);

            $titik[] = [
                'x'       => round((float) $umurX, 2),
                'y'       => (float) $item->{$kolom},
                'tooltip' => $formatTanggal($tgl) . ' · usia ' . (int) $umur . ' bulan · '
                    . $satuan($item->{$kolom}, $konfigurasi['satuan'])
                    . ' · Status: ' . ($statusGrafik ?? 'Belum ada status'),
            ];

            // Median per pemeriksaan (cadangan bila tabel standar tidak lengkap)
            $m = $kolom === 'tinggi_badan'
                ? ($item->median_tbu ?? $standarKolom->get((int) $umur))
                : $standarKolom->get((int) $umur);

            if ($m !== null) {
                $medianTitik[(int) $umur] = ['x' => (float) (int) $umur, 'y' => (float) $m];
            }
        }

        $titik = collect($titik)->sortBy('x')->values();
        $maksUmur = (int) ceil($titik->max('x') ?? 0);

        // Kurva WHO dibuat penuh dari bulan 0 sampai usia terakhir bila tabel standar tersedia
        $kurva = [];
        for ($m = 0; $m <= $maksUmur; $m++) {
            $nilaiStandar = $standarKolom->get($m);
            if ($nilaiStandar !== null) {
                $kurva[$m] = ['x' => (float) $m, 'y' => (float) $nilaiStandar];
            }
        }
        if (count($kurva) < 2) $kurva = $medianTitik;
        ksort($kurva);
        $kurva = array_values($kurva);

        // Sumbu X: usia dalam bulan, mulai dari 0, loncatan menyesuaikan panjang rentang
        $xMax = max(6, $maksUmur);
        $langkahX = $xMax <= 12 ? 1 : ($xMax <= 24 ? 2 : ($xMax <= 36 ? 3 : ($xMax <= 60 ? 6 : 12)));
        $xMax = (int) (ceil($xMax / $langkahX) * $langkahX);
        $xTicks = range(0, $xMax, $langkahX);

        // Ringkasan bahasa awam untuk pengukuran terakhir
        $ringkas = null;
        if ($titik->isNotEmpty()) {
            $akhir = $titik->last();
            $itemAkhir = $data->last();
            $medAkhir = collect($kurva)->firstWhere('x', (float) (int) floor($akhir['x']))['y'] ?? null;
            [$labelAkhir, $warnaAkhir] = $statusGizi($itemAkhir);

            $ringkas = [
                'nilai'  => $akhir['y'],
                'umur'   => (int) floor($akhir['x']),
                'median' => $medAkhir,
                'status' => $labelAkhir,
                'warna'  => $warnaAkhir,
                'banding' => $medAkhir === null ? null
                    : (abs($akhir['y'] - $medAkhir) / max($medAkhir, 0.0001) <= 0.05
                        ? 'dekat'
                        : ($akhir['y'] < $medAkhir ? 'bawah' : 'atas')),
            ];
        }

        $dataGrafik[$kolom] = $konfigurasi + [
            'jumlah'  => $titik->count(),
            'titik'   => $titik->all(),
            'median'  => $kurva,
            'xTicks'  => $xTicks,
            'xMax'    => $xMax,
            'ringkas' => $ringkas,
        ];
    }

    // Riwayat terbaru di atas
    $riwayatTerbaru = $riwayatPemeriksaan
        ->sortByDesc(fn ($item) => $item->kegiatan?->tanggal)
        ->values();

$perHalaman = 10;

// Admin: Tanggal, BB, TB, LK, Status, Detail = 6 kolom.
// Ibu, Bidan, Kader: ditambah LILA = 7 kolom.
$jumlahKolom = $isAdmin ? 6 : 7;

    $filterPeriode = ! empty($tampilanGabungan);

    $daftarPeriode = $riwayatTerbaru
        ->map(fn ($item) => $item->kegiatan?->tanggal
            ? \Carbon\Carbon::parse($item->kegiatan->tanggal)->format('Y-m')
            : null)
        ->filter()->unique()->values();

    // Gaya bersama (hover sama dengan detail ibu)
    $kartu  = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $kepala = 'flex flex-wrap items-center justify-between gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-3.5';
    $ikon   = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#C9517E] shadow-sm';
    $selectClass = 'rounded-xl border-2 border-[#E99AB7] bg-white px-3 py-2 text-sm font-semibold text-[#542D3D] outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnKembali  = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 active:scale-[0.98]';
    $btnEdit     = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-[#E99AB7] px-5 py-2.5 text-sm font-semibold text-[#542D3D] shadow-sm transition hover:border-[#DD87A8] hover:bg-[#DD87A8] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]';

    // Konteks asal halaman (khusus Bidan):
    // - dari fitur Posyandu  (?dari=posyandu) -> "Posyandu Anak / Detail", Kembali ke Posyandu
    // - dari fitur Data Anak (tanpa parameter) -> "Data Anak / Detail", Kembali ke Data Anak
    $dariPosyandu = $isBidan && request('dari') === 'posyandu';

    $remahRoti = $isAdmin
        ? 'Data Master / Data Anak'
        : ($isBidan ? ($dariPosyandu ? 'Posyandu Anak' : 'Data Anak') : 'Pendataan Posyandu');

    $urlKembali = $isIbu
        ? null
        : ($dariPosyandu
            ? route('bidan.data-posyandu.index')
            : route($base.'.data-anak.index'));

    $urlDetailStatus = route($base . '.data-anak.detail-status', $anak)
        . ($dariPosyandu ? '?dari=posyandu' : '');

    $tabAktif   = 'rounded-full bg-[#C9517E] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition';
    $tabNonaktif = 'rounded-full px-5 py-2.5 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul halaman: tombol Kembali di kanan atas (Admin, Bidan, Kader) --}}
    @if (empty($tampilanGabungan))
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Detail {{ $anak->nama_anak }}</h1>
                <p class="mt-1 text-sm font-medium text-slate-600">{{ $remahRoti }} / Detail</p>
            </div>

            @unless ($isIbu)
                <div class="flex gap-2">
                    <a href="{{ $urlKembali }}" class="sk-btn sk-btn-secondary sk-btn-kecil">Kembali</a>

                    @if ($isAdmin)
                        @can('anak.update')
                            <a href="{{ route('admin.data-anak.edit', $anak) }}" class="sk-btn sk-btn-sm sk-btn-edit">Edit</a>
                        @endcan
                    @endif
                </div>
            @endunless
        </div>
    @elseif (($jumlahAnak ?? 1) > 1)
        <h2 class="text-xl font-bold text-[#542D3D]">Detail {{ $anak->nama_anak }}</h2>
    @endif

    {{-- Identitas (kiri) dan Status (kanan) --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <section class="{{ $kartu }} lg:col-span-2">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6"/></svg></span>
                    <h2 class="text-base font-bold text-[#542D3D]">{{ $judulIdentitas }}</h2>
                </div>
            </div>

            <dl class="divide-y divide-[#F7E6ED] px-5">
                @foreach ($dataIdentitas as $label => $nilai)
                    <div class="flex flex-col gap-0.5 py-3 text-sm sm:flex-row sm:justify-between sm:gap-4">
                        <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="font-semibold text-[#542D3D] sm:text-right">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="{{ $kartu }} flex flex-col">
            <div class="{{ $kepala }}">
                <h2 class="text-base font-bold text-[#542D3D]">
                    Status Terkini
                </h2>
            </div>

            <div class="flex flex-1 flex-col gap-3 p-5 text-sm">

                @if ($statusGiziLabel)
                    <span class="inline-flex justify-center rounded-xl px-3 py-2 text-sm font-bold {{ $statusGiziWarna }}">
                        {{ $statusGiziLabel }}
                    </span>
                @else
                    <span class="inline-flex justify-center rounded-xl px-3 py-2 text-sm font-bold {{ $badge($statusTerakhir) }}">
                        {{ $labelStatus($statusTerakhir) }}
                    </span>
                @endif

                <dl class="grid flex-1 auto-rows-fr grid-cols-2 gap-2 text-slate-600">

                    <div class="flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Berat badan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $satuan($beratTerakhir, 'kg') }}
                        </dd>
                    </div>

                    <div class="flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Tinggi badan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $satuan($tinggiTerakhir, 'cm') }}
                        </dd>
                    </div>

                    <div class="col-span-2 flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>{{ $isAdmin ? 'Pemeriksaan' : 'Pengukuran terakhir' }}</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $formatTanggal($tanggalTerakhir) }}
                        </dd>
                    </div>

                    <div class="col-span-2 flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Alasan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $kunciPemeriksaan($pemeriksaanTerakhir) === 'waspada' && $zScoreTbu !== null && (float) $zScoreTbu >= -1
                                ? 'Tinggi badan tidak bertambah'
                                : $alasanStatusAnak($kunciPemeriksaan($pemeriksaanTerakhir)) }}
                        </dd>
                    </div>

                </dl>

                <a href="{{ $urlDetailStatus }}"
                   class="sk-btn sk-btn-sm sk-btn-secondary mt-auto w-full">
                    Lihat Detail Status
                </a>

            </div>
        </section>
    </div>

    {{-- Data Ibu (khusus admin) --}}
    @if ($isAdmin)
        <section class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0"/></svg></span>
                    <h2 class="text-base font-bold text-[#542D3D]">Data Ibu</h2>
                </div>
            </div>

            <dl class="divide-y divide-[#F7E6ED] px-5">
                @foreach ($dataIbu as $label => $nilai)
                    <div class="flex flex-col gap-0.5 py-3 text-sm sm:flex-row sm:justify-between sm:gap-4">
                        <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="font-semibold text-[#542D3D] sm:text-right">{{ $nilai ?: '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Grafik pertumbuhan --}}
    <section data-grafik-box class="{{ $kartu }}">
        <div class="{{ $kepala }}">
            <h2 class="text-base font-bold text-[#542D3D]">
                Grafik Pertumbuhan
            </h2>

            <div class="w-full [&>div]:mt-0 sm:w-auto sm:min-w-[14rem]">
<select data-pink="filter"
                data-pilihan-grafik
                aria-label="Pilih indikator grafik"
                class="{{ $selectClass }}"
            >
                <option value="berat_badan">Berat Badan (kg)</option>
                <option value="tinggi_badan">Tinggi Badan (cm)</option>
                <option value="lingkar_kepala">Lingkar Kepala (cm)</option>
            </select>
</div>
        </div>

        <div class="p-5">
            @if (! $adaPengukuran)
                <div class="flex min-h-40 flex-col items-center justify-center rounded-xl bg-[#FFF5F8] px-4 text-center">
                    <p class="text-sm font-semibold text-slate-600">
                        Belum ada riwayat pengukuran
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Grafik akan tampil setelah data pengukuran tersimpan.
                    </p>
                </div>
            @else
                @foreach ($dataGrafik as $kolom => $grafik)
                    <div
                        data-grafik="{{ $kolom }}"
                        class="{{ $kolom !== 'berat_badan' ? 'hidden' : '' }}"
                    >
                        @if ($grafik['jumlah'] < 1)
                            <div class="flex min-h-40 flex-col items-center justify-center rounded-xl bg-[#FFF5F8] px-4 text-center">
                                <p class="text-sm font-semibold text-slate-600">
                                    Data belum cukup untuk grafik
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Diperlukan minimal 1 hasil pengukuran {{ strtolower($grafik['label']) }}.
                                </p>
                            </div>
                        @else
                            @php
                                $r = $grafik['ringkas'];
                                $namaKecil = strtolower($grafik['label']);
                                $teksBanding = match ($r['banding'] ?? null) {
                                    'dekat' => 'mendekati nilai tengah tersebut.',
                                    'bawah' => 'berada di bawah nilai tengah tersebut.',
                                    default => 'berada di atas nilai tengah tersebut.',
                                };
                            @endphp

                            {{-- Angka utama: yang pertama dilihat orang awam --}}
                            @if ($r)
                                <div class="mb-4 flex flex-wrap items-end gap-x-3 gap-y-1">
                                    <p class="text-3xl font-extrabold leading-none text-[#542D3D] sm:text-4xl">
                                        {{ $satuan($r['nilai'], $grafik['satuan']) }}
                                    </p>
                                    <p class="pb-0.5 text-sm font-medium text-slate-600">
                                        {{ $namaKecil }} terakhir · usia {{ $r['umur'] }} bulan
                                    </p>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                                <div class="rounded-xl border border-[#F1D5E0] bg-[#FFFBFC] p-3 sm:p-4 lg:col-span-2">
                                    <h3 class="mb-2 text-sm font-bold text-[#542D3D] sm:text-base">
                                        Grafik Perkembangan {{ $grafik['label'] }}
                                    </h3>

                                    <x-grafik-garis
                                        :titik="$grafik['titik']"
                                        :median="$grafik['median']"
                                        :x-ticks="$grafik['xTicks']"
                                        :x-min="0"
                                        :x-max="$grafik['xMax']"
                                        x-title="Usia (bulan)"
                                        :y-title="$grafik['label'] . ' (' . $grafik['satuan'] . ')'"
                                        :satuan="$grafik['satuan']"
                                        :warna="$grafik['warna']"
                                        :mulai-dari-nol="$kolom === 'berat_badan'"
                                        label-hasil="Hasil pengukuran"
                                        label-median="Kurva standar WHO"
                                        :aria="'Grafik ' . $namaKecil . ' anak menurut usia dalam bulan'"
                                    />
                                </div>

                                {{-- Keterangan dengan bahasa sederhana --}}
                                <aside class="rounded-xl border border-[#F1D5E0] bg-[#FFF5F8] p-4">
                                    <h3 class="text-sm font-bold text-[#542D3D] sm:text-base">Keterangan</h3>

                                    @if ($r)
                                        @if ($r['status'])
                                            <span class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $r['warna'] }}">{{ $r['status'] }}</span>
                                        @endif

                                        <p class="mt-3 text-sm leading-relaxed text-slate-700">
                                            Pada usia {{ $r['umur'] }} bulan, {{ $namaKecil }} anak
                                            <strong class="text-[#542D3D]">{{ $satuan($r['nilai'], $grafik['satuan']) }}</strong>.
                                            @if ($r['median'] !== null)
                                                Nilai tengah standar WHO untuk usia ini
                                                {{ $satuan($r['median'], $grafik['satuan']) }},
                                                sehingga hasil anak
                                                {{ $teksBanding }}
                                            @endif
                                        </p>
                                    @endif

                                    <ul class="mt-3 space-y-1.5 text-sm text-slate-700">
                                        <li><strong class="text-[#542D3D]">Garis tebal</strong>: hasil pengukuran anak.</li>
                                        <li><strong class="text-[#542D3D]">Garis putus-putus</strong>: nilai tengah standar WHO.</li>
                                        <li>Garis naik berarti {{ $namaKecil }} bertambah.</li>
                                    </ul>

                                    <p class="mt-3 text-xs leading-relaxed text-slate-500">
                                        Nilai tengah WHO bukan batas normal. Status resmi mengikuti hasil pemeriksaan bidan atau kader.
                                    </p>
                                </aside>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </section>

    {{-- Riwayat Posyandu Anak --}}
    <section
        id="riwayat-pemeriksaan-{{ $anak->id }}"
        data-riwayat
        data-pager
        data-per-page="{{ $perHalaman }}"
        class="{{ $kartu }}"
    >
        {{-- Header --}}
        <div class="border-b border-[#F1D5E0] bg-white px-5 pb-4 pt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 12h3l3-8 4 16 3-8h5"
                                />
                            </svg>
                        </span>

                        <h2 class="text-base font-bold text-[#542D3D]">
                            Riwayat Posyandu Anak
                        </h2>
                    </div>

                    <p class="mt-2 text-sm text-slate-500">
                        Riwayat Pemeriksaan
                        · {{ $anak->nama_anak }}
                        · {{ $usiaBulanAnak }} bulan
                        · Ibu: {{ $ibu?->user?->name ?? '-' }}
                    </p>
                </div>

                @if ($filterPeriode && $daftarPeriode->isNotEmpty())
                    <div class="w-full [&>div]:mt-0 sm:w-auto sm:min-w-[14rem]">
<select data-pink="filter"
                        data-periode-filter
                        aria-label="Filter periode"
                        class="{{ $selectClass }}"
                    >
                        <option value="">Semua Periode</option>

                        @foreach ($daftarPeriode as $periode)
                            <option value="{{ $periode }}">
                                {{ \Carbon\Carbon::createFromFormat('Y-m-d', $periode . '-01')->translatedFormat('F Y') }}
                            </option>
                        @endforeach
                    </select>
</div>
                @endif
            </div>

            {{-- Tab Riwayat --}}
            <div class="mt-4 flex flex-wrap items-center gap-2" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected="true"
                    data-riwayat-tab="pengukuran"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabAktif }}"
                >
                    Pengukuran
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    data-riwayat-tab="imunisasi"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Imunisasi
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    data-riwayat-tab="vitamin"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Vitamin
                </button>
            </div>

            {{-- Pilihan Sudah / Belum: hanya tampil di tab Imunisasi dan Vitamin --}}
            <div data-status-bar class="mt-3 hidden flex-wrap items-center justify-start gap-2">
                <button
                    type="button"
                    data-status-riwayat="sudah"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabAktif }}"
                >
                    Sudah
                </button>

                <button
                    type="button"
                    data-status-riwayat="belum"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Belum
                </button>
            </div>
        </div>

        {{-- Panel: Pengukuran --}}
        <div data-riwayat-panel="pengukuran">
            @if ($riwayatTerbaru->isNotEmpty())

                @php
                    $jumlahKolom = 7;
                @endphp

                <div class="px-5 py-5">
<div class="overflow-x-auto rounded-xl border border-[#F1D5E0]">
                    <table class="w-full min-w-[850px] text-left text-sm">

                        <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                                <th class="px-5 py-4">Tanggal</th>
                                <th class="px-5 py-4 text-center">BB</th>
                                <th class="px-5 py-4 text-center">TB</th>
                                <th class="px-5 py-4 text-center">Lingkar Kepala</th>
                                <th class="px-5 py-4 text-center">LILA</th>
                                <th class="px-5 py-4 text-center">Status Stunting</th>
                                <th class="px-5 py-4 text-center">Detail</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($riwayatTerbaru as $item)
                                @php
                                    $tglRow = $item->tgl_pemeriksaan
                                        ?? $item->kegiatan?->tanggal;

                                    $lk = $ambil($item, [
                                        'lingkar_kepala',
                                        'lk'
                                    ]);

                                    $lila = $ambil($item, [
                                        'lila',
                                        'lingkar_lengan_atas',
                                        'lingkar_lengan'
                                    ]);

                                    $zRow = $ambil($item, [
                                        'z_score_tbu'
                                    ]);

                                    [$statusLabelRow, $statusWarnaRow] = $statusGizi($item);

                                    $catatanRow = $ambil($item, [
                                        'catatan',
                                        'keterangan',
                                        'catatan_pemeriksaan'
                                    ]);

                                    $detailId = 'detail-pemeriksaan-' . $item->getKey();

                                    $kegiatan = $item->kegiatan;

                                    $namaKegiatan = $kegiatan?->nama_kegiatan
                                        ?? $kegiatan?->nama
                                        ?? $kegiatan?->jenis_kegiatan
                                        ?? 'Posyandu';

                                    // RW kegiatan Posyandu
                                    $rw = $kegiatan?->rw;
                                    $labelRw = $rw?->nomor_rw !== null
                                        ? 'RW ' . $rw->nomor_rw
                                        : '-';

                                    $lokasi = $kegiatan?->lokasi
                                        ?? $kegiatan?->tempat
                                        ?? '-';

                                    // Petugas yang mencatat pemeriksaan
                                    $petugas = collect([
                                        $item->bidan?->user?->name
                                            ? 'Bidan ' . $item->bidan->user->name
                                            : null,

                                        $item->kader?->user?->name
                                            ? 'Kader ' . $item->kader->user->name
                                            : null,
                                    ])->filter()->unique()->values();

                                    $pencatat = $petugas->isNotEmpty()
                                        ? $petugas->implode(' dan ')
                                        : ($item->user?->name ?? $item->petugas?->user?->name ?? '-');
                                @endphp

                                {{-- Baris utama --}}
                                <tr
                                    data-row
                                    data-periode="{{ $tglRow ? \Carbon\Carbon::parse($tglRow)->format('Y-m') : '' }}"
                                    class="border-t border-[#F7E6ED] bg-white text-slate-700 transition-colors hover:bg-[#FFF7FA]"
                                >
                                    <td class="whitespace-nowrap px-5 py-4">
                                        {{ $formatTanggal($tglRow) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        {{ $item->berat_badan !== null ? $item->berat_badan . ' kg' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        {{ $item->tinggi_badan !== null ? $item->tinggi_badan . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        {{ $lk !== null ? $lk . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        {{ $lila !== null ? $lila . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusWarnaRow }}">
                                            {{ $statusLabelRow }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <button
                                            type="button"
                                            data-detail-toggle="{{ $detailId }}"
                                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                            class="sk-btn sk-btn-sm sk-btn-secondary"
                                        >
                                            Detail

                                            <svg
                                                class="h-4 w-4 transition-transform {{ $loop->first ? 'rotate-180' : '' }}"
                                                xmlns="http://www.w3.org/2000/svg"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="m19 9-7 7-7-7"
                                                />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>

                                {{-- Baris detail --}}
                                <tr
                                    id="{{ $detailId }}"
                                    data-detail-row
                                    class="{{ $loop->first ? '' : 'hidden' }} bg-[#FFFBFC]"
                                >
                                    <td colspan="{{ $jumlahKolom }}" class="px-5 py-4">
                                        <div class="rounded-xl border border-[#F1D5E0] bg-white p-4">

                                            <h3 class="mb-3 font-bold text-[#542D3D]">
                                                Detail Pemeriksaan
                                            </h3>

                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                                                {{-- Kegiatan dan wilayah --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Kegiatan
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $namaKegiatan }}
                                                    </p>

                                                    <p class="mt-1 text-xs text-slate-600">
                                                        {{ $labelRw }}
                                                    </p>
                                                </div>

                                                {{-- Lokasi --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Lokasi
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $lokasi }}
                                                    </p>
                                                </div>

                                                {{-- Petugas --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Dicatat oleh
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $pencatat }}
                                                    </p>
                                                </div>

                                            </div>

                                            @if ($catatanRow)
                                                <div class="mt-3 rounded-lg border border-[#F1D5E0] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Catatan Pemeriksaan
                                                    </p>

                                                    <p class="mt-1 text-sm text-gray-700">
                                                        {{ $catatanRow }}
                                                    </p>
                                                </div>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Data tidak ditemukan saat filter digunakan --}}
                            <tr data-pager-empty class="hidden">
                                <td
                                    colspan="{{ $jumlahKolom }}"
                                    class="px-3 py-6 text-center text-sm text-gray-500"
                                >
                                    Data tidak ditemukan.
                                </td>
                            </tr>

                        </tbody>
                    </table>
</div>
</div>

                {{-- Pagination --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#F1D5E0] px-5 py-3">

                    <p
                        data-pager-info
                        class="text-xs text-gray-500"
                    ></p>

                    <div
                        data-pager-nav
                        class="flex flex-wrap items-center gap-2"
                    ></div>

                </div>

            @else

                <div class="px-5 py-8 text-center">
                    <p class="text-sm text-gray-500">
                        Belum ada riwayat pemeriksaan anak.
                    </p>
                </div>

            @endif
        </div>

        {{-- Panel: Imunisasi dan Vitamin --}}
        @foreach ($panelPemberian as $kunci => $panel)
            <div data-riwayat-panel="{{ $kunci }}" class="hidden">
                <div class="p-5">

                    {{-- Data yang sudah diberikan --}}
                    <div data-status-panel="sudah">
                        @if ($panel['baris']->isNotEmpty())
                            <div class="overflow-x-auto rounded-xl border border-[#F1D5E0]">
                                <table class="w-full min-w-[860px] text-left text-sm">
                                    <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                                        <tr>
                                            <th class="px-5 py-4">Tanggal</th>
                                            <th class="px-5 py-4">Kegiatan</th>
                                            <th class="px-5 py-4">{{ $panel['kolomNama'] }}</th>
                                            <th class="px-5 py-4">Dosis &amp; Cara Pemberian</th>
                                            <th class="px-5 py-4">Sumber</th>
                                            <th class="px-5 py-4">Dicatat Oleh</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-[#F7E6ED] bg-white">
                                        @foreach ($panel['baris'] as $b)
                                            <tr class="text-slate-700 transition-colors hover:bg-[#FFF7FA]">
                                                <td class="whitespace-nowrap px-5 py-4 font-medium text-[#542D3D]">
                                                    {{ $formatTanggal($b['tanggal']) }}
                                                </td>

                                                <td class="px-5 py-4">
                                                    @if ($b['kegiatan'])
                                                        <p class="font-bold text-[#542D3D]">{{ $b['kegiatan'] }}</p>

                                                        @if ($b['lokasi'])
                                                            <p class="mt-0.5 text-xs text-slate-500">{{ $b['lokasi'] }}</p>
                                                        @endif
                                                    @else
                                                        <span class="text-slate-500">Saat pendaftaran anak</span>
                                                    @endif
                                                </td>

                                                <td class="px-5 py-4 font-bold text-[#542D3D]">
                                                    {{ $b['nama'] }}
                                                </td>

                                                <td class="px-5 py-4">{{ $b['dosis'] }}</td>

                                                <td class="whitespace-nowrap px-5 py-4">
                                                    @if ($b['sumber'] === 'Posyandu')
                                                        <span class="inline-flex rounded-full bg-pink-100 px-3 py-1 text-xs font-bold text-pink-700">
                                                            Posyandu
                                                        </span>
                                                    @else
                                                        <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">
                                                            Admin
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="whitespace-nowrap px-5 py-4">
                                                    {{ $b['petugas'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-xl bg-[#FFF5F8] px-4 py-6 text-center text-sm text-slate-500">
                                {{ $panel['kosong'] }}
                            </p>
                        @endif
                    </div>

                    {{-- Data yang belum diberikan --}}
                    <div data-status-panel="belum" class="hidden">
                        @if ($panel['belum']->isNotEmpty())
                            <p class="mb-3 text-sm font-bold text-amber-800">
                                {{ $kunci === 'imunisasi' ? 'Imunisasi Belum Diberikan' : 'Vitamin Belum Diberikan' }}
                            </p>

                            {{-- 1 baris = 1 jadwal (1 vaksin/vitamin dengan 1 dosis) --}}
                            <div class="overflow-x-auto rounded-xl border border-amber-200">
                                <table class="w-full min-w-[560px] text-left text-sm">
                                    <thead class="bg-amber-50 text-xs font-bold uppercase tracking-wide text-amber-800">
                                        <tr>
                                            <th class="px-5 py-4">{{ $panel['kolomNama'] }}</th>
                                            <th class="px-5 py-4">Dosis &amp; Cara Pemberian</th>
                                            <th class="px-5 py-4">Jatuh Tempo</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-amber-100 bg-white">
                                        @foreach ($panel['belum'] as $j)
                                            <tr class="text-slate-700 transition-colors hover:bg-amber-50/50">
                                                <td class="px-5 py-4 font-bold text-[#542D3D]">
                                                    {{ $j->{$panel['atributNama']} ?? '-' }}
                                                </td>

                                                <td class="px-5 py-4">{{ $dosisDari($j) }}</td>

                                                <td class="whitespace-nowrap px-5 py-4">
                                                    Usia {{ (int) ($ambil($j, ['usia_min_bulan']) ?? 0) }} bulan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-xl bg-green-50 px-4 py-4 text-center text-sm font-medium text-green-700">
                                {{ $panel['semuaSudah'] ?? 'Tidak ada jadwal yang belum diberikan berdasarkan data jadwal saat ini.' }}
                            </p>
                        @endif
                    </div>

                </div>
            </div>
        @endforeach

    </section>

</div>

@once
    @push('scripts')
        <script>
            // Pilihan status pemberian: Sudah atau Belum.
            document.addEventListener('click', function (e) {
                const tombol = e.target.closest('[data-status-riwayat]');
                if (!tombol) return;

                const box = tombol.closest('[data-riwayat]');
                if (!box) return;

                const status = tombol.dataset.statusRiwayat;

                box.querySelectorAll('[data-status-riwayat]').forEach(function (item) {
                    const aktif = item === tombol;

                    item.className = aktif
                        ? item.dataset.kelasAktif || 'rounded-full bg-[#C9517E] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition'
                        : item.dataset.kelasNonaktif || 'rounded-full px-5 py-2.5 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
                });

                box.querySelectorAll('[data-status-panel]').forEach(function (panel) {
                    panel.classList.toggle(
                        'hidden',
                        panel.dataset.statusPanel !== status
                    );
                });
            });

            // Tab riwayat: Pengukuran, Imunisasi, Vitamin.
            document.addEventListener('click', function (e) {
                const tab = e.target.closest('[data-riwayat-tab]');
                if (!tab) return;

                const box = tab.closest('[data-riwayat]');
                if (!box) return;

                const nama = tab.dataset.riwayatTab;

                box.querySelectorAll('[data-riwayat-tab]').forEach(function (t) {
                    const aktif = t === tab;
                    t.className = aktif ? t.dataset.kelasAktif : t.dataset.kelasNonaktif;
                    t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                });

                box.querySelectorAll('[data-riwayat-panel]').forEach(function (p) {
                    p.classList.toggle('hidden', p.dataset.riwayatPanel !== nama);
                });

                // Sudah/Belum hanya muncul di tab Imunisasi dan Vitamin
                const bar = box.querySelector('[data-status-bar]');
                if (bar) {
                    bar.classList.toggle('hidden', nama === 'pengukuran');
                    bar.classList.toggle('flex', nama !== 'pengukuran');
                }
            });

            // Buka dan tutup detail setiap riwayat pemeriksaan.
            document.addEventListener('click', function (e) {
                const tombol = e.target.closest('[data-detail-toggle]');
                if (!tombol) return;

                const detail = document.getElementById(tombol.dataset.detailToggle);
                if (!detail) return;

                const sedangTerbuka = tombol.getAttribute('aria-expanded') === 'true';

                detail.classList.toggle('hidden', sedangTerbuka);
                tombol.setAttribute('aria-expanded', sedangTerbuka ? 'false' : 'true');

                const ikon = tombol.querySelector('svg');
                if (ikon) ikon.classList.toggle('rotate-180', !sedangTerbuka);
            });

            // Pilihan grafik: hanya memengaruhi kartu grafik milik anak yang bersangkutan
            document.addEventListener('change', function (e) {
                const sel = e.target.closest('[data-pilihan-grafik]');
                if (!sel) return;

                const box = sel.closest('[data-grafik-box]');
                box.querySelectorAll('[data-grafik]').forEach(function (g) {
                    g.classList.toggle('hidden', g.dataset.grafik !== sel.value);
                });
            });

            // Paginasi riwayat pengukuran (sisi tampilan saja, data tetap dari backend).
            (function () {
                if (window.__sikiaPager) return;
                window.__sikiaPager = true;

                var BTN = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
                var BTN_ON = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm';
                var BTN_OFF = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';

                function tombol(teks, kelas, aksi, label) {
                    var el = document.createElement(aksi ? 'button' : 'span');
                    el.className = kelas;
                    el.textContent = teks;
                    if (label) el.setAttribute('aria-label', label);
                    if (aksi) { el.type = 'button'; el.addEventListener('click', aksi); }
                    else if (kelas === BTN_OFF) { el.setAttribute('aria-disabled', 'true'); }
                    return el;
                }

                function detailDari(r) {
                    var t = r.querySelector('[data-detail-toggle]');
                    return t ? { tombol: t, detail: document.getElementById(t.dataset.detailToggle) } : null;
                }

                function mulai(box) {
                    var per    = parseInt(box.dataset.perPage || '10', 10);
                    var rows   = [].slice.call(box.querySelectorAll('[data-row]'));
                    var info   = box.querySelector('[data-pager-info]');
                    var nav    = box.querySelector('[data-pager-nav]');
                    var kosong = box.querySelector('[data-pager-empty]');
                    var pilih  = box.querySelector('[data-periode-filter]');
                    var state  = { page: 1, filter: '' };

                    function gambar() {
                        var daftar = rows.filter(function (r) {
                            return state.filter === '' || r.dataset.periode === state.filter;
                        });

                        var total = daftar.length;
                        var halaman = Math.max(1, Math.ceil(total / per));

                        if (state.page > halaman) state.page = halaman;

                        var awal = (state.page - 1) * per;
                        var akhir = Math.min(awal + per, total);

                        // Sembunyikan seluruh baris utama dan detail terlebih dahulu.
                        rows.forEach(function (r) {
                            r.classList.add('hidden');
                            var d = detailDari(r);
                            if (d && d.detail) d.detail.classList.add('hidden');
                        });

                        // Tampilkan baris sesuai halaman; detail mengikuti status buka/tutup.
                        daftar.slice(awal, akhir).forEach(function (r) {
                            r.classList.remove('hidden');
                            var d = detailDari(r);
                            if (d && d.detail) {
                                d.detail.classList.toggle('hidden', d.tombol.getAttribute('aria-expanded') !== 'true');
                            }
                        });

                        if (kosong) kosong.classList.toggle('hidden', total > 0);

                        if (info) {
                            info.textContent = total
                                ? 'Menampilkan ' + (awal + 1) + '–' + akhir + ' dari ' + total + ' data'
                                : 'Tidak ada data';
                        }

                        if (!nav) return;

                        nav.innerHTML = '';
                        if (halaman <= 1) return;

                        var ke = function (p) {
                            return function () { state.page = p; gambar(); };
                        };

                        nav.appendChild(state.page === 1
                            ? tombol('‹', BTN_OFF)
                            : tombol('‹', BTN + ' text-lg text-[#C9517E]', ke(state.page - 1), 'Halaman sebelumnya'));

                        var dari = Math.max(state.page - 1, 1);
                        var sampai = Math.min(state.page + 1, halaman);

                        if (dari > 1) {
                            nav.appendChild(tombol('1', BTN, ke(1)));
                            if (dari > 2) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                        }

                        for (var i = dari; i <= sampai; i++) {
                            nav.appendChild(i === state.page
                                ? tombol(String(i), BTN_ON)
                                : tombol(String(i), BTN, ke(i)));
                        }

                        if (sampai < halaman) {
                            if (sampai < halaman - 1) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                            nav.appendChild(tombol(String(halaman), BTN, ke(halaman)));
                        }

                        nav.appendChild(state.page === halaman
                            ? tombol('›', BTN_OFF)
                            : tombol('›', BTN + ' text-lg text-[#C9517E]', ke(state.page + 1), 'Halaman berikutnya'));
                    }

                    if (pilih) {
                        pilih.addEventListener('change', function () {
                            state.filter = pilih.value;
                            state.page = 1;
                            gambar();
                        });
                    }

                    gambar();
                }

                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('[data-pager]').forEach(mulai);
                });
            })();
        </script>
    @endpush
@endonce