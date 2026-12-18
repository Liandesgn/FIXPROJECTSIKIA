<?php

namespace App\Support;

class DampakRisiko
{
    public const ANAK_NORMAL = 'Normal';
    public const ANAK_WASPADA = 'Normal (Waspada)';
    public const ANAK_PENDEK = 'Pendek (Stunting)';
    public const ANAK_SANGAT_PENDEK = 'Sangat Pendek';

    /**
     * Status, alasan perhatian, dan dampak untuk Ibu hamil.
     */
    public static function ibu(?string $risiko): array
    {
        return match (strtolower(trim((string) $risiko))) {
            'rendah' => [
                'status' => 'Rendah',
                'alasan' => '-',
                'dampak' => 'Kehamilan berjalan normal. Tetap lanjutkan pemeriksaan rutin supaya perubahan kondisi cepat terdeteksi.',
            ],
            'sedang' => [
                'status' => 'Sedang',
                'alasan' => 'Tekanan darah meningkat',
                'dampak' => 'Bisa berkembang menjadi preeklamsia. Meningkatkan risiko gangguan aliran darah ke plasenta, janin tumbuh kurang optimal, dan persalinan lebih awal.',
            ],
            'tinggi' => [
                'status' => 'Tinggi',
                'alasan' => 'Indikasi preeklamsia',
                'dampak' => 'Pada ibu: kejang (eklamsia), stroke, gangguan fungsi hati dan ginjal, perdarahan, bahkan kematian ibu. Pada bayi: pertumbuhan terhambat, lahir prematur, gawat janin, dan kematian dalam kandungan.',
            ],
            default => ['status' => '-', 'alasan' => '-', 'dampak' => '-'],
        };
    }

    /**
     * Status, alasan perhatian, dan dampak untuk Anak.
     * Anak tanpa label stunting yang masuk daftar risiko dianggap Normal (Waspada).
     */
    public static function anak(?string $stunting): array
    {
        $nilai = strtolower(trim((string) $stunting));

        if (str_contains($nilai, 'sangat')) {
            return [
                'status' => self::ANAK_SANGAT_PENDEK,
                'alasan' => 'Tinggi badan jauh di bawah standar',
                'dampak' => 'Dampaknya sama dengan stunting tetapi lebih berat dan lebih sulit dipulihkan, terutama kalau sudah melewati 2 tahun pertama. Perlu intervensi gizi dan pemeriksaan lanjutan (misalnya ke puskesmas atau dokter anak) untuk mencari penyebab.',
            ];
        }

        if (str_contains($nilai, 'pendek')) {
            return [
                'status' => self::ANAK_PENDEK,
                'alasan' => 'Tinggi badan di bawah standar',
                'dampak' => 'Jangka pendek: mudah sakit, perkembangan motorik dan bicara lambat. Jangka panjang: kemampuan belajar dan kecerdasan berkurang, tinggi badan dewasa kurang, serta risiko penyakit tidak menular (diabetes, hipertensi) dan produktivitas lebih rendah.',
            ];
        }

        if ($nilai === 'normal') {
            return [
                'status' => self::ANAK_NORMAL,
                'alasan' => '-',
                'dampak' => 'Pertumbuhan sesuai standar. Lanjutkan penimbangan dan pengukuran rutin tiap bulan.',
            ];
        }

        return [
            'status' => self::ANAK_WASPADA,
            'alasan' => 'Pertumbuhan perlu dipantau',
            'dampak' => 'Belum stunting, tetapi mendekati batas. Kalau penyebabnya (asupan gizi, sering sakit, pola asuh) tidak diperbaiki, anak bisa turun menjadi stunting.',
        ];
    }
}