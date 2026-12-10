<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\Pengaturan;
use App\Services\TeksHero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Teks hero beranda statis (judul + subjudul), diubah admin dari halaman Banner. */
class TeksHeroTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(Admin $pengguna): static
    {
        return $this->withSession(['admin_logged_in' => true, 'admin_id' => $pengguna->id]);
    }

    private function bannerAktif(array $data = []): Banner
    {
        return Banner::create($data + [
            'judul' => 'Foto banner', 'deskripsi' => 'Keterangan foto', 'gambar' => 'banner/a.webp', 'aktif' => true,
        ]);
    }

    public function test_admin_bisa_menyimpan_teks_hero(): void
    {
        $this->sebagai(Admin::factory()->create())
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => '  Paperbag   Premium ', 'hero_subjudul' => "Cetak logo\r\nsendiri."])
            ->assertRedirect(route('admin.banner.index'))
            ->assertSessionHas('success', 'Teks hero beranda disimpan.');

        $this->assertSame(['judul' => 'Paperbag Premium', 'subjudul' => 'Cetak logo sendiri.'], app(TeksHero::class)->ambil());
    }

    public function test_subjudul_boleh_dikosongkan(): void
    {
        $this->sebagai(Admin::factory()->create())
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => 'Judul', 'hero_subjudul' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('', app(TeksHero::class)->ambil()['subjudul']);
    }

    public function test_produksi_ditolak(): void
    {
        $produksi = Admin::factory()->produksi()->create();

        // Panel mengubah 403 menjadi redirect ke daftar SPP (GalatPanelAdmin); JSON tetap 403
        $this->sebagai($produksi)
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => 'Diretas'])
            ->assertRedirect(route('admin.pesanan.index'));
        $this->sebagai($produksi)
            ->putJson(route('admin.banner.teks-hero'), ['hero_judul' => 'Diretas'])
            ->assertForbidden();

        $this->assertNotSame('Diretas', app(TeksHero::class)->ambil()['judul']);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->put(route('admin.banner.teks-hero'), ['hero_judul' => 'Diretas'])->assertRedirect();
        $this->assertNotSame('Diretas', app(TeksHero::class)->ambil()['judul']);
    }

    public function test_validasi_wajib_dan_panjang(): void
    {
        $admin = Admin::factory()->create();

        $this->sebagai($admin)->from(route('admin.banner.index'))
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => '   ', 'hero_subjudul' => str_repeat('a', 201)])
            ->assertRedirect(route('admin.banner.index'))
            ->assertSessionHasErrors([
                'hero_judul'    => 'Judul hero wajib diisi.',
                'hero_subjudul' => 'Subjudul hero maksimal 200 karakter.',
            ]);

        $this->sebagai($admin)
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => str_repeat('a', 81)])
            ->assertSessionHasErrors(['hero_judul' => 'Judul hero maksimal 80 karakter.']);

        $this->sebagai($admin)
            ->put(route('admin.banner.teks-hero'), ['hero_judul' => str_repeat('a', 80), 'hero_subjudul' => str_repeat('b', 200)])
            ->assertSessionHasNoErrors();
    }

    public function test_beranda_menerima_teks_hero_tersimpan(): void
    {
        $this->bannerAktif();
        app(TeksHero::class)->simpan('Judul Statis', 'Subjudul statis');

        $this->get(route('home'))->assertOk()
            ->assertViewHas('heroJudul', 'Judul Statis')
            ->assertViewHas('heroSubjudul', 'Subjudul statis');
    }

    public function test_bawaan_bila_belum_diisi(): void
    {
        Pengaturan::query()->whereIn('kunci', [TeksHero::KUNCI_JUDUL, TeksHero::KUNCI_SUBJUDUL])->delete();

        $this->get(route('home'))->assertOk()
            ->assertViewHas('heroJudul', TeksHero::BAWAAN_JUDUL)
            ->assertViewHas('heroSubjudul', TeksHero::BAWAAN_SUBJUDUL);
    }

    public function test_migrasi_mengisi_awal_dari_banner_aktif_pertama(): void
    {
        Pengaturan::query()->whereIn('kunci', [TeksHero::KUNCI_JUDUL, TeksHero::KUNCI_SUBJUDUL])->delete();
        $this->bannerAktif(['judul' => 'Nonaktif', 'aktif' => false]);
        $this->bannerAktif(['judul' => 'Pertama', 'deskripsi' => 'Deskripsi pertama']);
        $this->bannerAktif(['judul' => 'Kedua']);

        (require database_path('migrations/2026_12_10_000002_seed_teks_hero_beranda.php'))->up();

        $this->assertSame(['judul' => 'Pertama', 'subjudul' => 'Deskripsi pertama'], app(TeksHero::class)->ambil());
    }

    public function test_halaman_banner_menampilkan_form_teks_hero(): void
    {
        app(TeksHero::class)->simpan('Judul Admin', 'Sub admin');

        $this->sebagai(Admin::factory()->create())->get(route('admin.banner.index'))->assertOk()
            ->assertSee('Teks hero beranda')
            ->assertSee('value="Judul Admin"', false)
            ->assertSee('Sub admin');
    }
}
