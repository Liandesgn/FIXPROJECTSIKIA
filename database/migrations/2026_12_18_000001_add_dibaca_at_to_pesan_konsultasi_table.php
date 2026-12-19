<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan_konsultasi', function (Blueprint $table) {
            $table->timestamp('dibaca_at')->nullable()->after('jenis');
        });
    }

    public function down(): void
    {
        Schema::table('pesan_konsultasi', function (Blueprint $table) {
            $table->dropColumn('dibaca_at');
        });
    }
};
