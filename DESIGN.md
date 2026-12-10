# DESIGN.md: Senggani (situs publik)

Acuan desain untuk `frontend`. Spesifikasi lengkap (komponen per bagian, kontras, pembagian kerja; sebagian sudah diganti oleh revisi 2026-12-10-senggani-2 di bawah):
`C:/laragon/www/my-office/playground/catatan/2026-12-10-desain-revisi-beranda-senggani.md`

- **Arah:** katalog kemasan UMKM (Kotagede, Yogyakarta) yang hangat dan tenang. Latar off-white, maroon sebagai satu-satunya warna brand, bentuk bersudut bulat (navbar mengambang, kotak foto hero, pita MOQ, kartu alur). Target: pemilik usaha/UMKM yang mencari paperbag & dus custom, mayoritas dari HP.
- **Skill:** `impeccable` (dasar, mode refinement) + `company-profile-web`. Tanpa skill gaya tambahan.
- **Cakupan:** semua halaman publik. Panel admin memakai gayanya sendiri dan tidak mengikuti file ini.

## Palet
| Token | Hex | Peran |
|---|---|---|
| `--sg-offwhite` | #FDFCF8 | latar utama seluruh situs publik (±65%) |
| `--sg-putih` | #FFFFFF | kartu produk, kartu keunggulan, kartu alur ivory; teks menu navbar |
| `--sg-maroon` | #701F2D | brand, navbar, judul section, tombol utama, tautan (±25%) |
| `--sg-beige` | #E8E1D7 | pita MOQ, FAQ, chip, footer (±7%) |
| `--sg-charcoal` | #292523 | teks isi (±3%) |
| `--sg-maroon-tua` | #5A1824 | hover tombol maroon |
| `--sg-maroon-kabut` | #E8DCD9 | pill "Tanpa minimum", placeholder foto |
| `--sg-teks-redup` | #5E5753 | teks sekunder (±6,9:1 di off-white/putih; 5,46:1 di beige) |
| `--sg-garis` | #D6CCBF | garis/border dekoratif; border 1px kartu putih agar terbaca di latar off-white |

Kontras utama (latar #FDFCF8): charcoal/off-white ±14,8; maroon/off-white ±10,6; maroon/beige 8,42; putih/maroon ±10,9 (menu navbar, kartu alur maroon).
Warna khusus: hijau WhatsApp resmi #25D366 hanya untuk logo di tombol CTA bawah (dekoratif, ada label teks).

## Tipografi
Plus Jakarta Sans, self-host woff2 (`public/fonts/plus-jakarta-sans/`), weight 400 & 600 saja.
Skala: display 32→56px/1.12; h2 28→40px/1.18; h3 18→20px/1.3; lead 16→19px/1.6; body 16px/1.6; small 14px/1.5; label 12→13px uppercase 0.1em (hanya label MOQ).

## Spasi, radius, bayangan
Basis 4px. Section 96px desktop / 56px HP (bervariasi per bagian). Navbar berada di dalam `.container`: tepi kiri-kanannya sejajar dengan konten (pita MOQ, kartu), 16px (HP 12px) dari atas.
Radius: navbar 24, kotak foto hero 28/20, pita MOQ 32/24, kartu alur 24/20, kartu produk & keunggulan 20/16, FAQ 16, modal 24, tombol pill.
Bayangan hanya pada navbar dan modal MOQ.

## Komponen
Tombol utama maroon (juga tombol "Lihat Minimal Order"), sekunder outline maroon, tombol terang di atas maroon (CTA, logo WA hijau 1,25em). Tombol gelap charcoal dihapus. Focus: outline 3px maroon offset 3px (putih di latar gelap). Disabled: bg beige, teks redup. Detail di spesifikasi §5–6.

Keputusan revisi 2026-12-10-senggani-2:
- Navbar: teks menu putih; aktif = pill putih 20% + tebal, hover = pill putih 12%.
- Hero: judul/subjudul/tombol statis (dari admin, `$heroJudul`/`$heroSubjudul`); carousel hanya foto di kotak kanan. Judul tanpa line-clamp (maks 80 karakter, huruf turun tidak terpotong). Kontrol (‹ titik ›, 44px) berupa pill off-white 94% di atas foto, pojok kanan bawah (12px HP / 20px desktop).
- MOQ: judul maroon, tombol utama maroon.
- Kartu produk putih + border garis. Section kategori di beranda dihapus.
- Mengapa Senggani: 5 kartu putih ber-border; lg ke atas 5 sejajar, di bawahnya 2–2–1 dengan kartu ke-5 di tengah.
- Alur pemesanan: selang-seling putih ber-border (ganjil) & maroon teks putih (genap); area atas kartu tinggi tetap 64px sehingga judul sejajar satu garis.

## Gerak
Hover 150ms ease-out; modal 220ms, sheet HP 300ms `cubic-bezier(0.32,0.72,0,1)`; carousel autoplay 6s. Semuanya dimatikan saat `prefers-reduced-motion: reduce`.

## Breakpoint (mobile-first, Bootstrap 5.3)
Dasar 360–390px → `sm` 576 (modal berhenti jadi sheet) → `md` 768 → `lg` 992 (hero dua kolom, navbar melebar) → `xl` 1200 (alur 5 kolom) → `xxl` 1400.
