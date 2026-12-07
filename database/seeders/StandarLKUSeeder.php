<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder standar Lingkar Kepala menurut Umur (LK/U) WHO.
 *
 * Sumber: WHO Child Growth Standards - Head circumference-for-age.
 * Cakupan: umur 0-60 bulan, laki-laki (L) dan perempuan (P).
 * Nilai: Median (persentil ke-50), dalam cm.
 *
 * Total: 122 baris.
 * Aman dijalankan berulang menggunakan upsert.
 */
class StandarLKUSeeder extends Seeder
{
    private const TABLE = 'standar_lku';

    public function run(): void
    {
        $now = now();
        $records = [];

        foreach ($this->data() as $gender => $medians) {
            foreach ($medians as $umur => $median) {
                $records[] = [
                    'jenis_kelamin' => $gender,
                    'umur_bulan' => $umur,
                    'median' => $median,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($records) {
            DB::table(self::TABLE)->upsert(
                $records,
                ['jenis_kelamin', 'umur_bulan'],
                ['median', 'updated_at']
            );
        });

        $this->command?->info(
            count($records) . ' baris standar LK/U WHO berhasil diproses.'
        );
    }

    /**
     * Data median WHO LK/U dalam cm.
     * Urutan indeks dimulai dari umur 0 sampai 60 bulan.
     *
     * @return array<string, array<int, float>>
     */
    private function data(): array
    {
        return [
            // Laki-laki (L)
            'L' => [
                34.5, 37.3, 39.1, 40.5, 41.6,
                42.6, 43.3, 44.0, 44.5, 45.0,
                45.4, 45.8, 46.1, 46.3, 46.6,
                46.8, 47.0, 47.2, 47.4, 47.5,
                47.7, 47.8, 48.0, 48.1, 48.3,
                48.4, 48.5, 48.6, 48.7, 48.8,
                48.9, 49.0, 49.1, 49.2, 49.3,
                49.4, 49.5, 49.5, 49.6, 49.7,
                49.7, 49.8, 49.9, 49.9, 50.0,
                50.1, 50.1, 50.2, 50.2, 50.3,
                50.3, 50.4, 50.4, 50.4, 50.5,
                50.5, 50.6, 50.6, 50.7, 50.7,
                50.7,
            ],

            // Perempuan (P)
            'P' => [
                33.9, 36.5, 38.3, 39.5, 40.6,
                41.5, 42.2, 42.8, 43.4, 43.8,
                44.2, 44.6, 44.9, 45.2, 45.4,
                45.7, 45.9, 46.1, 46.2, 46.4,
                46.6, 46.7, 46.9, 47.0, 47.2,
                47.3, 47.5, 47.6, 47.7, 47.8,
                47.9, 48.0, 48.1, 48.2, 48.3,
                48.4, 48.5, 48.6, 48.7, 48.7,
                48.8, 48.9, 49.0, 49.0, 49.1,
                49.2, 49.2, 49.3, 49.3, 49.4,
                49.4, 49.5, 49.5, 49.6, 49.6,
                49.7, 49.7, 49.8, 49.8, 49.9,
                49.9,
            ],
        ];
    }
}
