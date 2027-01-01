<?php

require 'auth.php';
require 'config.php';

$halaman = basename($_SERVER['PHP_SELF']);
$menu = [
    'index.php' => 'Beranda',
    'buku.php' => 'Data Buku',
    'pinjam.php' => 'Peminjaman',
    'kembali.php' => 'Pengembalian',
    'laporan.php' => 'Laporan',
    'backup.php' => 'Backup',
];
?>
<nav>
    <?php foreach ($menu as $file => $label): ?>
        <a href="<?= $file ?>" class="<?= $halaman === $file ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
    <?php if (($user['role'] ?? '') === 'admin'): ?>
        <a href="users.php" class="<?= $halaman === 'users.php' ? 'active' : '' ?>">Users</a>
    <?php endif; ?>
    <?php if (in_array($halaman, ['pinjam.php', 'kembali.php'])): ?>
        <a href="scan.php?target=<?= $halaman === 'kembali.php' ? 'kembali' : 'pinjam' ?>" class="btn-scan">Scan HP</a>
    <?php endif; ?>
</nav>