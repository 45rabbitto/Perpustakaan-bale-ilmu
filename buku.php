<?php
require 'auth.php';
require 'config.php';

$pesan = '';
$tipe_pesan = '';

// Hapus
if (isset($_GET['hapus'])) {
    $barcode = $_GET['hapus'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE barcode_buku=? AND status='DIPINJAM'");
    $stmt->execute([$barcode]);
    if ($stmt->fetchColumn() > 0) {
        $pesan = "Buku sedang dipinjam, tidak bisa dihapus!";
        $tipe_pesan = 'error';
    } else {
        $pdo->prepare("DELETE FROM buku WHERE barcode=?")->execute([$barcode]);
        $pesan = "Buku berhasil dihapus!";
        $tipe_pesan = 'success';
    }
}

// Simpan (tambah/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barcode_lama = $_POST['barcode_lama'] ?? '';
    $judul = trim($_POST['judul'] ?? '');
    $pengarang = trim($_POST['pengarang'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun = trim($_POST['tahun'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok = (int)($_POST['stok'] ?? 1);

    if (!$judul) {
        $pesan = "Judul wajib diisi!";
        $tipe_pesan = 'error';
    } elseif ($stok < 1) {
        $pesan = "Stok minimal 1!";
        $tipe_pesan = 'error';
    } else {
        if ($barcode_lama) {
            // UPDATE
            $stmt = $pdo->prepare("UPDATE buku SET judul=?, pengarang=?, penerbit=?, tahun=?, kategori=?, stok=? WHERE barcode=?");
            $stmt->execute([$judul, $pengarang, $penerbit, $tahun ?: null, $kategori, $stok, $barcode_lama]);
            $pesan = "Buku diperbarui!";
        } else {
            // INSERT
            $barcode = buat_barcode_otomatis();
            $stmt = $pdo->prepare("INSERT INTO buku (barcode, judul, pengarang, penerbit, tahun, kategori, stok, tersedia, tanggal_masuk) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$barcode, $judul, $pengarang, $penerbit, $tahun ?: null, $kategori, $stok, $stok, date('Y-m-d')]);
            generate_barcode_png($barcode, __DIR__ . "/barcodes/$barcode.png");
            $pesan = "Buku ditambahkan! Barcode: <strong>$barcode</strong>";
        }
        $tipe_pesan = 'success';
    }
}

// Ambil data edit
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM buku WHERE barcode=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Cari
$cari = $_GET['cari'] ?? '';
if ($cari) {
    $stmt = $pdo->prepare("SELECT * FROM buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? ORDER BY judul");
    $stmt->execute(["%$cari%", "%$cari%", "%$cari%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM buku ORDER BY judul");
}
$buku = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Buku</title>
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
    <a href="buku.php" class="active">Data Buku</a>
    <a href="pinjam.php">Peminjaman</a>
    <a href="kembali.php">Pengembalian</a>
    <a href="laporan.php">Laporan</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a href="users.php">Users</a>
        <a href="backup.php">Backup</a>
    <?php endif; ?>
</nav>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?>"><?= $pesan ?></div>
    <?php endif; ?>

    <h2><?= $edit ? 'Edit Buku' : ' Tambah Buku' ?></h2>
    <form method="POST" class="form-box">
        <input type="hidden" name="barcode_lama" value="<?= htmlspecialchars($edit['barcode'] ?? '') ?>">
        <div class="form-row">
            <label>Judul *</label>
            <input type="text" name="judul" required value="<?= htmlspecialchars($edit['judul'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Pengarang</label>
            <input type="text" name="pengarang" value="<?= htmlspecialchars($edit['pengarang'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Penerbit</label>
            <input type="text" name="penerbit" value="<?= htmlspecialchars($edit['penerbit'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Tahun</label>
            <input type="number" name="tahun" min="1900" max="2100" value="<?= htmlspecialchars($edit['tahun'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Kategori</label>
            <select name="kategori">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($DAFTAR_KATEGORI as $kat): ?>
                    <option value="<?= $kat ?>" <?= ($edit['kategori'] ?? '') === $kat ? 'selected' : '' ?>>
                        <?= $kat ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label>Stok *</label>
            <input type="number" name="stok" min="1" required value="<?= htmlspecialchars($edit['stok'] ?? '1') ?>">
        </div>
        <div style="text-align: right; margin-top: 15px;">
            <?php if ($edit): ?>
                <a href="buku.php" class="btn btn-warning">Batal</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-success btn-lg">Simpan</button>
        </div>
    </form>

    <h2>Daftar Buku (<?= count($buku) ?>)</h2>
    <div class="toolbar">
        <form method="GET" style="display:flex; gap:10px; flex:1; flex-wrap:wrap;">
            <input type="text" name="cari" placeholder="Cari judul/pengarang/kategori..." value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($cari): ?>
                <a href="buku.php" class="btn btn-warning">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <table>
        <thead>
            <tr>
                <th>Barcode</th>
                <th>Judul</th>
                <th>Pengarang</th>
                <th>Kategori</th>
                <th class="text-center">Stok</th>
                <th class="text-center">Tersedia</th>
                <th>Aksi</th>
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
                <td>
                    <a href="buku.php?edit=<?= urlencode($b['barcode']) ?>" class="btn btn-warning">edit</a>
                    <a href="cetak_label.php?barcode=<?= urlencode($b['barcode']) ?>" target="_blank" class="btn btn-info">cetak</a>
                    <a href="buku.php?hapus=<?= urlencode($b['barcode']) ?>" class="btn btn-danger"
                       onclick="return confirm('Hapus buku ini?')">hapus</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($buku)): ?>
            <tr><td colspan="7" class="text-center">Belum ada buku</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>