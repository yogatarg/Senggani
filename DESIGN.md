# DESIGN.md: Senggani (situs publik)

Acuan desain untuk `frontend`. Spesifikasi lengkap (komponen per bagian, kontras, pembagian kerja):
`C:/laragon/www/my-office/playground/catatan/2026-12-10-desain-revisi-beranda-senggani.md`

- **Arah:** katalog kemasan UMKM (Kotagede, Yogyakarta) yang hangat dan tenang. Latar off-white, maroon sebagai satu-satunya warna brand, bentuk bersudut bulat (navbar mengambang, kotak foto hero, pita MOQ, kartu alur). Target: pemilik usaha/UMKM yang mencari paperbag & dus custom, mayoritas dari HP.
- **Skill:** `impeccable` (dasar, mode refinement) + `company-profile-web`. Tanpa skill gaya tambahan.
- **Cakupan:** semua halaman publik. Panel admin memakai gayanya sendiri dan tidak mengikuti file ini.

## Palet
| Token | Hex | Peran |
|---|---|---|
| `--sg-offwhite` | #F8F6F0 | latar utama (±65%) |
| `--sg-maroon` | #701F2D | brand, navbar, judul section, tombol utama, tautan (±25%) |
| `--sg-beige` | #E8E1D7 | kartu, pita MOQ, FAQ, footer (±7%) |
| `--sg-charcoal` | #292523 | teks isi (±3%) |
| `--sg-maroon-tua` | #5A1824 | hover tombol maroon |
| `--sg-maroon-kabut` | #E8DCD9 | kartu alur #3, pill "Tanpa minimum" |
| `--sg-teks-redup` | #5E5753 | teks sekunder (6,56:1 di off-white; 5,46:1 di beige) |
| `--sg-garis` | #D6CCBF | garis/border dekoratif |

Kontras utama: charcoal/off-white 14,05; maroon/off-white 10,11; maroon/beige 8,42; off-white/maroon 10,11.

## Tipografi
Plus Jakarta Sans, self-host woff2 (`public/fonts/plus-jakarta-sans/`), weight 400 & 600 saja.
Skala: display 32→56px/1.12; h2 28→40px/1.18; h3 18→20px/1.3; lead 16→19px/1.6; body 16px/1.6; small 14px/1.5; label 12→13px uppercase 0.1em (hanya label MOQ).

## Spasi, radius, bayangan
Basis 4px. Section 96px desktop / 56px HP (bervariasi per bagian). Navbar berjarak 16px (HP 12px) dari tepi.
Radius: navbar 24, kotak foto hero 28/20, pita MOQ 32/24, kartu alur 24/20, kartu produk/kategori 20/16, FAQ 16, modal 24, tombol pill.
Bayangan hanya pada navbar dan modal MOQ.

## Komponen
Tombol utama maroon, sekunder outline maroon, tombol gelap charcoal (khusus MOQ), tombol terang di atas maroon (CTA). Focus: outline 3px maroon offset 3px (off-white di latar gelap). Disabled: bg beige, teks redup. Detail di spesifikasi §5–6.

## Gerak
Hover 150ms ease-out; modal 220ms, sheet HP 300ms `cubic-bezier(0.32,0.72,0,1)`; carousel autoplay 6s. Semuanya dimatikan saat `prefers-reduced-motion: reduce`.

## Breakpoint (mobile-first, Bootstrap 5.3)
Dasar 360–390px → `sm` 576 (modal berhenti jadi sheet) → `md` 768 → `lg` 992 (hero dua kolom, navbar melebar) → `xl` 1200 (alur 5 kolom) → `xxl` 1400.
