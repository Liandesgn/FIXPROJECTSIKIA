<?php

namespace App\Console\Commands;

use App\Models\Ibu;
use App\Models\Jadwal;
use App\Models\User;
use App\Notifications\SikiaNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class KirimPengingatJadwalIbu extends Command
{
    protected $signature = 'notifikasi:kirim-pengingat-ibu';

    protected $description = 'Mengirim pengingat jadwal kepada Ibu sesuai status kehamilan pada H-3 dan hari-H';

    public function handle(): int
    {
        $tanggalTarget = [
            today()->addDays(3)->toDateString() => 'pengingat_h3',
            today()->toDateString() => 'pengingat_hari_h',
        ];

        foreach ($tanggalTarget as $tanggal => $jenis) {
            $this->kirimPengingatPosyandu($tanggal, $jenis);
            $this->kirimPengingatPemeriksaan($tanggal, $jenis);
        }

        $this->info('Pengiriman pengingat jadwal Ibu selesai.');

        return self::SUCCESS;
    }

    /**
     * Pengingat Posyandu hanya untuk Ibu yang sudah melahirkan.
     */
    private function kirimPengingatPosyandu(
        string $tanggal,
        string $jenis
    ): void {
        $jadwals = Jadwal::query()
            ->whereDate('tanggal', $tanggal)
            ->whereHas('jadwalPosyandu.kegiatan')
            ->with([
                'jadwalPosyandu.kegiatan.rw',
                'jadwalPosyandu.bidan.user',
                'jadwalPosyandu.kader.user',
            ])
            ->get();

        foreach ($jadwals as $jadwal) {
            $penugasan = $jadwal->jadwalPosyandu;
            $kegiatan = $penugasan?->kegiatan;

            if (!$kegiatan) {
                continue;
            }

            // Hanya Ibu berstatus melahirkan yang menerima Posyandu.
            $queryIbu = Ibu::with('user')
                ->where('status_kehamilan', 'melahirkan');

            if ($kegiatan->rw_id) {
                $queryIbu->whereHas('rt', function ($query) use ($kegiatan) {
                    $query->where('rw_id', $kegiatan->rw_id);
                });
            } elseif ($kegiatan->rt_id) {
                $queryIbu->where('rt_id', $kegiatan->rt_id);
            } elseif ($kegiatan->id_wilayah) {
                $queryIbu->where(
                    'wilayah_kerja_id',
                    $kegiatan->id_wilayah
                );
            } else {
                continue;
            }

            $namaBidan = $penugasan?->bidan?->user?->name
                ?? 'Belum ditentukan';

            $namaKader = $penugasan?->kader?->user?->name
                ?? 'Belum ditentukan';

            $nomorRw = $kegiatan->rw?->nomor_rw;
            $rw = $nomorRw ? 'RW ' . $nomorRw : '-';

            $namaKegiatan = $jadwal->jenis_kegiatan
                ?? 'Kegiatan Posyandu';

            $tanggalTampil = $jadwal->tanggal
                ? Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y')
                : '-';

            $waktuTampil = $jadwal->waktu
                ? Carbon::parse($jadwal->waktu)->format('H:i')
                : '-';

            $lokasi = $jadwal->lokasi ?: '-';

            $judul = $jenis === 'pengingat_h3'
                ? 'Pengingat H-3 Jadwal Posyandu'
                : 'Pengingat Hari H Jadwal Posyandu';

            $isi = implode("\n", [
                "Kegiatan: {$namaKegiatan}",
                "Tanggal: {$tanggalTampil}",
                "Waktu: {$waktuTampil}",
                "Lokasi: {$lokasi}",
                "RW: {$rw}",
                "Kader: {$namaKader}",
                "Bidan: {$namaBidan}",
            ]);

            foreach ($queryIbu->get() as $ibu) {
                if (!$ibu->user) {
                    continue;
                }

                $this->kirimJikaBelumAda(
                    user: $ibu->user,
                    jadwal: $jadwal,
                    jenis: $jenis,
                    kategori: 'posyandu',
                    judul: $judul,
                    isi: $isi,
                    dataTambahan: [
                        'jenis_kegiatan' => $namaKegiatan,
                        'rw' => $rw,
                        'bidan' => $namaBidan,
                        'kader' => $namaKader,
                    ]
                );
            }
        }
    }

    /**
     * Pengingat pemeriksaan hanya untuk Ibu yang sedang hamil.
     */
    private function kirimPengingatPemeriksaan(
        string $tanggal,
        string $jenis
    ): void {
        $jadwals = Jadwal::query()
            ->whereDate('tanggal', $tanggal)
            ->whereHas('jadwalPemeriksaan')
            ->with([
                'jadwalPemeriksaan.bidan.user',
            ])
            ->get();

        foreach ($jadwals as $jadwal) {
            $pemeriksaan = $jadwal->jadwalPemeriksaan;

            if (!$pemeriksaan || !$pemeriksaan->id_wilayah_kerja) {
                continue;
            }

            $namaBidan = $pemeriksaan->bidan?->user?->name
                ?? 'Belum ditentukan';

            $namaPemeriksaan = $jadwal->jenis_kegiatan
                ?? 'Pemeriksaan Ibu Hamil';

            $catatan = $pemeriksaan->catatan ?: '-';

            $tanggalTampil = $jadwal->tanggal
                ? Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y')
                : '-';

            $waktuTampil = $jadwal->waktu
                ? Carbon::parse($jadwal->waktu)->format('H:i')
                : '-';

            $lokasi = $jadwal->lokasi ?: '-';

            $judul = $jenis === 'pengingat_h3'
                ? 'Pengingat H-3 Pemeriksaan Ibu Hamil'
                : 'Pengingat Hari H Pemeriksaan Ibu Hamil';

            $isi = implode("\n", [
                "Pemeriksaan: {$namaPemeriksaan}",
                "Tanggal: {$tanggalTampil}",
                "Waktu: {$waktuTampil}",
                "Lokasi: {$lokasi}",
                "Bidan Pemeriksa: {$namaBidan}",
                "Catatan: {$catatan}",
            ]);

            // Hanya Ibu berstatus hamil yang menerima pemeriksaan.
            $ibus = Ibu::with('user')
                ->where('wilayah_kerja_id', $pemeriksaan->id_wilayah_kerja)
                ->where('status_kehamilan', 'hamil')
                ->get();

            foreach ($ibus as $ibu) {
                if (!$ibu->user) {
                    continue;
                }

                $this->kirimJikaBelumAda(
                    user: $ibu->user,
                    jadwal: $jadwal,
                    jenis: $jenis,
                    kategori: 'pemeriksaan',
                    judul: $judul,
                    isi: $isi,
                    dataTambahan: [
                        'jenis_pemeriksaan' => $namaPemeriksaan,
                        'bidan' => $namaBidan,
                        'catatan' => $catatan,
                    ]
                );
            }
        }
    }

    /**
     * Mencegah notifikasi ganda untuk jadwal dan kategori yang sama.
     */
    private function kirimJikaBelumAda(
        User $user,
        Jadwal $jadwal,
        string $jenis,
        string $kategori,
        string $judul,
        string $isi,
        array $dataTambahan = []
    ): void {
        $sudahAda = $user->notifications()
            ->where('data->id_jadwal', $jadwal->id_jadwal)
            ->where('data->jenis', $jenis)
            ->where('data->kategori_jadwal', $kategori)
            ->exists();

        if ($sudahAda) {
            return;
        }

        $user->notify(new SikiaNotification(
            jenis: $jenis,
            judul: $judul,
            isi: $isi,
            dataTambahan: array_merge([
                'id_jadwal' => $jadwal->id_jadwal,
                'kategori_jadwal' => $kategori,
                'tanggal' => $jadwal->tanggal?->toDateString(),
                'waktu' => $jadwal->waktu
                    ? Carbon::parse($jadwal->waktu)->format('H:i')
                    : null,
                'lokasi' => $jadwal->lokasi,
            ], $dataTambahan)
        ));
    }
}
