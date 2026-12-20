<?php

namespace Database\Seeders;

use App\Models\JadwalImunisasi;
use Illuminate\Database\Seeder;

class JadwalImunisasiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'jenis_vaksin' => 'Hepatitis B-0',
                'dosis' => '0,5 ml, intramuskular',
                'usia_min_bulan' => 0,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => 'Diberikan maksimal 24 jam setelah lahir',
            ],
            [
                'jenis_vaksin' => 'Polio Tetes (bOPV), 0-1 bulan',
                'dosis' => '2 tetes, oral, dosis 1',
                'usia_min_bulan' => 0,
                'usia_maks_bulan' => 1,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'BCG',
                'dosis' => '0,05 ml, intrakutan, dosis 1',
                'usia_min_bulan' => 1,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Polio Tetes (bOPV), 2 bulan',
                'dosis' => '2 tetes, oral, dosis 2',
                'usia_min_bulan' => 2,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'DPT-HB-Hib, 2 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 1',
                'usia_min_bulan' => 2,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'PCV, 2 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 1',
                'usia_min_bulan' => 2,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Rotavirus (RV), 2 bulan',
                'dosis' => '5 tetes, oral, dosis 1',
                'usia_min_bulan' => 2,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Polio Tetes (bOPV), 3 bulan',
                'dosis' => '2 tetes, oral, dosis 3',
                'usia_min_bulan' => 3,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'DPT-HB-Hib, 3 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 2',
                'usia_min_bulan' => 3,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'PCV, 3 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 2',
                'usia_min_bulan' => 3,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Rotavirus (RV), 3 bulan',
                'dosis' => '5 tetes, oral, dosis 2',
                'usia_min_bulan' => 3,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Polio Tetes (bOPV), 4 bulan',
                'dosis' => '2 tetes, oral, dosis 4',
                'usia_min_bulan' => 4,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'DPT-HB-Hib, 4 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 3',
                'usia_min_bulan' => 4,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Rotavirus (RV), 4 bulan',
                'dosis' => '5 tetes, oral, dosis 3',
                'usia_min_bulan' => 4,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Polio Suntik (IPV), 4 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 1',
                'usia_min_bulan' => 4,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Polio Suntik (IPV), 9 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 2',
                'usia_min_bulan' => 9,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'Campak Rubela (MR), 9 bulan',
                'dosis' => '0,5 ml, subkutan, dosis 1',
                'usia_min_bulan' => 9,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => null,
            ],
            [
                'jenis_vaksin' => 'JE (daerah tertentu), 10 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 1',
                'usia_min_bulan' => 10,
                'usia_maks_bulan' => null,
                'wajib_nasional' => false,
                'keterangan' => 'Hanya untuk daerah tertentu',
            ],
            [
                'jenis_vaksin' => 'PCV lanjutan, 12 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 3',
                'usia_min_bulan' => 12,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => 'Dosis lanjutan',
            ],
            [
                'jenis_vaksin' => 'DPT-HB-Hib lanjutan, 18 bulan',
                'dosis' => '0,5 ml, intramuskular, dosis 4',
                'usia_min_bulan' => 18,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => 'Dosis lanjutan',
            ],
            [
                'jenis_vaksin' => 'Campak Rubela (MR) lanjutan, 18 bulan',
                'dosis' => '0,5 ml, subkutan, dosis 2',
                'usia_min_bulan' => 18,
                'usia_maks_bulan' => null,
                'wajib_nasional' => true,
                'keterangan' => 'Dosis lanjutan',
            ],
        ];

        foreach ($data as $item) {
            JadwalImunisasi::updateOrCreate(
                [
                    'jenis_vaksin' => $item['jenis_vaksin'],
                    'usia_min_bulan' => $item['usia_min_bulan'],
                ],
                [
                    'dosis' => $item['dosis'],
                    'usia_maks_bulan' => $item['usia_maks_bulan'],
                    'wajib_nasional' => $item['wajib_nasional'],
                    'keterangan' => $item['keterangan'],
                ]
            );
        }
    }
}