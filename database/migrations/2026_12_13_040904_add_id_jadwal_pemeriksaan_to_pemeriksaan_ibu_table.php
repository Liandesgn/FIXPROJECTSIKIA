
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemeriksaan_ibu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_jadwal_pemeriksaan')
                ->nullable()
                ->after('ibu_id');

            $table->foreign('id_jadwal_pemeriksaan')
                ->references('id_jadwal_pemeriksaan')
                ->on('jadwal_pemeriksaan')
                ->restrictOnDelete();

            $table->unique(
                ['ibu_id', 'id_jadwal_pemeriksaan'],
                'pemeriksaan_ibu_jadwal_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pemeriksaan_ibu', function (Blueprint $table) {
            $table->dropUnique('pemeriksaan_ibu_jadwal_unique');
            $table->dropForeign(['id_jadwal_pemeriksaan']);
            $table->dropColumn('id_jadwal_pemeriksaan');
        });
    }
};