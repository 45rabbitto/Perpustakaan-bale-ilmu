<?php
require 'auth.php';
require 'config.php';

$dari = $_GET['dari'] ?? date('Y-m-d', strtotime('-30 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$filename = "laporan_perpustakaan_{$dari}_sampai_{$sampai}.csv";
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

// BOM UTF-8
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

// Judul laporan
fputcsv($out, ['LAPORAN PERPUSTAKAAN BALE ILMU']);
fputcsv($out, ['Periode: ' . $dari . ' s/d ' . $sampai]);
fputcsv($out, ['Dicetak: ' . date('d-m-Y H:i:s') . ' oleh ' . $user['nama_lengkap']]);
fputcsv($out, []);

// ============ STATISTIK ============
fputcsv($out, ['STATISTIK']);
fputcsv($out, ['Kategori', 'Jumlah']);

$total_buku = $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$total_stok = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM buku")->fetchColumn();
$tersedia = $pdo->query("SELECT COALESCE(SUM(tersedia),0) FROM buku")->fetchColumn();
$dipinjam = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='DIPINJAM'")->fetchColumn();
$dikembalikan = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='DIKEMBALIKAN'")->fetchColumn();
$denda = $pdo->query("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE status='DIKEMBALIKAN'")->fetchColumn();

fputcsv($out, ['Total Judul Buku', $total_buku]);
fputcsv($out, ['Total Stok', $total_stok]);
fputcsv($out, ['Stok Tersedia', $tersedia]);
fputcsv($out, ['Sedang Dipinjam', $dipinjam]);
fputcsv($out, ['Total Dikembalikan', $dikembalikan]);
fputcsv($out, ['Total Denda', $denda]);

fputcsv($out, []);
fputcsv($out, []);

// ============ DATA BUKU ============
fputcsv($out, ['DATA BUKU']);
fputcsv($out, ['Barcode', 'Judul', 'Pengarang', 'Penerbit', 'Tahun',
               'Kategori', 'Stok', 'Tersedia', 'Tanggal Masuk']);

$stmt = $pdo->query("SELECT * FROM buku ORDER BY judul");
foreach ($stmt as $b) {
    fputcsv($out, [
        $b['barcode'],
        $b['judul'],
        $b['pengarang'] ?? '-',
        $b['penerbit'] ?? '-',
        $b['tahun'] ?? '-',
        $b['kategori'] ?? '-',
        $b['stok'],
        $b['tersedia'],
        $b['tanggal_masuk'] ?? '-'
    ]);
}

fputcsv($out, []);
fputcsv($out, []);

// ============ PEMINJAMAN ============
fputcsv($out, ['DATA PEMINJAMAN PERIODE ' . $dari . ' s/d ' . $sampai]);
fputcsv($out, ['ID', 'Barcode', 'Judul', 'Peminjam', 'No HP',
               'Tgl Pinjam', 'Deadline', 'Tgl Kembali',
               'Status', 'Denda (Rp)']);

$stmt = $pdo->prepare("SELECT p.*, b.judul FROM peminjaman p
    LEFT JOIN buku b ON b.barcode = p.barcode_buku
    WHERE p.tanggal_pinjam BETWEEN ? AND ?
    ORDER BY p.tanggal_pinjam DESC");
$stmt->execute([$dari, $sampai]);
foreach ($stmt as $p) {
    fputcsv($out, [
        $p['id'],
        $p['barcode_buku'],
        $p['judul'] ?? '-',
        $p['nama_peminjam'],
        $p['no_hp'] ?? '-',
        $p['tanggal_pinjam'],
        $p['tanggal_harus_kembali'],
        $p['tanggal_kembali'] ?? '-',
        $p['status'],
        $p['denda']
    ]);
}

fclose($out);
exit;