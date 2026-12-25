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

        $tanggalAwal = Carbon::parse($ibu->tanggal_pemeriksaan_awal)->startOfDay();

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
        return intdiv(
            $this->hitungUsiaKehamilanDalamHari($ibu, $tanggalPemeriksaan),
            7
        );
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
        $sisaHari = (40 * 7) - ($usiaKehamilan * 7);

        return Carbon::parse($tanggalPemeriksaan)->addDays($sisaHari);
    }

    /**
     * Menghitung skor, tingkat risiko, dan faktor risiko kehamilan.
     */
    public function hitungRisiko(Ibu $ibu, array $data): array
    {
        foreach (['usia_kehamilan', 'tekanan_sistolik', 'tekanan_diastolik'] as $kolom) {
            if (!is_numeric($data[$kolom] ?? null)) {
                throw new \InvalidArgumentException("Data {$kolom} belum lengkap.");
            }
        }

        $usiaMinggu = (int) $data['usia_kehamilan'];
        $sistolik = (int) $data['tekanan_sistolik'];
        $diastolik = (int) $data['tekanan_diastolik'];
        $belumMelahirkan = $ibu->sedangHamil();

        $nilaiProteinuria = match (strtolower(trim((string) ($data['proteinuria'] ?? '')))) {
            'negatif', '0' => 0,
            '+', '+1', '1', '1+' => 1,
            '+2', '2', '2+' => 2,
            '+3', '3', '3+' => 3,
            '+4', '4', '4+' => 4,
            default => null,
        };

        $gejalaBerat = filter_var($data['gejala_berat'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // LILA dan Hb yang kosong tidak dianggap rendah.
        $lila = is_numeric($data['lila'] ?? null) ? (float) $data['lila'] : null;
        $hb = is_numeric($data['hb'] ?? null) ? (float) $data['hb'] : null;

        $sudah20Minggu = $usiaMinggu >= 20;
        $hipertensi = $sistolik >= 140 || $diastolik >= 90;
        $hipertensiBerat = $sistolik >= 160 || $diastolik >= 110;
        $proteinPositif = $nilaiProteinuria !== null && $nilaiProteinuria >= 1;

        // kode => [terpenuhi, keterangan]
        $aturan = [
            // Risiko tinggi
            'T1' => [$sudah20Minggu && $hipertensiBerat,
                'Tekanan darah sangat tinggi'],
            'T2' => [$sudah20Minggu && $gejalaBerat,
                'Gejala berat pada usia kehamilan 20 minggu atau lebih'],
            'T3' => [$sudah20Minggu && $hipertensi && $proteinPositif,
                'Tekanan darah tinggi disertai proteinuria minimal +1'],
            'T4' => [!$sudah20Minggu && $hipertensi,
                'Hipertensi sebelum usia kehamilan 20 minggu'],
            'T5' => [$usiaMinggu >= 42 && $belumMelahirkan,
                'Kehamilan lewat waktu, 42 minggu atau lebih'],

            // Risiko sedang
            'S1' => [$sudah20Minggu && $hipertensi && $nilaiProteinuria === 0,
                'Tekanan darah tinggi tanpa proteinuria'],
            'S2' => [$sudah20Minggu && !$hipertensi && $proteinPositif,
                'Proteinuria positif dengan tekanan darah normal'],
            'S3' => [!$sudah20Minggu && !$hipertensi && $gejalaBerat,
                'Gejala berat sebelum 20 minggu dengan tekanan darah normal'],
            'S4' => [$usiaMinggu === 41 && $belumMelahirkan,
                'Kehamilan melewati HPL, usia 41 minggu'],

            // Catatan dan faktor tambahan
            'N2' => [!$sudah20Minggu && !$hipertensi && $proteinPositif && !$gejalaBerat,
                'Proteinuria positif sebelum 20 minggu tanpa gejala berat'],
            'L1' => [$lila !== null && $lila < 23.5,
                'LILA kurang dari 23,5 cm'],
            'H1' => [$hb !== null && $hb < 11,
                'Hemoglobin kurang dari 11 g/dL'],
        ];

        $terpenuhi = array_filter($aturan, fn (array $item) => $item[0]);
        $kodeFaktor = array_keys($terpenuhi);
        $keteranganFaktor = array_column($terpenuhi, 1);

        $tinggi = (bool) array_intersect($kodeFaktor, ['T1', 'T2', 'T3', 'T4', 'T5']);
        $sedang = (bool) array_intersect($kodeFaktor, ['S1', 'S2', 'S3', 'S4']);

        // Jangan nyatakan normal jika proteinuria belum diperiksa.
        if (!$tinggi && !$sedang && $sudah20Minggu && $nilaiProteinuria === null) {
            throw new \InvalidArgumentException('Data proteinuria belum lengkap.');
        }

        if ($kodeFaktor === []) {
            $kodeFaktor = ['N1'];
            $keteranganFaktor = ['Tidak memenuhi kriteria risiko tinggi maupun sedang'];
        }

        $tingkatRisiko = $tinggi ? 'tinggi' : ($sedang ? 'sedang' : 'rendah');
        $perluRujukanSegera = (bool) array_intersect($kodeFaktor, ['T1', 'T2']);

        $peringatan = match (true) {
            $perluRujukanSegera => 'Perlu penanganan segera di fasilitas kesehatan.',
            $tinggi => 'Perlu pemeriksaan segera oleh dokter.',
            in_array('S3', $kodeFaktor, true) => 'Gejala berat: segera periksakan ke fasilitas kesehatan.',
            $sedang => 'Perlu pemantauan dan pemeriksaan lanjutan.',
            in_array('N2', $kodeFaktor, true) => 'Perlu perhatian dan pemeriksaan ulang proteinuria.',
            (bool) array_intersect($kodeFaktor, ['L1', 'H1']) => 'Perlu tindak lanjut LILA/Hb.',
            default => null,
        };

        return [
            'skor_risiko' => match ($tingkatRisiko) {
                'tinggi' => 10,
                'sedang' => 6,
                default => 2,
            },
            'tingkat_risiko' => $tingkatRisiko,
            'kode_faktor' => $kodeFaktor,
            'faktor_risiko' => $keteranganFaktor,
            'perlu_rujukan_segera' => $perluRujukanSegera,
            'peringatan' => $peringatan,
            'pesan_hpl' => $usiaMinggu === 40 && $belumMelahirkan
                ? 'Sudah mencapai HPL, siapkan rencana persalinan.'
                : null,
        ];
    }
}