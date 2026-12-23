<?php

use App\Http\Controllers\Bidan\LaporanPdfController as BidanLaporanPdfController;
use App\Http\Controllers\OrangTua\KonsultasiController as OrangTuaKonsultasiController;
use App\Http\Controllers\Bidan\KonsultasiController as BidanKonsultasiController;
use App\Http\Controllers\OrangTua\EdukasiController as OrangTuaEdukasiController;
use App\Http\Controllers\Bidan\EdukasiController as BidanEdukasiController;
use App\Http\Controllers\Admin\EdukasiController;
use App\Http\Controllers\Bidan\PemeriksaanAnakController;
use App\Http\Controllers\Bidan\PemeriksaanIbuController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Bidan\JadwalController as BidanJadwalController;
use App\Http\Controllers\Kader\JadwalController as KaderJadwalController;
use App\Http\Controllers\OrangTua\JadwalController as OrangTuaJadwalController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\BidanController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DataPosyanduController;
use App\Http\Controllers\Admin\IbuController;
use App\Http\Controllers\Admin\KaderController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LaporanPdfController;
use App\Http\Controllers\Bidan\DashboardController as BidanDashboardController;
use App\Http\Controllers\Bidan\LaporanController as BidanLaporanController;
use App\Http\Controllers\DataAnakController;
use App\Http\Controllers\DataIbuController;
use App\Http\Controllers\Kader\DashboardController as KaderDashboardController;
use App\Http\Controllers\OrangTua\DashboardController as OrangTuaDashboardController;
use App\Http\Controllers\Panel\ComingSoonController;
use App\Http\Controllers\Panel\ProfileController;
use App\Http\Controllers\SuperAdmin\AdminController;
use App\Http\Controllers\SuperAdmin\BidanController as SuperAdminBidanController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\IbuController as SuperAdminIbuController;
use App\Http\Controllers\SuperAdmin\KaderController as SuperAdminKaderController;
use App\Http\Controllers\SuperAdmin\LaporanController as SuperAdminLaporanController;
use App\Http\Controllers\SuperAdmin\LaporanPdfController as SuperAdminLaporanPdfController;
use App\Http\Controllers\SuperAdmin\PermissionController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\WilayahKerjaController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $user = Auth::user();

    return $user && $user->primaryRole()
        ? redirect()->route($user->primaryRole()->dashboard())
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Semua Pengguna yang Sudah Login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::get('modul/{module}', [ComingSoonController::class, 'show'])
        ->name('panel.module');

// Memperbarui aktivitas pengguna
Route::post('/aktivitas/heartbeat', function (\Illuminate\Http\Request $request) {
    $request->user()->forceFill([
        'last_activity_at' => now(),
    ])->saveQuietly();

    return response()->json([
        'success' => true,
    ]);
})->name('aktivitas.heartbeat');

/*
|--------------------------------------------------------------------------
| NOTIFIKASI SEMUA PENGGUNA
|--------------------------------------------------------------------------
*/

Route::get('notifikasi', [NotifikasiController::class, 'index'])
    ->name('notifikasi.index');

Route::patch('notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markAsRead'])
    ->name('notifikasi.read');

Route::patch('notifikasi/baca-semua', [NotifikasiController::class, 'markAllAsRead'])
    ->name('notifikasi.read-all');

    /*
    |--------------------------------------------------------------------------
    | SUPERADMIN
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin')
        ->prefix('superadmin')
        ->name('superadmin.')
        ->group(function () {

            Route::get('/', [SuperAdminDashboardController::class, 'index'])
                ->name('dashboard');

            // Laporan SuperAdmin
            Route::get('laporan', [SuperAdminLaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('laporan/pdf', [SuperAdminLaporanPdfController::class, 'download'])
                ->name('laporan.pdf');

            // Lihat data Bidan, Kader, dan Ibu (read-only)
            Route::get('bidan', [SuperAdminBidanController::class, 'index'])
                ->name('bidan.index');

            Route::get('kader', [SuperAdminKaderController::class, 'index'])
                ->name('kader.index');

            Route::get('ibu', [SuperAdminIbuController::class, 'index'])
                ->name('ibu.index');

            // Kelola Admin
            Route::get('admins', [AdminController::class, 'index'])
                ->name('admins.index');

            Route::get('admins/create', [AdminController::class, 'create'])
                ->name('admins.create');

            Route::post('admins', [AdminController::class, 'store'])
                ->name('admins.store');

            Route::get('admins/{admin}/edit', [AdminController::class, 'edit'])
                ->name('admins.edit');

            Route::put('admins/{admin}', [AdminController::class, 'update'])
                ->name('admins.update');

            Route::delete('admins/{admin}', [AdminController::class, 'destroy'])
                ->name('admins.destroy');

            // Kelola Role
            Route::get('roles', [RoleController::class, 'index'])
                ->name('roles.index');

            Route::get('roles/create', [RoleController::class, 'create'])
                ->name('roles.create');

            Route::post('roles', [RoleController::class, 'store'])
                ->name('roles.store');

            Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
                ->name('roles.edit');

            Route::put('roles/{role}', [RoleController::class, 'update'])
                ->name('roles.update');

            Route::delete('roles/{role}', [RoleController::class, 'destroy'])
                ->name('roles.destroy');

            // Kelola Permission
            Route::get('permissions', [PermissionController::class, 'index'])
                ->middleware('can:userpermission.view')
                ->name('permissions.index');

            Route::get('permissions/create', [PermissionController::class, 'create'])
                ->middleware('can:userpermission.create')
                ->name('permissions.create');

            Route::post('permissions', [PermissionController::class, 'store'])
                ->middleware('can:userpermission.create')
                ->name('permissions.store');

            Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])
                ->middleware('can:userpermission.update')
                ->name('permissions.edit');

            Route::put('permissions/{permission}', [PermissionController::class, 'update'])
                ->middleware('can:userpermission.update')
                ->name('permissions.update');

            Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])
                ->middleware('can:userpermission.delete')
                ->name('permissions.destroy');

            // Dropdown Kelola Wilayah Kerja
            Route::get('wilayah-kerja/dropdown/puskesmas', [WilayahKerjaController::class, 'getPuskesmas'])
                ->name('wilayah-kerja.dropdown.puskesmas');

            Route::get('wilayah-kerja/dropdown/kelurahan-desa', [WilayahKerjaController::class, 'getKelurahanDesa'])
                ->name('wilayah-kerja.dropdown.kelurahan-desa');

            Route::get('wilayah-kerja/dropdown/rw', [WilayahKerjaController::class, 'getRw'])
                ->name('wilayah-kerja.dropdown.rw');

            Route::get('wilayah-kerja/dropdown/rt', [WilayahKerjaController::class, 'getRt'])
                ->name('wilayah-kerja.dropdown.rt');

          
// Kelola Wilayah Kerja
Route::get('wilayah-kerja', [WilayahKerjaController::class, 'index'])
    ->middleware('can:wilayah.view')
    ->name('wilayah-kerja.index');

Route::get('wilayah-kerja/create', [WilayahKerjaController::class, 'create'])
    ->middleware('can:wilayah.create')
    ->name('wilayah-kerja.create');

Route::post('wilayah-kerja', [WilayahKerjaController::class, 'store'])
    ->middleware('can:wilayah.create')
    ->name('wilayah-kerja.store');

// Detail Puskesmas
Route::get('wilayah-kerja/{puskesmas}', [WilayahKerjaController::class, 'show'])
    ->middleware('can:wilayah.view')
    ->name('wilayah-kerja.show');

// Edit Puskesmas
Route::get('wilayah-kerja/{puskesmas}/edit', [WilayahKerjaController::class, 'edit'])
    ->middleware('can:wilayah.update')
    ->name('wilayah-kerja.edit');

Route::put('wilayah-kerja/{puskesmas}', [WilayahKerjaController::class, 'update'])
    ->middleware('can:wilayah.update')
    ->name('wilayah-kerja.update');

// Hapus Puskesmas
Route::delete('wilayah-kerja/{puskesmas}', [WilayahKerjaController::class, 'destroy'])
    ->middleware('can:wilayah.delete')
    ->name('wilayah-kerja.destroy');

        });

    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            // Laporan
            Route::get('laporan', [LaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('laporan/pdf', [LaporanPdfController::class, 'download'])
                ->name('laporan.pdf');

            // Data Ibu
            Route::get('data-ibu', [DataIbuController::class, 'index'])
                ->middleware('can:ibu.view')
                ->name('data-ibu.index');

            Route::get('data-ibu/{ibu}', [DataIbuController::class, 'show'])
                ->middleware('can:ibu.view')
                ->name('data-ibu.show');


                Route::get('/data-ibu/{ibu}/status-kehamilan', [
            DataIbuController::class,
            'statusKehamilan'
        ])->name('data-ibu.status-kehamilan');

            Route::get('data-ibu/{ibu}/edit', [DataIbuController::class, 'edit'])
                ->middleware('can:ibu.update')
                ->name('data-ibu.edit');

            Route::put('data-ibu/{ibu}', [DataIbuController::class, 'update'])
                ->middleware('can:ibu.update')
                ->name('data-ibu.update');

            // Data Anak
            Route::get('data-anak', [DataAnakController::class, 'index'])
                ->middleware('can:anak.view')
                ->name('data-anak.index');

            Route::get('data-anak/create', [DataAnakController::class, 'create'])
                ->middleware('can:anak.create')
                ->name('data-anak.create');

            Route::post('data-anak', [DataAnakController::class, 'store'])
                ->middleware('can:anak.create')
                ->name('data-anak.store');

            Route::get('data-anak/{anak}', [DataAnakController::class, 'show'])
                ->middleware('can:anak.view')
                ->name('data-anak.show');

            Route::get('data-anak/{anak}/edit', [DataAnakController::class, 'edit'])
                ->middleware('can:anak.update')
                ->name('data-anak.edit');

            Route::put('data-anak/{anak}', [DataAnakController::class, 'update'])
                ->middleware('can:anak.update')
                ->name('data-anak.update');

            Route::get('data-anak/{anak}/detail-status', [DataAnakController::class, 'detailStatus'])
                ->middleware('can:anak.view')
                ->name('data-anak.detail-status');

            // Data Posyandu
            Route::get('data-posyandu', [DataPosyanduController::class, 'index'])
                ->middleware('can:posyandu.view')
                ->name('data-posyandu.index');

            Route::get('data-posyandu/rekap', [DataPosyanduController::class, 'rekap'])
                ->middleware('can:posyandu.view')
                ->name('data-posyandu.rekap');

            Route::get('data-posyandu/{kegiatan}', [DataPosyanduController::class, 'show'])
                ->middleware('can:posyandu.view')
                ->name('data-posyandu.show');

            // Kelola Bidan
            Route::get('bidan', [BidanController::class, 'index'])
                ->middleware('can:user.view')
                ->name('bidan.index');

            Route::get('bidan/create', [BidanController::class, 'create'])
                ->middleware('can:user.create')
                ->name('bidan.create');

            Route::post('bidan', [BidanController::class, 'store'])
                ->middleware('can:user.create')
                ->name('bidan.store');

            Route::get('bidan/{bidan}/edit', [BidanController::class, 'edit'])
                ->middleware('can:user.update')
                ->name('bidan.edit');

            Route::put('bidan/{bidan}', [BidanController::class, 'update'])
                ->middleware('can:user.update')
                ->name('bidan.update');

            Route::delete('bidan/{bidan}', [BidanController::class, 'destroy'])
                ->middleware('can:user.delete')
                ->name('bidan.destroy');

            // Kelola Kader
            Route::get('kader', [KaderController::class, 'index'])
                ->middleware('can:user.view')
                ->name('kader.index');

            Route::get('kader/create', [KaderController::class, 'create'])
                ->middleware('can:user.create')
                ->name('kader.create');

            Route::post('kader', [KaderController::class, 'store'])
                ->middleware('can:user.create')
                ->name('kader.store');

            Route::get('kader/{kader}/edit', [KaderController::class, 'edit'])
                ->middleware('can:user.update')
                ->name('kader.edit');

            Route::put('kader/{kader}', [KaderController::class, 'update'])
                ->middleware('can:user.update')
                ->name('kader.update');

            Route::delete('kader/{kader}', [KaderController::class, 'destroy'])
                ->middleware('can:user.delete')
                ->name('kader.destroy');

            // Kelola Ibu
            Route::get('ibu', [IbuController::class, 'index'])
                ->middleware('can:user.view')
                ->name('ibu.index');

            Route::get('ibu/create', [IbuController::class, 'create'])
                ->middleware('can:user.create')
                ->name('ibu.create');

            // Dropdown alamat Ibu
            Route::get('ibu/alamat/kelurahan', [IbuController::class, 'getKelurahan'])
                ->name('ibu.alamat.kelurahan');

            Route::get('ibu/alamat/rw', [IbuController::class, 'getRw'])
                ->name('ibu.alamat.rw');

            Route::get('ibu/alamat/rt', [IbuController::class, 'getRt'])
                ->name('ibu.alamat.rt');

            Route::post('ibu', [IbuController::class, 'store'])
                ->middleware('can:user.create')
                ->name('ibu.store');

            Route::get('ibu/{ibu}/edit', [IbuController::class, 'edit'])
                ->middleware('can:user.update')
                ->name('ibu.edit');

            Route::put('ibu/{ibu}', [IbuController::class, 'update'])
                ->middleware('can:user.update')
                ->name('ibu.update');

            Route::patch('ibu/{ibu}/toggle-status', [IbuController::class, 'toggleStatus'])
                ->middleware('can:user.activate')
                ->name('ibu.toggle-status');

// Modul 5 - Kelola Edukasi
Route::prefix('edukasi')
    ->name('edukasi.')
    ->group(function () {

        Route::get('/', [EdukasiController::class, 'index'])
            ->name('index');

        Route::get('/create', [EdukasiController::class, 'create'])
            ->name('create');

        Route::post('/', [EdukasiController::class, 'store'])
            ->name('store');

        // Membaca detail materi edukasi
        Route::get('/{id}', [EdukasiController::class, 'show'])
            ->name('show');

        // Mengunduh PDF materi edukasi
        Route::get('/{id}/download', [EdukasiController::class, 'download'])
            ->name('download');

        Route::get('/{edukasi}/edit', [EdukasiController::class, 'edit'])
            ->name('edit');

        Route::put('/{edukasi}', [EdukasiController::class, 'update'])
            ->name('update');

        Route::delete('/{edukasi}', [EdukasiController::class, 'destroy'])
            ->name('destroy');
    });

                    
            // Modul 4 - Kelola Jadwal
            Route::prefix('jadwal')
                ->name('jadwal.')
                ->group(function () {

                    Route::get('/', [JadwalController::class, 'index'])
                        ->middleware('can:jadwal.view')
                        ->name('index');

                    Route::get('/create', [JadwalController::class, 'create'])
                        ->middleware('can:jadwal.create')
                        ->name('create');

                    Route::post('/', [JadwalController::class, 'store'])
                        ->middleware('can:jadwal.create')
                        ->name('store');

                    Route::get('/{jadwal}/edit', [JadwalController::class, 'edit'])
                        ->middleware('can:jadwal.update')
                        ->name('edit');

                    Route::put('/{jadwal}', [JadwalController::class, 'update'])
                        ->middleware('can:jadwal.update')
                        ->name('update');

                    Route::delete('/{jadwal}', [JadwalController::class, 'destroy'])
                        ->middleware('can:jadwal.delete')
                        ->name('destroy');
                });
            
        });
        

    /*
    |--------------------------------------------------------------------------
    | BIDAN
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:bidan')
        ->prefix('bidan')
        ->name('bidan.')
        ->group(function () {

            Route::get('/', [BidanDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('laporan', [BidanLaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('laporan/pdf', [BidanLaporanPdfController::class, 'download'])
                ->name('laporan.pdf');

            Route::get('data-ibu', [DataIbuController::class, 'index'])
                ->name('data-ibu.index');

            Route::get('data-ibu/{ibu}', [DataIbuController::class, 'show'])
                ->name('data-ibu.show');


                Route::get('/data-ibu/{ibu}/status-kehamilan', [
    DataIbuController::class,
    'statusKehamilan'
])->name('data-ibu.status-kehamilan');

            Route::get('data-anak', [DataAnakController::class, 'index'])
                ->name('data-anak.index');

            Route::get('data-anak/{anak}', [DataAnakController::class, 'show'])
                ->name('data-anak.show');

            Route::get('data-anak/{anak}/detail-status', [DataAnakController::class, 'detailStatus'])
            ->middleware('can:anak.view')
            ->name('data-anak.detail-status');

            Route::get('data-posyandu', [DataPosyanduController::class, 'index'])
                ->name('data-posyandu.index');

            Route::get('data-posyandu/rekap', [DataPosyanduController::class, 'rekap'])
                ->name('data-posyandu.rekap');

            Route::get('data-posyandu/{kegiatan}', [DataPosyanduController::class, 'show'])
                ->name('data-posyandu.show');

  
// Modul 3 - Pemeriksaan Pertumbuhan Anak

Route::get(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/create',
    [PemeriksaanAnakController::class, 'create']
)->name('data-posyandu.pemeriksaan.create');

Route::post(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan',
    [PemeriksaanAnakController::class, 'store']
)->name('data-posyandu.pemeriksaan.store');

Route::get(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/{pemeriksaan}/edit',
    [PemeriksaanAnakController::class, 'edit']
)->name('data-posyandu.pemeriksaan.edit');

Route::put(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/{pemeriksaan}',
    [PemeriksaanAnakController::class, 'update']
)->name('data-posyandu.pemeriksaan.update');


            
                // Modul 5 - Edukasi Kesehatan
Route::prefix('edukasi')
    ->name('edukasi.')
    ->controller(BidanEdukasiController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::get('/{id}/download', 'download')
            ->name('download');

        Route::get('/{id}', 'show')
            ->name('show');
    });

    // Modul 5 - Konsultasi Bidan
Route::prefix('konsultasi')
    ->name('konsultasi.')
    ->controller(BidanKonsultasiController::class)
    ->group(function () {

        // Daftar ibu dan ruang konsultasi
        Route::get('/', 'index')
            ->name('index');

        Route::get('/{konsultasi}/riwayat', 'riwayat')
            ->name('riwayat');

        Route::get('/{konsultasi}/riwayat/{sesi}', 'showRiwayat')
            ->name('riwayat.show');

        // Membuka percakapan dengan ibu
        Route::get('/{konsultasi}', 'show')
            ->name('show');

        Route::get('/{konsultasi}/pesan-terbaru', 'pesanTerbaru')
        ->name('pesan-terbaru');


        // Mengirim balasan Bidan
        Route::post('/{konsultasi}/balas', 'balas')
            ->name('balas');

        // Memuat pesan lama
        Route::get('/{konsultasi}/pesan-sebelumnya', 'muatPesanSebelumnya')
            ->name('pesan-sebelumnya');


    });

            Route::get('/jadwal', [BidanJadwalController::class, 'index'])
            ->name('jadwal.index');

                        // PB-01 Pemeriksaan Ibu Hamil
            Route::prefix('pemeriksaan-ibu')
                ->name('pemeriksaan-ibu.')
                ->controller(PemeriksaanIbuController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');

                    Route::get('/{ibu}', 'show')->name('show');
                    Route::get('/{ibu}/status', 'status')->name('status');

                    
                    Route::get('/{ibu}/create', 'create')->name('create');
                    Route::post('/{ibu}', 'store')->name('store');

                    Route::get('/{ibu}/{pemeriksaan}/edit', 'edit')->name('edit');
                    Route::put('/{ibu}/{pemeriksaan}', 'update')->name('update');
                });

        });

    /*
    |--------------------------------------------------------------------------
    | KADER
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:kader')
        ->prefix('kader')
        ->name('kader.')
        ->group(function () {

            Route::get('/', [KaderDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('data-ibu', [DataIbuController::class, 'index'])
                ->name('data-ibu.index');

            Route::get('data-ibu/{ibu}', [DataIbuController::class, 'show'])
                ->name('data-ibu.show');

                Route::get('/data-ibu/{ibu}/status-kehamilan', [
    DataIbuController::class,
    'statusKehamilan'
])->name('data-ibu.status-kehamilan');

            Route::get('data-anak', [DataAnakController::class, 'index'])
                ->name('data-anak.index');

            Route::get('data-anak/{anak}', [DataAnakController::class, 'show'])
                ->name('data-anak.show');

            Route::get('data-anak/{anak}/detail-status', [DataAnakController::class, 'detailStatus'])
            ->middleware('can:anak.view')
            ->name('data-anak.detail-status');

            Route::get('data-posyandu', [DataPosyanduController::class, 'index'])
                ->name('data-posyandu.index');

            Route::get('data-posyandu/rekap', [DataPosyanduController::class, 'rekap'])
                ->name('data-posyandu.rekap');

            Route::get('data-posyandu/{kegiatan}', [DataPosyanduController::class, 'show'])
                ->name('data-posyandu.show');

// Modul 3 - Pemeriksaan Pertumbuhan Anak

Route::get(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/create',
    [DataPosyanduController::class, 'createPemeriksaan']
)->name('data-posyandu.pemeriksaan.create');

Route::post(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan',
    [DataPosyanduController::class, 'storePemeriksaan']
)->name('data-posyandu.pemeriksaan.store');

Route::get(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/{pemeriksaan}/edit',
    [DataPosyanduController::class, 'editPemeriksaan']
)->name('data-posyandu.pemeriksaan.edit');

Route::put(
    'data-posyandu/{kegiatan}/anak/{anak}/pemeriksaan/{pemeriksaan}',
    [DataPosyanduController::class, 'updatePemeriksaan']
)->name('data-posyandu.pemeriksaan.update');

            Route::get('/jadwal', [KaderJadwalController::class, 'index'])
                ->name('jadwal.index');
    });

    /*
    |--------------------------------------------------------------------------
    | IBU / ORANG TUA
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:ibu')
        ->prefix('ibu')
        ->name('ibu.')
        ->group(function () {

            Route::get('/', [OrangTuaDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('data-ibu', [DataIbuController::class, 'index'])
                ->name('data-ibu.index');

            Route::get('data-ibu/{ibu}', [DataIbuController::class, 'show'])
                ->name('data-ibu.show');

                Route::get('/data-ibu/{ibu}/status-kehamilan', [
    DataIbuController::class,
    'statusKehamilan'
])->name('data-ibu.status-kehamilan');
            Route::get('data-anak', [DataAnakController::class, 'index'])
                ->name('data-anak.index');

            Route::get('data-anak/{anak}', [DataAnakController::class, 'show'])
                ->name('data-anak.show');

            Route::get('data-anak/{anak}/detail-status', [DataAnakController::class, 'detailStatus'])
            ->middleware('can:anak.view')
            ->name('data-anak.detail-status');

            Route::get('jadwal', [OrangTuaJadwalController::class, 'index'])
                ->name('jadwal.index');


    // Modul 5 - Konsultasi Ibu
    Route::prefix('konsultasi')
    ->name('konsultasi.')
    ->controller(OrangTuaKonsultasiController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');

        Route::get('/pesan-terbaru', 'pesanTerbaru')
        ->name('pesan-terbaru');

        Route::post('/kirim', 'kirim')->name('kirim');
        Route::get('/{konsultasi}/riwayat', 'riwayat')
            ->name('riwayat');

        Route::get('/{konsultasi}/riwayat/{sesi}', 'showRiwayat')
            ->name('riwayat.show');
    });


// Modul 5 - Edukasi Kesehatan Ibu
Route::prefix('edukasi')
    ->name('edukasi.')
    ->controller(OrangTuaEdukasiController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::get('/{id}/download', 'download')
            ->name('download');

        Route::get('/{id}', 'show')
            ->name('show');
    });

        });
});