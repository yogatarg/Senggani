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
     1. HERO: teks statis kiri (judul/subjudul dari admin) + kotak foto 4:3 kanan
        yang berganti otomatis. Hanya foto yang bergeser. HP: bertumpuk.
═══════════════════════════════════════ --}}
    <section class="hero-banner" aria-label="Sorotan">
        <div class="container">
            <div class="row align-items-center g-0 gx-lg-5">
                <div class="col-lg-6">
                    <div class="hero-teks">
                        <h1 class="hero-judul">{{ $heroJudul }}</h1>
                        @if (filled($heroSubjudul))
                            <p class="hero-sub">{{ $heroSubjudul }}</p>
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
                        @if ($banner->count() > 0)
                            <div id="heroBanner" class="carousel slide" data-bs-interval="6000" data-bs-touch="true"
                                role="region" aria-roledescription="carousel" aria-label="Foto produk">
                                <div class="carousel-inner">
                                    @foreach ($banner as $i => $item)
                                        @php
                                            $pertama = $i === 0;
                                            $pakaiKotak = filled($item->gambar_kotak);
                                            $gambarUtama = $pakaiKotak ? $item->gambar_kotak : $item->gambar;
                                        @endphp
                                        <div class="carousel-item {{ $pertama ? 'active' : '' }}">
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
                                    @endforeach
                                </div>

                                @if ($banner->count() > 1)
                                    {{-- Tombol geser di atas foto, pojok kanan bawah --}}
                                    <div class="hero-kontrol">
                                        <button class="hero-panah" type="button" data-bs-target="#heroBanner" data-bs-slide="prev">
                                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                                            <span class="visually-hidden">Foto sebelumnya</span>
                                        </button>
                                        <div class="carousel-indicators">
                                            @foreach ($banner as $i => $item)
                                                <button type="button" data-bs-target="#heroBanner" data-bs-slide-to="{{ $i }}"
                                                    aria-label="Foto {{ $i + 1 }}" class="{{ $i === 0 ? 'active' : '' }}"
                                                    @if ($i === 0) aria-current="true" @endif></button>
                                            @endforeach
                                        </div>
                                        <button class="hero-panah" type="button" data-bs-target="#heroBanner" data-bs-slide="next">
                                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                            <span class="visually-hidden">Foto berikutnya</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @else
                            {{-- Tanpa banner aktif: foto bawaan, tanpa carousel --}}
                            <img src="{{ asset('og-image.jpg') }}" alt="{{ $namaUsahaBeranda }}" width="1200"
                                height="630" loading="eager" fetchpriority="high" decoding="async">
                        @endif
                    </div>
                </div>
            </div>
        </div>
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
                <button type="button" class="btn btn-primary moq-tombol" data-bs-toggle="modal"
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
     3. PRODUK TERBARU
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
     4. KEUNGGULAN: 5 kartu (desktop 1 baris; tablet & HP 2–2–1, kartu ke-5 di tengah)
═══════════════════════════════════════ --}}
    @php
        $keunggulan = [
            ['icon' => 'fa-pen-ruler', 'judul' => 'Konsultasi & Desain Gratis',
                'desc' => 'Ceritakan kebutuhan Anda, kami bantu desainnya tanpa biaya (S&K berlaku). Tersedia juga jasa desain berbayar.'],
            ['icon' => 'fa-box-open', 'judul' => 'Bisa Pesan Sampel',
                'desc' => 'Pesan sampel berbayar lebih dulu supaya Anda yakin dengan hasilnya sebelum cetak dalam jumlah banyak.'],
            ['icon' => 'fa-boxes-stacked', 'judul' => 'Minimal Order Rendah',
                'desc' => 'Cocok untuk UMKM dan bisnis skala kecil, minimal order sangat terjangkau.'],
            ['icon' => 'fa-gem', 'judul' => 'Hasil Premium & Elegan',
                'desc' => 'Dikerjakan teliti sampai ke detail, sehingga kemasan Anda tampil rapi dan berkelas.'],
            ['icon' => 'fa-truck-fast', 'judul' => 'Kirim ke Seluruh Indonesia',
                'desc' => 'Di mana pun usaha Anda berada, pesanan kami kirim sampai ke alamat Anda.'],
        ];
    @endphp
    <section class="sg-section pt-0" id="tentang" aria-labelledby="tentang-judul">
        <div class="container">
            <div class="section-head fade-up">
                <h2 class="section-title" id="tentang-judul">Mengapa Senggani?</h2>
                <p class="section-sub">Kami hadir untuk memenuhi kebutuhan packaging bisnis Anda</p>
            </div>

            <ul class="keunggulan-daftar">
                @foreach ($keunggulan as $item)
                    <li class="keunggulan-kartu">
                        <div class="keunggulan-icon" aria-hidden="true"><i class="fas {{ $item['icon'] }}"></i></div>
                        <h3 class="keunggulan-judul">{{ $item['judul'] }}</h3>
                        <p class="keunggulan-desk">{{ $item['desc'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
     5. ALUR PEMESANAN: kartu selang-seling ivory & maroon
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
     6. FAQ (dari config/faq.php; tidak dirender bila kosong)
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
     7. CTA WHATSAPP (selebar layar, sudut siku)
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
                <i class="fab fa-whatsapp cta-tombol-ikon" aria-hidden="true"></i>Konsultasi Sekarang via WhatsApp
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
