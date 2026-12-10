{{-- Kartu kategori: dipakai di beranda (#kategori); menuju /produk?kategori=<slug>. Variabel: $item (KategoriProduk + produk_count) --}}
<div class="col-6 col-md-4 col-lg-2">
    <a href="{{ route('produk.index', ['kategori' => $item->slug]) }}" class="kategori-card kartu-kategori">
        <div class="card h-100">
            @if ($item->gambar)
                <img src="{{ asset('storage/' . $item->gambar) }}" class="kartu-kategori-media" alt=""
                    width="320" height="200" loading="lazy" decoding="async">
            @else
                <div class="kartu-kategori-media kartu-kategori-placeholder" aria-hidden="true">
                    <i class="fas fa-box"></i>
                </div>
            @endif

            <div class="kartu-kategori-body">
                <h3 class="kartu-kategori-judul">{{ $item->nama_kategori }}</h3>
                <span class="kartu-kategori-meta">{{ $item->produk_count }} produk</span>
            </div>
        </div>
    </a>
</div>
