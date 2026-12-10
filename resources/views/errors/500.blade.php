{{-- Halaman 500 mandiri: tanpa layout, tanpa query DB; nomor WA dari config dengan fallback aman.
     Font diambil dari partial yang sama dengan layout publik (cukup ganti font di satu tempat). --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#701F2D">
    <title>Terjadi Gangguan | Senggani Paperbag &amp; Packaging</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    @include('web.partials.font')
    <style>
        :root {
            --sg-offwhite: #FDFCF8;
            --sg-maroon: #701F2D;
            --sg-maroon-tua: #5A1824;
            --sg-charcoal: #292523;
            --sg-teks-redup: #5E5753;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--sg-font);
            background: var(--sg-offwhite);
            color: var(--sg-charcoal);
            text-align: center;
            padding: 24px;
            box-sizing: border-box;
            line-height: 1.6;
        }

        main {
            max-width: 520px;
        }

        .kode {
            font-size: 4.5rem;
            font-weight: 600;
            color: var(--sg-maroon);
            margin: 0 0 8px;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--sg-maroon);
            margin: 0 0 12px;
        }

        p {
            color: var(--sg-teks-redup);
            margin: 0 0 24px;
        }

        .aksi {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
        }

        a {
            display: inline-flex;
            align-items: center;
            min-height: 48px;
            padding: 0 24px;
            box-sizing: border-box;
            border-radius: 999px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 150ms ease-out, color 150ms ease-out;
        }

        a:focus-visible {
            outline: 3px solid var(--sg-maroon);
            outline-offset: 3px;
        }

        .utama {
            background: var(--sg-maroon);
            color: var(--sg-offwhite);
        }

        .utama:hover {
            background: var(--sg-maroon-tua);
        }

        .wa {
            border: 1.5px solid var(--sg-maroon);
            color: var(--sg-maroon);
        }

        .wa:hover {
            background: var(--sg-maroon);
            color: var(--sg-offwhite);
        }

        @media (prefers-reduced-motion: reduce) {
            a {
                transition: none;
            }
        }
    </style>
</head>

<body>
    <main>
        <p class="kode" aria-hidden="true">500</p>
        <h1>Maaf, sedang ada gangguan</h1>
        <p>Halaman ini belum bisa ditampilkan. Coba muat ulang beberapa saat lagi, atau hubungi kami lewat WhatsApp.</p>
        <div class="aksi">
            <a class="utama" href="/">Ke Beranda</a>
            {{-- config() hanya membaca nilai yang sudah dimuat di memori (tanpa DB/IO), jadi aman di halaman error;
                 fallback angka bila config kosong/tidak valid --}}
            @php($nomorWa500 = preg_replace('/\D/', '', (string) (rescue(fn () => config('usaha.whatsapp'), '', false) ?: '')) ?: '6283829208316')
            <a class="wa" href="https://wa.me/{{ $nomorWa500 }}" target="_blank" rel="noopener">Chat WhatsApp</a>
        </div>
    </main>
</body>

</html>
