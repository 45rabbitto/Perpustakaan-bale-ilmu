<?php
require 'auth.php';
require 'config.php';

$pesan = ''; $tipe = '';
$auto_barcode = $_GET['barcode'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barcode = trim($_POST['barcode'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $hp = trim($_POST['hp'] ?? '');

    if (!$barcode || !$nama) {
        $pesan = "Barcode dan nama wajib diisi!"; $tipe = 'error';
    } else {
        $stmt = $pdo->prepare("SELECT judul, tersedia FROM buku WHERE barcode=?");
        $stmt->execute([$barcode]);
        $b = $stmt->fetch();

        if (!$b) {
            $pesan = "Buku barcode '$barcode' tidak ditemukan!"; $tipe = 'error';
        } elseif ($b['tersedia'] <= 0) {
            $pesan = "Stok '{$b['judul']}' habis!"; $tipe = 'error';
        } else {
            $tp = date('Y-m-d');
            $tk = date('Y-m-d', strtotime("+$LAMA_PINJAM days"));
            $pdo->prepare("INSERT INTO peminjaman (barcode_buku, nama_peminjam, no_hp, tanggal_pinjam, tanggal_harus_kembali) VALUES (?,?,?,?,?)")
                ->execute([$barcode, $nama, $hp, $tp, $tk]);
            $pdo->prepare("UPDATE buku SET tersedia=tersedia-1 WHERE barcode=?")->execute([$barcode]);
            $pesan = "Peminjaman berhasil! Buku: <strong>{$b['judul']}</strong><br>Harus kembali: <strong>$tk</strong>";
            $tipe = 'success';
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
<title> Peminjaman Buku</title>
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
    <a href="pinjam.php" class="active">Peminjaman</a>
    <a href="kembali.php">Pengembalian</a>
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

    <h2>Peminjaman Buku</h2>
    <form method="POST" class="form-box">
        <div class="form-row">
            <label>Barcode Buku *</label>
            <input type="text" name="barcode" id="barcode" required autofocus
                   value="<?= htmlspecialchars($auto_barcode) ?>"
                   placeholder="Scan pakai HP atau ketik manual...">
            <a href="scan.php?target=pinjam" class="btn btn-info"> Scan HP</a>
        </div>
        <div class="form-row">
            <label>Nama Peminjam *</label>
            <input type="text" name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>No HP</label>
            <input type="text" name="hp" value="<?= htmlspecialchars($_POST['hp'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label></label>
            <div>
                <button type="submit" class="btn btn-success btn-lg">PROSES PEMINJAMAN</button>
                <button type="reset" class="btn btn-warning">Bersihkan</button>
            </div>
        </div>
        <p style="font-style:italic; color:#64748b; margin-top:10px;">
            *Lama pinjam: <?= $LAMA_PINJAM ?> hari.Denda: <?= rupiah($DENDA_PER_HARI) ?>/hari
        </p>
    </form>

    <h2>Peminjaman Aktif</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Barcode</th><th>Judul</th><th>Peminjam</th>
                <th>Tgl Pinjam</th><th>Deadline</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $hari_ini = new DateTime();
            $dl = new DateTime($r['tanggal_harus_kembali']);
            if ($hari_ini > $dl) {
                $status = "Telat " . (int)$dl->diff($hari_ini)->days . " hari";
            } else {
                $status = "OK". (int)$hari_ini->diff($dl)->days . " hari lagi";
            }
        ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><code><?= htmlspecialchars($r['barcode_buku']) ?></code></td>
                <td><?= htmlspecialchars($r['judul'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['nama_peminjam']) ?></td>
                <td><?= $r['tanggal_pinjam'] ?></td>
                <td><?= $r['tanggal_harus_kembali'] ?></td>
                <td><?= $status ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="text-center"> Tidak ada peminjaman aktif</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>