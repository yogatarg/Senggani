{{-- Font situs publik: SATU-SATUNYA tempat font didefinisikan (layout publik + errors/500).
     Mengganti font (mis. ke Inter/Manrope/Open Sauce Sans): taruh 2 file woff2 (400 & 600) + lisensinya
     di public/fonts/<nama>/, lalu ubah tiga nilai di bawah. Semua CSS lain memakai var(--sg-font). --}}
@php
    $fontNama = 'Plus Jakarta Sans';
    $fontRegular = '/fonts/plus-jakarta-sans/PlusJakartaSans-Regular.woff2';
    $fontSemiBold = '/fonts/plus-jakarta-sans/PlusJakartaSans-SemiBold.woff2';
@endphp
<link rel="preload" href="{{ $fontRegular }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ $fontSemiBold }}" as="font" type="font/woff2" crossorigin>
<style>
    @font-face {
        font-family: '{{ $fontNama }}';
        font-style: normal;
        font-weight: 400;
        font-display: swap;
        src: url('{{ $fontRegular }}') format('woff2');
    }

    @font-face {
        font-family: '{{ $fontNama }}';
        font-style: normal;
        font-weight: 600;
        font-display: swap;
        src: url('{{ $fontSemiBold }}') format('woff2');
    }

    :root {
        --sg-font: '{{ $fontNama }}', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
</style>
