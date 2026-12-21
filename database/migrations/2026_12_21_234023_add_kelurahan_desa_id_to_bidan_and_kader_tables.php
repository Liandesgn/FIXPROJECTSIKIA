
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bidan', function (Blueprint $table) {
            $table->foreignId('kelurahan_desa_id')
                ->nullable()
                ->after('wilayah_kerja_id')
                ->constrained('kelurahan_desa')
                ->restrictOnDelete();
        });

        Schema::table('kader', function (Blueprint $table) {
            $table->foreignId('kelurahan_desa_id')
                ->nullable()
                ->after('wilayah_kerja_id')
                ->constrained('kelurahan_desa')
                ->restrictOnDelete();
        });

        // Salin Kelurahan/Desa dari wilayah RW yang sudah dimiliki.
        DB::table('bidan')
            ->join(
                'wilayah_kerja',
                'bidan.wilayah_kerja_id',
                '=',
                'wilayah_kerja.id'
            )
            ->update([
                'bidan.kelurahan_desa_id' => DB::raw(
                    'wilayah_kerja.kelurahan_desa_id'
                ),
            ]);

        DB::table('kader')
            ->join(
                'wilayah_kerja',
                'kader.wilayah_kerja_id',
                '=',
                'wilayah_kerja.id'
            )
            ->update([
                'kader.kelurahan_desa_id' => DB::raw(
                    'wilayah_kerja.kelurahan_desa_id'
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('kader', function (Blueprint $table) {
            $table->dropForeign(['kelurahan_desa_id']);
            $table->dropColumn('kelurahan_desa_id');
        });

        Schema::table('bidan', function (Blueprint $table) {
            $table->dropForeign(['kelurahan_desa_id']);
            $table->dropColumn('kelurahan_desa_id');
        });
    }
};
