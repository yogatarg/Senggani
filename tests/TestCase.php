<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Disk yang dipakai aplikasi. Semuanya dipalsukan untuk SETIAP tes supaya tidak ada tes yang bisa menulis
     * atau menghapus file asli di storage/app (foto produk, berkas pesanan, cadangan gambar), walaupun tesnya
     * lupa memanggil Storage::fake(). Tes boleh memanggil Storage::fake() lagi; hasilnya tetap disk palsu.
     */
    protected const DISK_DIPALSUKAN = ['public', 'local', 'cadangan'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (static::DISK_DIPALSUKAN as $disk) {
            Storage::fake($disk);
        }
    }
}
