<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WilayahKerja;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BidanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $wilayahId = $request->integer('wilayah_kerja_id');
        $kelurahanDesaId = $wilayahId > 0
            ? WilayahKerja::whereKey($wilayahId)->value('kelurahan_desa_id')
            : null;

        $bidans = User::query()
            ->role(RoleEnum::Bidan->value)
            ->with([
                'bidan.kelurahanDesa',
                'bidan.wilayahKerja.kelurahanDesa',
                'bidan.wilayahKerja.puskesmas',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('bidan.kelurahanDesa', function ($d) use ($search) {
                            $d->where('nama_kelurahan_desa', 'like', "%{$search}%");
                        })
                        ->orWhereHas('bidan.wilayahKerja.kelurahanDesa', function ($d) use ($search) {
                            $d->where('nama_kelurahan_desa', 'like', "%{$search}%");
                        });
                });
            })
            ->when($kelurahanDesaId !== null, function ($query) use ($kelurahanDesaId, $wilayahId) {
                $query->whereHas('bidan', function ($b) use ($kelurahanDesaId, $wilayahId) {
                    $b->where('kelurahan_desa_id', $kelurahanDesaId)
                        ->orWhere('wilayah_kerja_id', $wilayahId)
                        ->orWhereHas('wilayahKerja', function ($w) use ($kelurahanDesaId) {
                            $w->where('kelurahan_desa_id', $kelurahanDesaId);
                        });
                });
            })
            ->when($kelurahanDesaId === null && $request->filled('wilayah_kerja_id'), function ($query) use ($wilayahId) {
                $query->whereHas('bidan', function ($b) use ($wilayahId) {
                    $b->where('wilayah_kerja_id', $wilayahId);
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.bidan.index', [
            'bidans' => $bidans,
            'wilayahs' => WilayahKerja::query()
                ->with(['kelurahanDesa', 'puskesmas'])
                ->orderBy('kelurahan_desa_id')
                ->orderBy('rw_id')
                ->get(),
            'readOnly' => true,
        ]);
    }
}
