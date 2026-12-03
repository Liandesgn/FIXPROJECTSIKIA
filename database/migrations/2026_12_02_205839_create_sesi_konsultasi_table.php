
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_konsultasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_konsultasi')
                ->constrained('konsultasi')
                ->cascadeOnDelete();

            $table->date('tanggal_sesi')->nullable();

            $table->enum('status', ['aktif', 'selesai'])
                ->default('aktif');

            $table->timestamp('dibalas_at')->nullable();
            $table->timestamp('selesai_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'tanggal_sesi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_konsultasi');
    }
};
