
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materiedukasi', function (Blueprint $table) {
            $table->id('id_materi');

            $table->unsignedBigInteger('id_admin');

            $table->string('judul');

            $table->enum('kategori', [
                'Nutrisi Ibu Hamil',
                'Persiapan Persalinan',
                'Imunisasi Anak',
            ]);

            $table->string('ringkasan');
            $table->text('isi');
            $table->string('file_materi')->nullable();

            $table->foreign('id_admin')
                ->references('id')
                ->on('admin');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materiedukasi');
    }
};
