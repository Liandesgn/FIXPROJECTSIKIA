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

    // Pisahkan data risiko Ibu Hamil dan Anak.
    $dataRisikoIbu = collect($data['dataRisiko'])
        ->where('jenis', 'Ibu Hamil')
        ->values();

    $dataRisikoAnak = collect($data['dataRisiko'])
        ->where('jenis', 'Anak')
        ->values();

    // Tentukan data tabel sesuai tab yang dipilih.
    $dataPdf = match ($tab) {
        'rekap-kesehatan' => $data['rekapPuskesmas'],
        'rekap-kegiatan' => $data['rekapKegiatan'],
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
    ])->setPaper('a4', 'landscape');

    $namaFile = \Illuminate\Support\Str::slug(
        'laporan-' . $tab . '-' . $data['namaPuskesmas'] . '-' . $periodeLabel
    ) . '.pdf';

    return $pdf->download($namaFile);
}

}
