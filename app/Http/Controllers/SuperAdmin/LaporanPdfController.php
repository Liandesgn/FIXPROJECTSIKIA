<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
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

        $dataPdf = match ($tab) {
            'rekap-kesehatan' => $data['rekapPuskesmas'],
            'laporan-kegiatan' => $data['kegiatanPosyandu'],
            'data-risiko' => $data['dataRisiko'],
            'rekap-kegiatan' => $data['rekapKegiatan'],
            default => collect(),
        };

        $periodeLabel = $data['periode']
            ? \Carbon\Carbon::createFromFormat(
                'Y-m',
                $data['periode']
            )->translatedFormat('F Y')
            : 'Semua Periode';

        $pdf = Pdf::loadView('superadmin.laporan.pdf', [
            'judul' => $judul,
            'periode' => $periodeLabel,
            'namaPuskesmas' => $data['namaPuskesmas'],
            'tab' => $tab,
            'data' => $dataPdf,
            'ringkasan' => $data['ringkasan'],
        ])->setPaper('a4', 'landscape');

        $namaFile = Str::slug(
            'laporan-'.$tab.'-'.$data['namaPuskesmas'].'-'.$periodeLabel
        ).'.pdf';

        return $pdf->download($namaFile);
    }
}