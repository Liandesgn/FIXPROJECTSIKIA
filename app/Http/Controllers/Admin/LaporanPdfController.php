<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanPdfController extends Controller
{
    public function download(Request $request)
    {
        $request->validate([
            'tab' => ['required', 'in:rekap-kesehatan,kegiatan-posyandu,data-risiko,rekap-pemeriksaan'],
        ]);

        // Data diambil dari controller halaman, jadi PDF = tampilan web.
        $data = app(LaporanController::class)->buildData($request);
        $tab = $data['tab'];

        $kosong = match ($tab) {
            'rekap-kesehatan' => $data['ringkasan']['ibu_hamil'] + $data['ringkasan']['anak'] === 0,
            'kegiatan-posyandu' => $data['semuaKegiatanIbu']->isEmpty() && $data['semuaKegiatanAnak']->isEmpty(),
            'data-risiko' => $data['semuaRisiko']->isEmpty(),
            'rekap-pemeriksaan' => $data['rekapPemeriksaan']->sum(
                fn ($r) => $r->pemeriksaan_ibu + $r->pemeriksaan_anak + $r->kegiatan_posyandu
            ) === 0,
        };

        if ($kosong) {
            return redirect()
                ->route('admin.laporan.index', $request->query())
                ->with('error', 'Belum ada data untuk laporan ini. Silakan pilih periode atau wilayah lain.');
        }

        $data['judul'] = [
            'rekap-kesehatan' => 'Rekap Kesehatan',
            'kegiatan-posyandu' => 'Kegiatan',
            'data-risiko' => 'Data Risiko',
            'rekap-pemeriksaan' => 'Rekap Kegiatan',
        ][$tab];

        $data['namaCakupan'] = $data['wilayah']->firstWhere('id', $data['wilayahTerpilih'])?->nama_wilayah
            ?? $data['namaWilayah'];

        return Pdf::loadView('admin.laporan.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download('laporan-' . $tab . '-' . ($data['periode'] ?? 'semua-periode') . '.pdf');
    }
}