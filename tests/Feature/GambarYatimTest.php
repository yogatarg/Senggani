<?php

namespace Tests\Feature;

use App\Console\Commands\GambarYatim;
use App\Models\Banner;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengaman perintah gambar:yatim --hapus: menolak bila semua file di disk public yatim (kecuali --paksa),
 * dan menolak menghapus disk asli saat environment testing.
 */
class GambarYatimTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_disk_aplikasi_dipalsukan_di_setiap_tes(): void
    {
        foreach (['public', 'local', 'cadangan'] as $disk) {
            $this->assertTrue(GambarYatim::diskPalsu($disk), "Disk {$disk} harus palsu di tes.");
        }
    }

    public function test_menolak_bila_semua_file_yatim(): void
    {
        $disk = Storage::disk('public');
        $disk->put('produk/a.jpg', 'x');
        $disk->put('banner/b.jpg', 'x');

        $this->artisan('gambar:yatim', ['--hapus' => true])
            ->expectsOutputToContain('Semua file terdeteksi yatim')
            ->assertFailed();

        $this->assertTrue($disk->exists('produk/a.jpg'));
        $this->assertTrue($disk->exists('banner/b.jpg'));
    }

    public function test_paksa_menghapus_walaupun_semua_yatim(): void
    {
        $disk = Storage::disk('public');
        $disk->put('produk/a.jpg', 'x');
        $disk->put('banner/b.jpg', 'x');

        $this->artisan('gambar:yatim', ['--hapus' => true, '--paksa' => true])->assertSuccessful();

        $this->assertFalse($disk->exists('produk/a.jpg'));
        $this->assertFalse($disk->exists('banner/b.jpg'));
    }

    public function test_foto_kotak_banner_dianggap_dipakai(): void
    {
        $disk = Storage::disk('public');
        foreach (['banner/d.webp', 'banner/m.webp', 'banner/k.webp', 'banner/yatim.webp'] as $f) {
            $disk->put($f, 'x');
        }
        Banner::create([
            'judul' => 'Uji', 'gambar' => 'banner/d.webp', 'gambar_mobile' => 'banner/m.webp',
            'gambar_kotak' => 'banner/k.webp', 'aktif' => true,
        ]);

        $this->artisan('gambar:yatim', ['--hapus' => true])->assertSuccessful();

        $this->assertTrue($disk->exists('banner/k.webp'));
        $this->assertFalse($disk->exists('banner/yatim.webp'));
    }

    public function test_sebagian_yatim_tetap_dihapus_tanpa_paksa(): void
    {
        $disk = Storage::disk('public');
        $disk->put('produk/dipakai.jpg', 'x');
        $disk->put('produk/yatim.jpg', 'x');
        Produk::factory()->create(['gambar' => 'produk/dipakai.jpg']);

        $this->artisan('gambar:yatim', ['--hapus' => true])->assertSuccessful();

        $this->assertTrue($disk->exists('produk/dipakai.jpg'));
        $this->assertFalse($disk->exists('produk/yatim.jpg'));
    }

    public function test_menolak_menghapus_disk_asli_di_environment_testing(): void
    {
        // Disk "asli" tiruan di folder sementara, bukan storage/app, supaya tes ini sendiri aman.
        $root = sys_get_temp_dir() . '/senggani-uji-disk-asli-' . uniqid();
        File::ensureDirectoryExists($root . '/produk');
        file_put_contents($root . '/produk/a.jpg', 'x');

        config(['filesystems.disks.public.root' => $root]);
        Storage::forgetDisk('public');
        $this->assertFalse(GambarYatim::diskPalsu('public'));

        try {
            $this->artisan('gambar:yatim', ['--hapus' => true, '--paksa' => true])
                ->expectsOutputToContain('bukan disk palsu')
                ->assertFailed();

            $this->assertFileExists($root . '/produk/a.jpg');
        } finally {
            File::deleteDirectory($root);
        }
    }
}
