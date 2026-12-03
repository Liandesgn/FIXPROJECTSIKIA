
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_konsultasi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_konsultasi')
                ->constrained('konsultasi')
                ->cascadeOnDelete();

            $table->foreignId('id_sesi')
                ->nullable()
                ->constrained('sesi_konsultasi')
                ->cascadeOnDelete();

            $table->enum('pengirim', ['ibu', 'bidan']);

            $table->text('isi');

            $table->enum('jenis', ['manual', 'otomatis'])
                ->default('manual');

            $table->timestamps();

            $table->index(['id_konsultasi', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_konsultasi');
    }
};
