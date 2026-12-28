<?php
require 'auth.php';
require 'config.php';

$total_buku = $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$total_stok = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM buku")->fetchColumn();
$dipinjam = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='DIPINJAM'")->fetchColumn();
$denda_total = $pdo->query("SELECT COALESCE(SUM(denda),0) FROM peminjaman")->fetchColumn();
$buku = $pdo->query("SELECT * FROM buku ORDER BY id DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Perpustakaan Bale Ilmu</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header>
    <h1>PERPUSTAKAAN BALE ILMU</h1>
    <div class="user-info">
        <?= htmlspecialchars($user['nama_lengkap'] ?? $user['username']) ?>
        (<?= $user['role'] ?>)
        <a href="logout.php" class="logout" onclick="return confirm('Yakin keluar?')">Logout</a>
    </div>
</header>
<nav>
    <a href="index.php" class="active">Beranda</a>
    <a href="buku.php">Data Buku</a>
    <a href="pinjam.php">Peminjaman</a>
    <a href="kembali.php">Pengembalian</a>
    <a href="laporan.php">Laporan</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a href="users.php">Users</a>
    <?php endif; ?>
    <a href="backup.php">Backup</a>

</nav>

<main>
    <div class="cards">
        <div class="card card-primary">
            <div class="label">Judul Buku</div>
            <div class="value"><?= $total_buku ?></div>
        </div>
        <div class="card card-info">
            <div class="label">Total Stok</div>
            <div class="value"><?= $total_stok ?></div>
        </div>
        <div class="card card-warning">
            <div class="label">Dipinjam</div>
            <div class="value"><?= $dipinjam ?></div>
        </div>
        <div class="card card-success">
            <div class="label">Total Denda</div>
            <div class="value"><?= rupiah($denda_total) ?></div>
        </div>
    </div>

    <h2>Buku Terbaru</h2>
    <table>
        <thead>
            <tr>
                <th>Barcode</th>
                <th>Judul</th>
                <th>Pengarang</th>
                <th>Kategori</th>
                <th class="text-center">Stok</th>
                <th class="text-center">Tersedia</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($buku as $b): ?>
            <tr>
                <td><code><?= htmlspecialchars($b['barcode']) ?></code></td>
                <td><?= htmlspecialchars($b['judul']) ?></td>
                <td><?= htmlspecialchars($b['pengarang'] ?? '-') ?></td>
                <td><?= htmlspecialchars($b['kategori'] ?? '-') ?></td>
                <td class="text-center"><?= $b['stok'] ?></td>
                <td class="text-center"><?= $b['tersedia'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($buku)): ?>
            <tr><td colspan="6" class="text-center">Belum ada buku</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>