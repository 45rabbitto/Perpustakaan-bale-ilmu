<?php
// ==================== KONFIGURASI ====================
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'perpustakaan_desa';

$DENDA_PER_HARI = 500;
$LAMA_PINJAM = 7;
$NAMA_APLIKASI = 'Perpustakaan Desa';

// Koneksi database
try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER, $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die("<h1>Koneksi Database Gagal</h1><p>" . $e->getMessage() . "</p>");
}

// Buat folder barcode jika belum ada
if (!is_dir(__DIR__ . '/barcodes')) {
    mkdir(__DIR__ . '/barcodes', 0777, true);
}

// Helper: buat barcode otomatis
function buat_barcode_otomatis() {
    return 'BK' . date('YmdHis') . rand(100, 999);
}

// Helper: format rupiah
function rupiah($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

// Helper: generate barcode PNG
function generate_barcode_png($kode, $output_path) {
    if (file_exists(__DIR__ . '/lib/Barcode.php')) {
        require_once __DIR__ . '/lib/Barcode.php';
        return Barcode::generate($kode, $output_path);
    }
    return false;
}

$DAFTAR_KATEGORI = [
    'Fiksi', 'Non-Fiksi', 'Novel', 'Cerpen', 'Puisi',
    'Agama', 'Pelajaran', 'Sejarah', 'Biografi',
    'Anak-Anak', 'Komik', 'Referensi', 'Lainnya'
];
?>