<?php

namespace App\Services;

use App\Models\Pengaturan;

/**
 * Teks hero beranda (judul + subjudul): statis, satu untuk semua slide carousel; carousel hanya
 * menggeser foto. Disimpan di tabel `pengaturan` (kunci "beranda.hero_*"), diubah admin dari
 * halaman Banner. Nilai awal diisi migrasi 2026_12_10_000002 dari banner aktif pertama.
 * Judul & deskripsi per banner kini hanya untuk alt/keterangan foto.
 */
class TeksHero
{
    public const MAKS_JUDUL = 80;

    public const MAKS_SUBJUDUL = 200;

    public const KUNCI_JUDUL = 'beranda.hero_judul';

    public const KUNCI_SUBJUDUL = 'beranda.hero_subjudul';

    // Dipakai bila baris pengaturan belum ada (mis. tabel dikosongkan manual)
    public const BAWAAN_JUDUL = 'Sempurnakan Momen Istimewa';

    public const BAWAAN_SUBJUDUL = 'Box hampers custom dari Senggani dirancang untuk membuat setiap bingkisan tampil lebih elegan.';

    /** @return array{judul: string, subjudul: string} */
    public function ambil(): array
    {
        $tersimpan = Pengaturan::ambil([self::KUNCI_JUDUL, self::KUNCI_SUBJUDUL]);

        $judul = trim((string) ($tersimpan[self::KUNCI_JUDUL] ?? ''));

        return [
            // Judul wajib: kosong/hilang → bawaan, supaya h1 beranda tidak pernah kosong
            'judul'    => $judul !== '' ? $judul : self::BAWAAN_JUDUL,
            // Subjudul opsional: string kosong yang disimpan admin dihormati (tidak tampil)
            'subjudul' => array_key_exists(self::KUNCI_SUBJUDUL, $tersimpan)
                ? trim((string) $tersimpan[self::KUNCI_SUBJUDUL])
                : self::BAWAAN_SUBJUDUL,
        ];
    }

    public function simpan(string $judul, string $subjudul): void
    {
        Pengaturan::simpan(self::KUNCI_JUDUL, $judul);
        Pengaturan::simpan(self::KUNCI_SUBJUDUL, $subjudul);
    }
}
