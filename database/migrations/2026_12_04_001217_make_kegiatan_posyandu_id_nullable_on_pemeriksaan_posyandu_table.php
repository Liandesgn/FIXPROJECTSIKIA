<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemeriksaan_posyandu', function (Blueprint $table) {
            $table->foreignId('kegiatan_posyandu_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('pemeriksaan_posyandu', function (Blueprint $table) {
            $table->foreignId('kegiatan_posyandu_id')
                ->nullable(false)
                ->change();
        });
    }
};