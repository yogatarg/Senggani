<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Foto packaging 4:3 untuk kotak bersudut bulat di samping judul hero (desktop & HP).
// Kosong = beranda memakai gambar desktop yang dipotong otomatis.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banner', function (Blueprint $table) {
            $table->string('gambar_kotak')
                  ->nullable()
                  ->after('gambar_mobile');
        });
    }

    public function down(): void
    {
        Schema::table('banner', function (Blueprint $table) {
            $table->dropColumn('gambar_kotak');
        });
    }
};
