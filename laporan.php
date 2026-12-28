<?php
require 'auth.php';
require 'config.php';

// ==================== STATISTIK ====================
$total_judul = $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$total_stok = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM buku")->fetchColumn();
$tersedia = $pdo->query("SELECT COALESCE(SUM(tersedia),0) FROM buku")->fetchColumn();
$dipinjam = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='DIPINJAM'")->fetchColumn();
$dikembalikan = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status='DIKEMBALIKAN'")->fetchColumn();
$denda_total = $pdo->query("SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE status='DIKEMBALIKAN'")->fetchColumn();

// Buku per kategori
$per_kategori = $pdo->query("
    SELECT COALESCE(kategori,'Lainnya') as kat,
           COUNT(*) as jml,
           SUM(stok) as stok
    FROM buku
    GROUP BY kategori
    ORDER BY SUM(stok) DESC
")->fetchAll();

// Top 10 peminjam
$top_peminjam = $pdo->query("
    SELECT nama_peminjam, COUNT(*) as jml
    FROM peminjaman
    GROUP BY nama_peminjam
    ORDER BY jml DESC
    LIMIT 10
")->fetchAll();

// Peminjaman terbaru (10 terakhir)
$terbaru = $pdo->query("
    SELECT p.*, b.judul
    FROM peminjaman p
    LEFT JOIN buku b ON b.barcode = p.barcode_buku
    ORDER BY p.id DESC
    LIMIT 10
")->fetchAll();

// Peminjaman terlambat (belum kembali & lewat deadline)
$terlambat = $pdo->query("
    SELECT p.*, b.judul,
           DATEDIFF(CURDATE(), p.tanggal_harus_kembali) as hari_telat
    FROM peminjaman p
    LEFT JOIN buku b ON b.barcode = p.barcode_buku
    WHERE p.status='DIPINJAM'
      AND p.tanggal_harus_kembali < CURDATE()
    ORDER BY hari_telat DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Perpustakaan</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header>
    <h1>PERPUSTAKAAN BALE ILMU</h1>
    <div class="user-info">
        <?= htmlspecialchars($user['nama_lengkap'] ?? $user['username']) ?>
        (<?= $user['role'] ?>)
        <a href="logout.php" onclick="return confirm('Yakin keluar?')">Logout</a>
    </div>
</header>
<nav>
    <a href="index.php">Beranda</a>
    <a href="buku.php">Data Buku</a>
    <a href="pinjam.php">Peminjaman</a>
    <a href="kembali.php">Pengembalian</a>
    <a href="laporan.php" class="active">Laporan</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a href="users.php">Users</a>
        <a href="backup.php">Backup</a>
    <?php endif; ?>
</nav>

<main>
    <h2>Laporan Perpustakaan</h2>

    <!-- ==================== KARTU STATISTIK ==================== -->
    <div class="cards">
        <div class="card card-primary">
            <div class="label">Judul Buku</div>
            <div class="value"><?= $total_judul ?></div>
        </div>
        <div class="card card-info">
            <div class="label">Total Stok</div>
            <div class="value"><?= $total_stok ?></div>
        </div>
        <div class="card card-success">
            <div class="label">Tersedia</div>
            <div class="value"><?= $tersedia ?></div>
        </div>
        <div class="card card-warning">
            <div class="label">Dipinjam</div>
            <div class="value"><?= $dipinjam ?></div>
        </div>
        <div class="card card-primary">
            <div class="label">Dikembalikan</div>
            <div class="value"><?= $dikembalikan ?></div>
        </div>
        <div class="card card-success">
            <div class="label">Total Denda</div>
            <div class="value"><?= rupiah($denda_total) ?></div>
        </div>
    </div>

    <!-- ==================== EXPORT CSV ==================== -->
    <div class="form-box">
        <h3 style="margin-top:0; color:#1e3a5f;">Export Laporan ke Excel (CSV)</h3>
        <form method="GET" action="export_csv.php" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <label style="font-weight:600;">Dari:</label>
            <input type="date" name="dari" value="<?= date('Y-m-d', strtotime('-30 days')) ?>"
                   style="padding:8px; border:1px solid #cbd5e1; border-radius:5px;">
            <label style="font-weight:600;">Sampai:</label>
            <input type="date" name="sampai" value="<?= date('Y-m-d') ?>"
                   style="padding:8px; border:1px solid #cbd5e1; border-radius:5px;">
            <button type="submit" class="btn btn-success">Export CSV</button>
        </form>
    </div>

    <!-- ==================== BUKU PER KATEGORI ==================== -->
    <h2>Buku per Kategori</h2>
    <table>
        <thead>
            <tr>
                <th>Kategori</th>
                <th class="text-center">Jumlah Judul</th>
                <th class="text-center">Total Stok</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($per_kategori as $k): ?>
            <tr>
                <td><?= htmlspecialchars($k['kat']) ?></td>
                <td class="text-center"><?= $k['jml'] ?></td>
                <td class="text-center"><?= $k['stok'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($per_kategori)): ?>
            <tr><td colspan="3" class="text-center">Belum ada data</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- ==================== TOP 10 PEMINJAM ==================== -->
    <h2>Top 10 Peminjam</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Peminjam</th>
                <th class="text-center">Jumlah Peminjaman</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($top_peminjam as $t): ?>
            <tr>
                <td><?= htmlspecialchars($t['nama_peminjam']) ?></td>
                <td class="text-center"><?= $t['jml'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($top_peminjam)): ?>
            <tr><td colspan="2" class="text-center">Belum ada data</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- ==================== TERLAMBAT ==================== -->
    <h2>Buku Terlambat (<?= count($terlambat) ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>Barcode</th>
                <th>Judul</th>
                <th>Peminjam</th>
                <th>Deadline</th>
                <th class="text-center">Terlambat</th>
                <th class="text-center">Denda Est.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($terlambat as $t): ?>
            <tr>
                <td><code><?= htmlspecialchars($t['barcode_buku']) ?></code></td>
                <td><?= htmlspecialchars($t['judul'] ?? '-') ?></td>
                <td><?= htmlspecialchars($t['nama_peminjam']) ?></td>
                <td><?= $t['tanggal_harus_kembali'] ?></td>
                <td class="text-center">
                    <span style="background:#dc2626; color:white; padding:2px 8px; border-radius:10px;">
                        <?= $t['hari_telat'] ?> hari
                    </span>
                </td>
                <td class="text-center">
                    <?= rupiah($t['hari_telat'] * $DENDA_PER_HARI) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($terlambat)): ?>
            <tr><td colspan="6" class="text-center">Tidak ada buku terlambat</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- ==================== PEMINJAMAN TERBARU ==================== -->
    <h2>Peminjaman Terbaru</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Barcode</th>
                <th>Judul</th>
                <th>Peminjam</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
                <th class="text-center">Denda</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($terbaru as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td><code><?= htmlspecialchars($t['barcode_buku']) ?></code></td>
                <td><?= htmlspecialchars($t['judul'] ?? '-') ?></td>
                <td><?= htmlspecialchars($t['nama_peminjam']) ?></td>
                <td><?= $t['tanggal_pinjam'] ?></td>
                <td>
                    <?php if ($t['status'] === 'DIPINJAM'): ?>
                        <span style="background:#ea580c; color:white; padding:2px 8px; border-radius:10px; font-size:0.85rem;">Dipinjam</span>
                    <?php else: ?>
                        <span style="background:#16a34a; color:white; padding:2px 8px; border-radius:10px; font-size:0.85rem;">Kembali</span>
                    <?php endif; ?>
                </td>
                <td class="text-center"><?= $t['denda'] > 0 ? rupiah($t['denda']) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($terbaru)): ?>
            <tr><td colspan="7" class="text-center">Belum ada data peminjaman</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <p style="margin-top:30px; text-align:center; color:#64748b; font-size:0.9rem;">
        Laporan dicetak: <?= date('d-m-Y H:i:s') ?> |  Oleh: <?= htmlspecialchars($user['nama_lengkap'] ?? $user['username']) ?>
    </p>
</main>
</body>
</html>
