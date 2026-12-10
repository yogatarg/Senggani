<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\KategoriProduk;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HalamanKategoriBannerTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $admin = Admin::factory()->create();
        $this->withSession(['admin_logged_in' => true, 'admin_id' => $admin->id]);
    }

    // ── Halaman kategori lama dihapus (301) ────────────────

    public function test_halaman_kategori_lama_dialihkan_permanen_ke_produk(): void
    {
        $this->get('/kategori')->assertStatus(301)->assertRedirect('/produk');
    }

    public function test_kategori_slug_dialihkan_permanen_ke_produk_berfilter(): void
    {
        KategoriProduk::factory()->create(['slug' => 'paperbag']);

        $this->get('/kategori/paperbag')
            ->assertStatus(301)
            ->assertRedirect(route('produk.index', ['kategori' => 'paperbag']));
    }

    public function test_kategori_slug_tak_dikenal_langsung_ke_produk_satu_lompatan(): void
    {
        $this->get('/kategori/tidak-ada')
            ->assertStatus(301)
            ->assertRedirect(route('produk.index'));
    }

    public function test_beranda_tidak_lagi_menampilkan_section_kategori(): void
    {
        $kat = KategoriProduk::factory()->create(['nama_kategori' => 'Kategori Uji Beranda']);

        // Section "Kategori produk" dihapus dari beranda (revisi 2026-12-10); filter di /produk tetap
        $this->get('/')
            ->assertOk()
            ->assertViewMissing('kategori')
            ->assertDontSee('Kategori produk')
            ->assertDontSee('/kategori/', false)
            ->assertDontSee(route('produk.index', ['kategori' => $kat->slug]), false);

        $this->get(route('produk.index'))
            ->assertOk()
            ->assertSee(route('produk.index', ['kategori' => $kat->slug]), false);
    }

    public function test_beranda_hero_statis_dan_faq_tanpa_pertanyaan_yang_dihapus(): void
    {
        $isi = $this->get('/')->assertOk()->getContent();

        // Satu h1 saja (teks hero statis di luar carousel)
        $this->assertSame(1, substr_count($isi, '<h1'));

        foreach ([
            'Berapa minimal order (MOQ) untuk setiap produk?',
            'Apakah bisa kirim ke luar Yogyakarta?',
            'Apakah bisa memesan sampel dulu?',
        ] as $tanya) {
            $this->assertStringNotContainsString($tanya, $isi); // halaman & JSON-LD FAQPage
        }
        $this->assertStringContainsString('"@type":"FAQPage"', $isi);
    }

    // ── Data MOQ beranda ───────────────────────────────────

    public function test_beranda_menyiapkan_data_moq_per_kategori_dan_lainnya(): void
    {
        $dus      = KategoriProduk::factory()->create(['nama_kategori' => 'Dus']);
        $kosong   = KategoriProduk::factory()->create(['nama_kategori' => 'Kategori Kosong']);
        $paperbag = KategoriProduk::factory()->create(['nama_kategori' => 'Paperbag']);

        Produk::factory()->create(['kategori_id' => $dus->id, 'nama_produk' => 'Dus Pizza', 'minimal_pesan' => 1000]);
        Produk::factory()->create(['kategori_id' => $dus->id, 'nama_produk' => 'Dus Kue', 'minimal_pesan' => 1]);
        Produk::factory()->create(['kategori_id' => $paperbag->id, 'nama_produk' => 'Paperbag Kraft', 'minimal_pesan' => 500]);
        // Skema saat ini mewajibkan kategori_id (cascade), jadi grup "Lainnya" selalu kosong;
        // variabelnya tetap disiapkan agar view aman bila kolom itu kelak dibuat opsional.

        $this->get('/')
            ->assertOk()
            ->assertViewHas('moq', function ($moq) use ($dus, $paperbag) {
                // Urut id kategori, kategori tanpa produk dibuang, produk urut nama
                return $moq->pluck('id')->all() === [$dus->id, $paperbag->id]
                    && $moq->first()->produk->pluck('nama_produk')->all() === ['Dus Kue', 'Dus Pizza']
                    && $moq->first()->produk->first()->slug !== null
                    && (int) $moq->first()->produk->last()->minimal_pesan === 1000;
            })
            ->assertViewHas('moqLainnya', fn ($lain) => $lain instanceof \Illuminate\Support\Collection && $lain->isEmpty());
    }

    public function test_beranda_data_moq_kosong_tanpa_produk(): void
    {
        KategoriProduk::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertViewHas('moq', fn ($moq) => $moq->isEmpty())
            ->assertViewHas('moqLainnya', fn ($lain) => $lain->isEmpty());
    }

    public function test_aturan_label_moq_tanpa_minimum_untuk_nilai_satu_atau_kurang(): void
    {
        // Aturan yang dipakai view & llms.txt: > 1 → "N pcs", selain itu "Tanpa minimum"
        config(['app.url' => 'https://contoh-senggani.id', 'faq.items' => []]);
        Produk::factory()->create(['nama_produk' => 'Satu', 'minimal_pesan' => 1]);
        Produk::factory()->create(['nama_produk' => 'Seribu', 'minimal_pesan' => 1000]);

        $isi = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/\[Satu\][^\n]*Tanpa minimum order\./', $isi);
        $this->assertMatchesRegularExpression('/\[Seribu\][^\n]*Min\. pesan 1\.000 pcs\./', $isi);
    }

    // ── Banner ─────────────────────────────────────────────

    public function test_tambah_banner_tanpa_gambar_mobile_gagal(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'  => 'Banner Uji',
            'gambar' => UploadedFile::fake()->image('desktop.jpg'),
        ])->assertSessionHasErrors(['gambar_mobile' => 'Gambar HP wajib diunggah.']);

        $this->assertSame(0, Banner::count());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_tambah_banner_dengan_dua_gambar_berhasil(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'         => 'Banner Uji',
            'gambar'        => UploadedFile::fake()->image('desktop.jpg'),
            'gambar_mobile' => UploadedFile::fake()->image('mobile.jpg'),
            'aktif'         => '1',
        ])->assertRedirect(route('admin.banner.index'))
            ->assertSessionHasNoErrors();

        $banner = Banner::firstOrFail();
        Storage::disk('public')->assertExists([$banner->gambar, $banner->gambar_mobile]);
    }

    public function test_ubah_banner_yang_sudah_punya_gambar_mobile_tanpa_upload_berhasil(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $gambar       = UploadedFile::fake()->image('d.jpg')->store('banner', 'public');
        $gambarMobile = UploadedFile::fake()->image('m.jpg')->store('banner', 'public');
        $banner       = Banner::create([
            'judul' => 'Lama', 'gambar' => $gambar, 'gambar_mobile' => $gambarMobile, 'aktif' => true,
        ]);

        $this->put(route('admin.banner.update', $banner), ['judul' => 'Baru', 'aktif' => '1'])
            ->assertRedirect(route('admin.banner.index'))
            ->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertSame('Baru', $banner->judul);
        $this->assertSame($gambarMobile, $banner->gambar_mobile);
        Storage::disk('public')->assertExists([$gambar, $gambarMobile]);
    }

    public function test_ubah_banner_tanpa_gambar_mobile_dan_tanpa_upload_gagal(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $gambar = UploadedFile::fake()->image('d.jpg')->store('banner', 'public');
        $banner = Banner::create(['judul' => 'Lama', 'gambar' => $gambar, 'aktif' => true]);

        $this->put(route('admin.banner.update', $banner), ['judul' => 'Baru'])
            ->assertSessionHasErrors(['gambar_mobile' => 'Gambar HP wajib diunggah.']);

        $this->assertSame('Lama', $banner->refresh()->judul);
    }

    public function test_ubah_banner_lama_dengan_upload_gambar_mobile_berhasil(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $gambar = UploadedFile::fake()->image('d.jpg')->store('banner', 'public');
        $banner = Banner::create(['judul' => 'Lama', 'gambar' => $gambar, 'aktif' => true]);

        $this->put(route('admin.banner.update', $banner), [
            'judul'         => 'Baru',
            'gambar_mobile' => UploadedFile::fake()->image('m.jpg'),
        ])->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertNotNull($banner->gambar_mobile);
        Storage::disk('public')->assertExists([$gambar, $banner->gambar_mobile]);
    }

    // ── Foto kotak hero (gambar_kotak) ─────────────────────

    public function test_kolom_gambar_kotak_ada_di_tabel_banner(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('banner', 'gambar_kotak'));
    }

    public function test_tambah_banner_dengan_foto_kotak_dipotong_4_3_webp(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'         => 'Banner Kotak',
            'gambar'        => UploadedFile::fake()->image('desktop.jpg', 1920, 800),
            'gambar_mobile' => UploadedFile::fake()->image('mobile.jpg', 1080, 1440),
            // Lebih lebar dari 4:3 → dipotong tengah lalu diperkecil ke 1600×1200
            'gambar_kotak'  => UploadedFile::fake()->image('kotak.jpg', 2400, 1200),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.banner.index'));

        $banner = Banner::firstOrFail();
        $this->assertStringStartsWith('banner/', $banner->gambar_kotak);
        $this->assertStringEndsWith('.webp', $banner->gambar_kotak);

        $info = getimagesizefromstring(Storage::disk('public')->get($banner->gambar_kotak));
        $this->assertSame([1600, 1200, 'image/webp'], [$info[0], $info[1], $info['mime']]);
    }

    public function test_foto_kotak_opsional_dan_tetap_null_bila_tidak_diunggah(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'         => 'Tanpa Kotak',
            'gambar'        => UploadedFile::fake()->image('d.jpg'),
            'gambar_mobile' => UploadedFile::fake()->image('m.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertNull(Banner::firstOrFail()->gambar_kotak);
    }

    public function test_foto_kotak_di_bawah_1200x900_ditolak(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'         => 'Kotak Kecil',
            'gambar'        => UploadedFile::fake()->image('d.jpg'),
            'gambar_mobile' => UploadedFile::fake()->image('m.jpg'),
            'gambar_kotak'  => UploadedFile::fake()->image('kecil.jpg', 1000, 750),
        ])->assertSessionHasErrors('gambar_kotak');

        $this->assertSame(0, Banner::count());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_foto_kotak_lebih_dari_2mb_ditolak(): void
    {
        $this->loginAdmin();

        $this->post(route('admin.banner.store'), [
            'judul'         => 'Kotak Besar',
            'gambar'        => UploadedFile::fake()->image('d.jpg'),
            'gambar_mobile' => UploadedFile::fake()->image('m.jpg'),
            'gambar_kotak'  => UploadedFile::fake()->image('besar.jpg', 1600, 1200)->size(2100),
        ])->assertSessionHasErrors(['gambar_kotak' => 'Ukuran foto kotak hero maksimal 2 MB.']);
    }

    private function bannerLengkapDenganKotak(): Banner
    {
        return Banner::create([
            'judul'         => 'Lama',
            'gambar'        => UploadedFile::fake()->image('d.jpg')->store('banner', 'public'),
            'gambar_mobile' => UploadedFile::fake()->image('m.jpg')->store('banner', 'public'),
            'gambar_kotak'  => UploadedFile::fake()->image('k.jpg', 1600, 1200)->store('banner', 'public'),
            'aktif'         => true,
        ]);
    }

    public function test_ganti_foto_kotak_menghapus_file_lama(): void
    {
        $this->loginAdmin();
        $banner = $this->bannerLengkapDenganKotak();
        $lama   = $banner->gambar_kotak;

        $this->put(route('admin.banner.update', $banner), [
            'judul'        => 'Lama',
            'gambar_kotak' => UploadedFile::fake()->image('baru.png', 1200, 900),
        ])->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertNotSame($lama, $banner->gambar_kotak);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists([$banner->gambar, $banner->gambar_mobile, $banner->gambar_kotak]);
    }

    public function test_hapus_foto_kotak_kembali_ke_fallback(): void
    {
        $this->loginAdmin();
        $banner = $this->bannerLengkapDenganKotak();
        $lama   = $banner->gambar_kotak;

        $this->put(route('admin.banner.update', $banner), ['judul' => 'Lama', 'hapus_gambar_kotak' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertNull($banner->refresh()->gambar_kotak);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists([$banner->gambar, $banner->gambar_mobile]);
    }

    public function test_ubah_banner_tanpa_sentuh_foto_kotak_tetap_utuh(): void
    {
        $this->loginAdmin();
        $banner = $this->bannerLengkapDenganKotak();
        $lama   = $banner->gambar_kotak;

        $this->put(route('admin.banner.update', $banner), ['judul' => 'Baru'])->assertSessionHasNoErrors();

        $this->assertSame($lama, $banner->refresh()->gambar_kotak);
        Storage::disk('public')->assertExists($lama);
    }

    public function test_hapus_banner_ikut_menghapus_foto_kotak(): void
    {
        $this->loginAdmin();
        $banner = $this->bannerLengkapDenganKotak();
        $file   = [$banner->gambar, $banner->gambar_mobile, $banner->gambar_kotak];

        $this->delete(route('admin.banner.destroy', $banner))->assertRedirect(route('admin.banner.index'));

        $this->assertSame(0, Banner::count());
        foreach ($file as $f) {
            Storage::disk('public')->assertMissing($f);
        }
    }

    public function test_form_edit_banner_menampilkan_field_foto_kotak(): void
    {
        $this->loginAdmin();
        $banner = $this->bannerLengkapDenganKotak();

        $this->get(route('admin.banner.edit', $banner))
            ->assertOk()
            ->assertSee('name="gambar_kotak"', false)
            ->assertSee('Foto kotak hero (opsional)')
            ->assertSee('name="hapus_gambar_kotak"', false);

        $this->get(route('admin.banner.create'))
            ->assertOk()
            ->assertSee('name="gambar_kotak"', false)
            ->assertDontSee('name="hapus_gambar_kotak"', false);
    }
}
