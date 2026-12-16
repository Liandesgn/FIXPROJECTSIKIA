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
 * Menghitung skor dan tingkat risiko.
 */


/**
 * Menghitung skor dan tingkat risiko.
 */
public function hitungRisiko(
    Ibu $ibu,
    array $data
): array {
    $sistolik = (int) $data['tekanan_sistolik'];
    $diastolik = (int) $data['tekanan_diastolik'];

    // Mengambil tanggal pemeriksaan.
    $tanggalPemeriksaan = Carbon::parse(
        $data['tgl_pemeriksaan']
            ?? $data['tanggal_pemeriksaan']
            ?? now()
    )->startOfDay();

    // Menentukan batas usia kehamilan berdasarkan HPL.
    $hpl = $ibu->hpl
        ? Carbon::parse($ibu->hpl)->startOfDay()
        : null;

    $sudah20Minggu = $hpl !== null
        && $tanggalPemeriksaan->greaterThanOrEqualTo(
            $hpl->copy()->subDays(140)
        );

    $sudah42Minggu = $hpl !== null
        && $tanggalPemeriksaan->greaterThanOrEqualTo(
            $hpl->copy()->addDays(14)
        );

    // Mengubah proteinuria menjadi angka.
    $proteinuria = trim((string) ($data['proteinuria'] ?? ''));

    $nilaiProteinuria = match ($proteinuria) {
        'Negatif', 'negatif', '0' => 0,
        '+1', '1', '1+' => 1,
        '+2', '2', '2+' => 2,
        '+3', '3', '3+' => 3,
        '+4', '4', '4+' => 4,
        default => null,
    };

    $proteinPositif = $nilaiProteinuria !== null
        && $nilaiProteinuria >= 1;

    $proteinNegatif = $nilaiProteinuria === 0;

    // Pemeriksaan gejala berat.
    $gejalaBerat = (bool) (
        ($data['sakit_kepala_hebat'] ?? false) ||
        ($data['pandangan_kabur'] ?? false) ||
        ($data['nyeri_ulu_hati'] ?? false)
    );

    // Pemeriksaan tekanan darah.
    $hipertensi = $sistolik >= 140 || $diastolik >= 90;
    $hipertensiBerat = $sistolik >= 160 || $diastolik >= 110;
    $tekananDarahNormal = !$hipertensi;

    $faktor = [];
    $peringatan = null;
    $perluRujukanSegera = false;

    /*
     * A. RISIKO TINGGI
     */

    // T1: Sudah memasuki usia 20 minggu dan tekanan darah sangat tinggi.
    if ($sudah20Minggu && $hipertensiBerat) {
        $tingkatRisiko = 'tinggi';
        $faktor[] = 'Preeklamsia berat: tekanan darah sangat tinggi pada usia kehamilan 20 minggu atau lebih';
        $peringatan = 'Segera rujuk ibu hamil.';
        $perluRujukanSegera = true;
    }

    // T2: Sudah memasuki usia 20 minggu dan ada gejala berat.
    elseif ($sudah20Minggu && $gejalaBerat) {
        $tingkatRisiko = 'tinggi';
        $faktor[] = 'Gejala berat pada usia kehamilan 20 minggu atau lebih';
        $peringatan = 'Segera rujuk ibu hamil.';
        $perluRujukanSegera = true;
    }

    // T3: Sudah memasuki usia 20 minggu, hipertensi, dan proteinuria >= +1.
    elseif ($sudah20Minggu && $hipertensi && $proteinPositif) {
        $tingkatRisiko = 'tinggi';
        $faktor[] = 'Tekanan darah tinggi disertai proteinuria minimal +1';
    }

    // T4: Belum memasuki usia 20 minggu dan tekanan darah tinggi.
    elseif (!$sudah20Minggu && $hipertensi) {
        $tingkatRisiko = 'tinggi';
        $faktor[] = 'Hipertensi sebelum usia kehamilan 20 minggu';
    }

    // T5: Sudah melewati HPL 14 hari dan ibu masih hamil.
    elseif ($sudah42Minggu && $ibu->sedangHamil()) {
        $tingkatRisiko = 'tinggi';
        $faktor[] = 'Kehamilan lewat waktu: usia kehamilan 42 minggu atau lebih dan belum melahirkan';
    }

    /*
     * B. RISIKO SEDANG
     */

    // S1: Sudah memasuki usia 20 minggu, hipertensi, dan proteinuria negatif.
    elseif ($sudah20Minggu && $hipertensi && $proteinNegatif) {
        $tingkatRisiko = 'sedang';
        $faktor[] = 'Tekanan darah tinggi tanpa proteinuria';
    }

    // S2: Sudah memasuki usia 20 minggu, tekanan darah normal, dan proteinuria >= +1.
    elseif ($sudah20Minggu && $tekananDarahNormal && $proteinPositif) {
        $tingkatRisiko = 'sedang';
        $faktor[] = 'Proteinuria positif dengan tekanan darah normal';
        $peringatan = 'Perlu pemantauan dan pemeriksaan lanjutan.';
    }

    // S3: Belum memasuki usia 20 minggu, gejala berat, dan tekanan darah normal.
    elseif (!$sudah20Minggu && $tekananDarahNormal && $gejalaBerat) {
        $tingkatRisiko = 'sedang';
        $faktor[] = 'Gejala berat sebelum usia kehamilan 20 minggu dengan tekanan darah normal';
        $peringatan = 'Perlu pemantauan dan pemeriksaan lanjutan.';
    }

    /*
     * C. NORMAL
     */

    else {
        $tingkatRisiko = 'rendah';

        // N2: Sebelum 20 minggu, tekanan darah normal,
        // proteinuria positif, dan tidak ada gejala berat.
        if (
            !$sudah20Minggu &&
            $tekananDarahNormal &&
            $proteinPositif &&
            !$gejalaBerat
        ) {
            $faktor[] = 'Proteinuria positif sebelum usia kehamilan 20 minggu dengan tekanan darah normal dan tanpa gejala berat';
            $peringatan = 'Perlu perhatian dan pemantauan proteinuria.';
        }

        // N1: Tidak memenuhi kriteria risiko tinggi maupun sedang.
        else {
            $faktor[] = 'Tidak memenuhi kriteria risiko tinggi maupun risiko sedang';
        }
    }

    // Skor sebagai penanda kategori risiko.
    $skor = match ($tingkatRisiko) {
        'tinggi' => 10,
        'sedang' => 6,
        default => 2,
    };

    return [
        'skor_risiko' => $skor,
        'tingkat_risiko' => $tingkatRisiko,
        'faktor_risiko' => $faktor,
        'perlu_rujukan_segera' => $perluRujukanSegera,
        'peringatan' => $peringatan,
    ];
}

}
