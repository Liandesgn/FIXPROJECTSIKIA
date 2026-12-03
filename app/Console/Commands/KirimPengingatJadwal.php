<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Models\User;
use App\Notifications\SikiaNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class KirimPengingatJadwal extends Command
{
    protected $signature = 'notifikasi:kirim-pengingat-jadwal';

    protected $description = 'Mengirim pengingat jadwal pemeriksaan dan Posyandu kepada Bidan';

    public function handle(): int
    {
        $tanggalPengingat = [
            today()->addDays(3)->toDateString() => 'pengingat_h3',
            today()->toDateString() => 'pengingat_hari_h',
        ];

        foreach ($tanggalPengingat as $tanggal => $jenis) {
            $this->kirimPengingatPosyandu($tanggal, $jenis);
            $this->kirimPengingatPemeriksaan($tanggal, $jenis);
        }

        $this->info('Pengiriman pengingat jadwal Bidan selesai.');

        return self::SUCCESS;
    }

    private function kirimPengingatPosyandu(string $tanggal, string $jenis): void
    {
        $jadwals = Jadwal::query()
            ->whereDate('tanggal', $tanggal)
            ->whereHas('jadwalPosyandu.bidan.user')
            ->with([
                'jadwalPosyandu.bidan.user',
                'jadwalPosyandu.kader.user',
                'jadwalPosyandu.kegiatan.rw',
            ])
            ->get();

        foreach ($jadwals as $jadwal) {
            $detail = $jadwal->jadwalPosyandu;

            $userBidan = $detail?->bidan?->user;

            if (!$userBidan) {
                continue;
            }

            // Mengikuti tampilan jadwal Bidan.
            $namaKegiatan = $jadwal->jenis_kegiatan ?: 'Kegiatan Posyandu';
            $tanggalTampil = $jadwal->tanggal
                ? Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y')
                : '-';
            $waktuTampil = $jadwal->waktu
                ? Carbon::parse($jadwal->waktu)->format('H:i') . ' WIB'
                : '-';
            $lokasi = $jadwal->lokasi ?: '-';

            $namaBidan = $detail->bidan?->user?->name ?? '-';
            $namaKader = $detail->kader?->user?->name ?? '-';
            $nomorRw = $detail->kegiatan?->rw?->nomor_rw;
            $rw = $nomorRw ? 'RW ' . $nomorRw : '-';

            $judul = $jenis === 'pengingat_h3'
                ? 'Pengingat H-3 Jadwal Posyandu'
                : 'Pengingat Hari H Jadwal Posyandu';

            $isi = implode("\n", [
                "Kegiatan: {$namaKegiatan}",
                "Tanggal: {$tanggalTampil}",
                "Waktu: {$waktuTampil}",
                "Lokasi: {$lokasi}",
                "RW: {$rw}",
                "Bidan: {$namaBidan}",
                "Kader: {$namaKader}",
            ]);

            $this->kirimJikaBelumAda(
                user: $userBidan,
                idJadwal: $jadwal->id_jadwal,
                jenis: $jenis,
                tanggal: $jadwal->tanggal?->toDateString() ?? $tanggal,
                kategori: 'posyandu',
                judul: $judul,
                isi: $isi,
                dataTambahan: [
                    'jenis_kegiatan' => $namaKegiatan,
                    'rw' => $rw,
                    'bidan' => $namaBidan,
                    'kader' => $namaKader,
                ],
            );
        }
    }

    private function kirimPengingatPemeriksaan(string $tanggal, string $jenis): void
    {
        $jadwals = Jadwal::query()
            ->whereDate('tanggal', $tanggal)
            ->whereHas('jadwalPemeriksaan.bidan.user')
            ->with([
                'jadwalPemeriksaan.bidan.user',
            ])
            ->get();

        foreach ($jadwals as $jadwal) {
            $detail = $jadwal->jadwalPemeriksaan;

            $userBidan = $detail?->bidan?->user;

            if (!$userBidan) {
                continue;
            }

            // Mengikuti tampilan jadwal Pemeriksaan Ibu Hamil.
            $namaPemeriksaan = $jadwal->jenis_kegiatan ?: 'Pemeriksaan Ibu Hamil';
            $tanggalTampil = $jadwal->tanggal
                ? Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y')
                : '-';
            $waktuTampil = $jadwal->waktu
                ? Carbon::parse($jadwal->waktu)->format('H:i') . ' WIB'
                : '-';
            $lokasi = $jadwal->lokasi ?: '-';

            $namaBidan = $detail->bidan?->user?->name ?? '-';
            $catatan = $detail->catatan ?: '-';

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

            $this->kirimJikaBelumAda(
                user: $userBidan,
                idJadwal: $jadwal->id_jadwal,
                jenis: $jenis,
                tanggal: $jadwal->tanggal?->toDateString() ?? $tanggal,
                kategori: 'pemeriksaan',
                judul: $judul,
                isi: $isi,
                dataTambahan: [
                    'jenis_pemeriksaan' => $namaPemeriksaan,
                    'bidan' => $namaBidan,
                    'catatan' => $catatan,
                ],
            );
        }
    }

    
private function kirimJikaBelumAda(
    User $user,
    int|string $idJadwal,
    string $jenis,
    string $kategori,
    string $judul,
    string $isi,
    string $tanggal,
    array $dataTambahan = [],
): void {
    $sudahAda = $user->notifications()
        ->where('data->id_jadwal', $idJadwal)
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
            'id_jadwal' => $idJadwal,
            'kategori_jadwal' => $kategori,
            'tanggal' => $tanggal,
        ], $dataTambahan),
    ));
}
    }
