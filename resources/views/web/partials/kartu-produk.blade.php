{{-- Kartu produk: dipakai di beranda (#produk) dan halaman daftar produk. Variabel: $item (Produk).
     Gaya .kartu-produk* ada di public/css/situs.css (2 kolom & versi ringkas di HP). --}}
<div class="col-6 col-md-6 col-lg-4">
    <div class="card h-100 kartu-produk">
        @if ($item->gambar)
            <img src="{{ asset('storage/' . $item->gambar) }}" class="card-img-top kartu-produk-media"
                alt="{{ $item->nama_produk }}" width="400" height="300" loading="lazy" decoding="async">
        @else
            <div class="card-img-top kartu-produk-media kartu-produk-placeholder d-flex align-items-center justify-content-center" aria-hidden="true">
                <i class="fas fa-box fa-3x"></i>
            </div>
        @endif
        <div class="card-body d-flex flex-column">
            <h3 class="card-title kartu-produk-judul">{{ $item->nama_produk }}</h3>
            <p class="small mb-3 kartu-produk-meta">
                @if ((int) $item->minimal_pesan > 1)
                    Min. pesan {{ number_format((int) $item->minimal_pesan, 0, ',', '.') }} pcs
                @else
                    Tanpa minimum order
                @endif
            </p>
            <div class="mt-auto">
                <a href="{{ route('produk.show', $item->slug) }}" class="btn btn-primary w-100 kartu-produk-btn"
                    aria-label="Lihat detail {{ $item->nama_produk }}">
                    <i class="fas fa-eye" aria-hidden="true"></i> Lihat Detail
                </a>
            </div>
        </div>
    </div>
</div>
