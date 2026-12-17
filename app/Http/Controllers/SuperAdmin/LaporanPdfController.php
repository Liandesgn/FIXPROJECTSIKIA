<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\LaporanController;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LaporanPdfController extends Controller
{
    public function download(Request $request)
    {
        $laporanController = app(LaporanController::class);
        $data = $laporanController->buildData($request);

        if ($data['kosong']) {
            return redirect()
                ->route('superadmin.laporan.index', $request->query())
                ->with(
                    'error',
                    'Belum ada data untuk laporan ini. Silakan pilih periode atau Puskesmas lain.'
                );
        }

        $tab = $data['tab'];
        $judul = $data['judulTab'][$tab];

        $periodeLabel = $data['periode']
            ? \Carbon\Carbon::createFromFormat(
                'Y-m',
                $data['periode']
            )->translatedFormat('F Y')
            : 'Semua Periode';

        $dataRisikoIbu = $data['dataRisiko']
            ->where('jenis', 'Ibu Hamil')
            ->values();

        $dataRisikoAnak = $data['dataRisiko']
            ->where('jenis', 'Anak')
            ->values();

        $dataPdf = match ($tab) {
            'rekap-kesehatan' => $data['rekapPuskesmas'],

            'rekap-kegiatan' => collect([
                (object) [
                    'bulan' => $periodeLabel,
                    'pemeriksaan_ibu' => $data['rekapKegiatan']->sum('pemeriksaan_ibu'),
                    'pemeriksaan_anak' => $data['rekapKegiatan']->sum('pemeriksaan_anak'),
                    'kegiatan_posyandu' => $data['rekapKegiatan']->sum('kegiatan_posyandu'),
                ],
            ]),

            default => collect(),
        };

        $pdf = Pdf::loadView('superadmin.laporan.pdf', [
            'judul' => $judul,
            'periode' => $periodeLabel,
            'namaPuskesmas' => $data['namaPuskesmas'],
            'tab' => $tab,
            'data' => $dataPdf,

            'jadwalPemeriksaanIbu' => $data['jadwalPemeriksaanIbu'],
            'kegiatanPosyandu' => $data['kegiatanPosyandu'],

            'dataRisikoIbu' => $dataRisikoIbu,
            'dataRisikoAnak' => $dataRisikoAnak,

            'ringkasan' => $data['ringkasan'],
        ])->setPaper('a4', 'landscape');

        $namaFile = Str::slug(
            'laporan-' . $tab . '-' . $data['namaPuskesmas'] . '-' . $periodeLabel
        ) . '.pdf';

        return $pdf->download($namaFile);
    }
}
