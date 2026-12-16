
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan detail pemberian pada riwayat imunisasi.
        Schema::table('imunisasi_anak', function (Blueprint $table) {
            $table->date('tanggal_pemberian')
                ->nullable()
                ->after('id_jadwal_imunisasi');

            $table->string('tempat_pemberian', 150)
                ->nullable()
                ->after('tanggal_pemberian');
        });

        // Riwayat pemberian vitamin per anak dan periode.
        Schema::create('pemberian_vitamin_anak', function (Blueprint $table) {
            $table->id();

            $table->foreignId('anak_id')
                ->constrained('anak')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('id_jadwal_vitamin');

            $table->foreign('id_jadwal_vitamin')
                ->references('id_jadwal_vitamin')
                ->on('jadwal_vitamin')
                ->restrictOnDelete();

            $table->unsignedBigInteger('id_pemeriksaan')->nullable();

            $table->foreign('id_pemeriksaan')
                ->references('id')
                ->on('pemeriksaan_posyandu')
                ->nullOnDelete();

            // Contoh: 2026-tahunan, 2026-02, atau 2026-08.
            $table->string('periode', 12);

            $table->date('tanggal_pemberian')->nullable();

            $table->string('tempat_pemberian', 150)->nullable();

            $table->timestamps();

            // Mencegah pencatatan periode vitamin yang sama dua kali.
            $table->unique(
                ['anak_id', 'id_jadwal_vitamin', 'periode'],
                'pemberian_vitamin_anak_periode_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberian_vitamin_anak');

        Schema::table('imunisasi_anak', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_pemberian',
                'tempat_pemberian',
            ]);
        });
    }
};
