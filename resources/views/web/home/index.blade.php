@extends('web.layouts.app')

@php $judulHalaman = 'Paperbag & Dus Custom | ' . (config('usaha.nama') ?: 'Senggani Paperbag & Packaging'); @endphp
@section('title', mb_strlen($judulHalaman . ' Yogyakarta') <= 60 ? $judulHalaman . ' Yogyakarta' : $judulHalaman)
@section('meta_description', 'Paperbag, dus, tas furing, dan undangan custom dari Kotagede, Yogyakarta. Ukuran, bahan, dan finishing sesuai pesanan. Konsultasi harga via WhatsApp.')

@php
    // FAQ dari config/faq.php; item tanpa tanya/jawab dilewati. Kosong = section & FAQPage tidak dirender.
    $faq = collect((array) config('faq.items', []))
        ->filter(fn ($f) => is_array($f) && filled($f['tanya'] ?? null) && filled($f['jawab'] ?? null))
        ->values();
@endphp

@if ($faq->isNotEmpty())
    @php
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faq->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['tanya'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['jawab']],
            ])->all(),
        ];
    @endphp
    @push('jsonld')
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush

@endif

@section('content')
    @php
        $namaUsahaBeranda = config('usaha.nama') ?: 'Senggani Paperbag & Packaging';
        $waBeranda = preg_replace('/\D+/', '', (string) (config('usaha.whatsapp') ?: '6283829208316'));
        $formatMoq = fn ($n) => (int) $n > 1 ? number_format((int) $n, 0, ',', '.') . ' pcs' : null;
        $grupMoq = collect($moq ?? [])->map(fn ($k) => ['nama' => $k->nama_kategori, 'produk' => $k->produk]);
        if (isset($moqLainnya) && $moqLainnya->isNotEmpty()) {
            $grupMoq->push(['nama' => 'Lainnya', 'produk' => $moqLainnya]);
        }
    @endphp

    {{-- ═══════════════════════════════════════
     1. HERO: teks kiri + kotak foto 4:3 kanan (HP: bertumpuk)
═══════════════════════════════════════ --}}
    <section class="hero-banner" aria-label="Sorotan">
        @if ($banner->count() > 0)
            <div id="heroBanner" class="carousel slide" data-bs-interval="6000" data-bs-touch="true">
                <div class="carousel-inner">
                    @foreach ($banner as $i => $item)
                        @php
                            $pertama = $i === 0;
                            $pakaiKotak = filled($item->gambar_kotak);
                            $gambarUtama = $pakaiKotak ? $item->gambar_kotak : $item->gambar;
                        @endphp
                        <div class="carousel-item {{ $pertama ? 'active' : '' }}">
                            <div class="container">
                                <div class="row align-items-center g-0 gx-lg-5">
                                    <div class="col-lg-6">
                                        <div class="hero-teks">
                                            {{-- Slide pertama = judul utama halaman (h1); slide lain h2 --}}
                                            @if ($pertama)
                                                <h1 class="hero-judul">{{ $item->judul }}</h1>
                                            @else
                                                <h2 class="hero-judul">{{ $item->judul }}</h2>
                                            @endif
                                            @if ($item->deskripsi)
                                                <p class="hero-sub">{{ $item->deskripsi }}</p>
                                            @endif
                                            <a href="https://wa.me/{{ $waBeranda }}" target="_blank" rel="noopener"
                                                class="btn btn-primary btn-banner-wa">
                                                <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                                Konsultasi Sekarang
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="hero-kotak">
                                            <picture>
                                                @if (! $pakaiKotak && $item->gambar_mobile)
                                                    <source media="(max-width: 991.98px)"
                                                        srcset="{{ asset('storage/' . $item->gambar_mobile) }}">
                                                @endif
                                                <img src="{{ asset('storage/' . $gambarUtama) }}"
                                                    class="{{ $pakaiKotak ? '' : 'hero-img-lebar' }}"
                                                    alt="{{ $item->judul }}" width="1600" height="1200"
                                                    @if ($pertama) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                                    decoding="async">
                                            </picture>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($banner->count() > 1)
                    <div class="container">
                        <div class="hero-kontrol">
                            <button class="hero-panah" type="button" data-bs-target="#heroBanner" data-bs-slide="prev">
                                <i class="fas fa-chevron-left" aria-hidden="true"></i>
                                <span class="visually-hidden">Sebelumnya</span>
                            </button>
                            <div class="carousel-indicators">
                                @foreach ($banner as $i => $item)
                                    <button type="button" data-bs-target="#heroBanner" data-bs-slide-to="{{ $i }}"
                                        aria-label="Banner {{ $i + 1 }}" class="{{ $i === 0 ? 'active' : '' }}"
                                        @if ($i === 0) aria-current="true" @endif></button>
                                @endforeach
                            </div>
                            <button class="hero-panah" type="button" data-bs-target="#heroBanner" data-bs-slide="next">
                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                <span class="visually-hidden">Berikutnya</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @else
            {{-- Fallback tanpa banner aktif: tata letak sama, tanpa carousel --}}
            <div class="container">
                <div class="row align-items-center g-0 gx-lg-5">
                    <div class="col-lg-6">
                        <div class="hero-teks">
                            <h1 class="hero-judul">{{ $namaUsahaBeranda }}</h1>
                            <p class="hero-sub">Spesialis packaging berkualitas untuk bisnis Anda</p>
                            <a href="https://wa.me/{{ $waBeranda }}" target="_blank" rel="noopener"
                                class="btn btn-primary btn-banner-wa">
                                <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                Konsultasi Sekarang
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="hero-kotak">
                            <img src="{{ asset('og-image.jpg') }}" alt="{{ $namaUsahaBeranda }}" width="1200"
                                height="630" loading="eager" fetchpriority="high" decoding="async">
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>

    {{-- ═══════════════════════════════════════
     2. MINIMUM ORDER (pita + modal/sheet)
═══════════════════════════════════════ --}}
    <section id="moq" class="moq-section" aria-labelledby="moq-judul">
        <div class="container">
            <div class="moq-pita">
                <div>
                    <p class="moq-label">Minimum order</p>
                    <h2 class="moq-judul" id="moq-judul">Cocok untuk usaha dari semua skala.</h2>
                    <p class="moq-sub">Cek minimal order untuk kebutuhan kemasan Anda.</p>
                </div>
                <button type="button" class="btn btn-sg-gelap moq-tombol" data-bs-toggle="modal"
                    data-bs-target="#modalMoq" aria-haspopup="dialog">
                    Lihat Minimal Order <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </section>

    <div class="modal fade modal-moq" id="modalMoq" tabindex="-1" aria-labelledby="modalMoqJudul" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <span class="pegangan" aria-hidden="true"></span>
                    <h2 class="modal-title" id="modalMoqJudul">Minimal order per produk</h2>
                    <button type="button" class="tombol-tutup" data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="fas fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="modal-body">
                    @forelse ($grupMoq as $grup)
                        <h3 class="moq-grup">{{ $grup['nama'] }}</h3>
                        <ul class="moq-daftar">
                            @foreach ($grup['produk'] as $p)
                                <li>
                                    <a href="{{ route('produk.show', $p->slug) }}">{{ $p->nama_produk }}</a>
                                    @if ($formatMoq($p->minimal_pesan))
                                        <span class="moq-nilai">{{ $formatMoq($p->minimal_pesan) }}</span>
                                    @else
                                        <span class="moq-nilai moq-bebas">Tanpa minimum</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @empty
                        <p class="my-4">Data minimal order belum tersedia. Silakan tanyakan via WhatsApp.</p>
                    @endforelse
                </div>
                <div class="modal-footer">
                    <p>Ada pertanyaan soal jumlah pesanan?</p>
                    <a href="https://wa.me/{{ $waBeranda }}?text={{ rawurlencode('Halo Senggani, saya ingin bertanya soal minimal order.') }}"
                        target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Chat WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════
     3. KATEGORI PRODUK
═══════════════════════════════════════ --}}
    <section class="sg-section" id="kategori" aria-labelledby="kategori-judul">
        <div class="container">
            <div class="section-head fade-up">
                <h2 class="section-title" id="kategori-judul">Kategori produk</h2>
                <p class="section-sub">Temukan berbagai jenis kemasan sesuai kebutuhan bisnis Anda</p>
            </div>

            <div class="row g-3 g-md-4 justify-content-center">
                @forelse($kategori as $item)
                    @include('web.partials.kartu-kategori', ['item' => $item])
                @empty
                    <div class="col-12 text-center text-muted">
                        <p>Belum ada kategori tersedia.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
     4. PRODUK TERBARU
═══════════════════════════════════════ --}}
    <section class="sg-section pt-0" id="produk" aria-labelledby="produk-judul">
        <div class="container">
            <div class="section-head fade-up">
                <h2 class="section-title" id="produk-judul">Produk kami</h2>
                <p class="section-sub">Kualitas terbaik dengan harga terjangkau</p>
            </div>

            <div class="row g-3 g-md-4">
                @forelse($produk as $item)
                    @include('web.partials.kartu-produk', ['item' => $item])
                @empty
                    <div class="col-12 text-center text-muted">
                        <p>Belum ada produk tersedia.</p>
                    </div>
                @endforelse
            </div>

            @if ($produk->count() > 0)
                <div class="text-center mt-5">
                    <a href="{{ route('produk.index') }}" class="btn btn-outline-primary">
                        Lihat Semua Produk <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- ═══════════════════════════════════════
     5. KEUNGGULAN (isi tidak diubah; #3–5 dibatalkan)
═══════════════════════════════════════ --}}
    <section class="sg-section pt-0" id="tentang" aria-labelledby="tentang-judul">
        <div class="container">
            <div class="section-head fade-up">
                <h2 class="section-title" id="tentang-judul">Mengapa Senggani?</h2>
                <p class="section-sub">Kami hadir untuk memenuhi kebutuhan packaging bisnis Anda</p>
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-3">
                    <div class="keunggulan-icon" aria-hidden="true"><i class="fas fa-pencil-ruler"></i></div>
                    <h3 class="keunggulan-judul">Konsultasi Desain Gratis</h3>
                    <p class="keunggulan-desk">Gratis desain untuk layout sederhana (teks &amp; logo). Desain lebih kompleks
                        mulai Rp50.000.</p>
                </div>
                <div class="col-md-3">
                    <div class="keunggulan-icon" aria-hidden="true"><i class="fas fa-boxes"></i></div>
                    <h3 class="keunggulan-judul">Minimal Order Rendah</h3>
                    <p class="keunggulan-desk">Cocok untuk UMKM dan bisnis skala kecil, minimal order sangat terjangkau.</p>
                </div>
                <div class="col-md-3">
                    <div class="keunggulan-icon" aria-hidden="true"><i class="fas fa-award"></i></div>
                    <h3 class="keunggulan-judul">Bahan Berkualitas</h3>
                    <p class="keunggulan-desk">Menggunakan bahan pilihan yang ramah lingkungan dan tahan lama.</p>
                </div>
                <div class="col-md-3">
                    <div class="keunggulan-icon" aria-hidden="true"><i class="fas fa-shipping-fast"></i></div>
                    <h3 class="keunggulan-judul">Produksi Cepat</h3>
                    <p class="keunggulan-desk">Estimasi produksi cepat dengan kualitas yang tetap terjaga.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
     6. ALUR PEMESANAN: kartu makin pekat mengikuti kemajuan pesanan
═══════════════════════════════════════ --}}
    @php
        $alur = [
            ['icon' => 'fa-comments', 'judul' => 'Konsultasi', 'desc' => 'Hubungi kami via WhatsApp untuk diskusi kebutuhan'],
            ['icon' => 'fa-paint-brush', 'judul' => 'Desain', 'desc' => 'Tim desainer kami menyiapkan mockup kemasan'],
            ['icon' => 'fa-money-bill', 'judul' => 'DP', 'desc' => 'Pembayaran DP sebagai tanda konfirmasi order'],
            ['icon' => 'fa-industry', 'judul' => 'Produksi', 'desc' => 'Proses produksi dimulai sesuai spesifikasi'],
            ['icon' => 'fa-check-circle', 'judul' => 'Pelunasan', 'desc' => 'Pelunasan dan pengiriman produk ke tangan Anda'],
        ];
    @endphp
    <section class="alur-section pt-0" id="alur" aria-labelledby="alur-judul">
        <div class="container">
            <div class="section-head fade-up">
                <h2 class="section-title" id="alur-judul">Alur pemesanan</h2>
                <p class="section-sub">Proses mudah dan transparan dari konsultasi hingga produk jadi</p>
            </div>

            <ol class="alur-daftar">
                @foreach ($alur as $n => $item)
                    <li>
                        <div class="alur-kartu langkah-{{ $n + 1 }}">
                            <div class="alur-atas">
                                <span class="alur-nomor" aria-hidden="true">{{ $n + 1 }}</span>
                                <i class="fas {{ $item['icon'] }} alur-ikon" aria-hidden="true"></i>
                            </div>
                            <div class="alur-teks">
                                <h3 class="alur-judul">{{ $item['judul'] }}</h3>
                                <p class="alur-desk">{{ $item['desc'] }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
     7. FAQ (dari config/faq.php; tidak dirender bila kosong)
═══════════════════════════════════════ --}}
    @if ($faq->isNotEmpty())
        <section class="sg-section pt-0" id="faq" aria-labelledby="faq-judul">
            <div class="container">
                <div class="section-head fade-up">
                    <h2 class="section-title" id="faq-judul">Pertanyaan yang sering diajukan</h2>
                </div>

                <div class="accordion faq-list" id="faqAccordion">
                    @foreach ($faq as $i => $f)
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="faq-tanya-{{ $i }}">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#faq-jawab-{{ $i }}" aria-expanded="false"
                                    aria-controls="faq-jawab-{{ $i }}">
                                    {{ $f['tanya'] }}
                                </button>
                            </h3>
                            <div id="faq-jawab-{{ $i }}" class="accordion-collapse collapse"
                                aria-labelledby="faq-tanya-{{ $i }}" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">{!! nl2br(e($f['jawab'])) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════════════════════════════════
     8. CTA WHATSAPP (selebar layar, sudut siku)
═══════════════════════════════════════ --}}
    <section class="cta-section" id="kontak" aria-labelledby="kontak-judul">
        <div class="container">
            <i class="fab fa-whatsapp cta-ikon" aria-hidden="true"></i>
            <h2 class="cta-judul" id="kontak-judul">Siap memesan kemasan impian Anda?</h2>
            <p class="cta-teks">
                Konsultasikan kebutuhan packaging bisnis Anda sekarang.<br class="d-none d-md-inline">
                Gratis konsultasi &amp; desain layout sederhana!
            </p>
            <a href="https://wa.me/{{ $waBeranda }}?text=Halo%20Senggani%20Paperbag%20%26%20Packaging%2C%20saya%20ingin%20konsultasi%20mengenai%20packaging."
                target="_blank" rel="noopener" class="btn btn-sg-terang">
                <i class="fab fa-whatsapp" aria-hidden="true"></i>Konsultasi Sekarang via WhatsApp
            </a>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Carousel hero: autoplay 6 detik, mati bila pengguna memilih gerak dikurangi
        (() => {
            const el = document.getElementById('heroBanner');
            if (!el || !window.bootstrap) return;
            const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const carousel = bootstrap.Carousel.getOrCreateInstance(el, {
                interval: 6000,
                ride: kurangiGerak ? false : 'carousel',
                pause: 'hover',
                touch: true,
            });
            if (kurangiGerak) carousel.pause();
            // Fokus keyboard di dalam hero menjeda autoplay
            el.addEventListener('focusin', () => carousel.pause());
            el.addEventListener('focusout', () => { if (!kurangiGerak) carousel.cycle(); });
        })();
    </script>
@endpush
