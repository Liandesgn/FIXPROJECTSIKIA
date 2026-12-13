
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemeriksaan_posyandu', function (Blueprint $table) {
            $table->unique(
                ['anak_id', 'kegiatan_posyandu_id'],
                'pemeriksaan_anak_kegiatan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pemeriksaan_posyandu', function (Blueprint $table) {
            $table->dropUnique('pemeriksaan_anak_kegiatan_unique');
        });
    }
};
