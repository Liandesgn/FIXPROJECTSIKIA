liat dimigration terbaru lalu isi = <?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelurahan_desa', function (Blueprint $table) {
            $table->dropForeign('kelurahan_desa_puskesmas_id_foreign');
        });

        Schema::table('kelurahan_desa', function (Blueprint $table) {
            $table->unsignedBigInteger('puskesmas_id')
                ->nullable()
                ->change();

            $table->foreign('puskesmas_id')
                ->references('id')
                ->on('puskesmas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kelurahan_desa', function (Blueprint $table) {
            $table->dropForeign('kelurahan_desa_puskesmas_id_foreign');
        });

        // Tidak bisa rollback jika masih ada Desa/Kelurahan
        // yang puskesmas_id-nya NULL.
        if (DB::table('kelurahan_desa')->whereNull('puskesmas_id')->exists()) {
            throw new RuntimeException(
                'Tidak dapat rollback karena masih ada Desa/Kelurahan tanpa Puskesmas.'
            );
        }

        Schema::table('kelurahan_desa', function (Blueprint $table) {
            $table->unsignedBigInteger('puskesmas_id')
                ->nullable(false)
                ->change();

            $table->foreign('puskesmas_id')
                ->references('id')
                ->on('puskesmas')
                ->restrictOnDelete();
        });
    }
};