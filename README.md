# Perpustakaan Bale Ilmu

Sistem inventarisasi dan peminjaman buku untuk perpustakaan desa. Dibangun dengan PHP dan MySQL, berjalan lokal tanpa internet.

## Fitur

- Manajemen buku (tambah, edit, hapus, cari)
- Barcode otomatis untuk setiap buku
- Cetak label barcode siap tempel
- Peminjaman dan pengembalian buku
- Perhitungan denda otomatis
- Laporan statistik dan export CSV
- Scanner barcode via kamera HP
- Manajemen user (admin dan petugas)
- Backup database

## Kebutuhan Sistem

- Windows, Linux, atau macOS
- PHP 7.4 atau lebih baru
- MySQL / MariaDB
- XAMPP (Windows) atau LAMP stack (Linux/macOS)
- Browser modern (Chrome, Firefox, Edge)
- Koneksi WiFi lokal (untuk scanner HP)

## Cara Install

### Windows dengan XAMPP

**1. Install XAMPP**

Unduh dari https://www.apachefriends.org/download.html, pilih versi PHP 7.4 atau lebih baru. Jalankan installer, klik Next sampai selesai. Default lokasi: `C:\xampp\`.

**2. Clone atau unduh repositori**

Buka terminal atau Command Prompt, masuk ke folder `htdocs`:

```bash
cd C:\xampp\htdocs
git clone https://github.com/username/perpustakaan-bale-ilmu.git
