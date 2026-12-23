<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanPdfController extends Controller
{
    public function download(Request $request)
    {
        $request->validate([
            'tab' => [
                'required',
                'in:rekap-kesehatan,kegiatan-posyandu,data-risiko,rekap-pemeriksaan',
            ],
            'periode' => ['nullable', 'date_format:Y-m'],
            'rw_id' => ['nullable', 'integer'],
        ]);

        // Menggunakan perhitungan yang sama dengan halaman laporan Bidan.
        $data = app(LaporanController::class)->buildData($request);

        $tab = $request->input('tab');

        $judulTab = [
            'rekap-kesehatan' => 'Rekap Kesehatan',
            'kegiatan-posyandu' => 'Laporan Kegiatan',
            'data-risiko' => 'Data Risiko',
            'rekap-pemeriksaan' => 'Rekap Kegiatan',
        ];

        $data['tab'] = $tab;
        $data['judul'] = $judulTab[$tab];

        $data['periodeLabel'] = $data['periode']
            ? $data['tanggalMulai']->translatedFormat('F Y')
            : 'Tahun ' . $data['tahun'];

        $data['ibuRisiko'] = $data['dataRisiko']
            ->where('jenis', 'Ibu Hamil')
            ->values();

        $data['anakRisiko'] = $data['dataRisiko']
            ->where('jenis', 'Anak')
            ->values();

        $pdf = Pdf::loadView('bidan.laporan.pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-' . $tab . '-' . ($data['periode'] ?? $data['tahun']) . '.pdf'
        );
    }
}