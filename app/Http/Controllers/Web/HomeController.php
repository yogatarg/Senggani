<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Services\TeksHero;

class HomeController extends Controller
{
    public function index(TeksHero $teksHero)
    {
        $banner   = Banner::where('aktif', true)->get();
        // Teks hero statis (sama untuk semua slide); judul/deskripsi banner hanya untuk alt foto
        ['judul' => $heroJudul, 'subjudul' => $heroSubjudul] = $teksHero->ambil();
        // Halaman /kategori sudah dihapus, jadi beranda menampilkan semua kategori
        $kategori = KategoriProduk::withCount('produk')->orderBy('id')->get();
        $produk   = Produk::with('kategori')->latest()->take(6)->get();

        // Data modal "Minimal order per produk": per kategori (urutan sama dengan beranda),
        // kategori tanpa produk tidak ikut. Format "500 pcs" / "Tanpa minimum" dikerjakan di view.
        $moq = KategoriProduk::with(['produk' => fn ($q) => $q
                ->select('id', 'kategori_id', 'nama_produk', 'slug', 'minimal_pesan')
                ->orderBy('nama_produk')])
            ->orderBy('id')
            ->get(['id', 'nama_kategori', 'slug'])
            ->filter(fn ($k) => $k->produk->isNotEmpty())
            ->values();

        // Produk tanpa kategori → grup terakhir "Lainnya"
        $moqLainnya = Produk::whereNull('kategori_id')
            ->orderBy('nama_produk')
            ->get(['id', 'nama_produk', 'slug', 'minimal_pesan']);

        return view('web.home.index', compact('banner', 'heroJudul', 'heroSubjudul', 'kategori', 'produk', 'moq', 'moqLainnya'));
    }
}
