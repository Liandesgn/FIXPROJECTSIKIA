<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Models\Kader;
use App\Models\User;
use App\Notifications\SikiaNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class KirimPengingatJadwalKader extends Command
{
    protected $signature = 'notifikasi:kirim-pengingat-kader';

    protected $description = 'Mengirim pengingat jadwal Posyandu kepada Kader pada H-3 dan hari-H';

    public function handle(): int
    {
        $tanggalTarget = [
            today()->addDays(3)->toDateString() => 'pengingat_h3',
            today()->toDateString() => 'pengingat_hari_h',
        ];

        foreach ($tanggalTarget as $tanggal => $jenis) {
            $this->kirimPengingatPosyandu($tanggal, $jenis);
        }

        $this->info('Pengiriman pengingat jadwal Kader selesai.');

        return self::SUCCESS;
    }

    private function kirimPengingatPosyandu(
        string $tanggal,
        string $jenis
    ): void {
        $jadwals = Jadwal::query()
            ->whereDate('tanggal', $tanggal)
            ->whereHas('jadwalPosyandu.kegiatan')
            ->with([
                'jadwalPosyandu.kegiatan.rw',
                'jadwalPosyandu.kader.user',
                'jadwalPosyandu.bidan.user',
            ])
            ->get();

        foreach ($jadwals as $jadwal) {
            $detail = $jadwal->jadwalPosyandu;
            $kegiatan = $detail?->kegiatan;

            if (!$kegiatan) {
                continue;
            }

            $kelurahanDesaId = $kegiatan->rw?->kelurahan_desa_id;

            if (!$kelurahanDesaId) {
                continue;
            }

            // Mengikuti informasi pada kartu Jadwal Kader.
            $namaKegiatan = $kegiatan->jenis_kegiatan
                ?? $jadwal->jenis_kegiatan
                ?? 'Kegiatan Posyandu';

            $tanggalTampil = $jadwal->tanggal
                ? Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y')
                : '-';

            $waktuTampil = $jadwal->waktu
                ? Carbon::parse($jadwal->waktu)->format('H:i')
                : '-';

            $lokasi = $jadwal->lokasi
                ?: $kegiatan->lokasi
                ?: '-';

            $namaKader = $detail->kader?->user?->name ?? '-';
            $namaBidan = $detail->bidan?->user?->name ?? '-';

            // Cari seluruh Kader dalam kelurahan/desa yang sama.
            $kaders = Kader::query()
                ->whereHas('wilayahKerja', function ($query) use ($kelurahanDesaId) {
                    $query->where(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    );
                })
                ->with('user')
                ->get();

            foreach ($kaders as $kader) {
                $user = $kader->user;

                if (!$user) {
                    continue;
                }

                $judul = $jenis === 'pengingat_h3'
                    ? 'Pengingat H-3 Jadwal Posyandu'
                    : 'Pengingat Hari H Jadwal Posyandu';

                $isi = implode("\n", [
                    "Kegiatan: {$namaKegiatan}",
                    "Tanggal: {$tanggalTampil}",
                    "Waktu: {$waktuTampil}",
                    "Lokasi: {$lokasi}",
                    "Kader: {$namaKader}",
                    "Bidan: {$namaBidan}",
                ]);

                $this->kirimJikaBelumAda(
                    user: $user,
                    jadwal: $jadwal,
                    jenis: $jenis,
                    judul: $judul,
                    isi: $isi,
                    namaKegiatan: $namaKegiatan,
                    lokasi: $lokasi,
                    namaKader: $namaKader,
                    namaBidan: $namaBidan,
                );
            }
        }
    }

    private function kirimJikaBelumAda(
        User $user,
        Jadwal $jadwal,
        string $jenis,
        string $judul,
        string $isi,
        string $namaKegiatan,
        string $lokasi,
        string $namaKader,
        string $namaBidan
    ): void {
        $sudahAda = $user->notifications()
            ->where('data->id_jadwal', $jadwal->id_jadwal)
            ->where('data->jenis', $jenis)
            ->where('data->kategori_jadwal', 'posyandu')
            ->exists();

        if ($sudahAda) {
            return;
        }

        $user->notify(new SikiaNotification(
            jenis: $jenis,
            judul: $judul,
            isi: $isi,
            dataTambahan: [
                'id_jadwal' => $jadwal->id_jadwal,
                'kategori_jadwal' => 'posyandu',
                'tanggal' => $jadwal->tanggal?->toDateString(),
                'waktu' => $jadwal->waktu
                    ? Carbon::parse($jadwal->waktu)->format('H:i')
                    : null,
                'lokasi' => $lokasi,
                'jenis_kegiatan' => $namaKegiatan,
                'kader' => $namaKader,
                'bidan' => $namaBidan,
            ]
        ));
    }
}
