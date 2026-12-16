
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imunisasi_anak', function (Blueprint $table) {
            $table->foreignId('anak_id')
                ->nullable()
                ->after('id_imunisasi')
                ->constrained('anak')
                ->cascadeOnDelete();
        });

        // Mengisi anak_id untuk data imunisasi yang sudah ada.
        DB::statement("
            UPDATE imunisasi_anak
            JOIN pemeriksaan_posyandu
                ON pemeriksaan_posyandu.id = imunisasi_anak.id_pemeriksaan
            SET imunisasi_anak.anak_id = pemeriksaan_posyandu.anak_id
        ");

        Schema::table('imunisasi_anak', function (Blueprint $table) {
            $table->dropForeign(['id_pemeriksaan']);
            $table->unsignedBigInteger('id_pemeriksaan')
                ->nullable()
                ->change();

            $table->foreign('id_pemeriksaan')
                ->references('id')
                ->on('pemeriksaan_posyandu')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Mengembalikan id_pemeriksaan menjadi wajib.
        Schema::table('imunisasi_anak', function (Blueprint $table) {
            $table->dropForeign(['id_pemeriksaan']);
            $table->unsignedBigInteger('id_pemeriksaan')
                ->nullable(false)
                ->change();

            $table->foreign('id_pemeriksaan')
                ->references('id')
                ->on('pemeriksaan_posyandu')
                ->cascadeOnDelete();

            $table->dropForeign(['imunisasi_anak_anak_id_foreign']);
            $table->dropColumn('anak_id');
        });
    }
};
