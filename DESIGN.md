# DESIGN.md — SolvaPOS (Fresh Emerald Photo-First POS)

## Identity & Purpose
- **Product:** SolvaPOS — Aplikasi Kasir & Inventori UMKM
- **Visual Direction:** Terinspirasi estetika kasir modern *SavorPOS* dengan permukaan **daylight frosted glass** (`rgba(255,255,255,0.68)` + `backdrop-filter: blur(14px)` + specular top highlight) di atas kanvas pastel sage-krem lembut, aksen hijau jade-emerald (`#2D9D78`), kartu menu bergambar inset `16:10`, dan kontrol kuantitas `− 0 +` langsung di tiap kartu.

## Dials (antislop)
- **ENERGY:** 3 / 4 (segar, fokus pada foto menu, pil navigasi aktif hijau jade, dan stepper kuantitas langsung)
- **RHYTHM:** 3 / 4 (strip transaksi terbaru di atas, kategori ikon horizontal, grid kartu foto 4:3, dan panel keranjang putih bersih di kanan)
- **MOTION:** 2 / 4 (transisi halus `140ms` pada pil, kartu menu, dan tombol stepper)

## Color Palette (2 core + 1 accent + semantic)
| Role | Token | Hex | Usage |
| :--- | :--- | :--- | :--- |
| Canvas | `--bg` | `#F6F7F9` | Latar halaman terang netral |
| Surface | `--surface` | `#FFFFFF` | Header, kartu produk, kartu kategori, panel keranjang |
| Surface Subtle | `--surface-muted` | `#F0F2F5` | Input pencarian, hover, latar badge netral |
| Ink Primary | `--ink` | `#181D27` | Judul, nama menu, harga |
| Ink Muted | `--ink-muted` | `#667085` | Kategori, SKU, metadata |
| Border | `--border` | `#E4E7EC` | Garis pemisah halus |
| Brand Jade | `--accent` | `#2D9D78` | Tab aktif, kategori aktif, tombol `+`, tombol bayar |
| Brand Hover | `--accent-hover` | `#238262` | Hover tombol utama |
| Brand Soft | `--accent-soft` | `#E8F6F1` | Latar status aktif & badge ringan |
| Warn | `--ochre` | `#B54708` | Peringatan stok menipis |
| Danger | `--danger` | `#D92D20` | Stok habis, error |

## Typography
- **Display & UI:** `Plus Jakarta Sans` (bersih, modern, proporsional untuk POS desktop & mobile)
- **Numbers & Receipt:** `JetBrains Mono` / `tabular-nums` untuk harga, SKU, nota, dan struk.
