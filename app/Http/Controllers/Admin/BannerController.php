<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\UnggahGambar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\PesanIndonesia;
use App\Http\Requests\SimpanTeksHeroRequest;
use App\Models\Banner;
use App\Services\OlahGambar;
use App\Services\TeksHero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BannerController extends Controller
{
    use PesanIndonesia, UnggahGambar;

    public function __construct(private OlahGambar $olahGambar)
    {
    }

    public function index(TeksHero $teksHero)
    {
        $banner   = Banner::latest()->get();
        $teksHero = $teksHero->ambil();

        return view('admin.banner.index', compact('banner', 'teksHero'));
    }

    // Teks hero beranda (judul + subjudul statis untuk semua slide)
    public function simpanTeksHero(SimpanTeksHeroRequest $request, TeksHero $teksHero)
    {
        $teks = $request->teks();
        $teksHero->simpan($teks['judul'], $teks['subjudul']);

        return redirect()->route('admin.banner.index')
            ->with('success', 'Teks hero beranda disimpan.');
    }

    public function create()
    {
        return view('admin.banner.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul'         => 'required|string|max:255',
            'deskripsi'     => 'nullable|string|max:1000',
            'tautan'        => 'nullable|url',
            'gambar'        => 'bail|required|image|mimes:jpg,jpeg,png,webp|max:2048|' . self::ATURAN_DIMENSI,
            'gambar_mobile' => 'bail|required|image|mimes:jpg,jpeg,png,webp|max:3072|' . self::ATURAN_DIMENSI,
            'gambar_kotak'  => self::ATURAN_KOTAK,
        ], $this->pesanBanner(), $this->atributBanner());

        $gambar       = null;
        $gambarMobile = null;
        $gambarKotak  = null;

        try {
            $gambar = $this->simpanGambar($request->file('gambar'), 'banner', OlahGambar::BANNER_DESKTOP, 'gambar');

            if ($request->hasFile('gambar_mobile')) {
                $gambarMobile = $this->simpanGambar(
                    $request->file('gambar_mobile'), 'banner', OlahGambar::BANNER_MOBILE, 'gambar_mobile'
                );
            }

            if ($request->hasFile('gambar_kotak')) {
                $gambarKotak = $this->simpanGambar(
                    $request->file('gambar_kotak'), 'banner', OlahGambar::BANNER_KOTAK, 'gambar_kotak'
                );
            }

            Banner::create([
                'judul'         => $request->judul,
                'deskripsi'     => $request->deskripsi,
                'gambar'        => $gambar,
                'gambar_mobile' => $gambarMobile,
                'gambar_kotak'  => $gambarKotak,
                'tautan'        => $request->tautan,
                'aktif'         => $request->has('aktif'),
            ]);
        } catch (Throwable $e) {
            // Simpan gagal: buang file yang sempat terunggah
            Storage::disk('public')->delete(array_filter([$gambar, $gambarMobile, $gambarKotak]));
            throw $e;
        }

        return redirect()->route('admin.banner.index')
            ->with('success', 'Banner berhasil ditambahkan.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banner.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $request->validate([
            'judul'         => 'required|string|max:255',
            'deskripsi'     => 'nullable|string|max:1000',
            'tautan'        => 'nullable|url',
            'gambar'        => 'bail|nullable|image|mimes:jpg,jpeg,png,webp|max:2048|' . self::ATURAN_DIMENSI,
            // Wajib hanya bila banner belum punya gambar HP
            'gambar_mobile' => [
                'bail',
                $banner->gambar_mobile ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:3072',
                self::ATURAN_DIMENSI,
            ],
            'gambar_kotak'       => self::ATURAN_KOTAK,
            'hapus_gambar_kotak' => 'nullable|boolean',
        ], $this->pesanBanner(), $this->atributBanner());

        // File lama baru dihapus setelah data baru tersimpan;
        // file baru dibuang lagi bila penyimpanan gagal
        $fileLama = [];
        $fileBaru = [];

        try {
            if ($request->hasFile('gambar')) {
                $fileLama[]     = $banner->gambar;
                $banner->gambar = $fileBaru[] = $this->simpanGambar(
                    $request->file('gambar'), 'banner', OlahGambar::BANNER_DESKTOP, 'gambar'
                );
            }

            if ($request->hasFile('gambar_mobile')) {
                $fileLama[]            = $banner->gambar_mobile;
                $banner->gambar_mobile = $fileBaru[] = $this->simpanGambar(
                    $request->file('gambar_mobile'), 'banner', OlahGambar::BANNER_MOBILE, 'gambar_mobile'
                );
            }

            if ($request->hasFile('gambar_kotak')) {
                $fileLama[]           = $banner->gambar_kotak;
                $banner->gambar_kotak = $fileBaru[] = $this->simpanGambar(
                    $request->file('gambar_kotak'), 'banner', OlahGambar::BANNER_KOTAK, 'gambar_kotak'
                );
            } elseif ($request->boolean('hapus_gambar_kotak') && $banner->gambar_kotak) {
                // Kembali ke fallback: beranda memotong gambar desktop
                $fileLama[]           = $banner->gambar_kotak;
                $banner->gambar_kotak = null;
            }

            $banner->judul     = $request->judul;
            $banner->deskripsi = $request->deskripsi;
            $banner->tautan    = $request->tautan;
            $banner->aktif     = $request->has('aktif');
            $banner->save();
        } catch (Throwable $e) {
            Storage::disk('public')->delete($fileBaru);
            throw $e;
        }

        Storage::disk('public')->delete(array_filter($fileLama));

        return redirect()->route('admin.banner.index')
            ->with('success', 'Banner berhasil diperbarui.');
    }

    // Foto kotak hero (opsional): 4:3, minimal 1200×900 px agar tajam di kotak desktop; batas atas sama dengan gambar lain
    private const ATURAN_KOTAK = 'bail|nullable|image|mimes:jpg,jpeg,png,webp|max:2048|'
        . 'dimensions:min_width=1200,min_height=900,max_width=8000,max_height=8000';

    // Urutan aturan di store/update mengikuti urutan form (judul, deskripsi, tautan, gambar desktop, gambar HP, foto kotak)
    // supaya ringkasan galat tampil berurutan sama.
    private function pesanBanner(): array
    {
        return [
            ...$this->pesanUmum(),
            'gambar.required'        => 'Gambar desktop wajib diunggah.',
            'gambar.image'           => 'Gambar desktop harus berupa gambar.',
            'gambar.mimes'           => 'Gambar desktop harus berformat JPG, PNG, atau WebP.',
            'gambar.max'             => 'Ukuran gambar desktop maksimal 2 MB.',
            'gambar_mobile.required' => 'Gambar HP wajib diunggah.',
            'gambar_mobile.image'    => 'Gambar HP harus berupa gambar.',
            'gambar_mobile.mimes'    => 'Gambar HP harus berformat JPG, PNG, atau WebP.',
            'gambar_mobile.max'      => 'Ukuran gambar HP maksimal 3 MB.',
            'gambar.uploaded'        => 'Gambar desktop gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
            'gambar_mobile.uploaded' => 'Gambar HP gagal diunggah. Pastikan ukurannya tidak lebih dari 3 MB.',
            'gambar_kotak.image'     => 'Foto kotak hero harus berupa gambar.',
            'gambar_kotak.mimes'     => 'Foto kotak hero harus berformat JPG, PNG, atau WebP.',
            'gambar_kotak.max'       => 'Ukuran foto kotak hero maksimal 2 MB.',
            'gambar_kotak.uploaded'  => 'Foto kotak hero gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
            ...$this->pesanDimensi(['gambar' => 'Gambar desktop', 'gambar_mobile' => 'Gambar HP']),
            'gambar_kotak.dimensions' => 'Foto kotak hero minimal 1200×900 px (disarankan 1600×1200 px, rasio 4:3) dan maksimal 8000 px per sisi.',
        ];
    }

    private function atributBanner(): array
    {
        return [
            'judul'         => 'Judul',
            'deskripsi'     => 'Deskripsi',
            'tautan'        => 'Tautan',
            'gambar'        => 'Gambar desktop',
            'gambar_mobile' => 'Gambar HP',
            'gambar_kotak'  => 'Foto kotak hero',
        ];
    }

    // Aktif / nonaktifkan banner langsung dari daftar
    public function toggleAktif(Banner $banner)
    {
        $banner->aktif = ! $banner->aktif;
        $banner->save();

        return back()->with('success', $banner->aktif
            ? 'Banner ditampilkan di website.'
            : 'Banner disembunyikan dari website.');
    }

    public function destroy(Banner $banner)
    {
        $file = array_filter([$banner->gambar, $banner->gambar_mobile, $banner->gambar_kotak]);

        DB::transaction(fn () => $banner->delete());

        // File dihapus setelah datanya berhasil dihapus
        Storage::disk('public')->delete($file);

        return redirect()->route('admin.banner.index')
            ->with('success', 'Banner berhasil dihapus.');
    }
}
