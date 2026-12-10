@extends('web.layouts.app')

@php
    $namaUsahaSeo = config('usaha.nama') ?: 'Senggani Paperbag & Packaging';
    $keAbsolut = fn (string $u) => rtrim(\Illuminate\Support\Str::replaceStart(request()->root(), rtrim(config('app.url'), '/'), $u), '/') === rtrim(config('app.url'), '/')
        ? rtrim(config('app.url'), '/') . '/'
        : \Illuminate\Support\Str::replaceStart(request()->root(), rtrim(config('app.url'), '/'), $u);
    $namaProdukSeo = trim($produk->nama_produk);
    // Judul maks. 60 karakter: "{Produk} | {Usaha} Yogyakarta" bila muat, lalu tanpa " Yogyakarta",
    // terakhir nama produk dipotong (…) agar tetap ≤60.
    $judulProduk = $namaProdukSeo . ' | ' . $namaUsahaSeo . ' Yogyakarta';
    if (mb_strlen($judulProduk) > 60) {
        $sisaJudul = 60 - mb_strlen(' | ' . $namaUsahaSeo);
        $judulProduk = (mb_strlen($namaProdukSeo) > $sisaJudul
            ? rtrim(mb_substr($namaProdukSeo, 0, $sisaJudul - 1)) . '…'
            : $namaProdukSeo) . ' | ' . $namaUsahaSeo;
    }
    // minimal_pesan ≤ 1 atau kosong = tanpa minimum order
    $minPesan = max(1, (int) $produk->minimal_pesan);
    $adaMinimum = $minPesan > 1;
    $minPesanTeks = number_format($minPesan, 0, ',', '.');
    $adaPilihan = $produk->bahan->count() > 0 || $produk->finishing->count() > 0 || $produk->cetak->count() > 0;
    $metaEkor = '. ' . ($adaMinimum ? 'Minimal ' . $minPesanTeks . ' pcs, ' : 'Tanpa minimal order, ')
        . ($adaPilihan ? 'pilih bahan dan finishing, ' : 'ukuran custom, ')
        . 'harga sesuai spesifikasi. Pesan via WhatsApp.';
    $metaProduk = $namaProdukSeo . ' dari ' . $namaUsahaSeo . ' Yogyakarta' . $metaEkor;
    if (mb_strlen($metaProduk) > 160) {
        $metaProduk = $namaProdukSeo . ' dari ' . $namaUsahaSeo . $metaEkor;
    }

    // Semua foto produk (absolut) untuk og:image & JSON-LD
    $fotoSeo = collect([$produk->gambar])
        ->merge($produk->galeri->pluck('nama_file'))
        ->filter()
        ->unique()
        ->map(fn ($f) => $keAbsolut(asset('storage/' . $f)))
        ->values();

    // Deskripsi polos (tanpa **tebal** dan baris baru) untuk data terstruktur
    $deskripsiPolos = trim(preg_replace('/\s+/u', ' ', str_replace('**', '', (string) $produk->deskripsi)));

    $produkSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $namaProdukSeo,
        'description' => $deskripsiPolos !== '' ? $deskripsiPolos : $metaProduk,
        'image' => $fotoSeo->all() ?: null,
        'url' => $keAbsolut(route('produk.show', $produk->slug)),
        'brand' => ['@type' => 'Brand', 'name' => $namaUsahaSeo],
        'category' => $produk->kategori?->nama_kategori,
        // Tanpa offers: harga custom sesuai spesifikasi
    ], fn ($v) => $v !== null);

    $remah = [['name' => 'Home', 'item' => $keAbsolut(route('home'))]];
    if ($produk->kategori) {
        $remah[] = ['name' => $produk->kategori->nama_kategori, 'item' => $keAbsolut(route('produk.index', ['kategori' => $produk->kategori->slug]))];
    }
    $remah[] = ['name' => $namaProdukSeo, 'item' => $keAbsolut(route('produk.show', $produk->slug))];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($remah)->map(fn ($r, $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $r)->all(),
    ];
@endphp

@section('title', $judulProduk)
@section('meta_description', $metaProduk)
@section('og_type', 'product')
@if ($fotoSeo->isNotEmpty())
    @section('og_image', $fotoSeo->first())
@endif

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($produkSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

    <div class="container py-4 py-lg-5">
        <div class="row gx-4 gx-lg-5 gy-4">

            {{-- ── Kolom kiri: foto utama + thumbnail ── --}}
            <div class="col-lg-6">
                @php
                    // Prioritas: gambar utama produk dulu, baru galeri
                    $fotoUtama = $produk->gambar
                        ? asset('storage/' . $produk->gambar)
                        : ($produk->galeri->count() > 0
                            ? asset('storage/' . $produk->galeri->first()->nama_file)
                            : null);
                @endphp
                <div class="detail-foto mb-3">
                    @if ($fotoUtama)
                        <img id="fotoUtama" src="{{ $fotoUtama }}" alt="{{ $produk->nama_produk }}" tabindex="0" role="button"
                            aria-label="Perbesar foto {{ $produk->nama_produk }}"
                            fetchpriority="high" decoding="async" onclick="bukaLightbox(this.src)"
                            onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaLightbox(this.src); }">
                    @else
                        <div class="w-100 h-100 d-flex align-items-center justify-content-center detail-foto-kosong" aria-hidden="true">
                            <i class="fas fa-box fa-5x"></i>
                        </div>
                    @endif
                </div>

                @php
                    // Gabungkan gambar utama + galeri untuk thumbnail
                    $semuaFoto = collect();
                    if ($produk->gambar) {
                        $semuaFoto->push(['src' => asset('storage/' . $produk->gambar), 'alt' => 'Gambar Utama']);
                    }
                    foreach ($produk->galeri as $foto) {
                        $semuaFoto->push([
                            'src' => asset('storage/' . $foto->nama_file),
                            'alt' => $foto->keterangan ?? '',
                        ]);
                    }
                @endphp

                @if ($semuaFoto->count() > 1)
                    <div class="d-flex gap-2 flex-wrap" role="group" aria-label="Pilih foto produk">
                        @foreach ($semuaFoto as $i => $foto)
                            <button type="button" onclick="gantifoto('{{ $foto['src'] }}', this)" class="thumbnail-item"
                                aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" aria-label="Tampilkan foto {{ $i + 1 }}">
                                <img src="{{ $foto['src'] }}" alt="{{ $foto['alt'] }}" width="70" height="70" loading="lazy" decoding="async">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ── Kolom kanan: info + form ── --}}
            <div class="col-lg-6">

                <nav aria-label="breadcrumb" class="mb-2">
                    <ol class="breadcrumb detail-remah">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        @if ($produk->kategori)
                            <li class="breadcrumb-item">
                                <a href="{{ route('produk.index', ['kategori' => $produk->kategori->slug]) }}">{{ $produk->kategori->nama_kategori }}</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $produk->nama_produk }}</li>
                    </ol>
                </nav>

                <h1 class="detail-judul mb-3">{{ $produk->nama_produk }}</h1>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    <span class="detail-badge"><i class="fas fa-tag" aria-hidden="true"></i> Harga sesuai spesifikasi</span>
                    <span class="text-muted small">
                        <i class="fas fa-box me-1" aria-hidden="true"></i>{{ $adaMinimum ? 'Min. ' . $minPesanTeks . ' pcs' : 'Tanpa minimum order' }}
                    </span>
                </div>

                @if ($produk->deskripsi)
                    <div class="detail-deskripsi mb-3">
                        {!! nl2br(preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', e($produk->deskripsi))) !!}
                    </div>
                @endif

                <hr>

                {{-- Pilihan bahan, cetak, finishing --}}
                @php
                    $daftarPilihan = array_filter([
                        ['ikon' => 'fa-layer-group', 'judul' => 'Pilihan Bahan', 'isi' => $produk->bahan->pluck('nama_bahan')],
                        ['ikon' => 'fa-print', 'judul' => 'Pilihan Cetak', 'isi' => $produk->cetak->pluck('nama_cetak')],
                        ['ikon' => 'fa-paint-brush', 'judul' => 'Pilihan Finishing', 'isi' => $produk->finishing->pluck('nama_finishing')],
                    ], fn ($p) => $p['isi']->isNotEmpty());
                @endphp
                @if ($daftarPilihan)
                    <div class="d-grid gap-3 mb-4">
                        @foreach ($daftarPilihan as $pilihan)
                            <div class="detail-pilihan">
                                <h2><i class="fas {{ $pilihan['ikon'] }} me-2" aria-hidden="true"></i>{{ $pilihan['judul'] }}</h2>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($pilihan['isi'] as $nama)
                                        <span class="pil">{{ $nama }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ── FORM PEMESANAN ── --}}
                <div id="formPesan">

                    {{-- Bahan Dropdown --}}
                    @if ($produk->bahan->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" for="pilihBahan">
                                Pilih Bahan
                            </label>
                            <select id="pilihBahan" class="form-select">
                                <option value="">-- Pilih Bahan --</option>
                                @foreach ($produk->bahan as $item)
                                    <option value="{{ $item->nama_bahan }}">
                                        {{ $item->nama_bahan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Cetak Dropdown (satu pilihan) --}}
                    @if ($produk->cetak->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" for="pilihCetak">
                                Pilih Cetak
                            </label>
                            <select id="pilihCetak" class="form-select">
                                <option value="">-- Pilih Cetak --</option>
                                @foreach ($produk->cetak as $item)
                                    <option value="{{ $item->nama_cetak }}">
                                        {{ $item->nama_cetak }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Finishing Checkbox (boleh lebih dari satu) --}}
                    @if ($produk->finishing->count() > 0)
                        <fieldset class="mb-3">
                            <legend class="form-label mb-1">
                                Pilih Finishing
                                <span class="fw-normal text-muted small">(boleh lebih dari satu)</span>
                            </legend>
                            <div class="row g-1" id="pilihFinishing">
                                @foreach ($produk->finishing as $item)
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                id="finishing{{ $item->id }}" value="{{ $item->nama_finishing }}">
                                            <label class="form-check-label small" for="finishing{{ $item->id }}">
                                                {{ $item->nama_finishing }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    {{-- Jumlah --}}
                    <div class="mb-4">
                        <label class="form-label" for="inputJumlah">
                            Jumlah (pcs)
                        </label>
                        <input type="number" id="inputJumlah" class="form-control" min="{{ $minPesan }}"
                            value="{{ $minPesan }}">
                        <div class="form-text">
                            {{ $adaMinimum ? 'Minimal pemesanan ' . $minPesanTeks . ' pcs' : 'Tanpa minimum order' }}
                        </div>
                    </div>

                    {{-- Tombol WhatsApp --}}
                    <button onclick="pesanWhatsApp()" type="button"
                        class="btn btn-primary w-100" style="min-height:56px;">
                        <i class="fab fa-whatsapp fs-5" aria-hidden="true"></i>
                        Pesan via WhatsApp
                    </button>

                    <p class="text-muted text-center small mt-2">
                        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                        Anda akan diarahkan ke WhatsApp untuk konfirmasi pesanan
                    </p>

                </div>

            </div>
        </div>
    </div>

    {{-- ── LIGHTBOX ── --}}
    <div id="lightbox" class="lightbox" onclick="tutupLightbox()" role="dialog" aria-modal="true" aria-label="Foto diperbesar">
        {{-- Tanpa atribut src sampai dibuka (src kosong memicu permintaan ke halaman ini sendiri) --}}
        <img id="lightboxImg" alt="Foto {{ $produk->nama_produk }} diperbesar">
        <button type="button" class="lightbox-tutup" onclick="tutupLightbox()" aria-label="Tutup">
            <i class="fas fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    {{-- Scripts --}}
    <script>
        const NOMOR_WA = @json((string) config('usaha.whatsapp'));
        const NAMA_PRODUK = @json($produk->nama_produk);
        const URL_PRODUK = @json(url()->current());

        // ── Ganti foto utama saat thumbnail diklik ──
        function gantifoto(src, el) {
            const fotoUtama = document.getElementById('fotoUtama');

            // Fade out
            fotoUtama.style.opacity = '0';
            setTimeout(() => {
                fotoUtama.src = src;
                fotoUtama.style.opacity = '1';
            }, 150);

            // Update border thumbnail
            document.querySelectorAll('.thumbnail-item').forEach(t => t.setAttribute('aria-pressed', 'false'));
            el.setAttribute('aria-pressed', 'true');
        }

        // ── Lightbox ──
        function bukaLightbox(src) {
            const lb = document.getElementById('lightbox');
            document.getElementById('lightboxImg').src = src;
            lb.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            lb.querySelector('.lightbox-tutup').focus();
        }

        function tutupLightbox() {
            const lb = document.getElementById('lightbox');
            if (lb.style.display !== 'flex') return;
            lb.style.display = 'none';
            document.body.style.overflow = '';
            document.getElementById('fotoUtama')?.focus({ preventScroll: true });
        }

        // Tutup lightbox dengan tombol Escape
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') tutupLightbox();
        });

        // ── Pesan WhatsApp ──
        function pesanWhatsApp() {
            const bahan = document.getElementById('pilihBahan')?.value || '-';
            const cetak = document.getElementById('pilihCetak')?.value || '-';
            const finishing = Array.from(document.querySelectorAll('#pilihFinishing input:checked'))
                .map(cb => cb.value).join(', ') || '-';
            const jumlah = document.getElementById('inputJumlah').value || '-';

            const minPesan = {{ $minPesan }};
            if (parseInt(jumlah) < minPesan) {
                alert(`Minimal pemesanan adalah ${minPesan} pcs.`);
                document.getElementById('inputJumlah').focus();
                return;
            }

            const pesan =
                `Halo Senggani Paperbag & Packaging, saya tertarik dan ingin menanyakan produk:\n\n` +
                `Nama Produk : ${NAMA_PRODUK}\n` +
                `Bahan       : ${bahan}\n` +
                `Cetak       : ${cetak}\n` +
                `Finishing   : ${finishing}\n` +
                `Jumlah      : ${jumlah} pcs\n\n` +
                `Mohon info estimasi harga dan proses pemesanannya. Terima kasih.`;

            const url = `https://wa.me/${NOMOR_WA}?text=${encodeURIComponent(pesan)}`;
            window.open(url, '_blank');
        }
    </script>

@endsection
