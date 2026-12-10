@php
    /* ── Data usaha (NAP) dari config/usaha.php; default aman bila config belum ada ── */
    $namaUsaha = config('usaha.nama') ?: 'Senggani Paperbag & Packaging';
    $deskripsiUsaha = config('usaha.deskripsi') ?: 'Paperbag, dus, tas furing, dan undangan custom dari Kotagede, Yogyakarta. Ukuran, bahan, dan finishing sesuai pesanan. Konsultasi harga via WhatsApp.';
    $teleponUsaha = config('usaha.telepon') ?: '+62 838-2920-8316';
    $waUsaha = preg_replace('/\D+/', '', (string) (config('usaha.whatsapp') ?: '6283829208316'));
    $emailUsaha = config('usaha.email') ?: 'sengganipaperbag@gmail.com';
    $alamatUsaha = array_merge([
        'jalan' => 'Pilahan, RT 40, RW 12',
        'kelurahan' => 'Rejowinangun',
        'kecamatan' => 'Kotagede',
        'kota' => 'Yogyakarta',
        'provinsi' => 'DI Yogyakarta',
        'kode_pos' => '55171',
        'negara' => 'ID',
    ], array_filter((array) config('usaha.alamat', []), fn ($v) => filled($v)));
    // Teks alamat yang tampil = sumber yang sama dengan JSON-LD (NAP konsisten)
    $alamatTeks = trim(implode(', ', array_filter([
        $alamatUsaha['jalan'], $alamatUsaha['kelurahan'], $alamatUsaha['kecamatan'], $alamatUsaha['kota'],
    ])) . ' ' . $alamatUsaha['kode_pos']);
    $geoUsaha = (array) config('usaha.geo', []);
    $sosialUsaha = array_values(array_filter((array) config('usaha.sosial', ['https://www.instagram.com/sengganipaperbag/']), fn ($u) => is_string($u) && filter_var($u, FILTER_VALIDATE_URL)));
    $areaLayanan = array_values(array_filter((array) config('usaha.area_layanan', []), 'filled'));

    /* Jam buka: format schema.org openingHours dari config, mis. "Mo-Sa 08:00-17:00".
       Item yang cocok pola → masuk JSON-LD + tampil versi Indonesia ("Senin–Sabtu 08.00–17.00").
       Item lain hanya ditampilkan apa adanya. */
    $petaHari = ['Mo' => 'Senin', 'Tu' => 'Selasa', 'We' => 'Rabu', 'Th' => 'Kamis', 'Fr' => 'Jumat', 'Sa' => 'Sabtu', 'Su' => 'Minggu'];
    $polaJamBuka = '/^(Mo|Tu|We|Th|Fr|Sa|Su)([-,](Mo|Tu|We|Th|Fr|Sa|Su))*\s+\d{2}:\d{2}-\d{2}:\d{2}$/';
    $urutanHari = array_keys($petaHari);
    $hariSchema = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday'];
    $jamBukaTampil = [];
    $jamBukaSpesifikasi = []; // openingHoursSpecification (schema.org)
    $hariBuka = [];
    $semuaJamValid = true;
    foreach ((array) config('usaha.jam_buka', []) as $jb) {
        if (! is_string($jb) || trim($jb) === '') {
            continue;
        }
        $jb = trim($jb);
        if (preg_match($polaJamBuka, $jb)) {
            [$bagianHari, $bagianJam] = preg_split('/\s+/', $jb, 2);
            [$jamMulai, $jamTutup] = explode('-', $bagianJam);
            // Uraikan "Mo-Fr" / "Mo,We" menjadi daftar hari (rentang boleh melewati Minggu, mis. "Sa-Mo")
            $hariItem = [];
            foreach (explode(',', $bagianHari) as $potong) {
                $ujung = explode('-', $potong);
                $awal = array_search($ujung[0], $urutanHari, true);
                $akhir = array_search(end($ujung), $urutanHari, true);
                for ($i = $awal; $i <= ($akhir >= $awal ? $akhir : $akhir + 7); $i++) {
                    $hariItem[] = $urutanHari[$i % 7];
                }
            }
            $hariItem = array_values(array_unique($hariItem));
            $hariBuka = array_merge($hariBuka, $hariItem);
            $jamBukaSpesifikasi[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => array_map(fn ($h) => $hariSchema[$h], $hariItem),
                'opens' => $jamMulai,
                'closes' => $jamTutup,
            ];
            $jb = preg_replace_callback('/\b(Mo|Tu|We|Th|Fr|Sa|Su)\b/', fn ($m) => $petaHari[$m[1]], $jb);
            $jb = preg_replace('/(\d{2}):(\d{2})/', '$1.$2', $jb);
            $jb = str_replace(['-', ','], ['–', ', '], $jb);
        } else {
            $semuaJamValid = false;
        }
        $jamBukaTampil[] = $jb;
    }
    // Hari yang tidak disebut tampil "Libur" (hanya bila semua baris jam buka terbaca polanya)
    if ($jamBukaSpesifikasi && $semuaJamValid) {
        foreach (array_diff($urutanHari, $hariBuka) as $hariLibur) {
            $jamBukaTampil[] = $petaHari[$hariLibur] . ' Libur';
        }
    }
    // Listing Google Maps (Google Business Profile) dari config
    $petaUsaha = filter_var(config('usaha.peta'), FILTER_VALIDATE_URL) ?: null;

    // Telepon tampil: dari config, dikelompokkan agar mudah dibaca (+62 838-2920-8316)
    $teleponTampil = preg_match('/^\+62(\d{3})(\d{4})(\d{3,5})$/', preg_replace('/[^\d+]/', '', $teleponUsaha), $m)
        ? "+62 {$m[1]}-{$m[2]}-{$m[3]}"
        : $teleponUsaha;

    /* ── SEO per halaman ── */
    // URL absolut mengikuti APP_URL (sama dengan sitemap/llms.txt), bukan host permintaan
    $keAbsolut = fn (string $u) => rtrim(\Illuminate\Support\Str::replaceStart(request()->root(), rtrim(config('app.url'), '/'), $u), '/') === rtrim(config('app.url'), '/')
        ? rtrim(config('app.url'), '/') . '/'
        : \Illuminate\Support\Str::replaceStart(request()->root(), rtrim(config('app.url'), '/'), $u);
    $teksSection = fn (string $nama, string $default = '') => trim(html_entity_decode($__env->yieldContent($nama, $default), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $judulSeo = $teksSection('title') ?: $namaUsaha;
    $deskripsiSeo = $teksSection('meta_description') ?: $deskripsiUsaha;
    $robotsSeo = $teksSection('robots');
    $ogType = $teksSection('og_type') ?: 'website';
    $ogImage = $teksSection('og_image');
    $ogImageDefault = $ogImage === '';
    $ogImageJpg = $keAbsolut(asset('og-image.jpg'));
    $ogImage = $ogImageDefault ? $ogImageJpg : $ogImage;
    // Gambar halaman berformat WebP (foto produk) belum tentu dipratinjau WhatsApp/sebagian aplikasi chat,
    // yang umumnya memakai og:image pertama. Maka JPG default ditaruh pertama, foto WebP sebagai og:image kedua.
    // twitter:image tetap foto halaman (X mendukung WebP).
    $ogImageWebp = ! $ogImageDefault && preg_match('/\.webp(\?.*)?$/i', $ogImage);

    // Canonical: URL tanpa query, kecuali ?page (>1) dan, di /produk, ?kategori (halaman berbeda)
    $izinQuery = request()->routeIs('produk.index') ? ['kategori', 'page'] : ['page'];
    $queryCanonical = collect(request()->query())
        ->only($izinQuery)
        ->filter(fn ($v, $k) => is_string($v) && $v !== '' && ! ($k === 'page' && (int) $v <= 1))
        ->all();
    $canonical = $teksSection('canonical') ?: $keAbsolut(url()->current() . ($queryCanonical ? '?' . http_build_query($queryCanonical) : ''));

    /* ── JSON-LD: LocalBusiness (Store) + WebSite di semua halaman ── */
    $urlBeranda = $keAbsolut(route('home'));
    $usahaSchema = array_filter([
        '@type' => 'Store',
        '@id' => $urlBeranda . '#usaha',
        'name' => $namaUsaha,
        'description' => $deskripsiUsaha,
        'url' => $urlBeranda,
        'logo' => $keAbsolut(asset('icon-512.png')),
        'image' => $keAbsolut(asset('og-image.jpg')),
        'telephone' => $teleponUsaha,
        'email' => $emailUsaha,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => implode(', ', array_filter([$alamatUsaha['jalan'], $alamatUsaha['kelurahan'], $alamatUsaha['kecamatan']])),
            'addressLocality' => $alamatUsaha['kota'],
            'addressRegion' => $alamatUsaha['provinsi'],
            'postalCode' => $alamatUsaha['kode_pos'],
            'addressCountry' => $alamatUsaha['negara'],
        ]),
        'geo' => is_numeric($geoUsaha['lat'] ?? null) && is_numeric($geoUsaha['lng'] ?? null)
            ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $geoUsaha['lat'], 'longitude' => (float) $geoUsaha['lng']]
            : null,
        'openingHoursSpecification' => $jamBukaSpesifikasi ?: null,
        'hasMap' => $petaUsaha,
        'sameAs' => array_values(array_unique(array_filter([...$sosialUsaha, $petaUsaha]))) ?: null,
        'areaServed' => $areaLayanan ? array_map(fn ($a) => ['@type' => 'Place', 'name' => $a], $areaLayanan) : null,
    ], fn ($v) => $v !== null);
    $jsonLdGlobal = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $usahaSchema,
            [
                '@type' => 'WebSite',
                '@id' => $urlBeranda . '#website',
                'name' => $namaUsaha,
                'url' => $urlBeranda,
                'inLanguage' => 'id-ID',
                'publisher' => ['@id' => $urlBeranda . '#usaha'],
            ],
        ],
    ];
    // Flag aman: </script> dari data admin di-escape jadi </script>
    $jsonLdFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
@endphp
<!DOCTYPE html>
<html lang="id" class="no-js">

<head>
    <meta charset="UTF-8">
    <script>document.documentElement.classList.remove('no-js');</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judulSeo }}</title>
    <meta name="description" content="{{ $deskripsiSeo }}">
    @if ($robotsSeo)
        <meta name="robots" content="{{ $robotsSeo }}">
    @else
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    <meta name="theme-color" content="#701F2D">

    {{-- Ikon --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    {{-- Open Graph & Twitter --}}
    <meta property="og:site_name" content="{{ $namaUsaha }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $judulSeo }}">
    <meta property="og:description" content="{{ $deskripsiSeo }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImageDefault || $ogImageWebp)
        <meta property="og:image" content="{{ $ogImageJpg }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $namaUsaha }}: spesialis packaging custom untuk bisnis Anda">
    @endif
    @if (! $ogImageDefault)
        <meta property="og:image" content="{{ $ogImage }}">
        @if ($ogImageWebp)
            <meta property="og:image:type" content="image/webp">
        @endif
        <meta property="og:image:alt" content="{{ $judulSeo }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $judulSeo }}">
    <meta name="twitter:description" content="{{ $deskripsiSeo }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    {{-- Data terstruktur --}}
    <script type="application/ld+json">{!! json_encode($jsonLdGlobal, $jsonLdFlags) !!}</script>
    @stack('jsonld')

    {{-- Bootstrap CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Font Awesome --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    {{-- Font situs (self-host; ganti font cukup di partial ini) --}}
    @include('web.partials.font')
    {{-- Gaya situs publik (token, komponen) --}}
    <link href="{{ asset('css/situs.css') }}?v={{ @filemtime(public_path('css/situs.css')) }}" rel="stylesheet">

    @stack('styles')
</head>

<body>
    <a href="#konten" class="visually-hidden-focusable btn btn-primary position-absolute m-2" style="z-index:1100;">Langsung ke konten</a>

    {{-- ═══════════════════════════════════════
     NAVBAR MENGAMBANG
═══════════════════════════════════════ --}}
    @php
        $navAktif = fn (string $pola) => request()->routeIs($pola);
        $keBagian = fn (string $id) => request()->routeIs('home') ? '#' . $id : route('home') . '#' . $id;
    @endphp
    <header class="nav-shell">
        {{-- Navbar di dalam .container: tepi kiri-kanannya sejajar dengan konten di bawahnya --}}
        <div class="container">
        <nav class="navbar navbar-expand-lg navbar-senggani" aria-label="Menu utama">
            <div class="container-fluid">
                <a class="navbar-brand" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo.png') }}" class="logo-navbar" alt="{{ $namaUsaha }}" width="144" height="28">
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                    aria-controls="navbarMain" aria-expanded="false" aria-label="Buka menu">
                    <span class="navbar-toggler-icon" aria-hidden="true"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarMain">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link {{ $navAktif('home') ? 'active' : '' }}" href="{{ route('home') }}"
                                @if ($navAktif('home')) aria-current="page" @endif>Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $navAktif('produk.*') ? 'active' : '' }}" href="{{ route('produk.index') }}"
                                @if ($navAktif('produk.index') && ! request()->filled('kategori')) aria-current="page" @endif>Produk</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ $keBagian('tentang') }}">Tentang Kami</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ $keBagian('kontak') }}">Kontak</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        </div>
    </header>

    {{-- ═══════════════════════════════════════
     CONTENT
═══════════════════════════════════════ --}}
    <main id="konten">
        @yield('content')
    </main>

    {{-- ═══════════════════════════════════════
     FOOTER
═══════════════════════════════════════ --}}
    <footer>
        <div class="footer-main">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-md-5 col-lg-4">
                        <h2 class="footer-judul"><i class="fas fa-box-open me-2" aria-hidden="true"></i>{{ $namaUsaha }}</h2>
                        <p class="mb-2">
                            Spesialis packaging berkualitas untuk bisnis Anda.
                            Paperbag, dus kemasan, box, dan berbagai produk kemasan lainnya.
                        </p>
                        <div class="footer-sosial d-flex gap-1">
                            @foreach ($sosialUsaha as $urlSosial)
                                @php
                                    $hostSosial = strtolower((string) parse_url($urlSosial, PHP_URL_HOST));
                                    [$ikonSosial, $labelSosial] = match (true) {
                                        str_contains($hostSosial, 'instagram') => ['fab fa-instagram', 'Instagram'],
                                        str_contains($hostSosial, 'facebook') => ['fab fa-facebook', 'Facebook'],
                                        str_contains($hostSosial, 'tiktok') => ['fab fa-tiktok', 'TikTok'],
                                        str_contains($hostSosial, 'youtube') => ['fab fa-youtube', 'YouTube'],
                                        str_contains($hostSosial, 'threads') => ['fab fa-threads', 'Threads'],
                                        str_contains($hostSosial, 'shopee') => ['fas fa-shopping-bag', 'Shopee'],
                                        str_contains($hostSosial, 'tokopedia') => ['fas fa-store', 'Tokopedia'],
                                        default => ['fas fa-link', $hostSosial],
                                    };
                                @endphp
                                <a href="{{ $urlSosial }}" target="_blank" rel="noopener" aria-label="{{ $labelSosial }}"><i
                                        class="{{ $ikonSosial }}" aria-hidden="true"></i></a>
                            @endforeach
                            <a href="https://wa.me/{{ $waUsaha }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i
                                    class="fab fa-whatsapp" aria-hidden="true"></i></a>
                        </div>
                    </div>
                    <div class="col-md-3 col-lg-3">
                        <h2 class="footer-judul">Menu</h2>
                        <ul class="list-unstyled footer-menu mb-0">
                            <li><a href="{{ route('home') }}">Home</a></li>
                            <li><a href="{{ route('produk.index') }}">Produk</a></li>
                            <li><a href="{{ $keBagian('tentang') }}">Tentang Kami</a></li>
                            <li><a href="{{ $keBagian('kontak') }}">Kontak</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4 col-lg-5">
                        <h2 class="footer-judul">Hubungi Kami</h2>
                        {{-- NAP dirender dari config/usaha.php (sama dengan JSON-LD) --}}
                        <address class="mb-0">
                            <ul class="list-unstyled footer-kontak mb-0">
                                <li class="d-flex gap-2 mb-1">
                                    <i class="fab fa-whatsapp footer-ikon" aria-hidden="true"></i>
                                    <a href="https://wa.me/{{ $waUsaha }}" class="py-0">{{ $teleponTampil }}</a>
                                </li>
                                <li class="d-flex gap-2 mb-1">
                                    <i class="fas fa-envelope footer-ikon" aria-hidden="true"></i>
                                    <a href="mailto:{{ $emailUsaha }}" class="py-0">{{ $emailUsaha }}</a>
                                </li>
                                <li class="d-flex gap-2 mb-1">
                                    <i class="fas fa-map-marker-alt footer-ikon" aria-hidden="true"></i>
                                    <a href="{{ $petaUsaha ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode($namaUsaha . ', ' . $alamatTeks) }}"
                                        target="_blank" rel="noopener" class="py-0">{{ $alamatTeks }}</a>
                                </li>
                                @if ($jamBukaTampil)
                                    <li class="d-flex gap-2">
                                        <i class="fas fa-clock footer-ikon" aria-hidden="true"></i>
                                        <div>
                                            <span class="visually-hidden">Jam buka:</span>
                                            @foreach ($jamBukaTampil as $baris)
                                                <span class="d-block">{{ $baris }}</span>
                                            @endforeach
                                        </div>
                                    </li>
                                @endif
                            </ul>
                        </address>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom text-center">
            <div class="container">
                <p class="mb-0">&copy; {{ date('Y') }} {{ $namaUsaha }}. All rights reserved.</p>
            </div>
        </div>
    </footer>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Kepala section muncul halus saat masuk layar (CSS mematikannya bila reduced-motion)
        (() => {
            const target = document.querySelectorAll('.fade-up');
            if (!('IntersectionObserver' in window)) {
                target.forEach(el => el.classList.add('visible'));
                return;
            }
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            target.forEach(el => observer.observe(el));
        })();

        // Menu HP: label tombol mengikuti keadaan
        (() => {
            const menu = document.getElementById('navbarMain');
            const tombol = document.querySelector('[data-bs-target="#navbarMain"]');
            if (!menu || !tombol) return;
            menu.addEventListener('show.bs.collapse', () => tombol.setAttribute('aria-label', 'Tutup menu'));
            menu.addEventListener('hide.bs.collapse', () => tombol.setAttribute('aria-label', 'Buka menu'));
            // Tautan ke bagian halaman yang sama: tutup menu setelah dipilih
            menu.querySelectorAll('a[href^="#"]').forEach(a => a.addEventListener('click', () => {
                if (menu.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(menu).hide();
            }));
        })();
    </script>

    @stack('scripts')
</body>

</html>
