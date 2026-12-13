
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_posyandu_kader', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_jadwal_posyandu')
                ->constrained('jadwal_posyandu', 'id_jadwal_posyandu')
                ->cascadeOnDelete();

            $table->foreignId('id_kader')
                ->constrained('kader')
                ->cascadeOnDelete();

            $table->timestamps();

            // Satu Kader tidak boleh tercatat dua kali pada jadwal yang sama.
            $table->unique(['id_jadwal_posyandu', 'id_kader']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_posyandu_kader');
    }
};
