<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Bidan;
use App\Models\Ibu;
use App\Models\Kader;
use App\Notifications\SikiaNotification;
use Illuminate\Support\Collection;

class NotifikasiRisikoService
{
    /**
     * Notifikasi risiko tinggi pada pemeriksaan ibu hamil.
     */
    public function kirimRisikoIbu(
        Ibu $ibu,
        array $risiko,
        int $pemeriksaanId
    ): void {
        $namaIbu = $ibu->user?->name ?? 'Ibu hamil';

        $isi = "Pemeriksaan {$namaIbu} menunjukkan risiko kehamilan tinggi. "
            . 'Skor risiko: ' . ($risiko['skor_risiko'] ?? '-')
            . '. Faktor: '
            . implode(', ', $risiko['faktor_risiko'] ?? []);

        $this->kirimKeWilayah(
            $ibu,
            'Peringatan Risiko Kehamilan Tinggi',
            $isi,
            [
                'jenis_pemeriksaan' => 'kehamilan',
                'ibu_id' => $ibu->id,
                'pemeriksaan_id' => $pemeriksaanId,
                'tingkat_risiko' => 'tinggi',
                'skor_risiko' => $risiko['skor_risiko'] ?? null,
                'perlu_rujukan_segera' =>
                    $risiko['perlu_rujukan_segera'] ?? false,
            ]
        );
    }

    /**
     * Notifikasi risiko tinggi pada pemeriksaan anak.
     */
    public function kirimRisikoAnak(
        Anak $anak,
        array $hasil,
        int $pemeriksaanId
    ): void {
        $anak->loadMissing([
            'ibu.user',
            'ibu.wilayahKerja',
        ]);

        $ibu = $anak->ibu;

        if (! $ibu) {
            return;
        }

        $namaAnak = $anak->nama_anak ?? 'Anak';

        $isi = "Hasil pemeriksaan {$namaAnak} menunjukkan risiko kesehatan tinggi. "
            . 'Status stunting: '
            . ($hasil['status_stunting'] ?? '-')
            . '. Mohon segera ditindaklanjuti.';

        $this->kirimKeWilayah(
            $ibu,
            'Peringatan Risiko Kesehatan Anak Tinggi',
            $isi,
            [
                'jenis_pemeriksaan' => 'anak',
                'ibu_id' => $ibu->id,
                'anak_id' => $anak->id,
                'pemeriksaan_id' => $pemeriksaanId,
                'tingkat_risiko' => 'tinggi',
                'status_stunting' => $hasil['status_stunting'] ?? null,
            ]
        );
    }

    /**
     * Kirim ke Ibu, Bidan, dan Kader di kelurahan/desa yang sama.
     */
    private function kirimKeWilayah(
        Ibu $ibu,
        string $judul,
        string $isi,
        array $data
    ): void {
        $ibu->loadMissing([
            'user',
            'wilayahKerja',
        ]);

        $kelurahanDesaId = $ibu->wilayahKerja?->kelurahan_desa_id;

        if (! $kelurahanDesaId) {
            return;
        }

        $bidan = Bidan::query()
            ->whereHas('wilayahKerja', function ($query) use ($kelurahanDesaId) {
                $query->where('kelurahan_desa_id', $kelurahanDesaId);
            })
            ->with('user')
            ->get()
            ->pluck('user');

        $kader = Kader::query()
            ->whereHas('wilayahKerja', function ($query) use ($kelurahanDesaId) {
                $query->where('kelurahan_desa_id', $kelurahanDesaId);
            })
            ->with('user')
            ->get()
            ->pluck('user');

        $penerima = collect([$ibu->user])
            ->merge($bidan)
            ->merge($kader)
            ->filter()
            ->unique('id');

        foreach ($penerima as $user) {
            $user->notify(new SikiaNotification(
                'risiko_tinggi',
                $judul,
                $isi,
                $data
            ));
        }
    }
}
