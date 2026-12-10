<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Teks hero beranda statis (App\Services\TeksHero). Nilai awal = judul & deskripsi banner aktif
 * pertama (urutan id, sama dengan carousel beranda), supaya tampilan tidak berubah saat dirilis.
 * Bila belum ada banner aktif: teks bawaan. Kunci yang sudah ada tidak ditimpa.
 */
return new class extends Migration
{
    private const BAWAAN_JUDUL = 'Sempurnakan Momen Istimewa';

    private const BAWAAN_SUBJUDUL = 'Box hampers custom dari Senggani dirancang untuk membuat setiap bingkisan tampil lebih elegan.';

    public function up(): void
    {
        $banner = DB::table('banner')->where('aktif', true)->orderBy('id')->first(['judul', 'deskripsi']);

        $judul    = trim((string) ($banner->judul ?? ''));
        $subjudul = $banner ? trim(preg_replace('/\s+/u', ' ', (string) $banner->deskripsi)) : self::BAWAAN_SUBJUDUL;

        $awal = [
            'beranda.hero_judul'    => $judul !== '' ? mb_substr($judul, 0, 80) : self::BAWAAN_JUDUL,
            'beranda.hero_subjudul' => mb_substr($subjudul, 0, 200),
        ];

        $sekarang = now();
        foreach ($awal as $kunci => $nilai) {
            if (DB::table('pengaturan')->where('kunci', $kunci)->exists()) {
                continue;
            }
            DB::table('pengaturan')->insert([
                'kunci'      => $kunci,
                'nilai'      => json_encode($nilai, JSON_UNESCAPED_UNICODE),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('pengaturan')->whereIn('kunci', ['beranda.hero_judul', 'beranda.hero_subjudul'])->delete();
    }
};
