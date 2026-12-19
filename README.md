# SolvaPOS — Kasir & Inventori UMKM

Aplikasi web & desktop kasir (Point of Sale) + manajemen inventori ringan untuk kedai kopi dan UMKM lokal, dibangun dengan **PHP Native**, **MySQL InnoDB (PDO)**, **Vanilla JavaScript**, **PWA**, dan **Electron (Windows `.exe`)**.

## Fitur Utama
- **RBAC Pemilik vs Kasir:**
  - **Pemilik:** Dashboard eksekutif (Omzet, Estimasi Laba Kotor, Tren 7 Hari, Stok Menipis, Performa Staf), CRUD Produk & Foto Menu, Restok + Mutasi Stok, Laporan + Ekspor CSV, dan Kelola Akun Staf (`users.php`).
  - **Kasir:** Layar kasir cepat dengan independent split-pane scroll, Dine In / Take Away, Tunai / QRIS / Transfer, struk thermal siap cetak, dan Riwayat Shift miliknya sendiri.
- **Transaksi Atomik Anti-Minus:** Menggunakan `PDO::beginTransaction()` + row-level locking (`SELECT ... FOR UPDATE`) sekaligus mencatat `stock_movements`.
- **Interactive Onboarding Tour:** Panduan 4 langkah otomatis sesuai peran (Pemilik / Kasir) yang bisa dibuka ulang kapan saja.
- **Interactive Demo Statis (`demo.html`):** Bisa langsung dicoba di browser tanpa database (siap host di Cloudflare Pages / GitHub Pages).
- **Installable PWA & Desktop Windows `.exe`:** Dapat di-install via Chrome/Edge maupun dibuild menjadi `SolvaPOS-Setup.exe` & `SolvaPOS-Portable.exe` melalui folder `desktop/`.

## Cara Menjalankan Versi Web (Laragon / XAMPP)
1. Letakkan atau tautkan folder `SolvaPOS` ke `C:\laragon\www\SolvaPOS` (atau `C:\xampp\htdocs\SolvaPOS`).
2. Impor `database/solvapos.sql` ke MySQL (otomatis membuat `solvapos_db` + 10 menu contoh).
3. Buka `http://localhost/SolvaPOS/login.php`:
   - **Pemilik:** `owner` / `admin123`
   - **Kasir:** `kasir` / `kasir123`
4. Atau coba langsung tanpa database di `demo.html`.

## Cara Build Aplikasi Desktop Windows (`.exe`)
```bash
cd desktop
npm install
npm run build:exe
```
Hasil build (`SolvaPOS Setup 1.0.0.exe` dan `SolvaPOS-Portable-1.0.0.exe`) berada di `desktop/dist/`.
