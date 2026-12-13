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
    public function hitungRisiko(
        Ibu $ibu,
        array $data
    ): array {
        $usiaKehamilan = (int) $data['usia_kehamilan'];

        $skor = 2;
        $faktor = [];

        $usiaIbu = $ibu->tgl_lahir
            ? Carbon::parse($ibu->tgl_lahir)->age
            : null;

        if ($usiaIbu !== null && ($usiaIbu < 20 || $usiaIbu > 35)) {
            $skor += 4;
            $faktor[] = 'Usia ibu kurang dari 20 tahun atau lebih dari 35 tahun';
        }

        $jumlahAnak = $ibu->anak()->count();

        if ($jumlahAnak >= 4) {
            $skor += 4;
            $faktor[] = 'Jumlah anak 4 atau lebih';
        }

        $anakTerakhir = $ibu->anak()
            ->whereNotNull('tgl_lahir')
            ->orderByDesc('tgl_lahir')
            ->first();

        if ($anakTerakhir && $anakTerakhir->tgl_lahir) {
            $tanggalKonsepsi = Carbon::parse(
                $data['tgl_pemeriksaan']
            )->subWeeks($usiaKehamilan);

            $jarakBulan = Carbon::parse(
                $anakTerakhir->tgl_lahir
            )->diffInMonths($tanggalKonsepsi, false);

            if ($jarakBulan >= 0 && $jarakBulan < 24) {
                $skor += 4;
                $faktor[] = 'Jarak kehamilan kurang dari 24 bulan';
            }
        }

        if ((float) $data['tinggi_badan'] < 145) {
            $skor += 4;
            $faktor[] = 'Tinggi badan ibu kurang dari 145 cm';
        }

        if ((float) $data['lila'] < 23.5) {
            $skor += 4;
            $faktor[] = 'LILA kurang dari 23,5 cm';
        }

        if ((float) $data['hb'] < 11) {
            $skor += 4;
            $faktor[] = 'Hemoglobin kurang dari 11 g/dL';
        }

        $sistolik = (int) $data['tekanan_sistolik'];
        $diastolik = (int) $data['tekanan_diastolik'];

        $proteinuria = (string) $data['proteinuria'];

        $hipertensi = $sistolik >= 140 || $diastolik >= 90;

        $proteinPositif = in_array(
            strtolower($proteinuria),
            ['+', 'positif', 'positive', '1+', '2+', '3+', '4+'],
            true
        );

        $preeklamsia = $usiaKehamilan >= 20
            && $hipertensi
            && $proteinPositif;

        if (
            $usiaKehamilan >= 20 &&
            $hipertensi &&
            !$proteinPositif
        ) {
            $skor += 4;
            $faktor[] = 'Hipertensi dalam kehamilan';
        }

        if ($preeklamsia) {
            $faktor[] = 'Indikasi preeklamsia';
        }

        $hipertensiBerat = $sistolik >= 160 || $diastolik >= 110;

      $risikoTinggiLangsung = $hipertensiBerat
    || (bool) $data['gejala_berat'];

        if ($hipertensiBerat) {
            $faktor[] = 'Tekanan darah mencapai kategori berat';
        }

      if ((bool) $data['gejala_berat']) {
            $faktor[] = 'Ditemukan gejala berat pada ibu hamil';
        }

        if ($usiaKehamilan >= 40) {
            $skor += 4;
            $faktor[] = 'Usia kehamilan mencapai 40 minggu atau lebih';
        }

        $posttermBerat = $usiaKehamilan >= 42;

        if ($posttermBerat) {
            $faktor[] = 'Kehamilan mencapai 42 minggu atau lebih';
        }

        if (
            $risikoTinggiLangsung ||
            $posttermBerat ||
            $preeklamsia ||
            $skor >= 10
        ) {
            $tingkatRisiko = 'tinggi';
        } elseif ($skor === 2) {
            $tingkatRisiko = 'rendah';
        } else {
            $tingkatRisiko = 'sedang';
        }

        return [
            'skor_risiko' => $skor,
            'tingkat_risiko' => $tingkatRisiko,
            'faktor_risiko' => $faktor,
            'perlu_rujukan_segera' => $risikoTinggiLangsung
                || $posttermBerat,
        ];
    }
}
