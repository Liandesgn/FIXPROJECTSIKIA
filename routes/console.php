
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Pengingat jadwal otomatis untuk Bidan setiap 5 menit.
Schedule::command('notifikasi:kirim-pengingat-jadwal')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

// Pengingat jadwal otomatis untuk Ibu setiap 5 menit.
Schedule::command('notifikasi:kirim-pengingat-ibu')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

// Pengingat jadwal otomatis untuk Kader setiap 5 menit.
Schedule::command('notifikasi:kirim-pengingat-kader')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
