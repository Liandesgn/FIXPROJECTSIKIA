<?php

namespace App\Services;

use App\Models\Ibu;
use Carbon\Carbon;

class PemeriksaanIbuService
{
    /**
     * Menghitung total usia kehamilan dalam hari.
     */
    public function hitungUsiaKehamilanDalamHari(
        Ibu $ibu,
        Carbon|string|null $tanggalPemeriksaan = null
    ): int {
        if (
            !$ibu->sedangHamil() ||
            $ibu->usia_kehamilan === null ||
            !$ibu->tanggal_pemeriksaan_awal
        ) {
            throw new \InvalidArgumentException(
                'Data awal kehamilan ibu belum lengkap.'
            );
        }

        $tanggalAwal = Carbon::parse(
            $ibu->tanggal_pemeriksaan_awal
        )->startOfDay();

        $tanggalAcuan = $tanggalPemeriksaan
            ? Carbon::parse($tanggalPemeriksaan)->startOfDay()
            : now()->startOfDay();

        if ($tanggalAcuan->lt($tanggalAwal)) {
            throw new \InvalidArgumentException(
                'Tanggal pemeriksaan tidak boleh sebelum tanggal pemeriksaan awal.'
            );
        }

        $selisihHari = (int) $tanggalAwal->diffInDays($tanggalAcuan);

        return ((int) $ibu->usia_kehamilan * 7) + $selisihHari;
    }

    /**
     * Menghitung usia kehamilan dalam minggu.
     */
    public function hitungUsiaKehamilan(
        Ibu $ibu,
        Carbon|string|null $tanggalPemeriksaan = null
    ): int {
        $totalHari = $this->hitungUsiaKehamilanDalamHari(
            $ibu,
            $tanggalPemeriksaan
        );

        return intdiv($totalHari, 7);
    }

    /**
     * Mengubah total hari menjadi minggu dan hari.
     */
    public function formatUsiaKehamilan(int $totalHari): string
    {
        $minggu = intdiv($totalHari, 7);
        $hari = $totalHari % 7;

        return "{$minggu} minggu {$hari} hari";
    }

    /**
     * Menghitung perkiraan hari lahir.
     */
    public function hitungHpl(
        int $usiaKehamilan,
        Carbon|string $tanggalPemeriksaan
    ): Carbon {
        $tanggal = Carbon::parse($tanggalPemeriksaan);

        $sisaHari = (40 * 7) - ($usiaKehamilan * 7);

        return $tanggal->copy()->addDays($sisaHari);
    }

    /**
     * Menghitung skor, tingkat risiko, dan faktor risiko kehamilan.
     */
    public function hitungRisiko(
        Ibu $ibu,
        array $data
    ): array {
        $sistolik = (int) $data['tekanan_sistolik'];
        $diastolik = (int) $data['tekanan_diastolik'];

       $usiaMinggu = (int) ($data['usia_kehamilan'] ?? 0);

        $sudah20Minggu = $usiaMinggu >= 20;
        $belumMelahirkan = $ibu->sedangHamil();

        $sudah42Minggu = $usiaMinggu >= 42;
        $sudah41Minggu = $usiaMinggu >= 41 && $usiaMinggu < 42;

        // Mengubah hasil proteinuria menjadi nilai angka.
        $proteinuria = strtolower(trim((string) ($data['proteinuria'] ?? '')));

        $nilaiProteinuria = match ($proteinuria) {
            'negatif', '0' => 0,
            '+', '+1', '1', '1+' => 1,
            '+2', '2', '2+' => 2,
            '+3', '3', '3+' => 3,
            '+4', '4', '4+' => 4,
            default => null,
        };

        $proteinPositif = $nilaiProteinuria !== null
            && $nilaiProteinuria >= 1;

        $proteinNegatif = $nilaiProteinuria === 0;

        // Membaca input gejala berat dari form.
        $gejalaBerat = filter_var(
            $data['gejala_berat'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        // Menghitung kondisi tekanan darah.
        $hipertensi = $sistolik >= 140 || $diastolik >= 90;

        $hipertensiBerat = $sistolik >= 160 || $diastolik >= 110;

        $tekananDarahNormal = !$hipertensi;

        $lila = (float) ($data['lila'] ?? 0);
        $hb = (float) ($data['hb'] ?? 0);

        // Faktor tambahan LILA dan Hb.
        $lilaRendah = $lila < 23.5;
        $hbRendah = $hb < 11;


        $kodeFaktor = [];
        $keteranganFaktor = [];
        $peringatan = null;
        $perluRujukanSegera = false;


        $pesanHpl = null;

        if ($usiaMinggu === 40 && $belumMelahirkan) {
            $pesanHpl = 'Sudah mencapai HPL, siapkan rencana persalinan.';
        }

       
/*
 * A. RISIKO TINGGI
 */

// T1: Preeklamsia berat (TD sangat tinggi).
if ($sudah20Minggu && $hipertensiBerat) {
    $kodeFaktor[] = 'T1';
    $keteranganFaktor[] = 'Tekanan darah sangat tinggi';
    $perluRujukanSegera = true;
}

// T2: Gejala berat pada usia kehamilan >= 20 minggu.
if ($sudah20Minggu && $gejalaBerat) {
    $kodeFaktor[] = 'T2';
    $keteranganFaktor[] = 'Gejala berat yang mengarah pada kemungkinan komplikasi kehamilan';
    $perluRujukanSegera = true;
}

// T3: Preeklamsia.
if (
    $sudah20Minggu &&
    $hipertensi &&
    $proteinPositif
) {
    $kodeFaktor[] = 'T3';
    $keteranganFaktor[] = 'Tekanan darah tinggi disertai proteinuria minimal +1';
}

// T4: Hipertensi sebelum 20 minggu.
if (
    !$sudah20Minggu &&
    $hipertensi
) {
    $kodeFaktor[] = 'T4';
    $keteranganFaktor[] = 'Hipertensi sebelum usia kehamilan 20 minggu';
}
// T5: Kehamilan mencapai 42 minggu dan ibu belum melahirkan.
if ($sudah42Minggu && $belumMelahirkan) {
    $kodeFaktor[] = 'T5';
    $keteranganFaktor[] = 'Kehamilan lewat waktu, usia kehamilan 42 minggu atau lebih';
}


// Faktor tambahan: LILA.
if ($lilaRendah) {
    $kodeFaktor[] = 'L1';
    $keteranganFaktor[] = 'LILA kurang dari 23,5 cm';
}

// Faktor tambahan: Hemoglobin.
if ($hbRendah) {
    $kodeFaktor[] = 'H1';
    $keteranganFaktor[] = 'Hemoglobin kurang dari 11 g/dL';
}

// S4: Kehamilan 41 sampai kurang dari 42 minggu dan ibu belum melahirkan.
if ($sudah41Minggu && $belumMelahirkan) {
    $kodeFaktor[] = 'S4';
    $keteranganFaktor[] = 'Kehamilan melewati HPL, usia 41 sampai kurang dari 42 minggu';
}


        /*
         * B. RISIKO SEDANG
         */

        // S1: Hipertensi tanpa proteinuria pada usia >= 20 minggu.
        if (
            $sudah20Minggu &&
            $hipertensi &&
            $proteinNegatif
        ) {
            $kodeFaktor[] = 'S1';
            $keteranganFaktor[] = 'Tekanan darah tinggi tanpa proteinuria';
        }

        // S2: Proteinuria positif dan tekanan darah normal pada usia >= 20 minggu.
        if (
            $sudah20Minggu &&
            $tekananDarahNormal &&
            $proteinPositif
        ) {
            $kodeFaktor[] = 'S2';
            $keteranganFaktor[] = 'Proteinuria positif dengan tekanan darah normal';
        }

        // S3: Gejala berat sebelum 20 minggu dan tekanan darah normal.
        if (
            !$sudah20Minggu &&
            $tekananDarahNormal &&
            $gejalaBerat
        ) {
            $kodeFaktor[] = 'S3';
            $keteranganFaktor[] = 'Gejala berat sebelum usia kehamilan 20 minggu dengan tekanan darah normal';
        }

        /*
         * C. RISIKO RENDAH
         */

        // N2: Proteinuria positif sebelum 20 minggu tanpa hipertensi dan gejala berat.
        if (
            !$sudah20Minggu &&
            $tekananDarahNormal &&
            $proteinPositif &&
            !$gejalaBerat
        ) {
            $kodeFaktor[] = 'N2';
            $keteranganFaktor[] = 'Proteinuria positif sebelum 20 minggu tanpa gejala berat';
        }

        // N1: Tidak memenuhi kriteria faktor lainnya.
    if (
    empty($kodeFaktor)
) {
            $kodeFaktor[] = 'N1';
            $keteranganFaktor[] = 'Tidak memenuhi kriteria risiko tinggi maupun sedang';
        }

       
/*
 * Menentukan tingkat risiko berdasarkan prioritas.
 */

$adaRisikoTinggi = collect($kodeFaktor)
    ->contains(fn ($kode) => in_array(
        $kode,
        ['T1', 'T2', 'T3', 'T4', 'T5']
    ));

$adaRisikoSedang = collect($kodeFaktor)
    ->contains(fn ($kode) => in_array(
        $kode,
      ['S1', 'S2', 'S3', 'S4']
    ));



// Menentukan tingkat risiko berdasarkan faktor yang ditemukan.
if ($adaRisikoTinggi) {
    $tingkatRisiko = 'tinggi';
} elseif ($adaRisikoSedang) {
    $tingkatRisiko = 'sedang';
} else {
    $tingkatRisiko = 'rendah';
}

// Menentukan peringatan.
if ($perluRujukanSegera) {
    $peringatan = 'Perlu penanganan segera di fasilitas kesehatan.';
} elseif ($adaRisikoSedang) {
    $peringatan = 'Perlu pemantauan dan pemeriksaan lanjutan.';
} elseif (in_array('N2', $kodeFaktor)) {
    $peringatan = 'Perlu perhatian dan pemeriksaan ulang proteinuria.';
}

// Menentukan skor berdasarkan tingkat risiko.
$skor = match ($tingkatRisiko) {
    'tinggi' => 10,
    'sedang' => 6,
    default => 2,
};

return [
    'skor_risiko' => $skor,
    'tingkat_risiko' => $tingkatRisiko,
    'kode_faktor' => $kodeFaktor,
    'faktor_risiko' => $keteranganFaktor,
    'perlu_rujukan_segera' => $perluRujukanSegera,
    'peringatan' => $peringatan,
    'pesan_hpl' => $pesanHpl,
];
    }
}
