<?php
require 'auth.php';
require 'config.php';

$pesan = ''; $tipe = '';
$auto_barcode = $_GET['barcode'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barcode = trim($_POST['barcode'] ?? '');
    if (!$barcode) {
        $pesan = "Barcode wajib diisi!"; $tipe = 'error';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM peminjaman WHERE barcode_buku=? AND status='DIPINJAM' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$barcode]);
        $p = $stmt->fetch();

        if (!$p) {
            $pesan = "Tidak ada peminjaman aktif untuk barcode ini!"; $tipe = 'error';
        } else {
            $hari_ini = new DateTime();
            $deadline = new DateTime($p['tanggal_harus_kembali']);
            $telat = 0;
            if ($hari_ini > $deadline) {
                $telat = (int)$deadline->diff($hari_ini)->days;
            }
            $denda = $telat * $DENDA_PER_HARI;

            $pdo->prepare("UPDATE peminjaman SET tanggal_kembali=?, status='DIKEMBALIKAN', denda=? WHERE id=?")
                ->execute([date('Y-m-d'), $denda, $p['id']]);
            $pdo->prepare("UPDATE buku SET tersedia=tersedia+1 WHERE barcode=?")->execute([$barcode]);

            $msg = "Buku dikembalikan! Peminjam: " . htmlspecialchars($p['nama_peminjam']);
            if ($telat > 0) {
                $msg .= " Terlambat $telat hari. Denda: " . rupiah($denda);
            } else {
                $msg .= " Tidak terlambat.";
            }
            $pesan = $msg; $tipe = 'success';
            $auto_barcode = '';
        }
    }
}

$rows = $pdo->query("SELECT p.*, b.judul FROM peminjaman p
    LEFT JOIN buku b ON b.barcode=p.barcode_buku
    WHERE p.status='DIPINJAM' ORDER BY p.tanggal_harus_kembali")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengembalian Buku</title>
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
    <a href="kembali.php" class="active">Pengembalian</a>
    <a href="laporan.php">Laporan</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a href="users.php">Users</a>
        <a href="backup.php">Backup</a>
    <?php endif; ?>
</nav>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div>
    <?php endif; ?>

    <h2>Pengembalian Buku</h2>
    <form method="POST" class="form-box">
        <div class="form-row">
            <label>Barcode Buku *</label>
            <input type="text" name="barcode" required autofocus
                   value="<?= htmlspecialchars($auto_barcode) ?>"
                   placeholder="Scan pakai HP atau ketik manual...">
            <a href="scan.php?target=kembali" class="btn btn-info">Scan HP</a>
        </div>
        <div class="form-row">
            <label></label>
            <button type="submit" class="btn btn-warning btn-lg">Proses Pengembalian</button>
        </div>
    </form>

    <h2>Peminjaman Aktif</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Barcode</th><th>Judul</th><th>Peminjam</th>
                <th>Deadline</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $hari_ini = new DateTime();
            $dl = new DateTime($r['tanggal_harus_kembali']);
            if ($hari_ini > $dl) {
                $status = "Telat " . (int)$dl->diff($hari_ini)->days . " hari";
            } else {
                $status = (int)$hari_ini->diff($dl)->days . " hari lagi";
            }
        ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><code><?= htmlspecialchars($r['barcode_buku']) ?></code></td>
                <td><?= htmlspecialchars($r['judul'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['nama_peminjam']) ?></td>
                <td><?= $r['tanggal_harus_kembali'] ?></td>
                <td><?= $status ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="barcode" value="<?= htmlspecialchars($r['barcode_buku']) ?>">
                        <button type="submit" class="btn btn-success"
                                onclick="return confirm('Kembalikan buku ini?')">Kembalikan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="text-center">Tidak ada peminjaman aktif</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>