<?php
require 'auth.php';
require 'config.php';

$pesan = '';
$tipe_pesan = '';

// ==================== HAPUS MASSAL ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_massal'])) {
    $barcodes = $_POST['pilih'] ?? [];
    if (empty($barcodes)) {
        $pesan = "Tidak ada buku yang dipilih.";
        $tipe_pesan = 'error';
    } else {
        $berhasil = 0;
        $gagal = 0;
        foreach ($barcodes as $bc) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE barcode_buku=? AND status='DIPINJAM'");
            $stmt->execute([$bc]);
            if ($stmt->fetchColumn() > 0) {
                $gagal++;
            } else {
                $pdo->prepare("DELETE FROM buku WHERE barcode=?")->execute([$bc]);
                $berhasil++;
            }
        }
        $pesan = "Hapus massal: $berhasil berhasil";
        if ($gagal > 0) $pesan .= ", $gagal gagal (masih dipinjam)";
        $tipe_pesan = $berhasil > 0 ? 'success' : 'error';
    }
}

// ==================== HAPUS SATU ====================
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

// ==================== SIMPAN ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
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
            $stmt = $pdo->prepare("UPDATE buku SET judul=?, pengarang=?, penerbit=?, tahun=?, kategori=?, stok=? WHERE barcode=?");
            $stmt->execute([$judul, $pengarang, $penerbit, $tahun ?: null, $kategori, $stok, $barcode_lama]);
            $pesan = "Buku diperbarui!";
        } else {
            $barcode = buat_barcode_otomatis();
            $stmt = $pdo->prepare("INSERT INTO buku (barcode, judul, pengarang, penerbit, tahun, kategori, stok, tersedia, tanggal_masuk) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$barcode, $judul, $pengarang, $penerbit, $tahun ?: null, $kategori, $stok, $stok, date('Y-m-d')]);
            generate_barcode_png($barcode, __DIR__ . "/barcodes/$barcode.png");
            $pesan = "Buku ditambahkan! Barcode: <strong>$barcode</strong>";
        }
        $tipe_pesan = 'success';
    }
}

// ==================== DATA EDIT & PENCARIAN ====================
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM buku WHERE barcode=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

$cari = $_GET['cari'] ?? '';
if ($cari) {
    $stmt = $pdo->prepare("SELECT * FROM buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? ORDER BY judul");
    $stmt->execute(["%$cari%", "%$cari%", "%$cari%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM buku ORDER BY judul");
}
$buku = $stmt->fetchAll();

// Pastikan daftar kategori tersedia
if (!isset($DAFTAR_KATEGORI)) {
    $DAFTAR_KATEGORI = [
        'Fiksi', 'Non-Fiksi', 'Novel', 'Cerpen', 'Puisi',
        'Agama', 'Pelajaran', 'Sejarah', 'Biografi',
        'Anak-Anak', 'Komik', 'Referensi', 'Lainnya'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Buku</title>
<link rel="stylesheet" href="assets/style.css">
<style>
    .kolom-pilih { width: 40px; text-align: center; }
    .kolom-pilih input[type="checkbox"] {
        width: 16px; height: 16px; cursor: pointer;
        accent-color: var(--primary);
    }
    .aksi-massal {
        display: flex; gap: 8px; align-items: center;
        margin-bottom: 12px; flex-wrap: wrap;
    }
    .aksi-massal .info-pilih {
        background: var(--primary-soft);
        color: var(--primary-dark);
        padding: 6px 12px;
        border-radius: var(--radius-sm);
        font-size: 0.82rem;
        font-weight: 600;
    }
</style>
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
<?php include 'navbar.php'; ?>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?>"><?= $pesan ?></div>
    <?php endif; ?>

    <a href="import_csv.php" class="btn btn-info">Import CSV</a>
    
    <h2><?= $edit ? 'Edit Buku' : 'Tambah Buku' ?></h2>
    <form method="POST" class="form-box">
        <input type="hidden" name="barcode_lama" value="<?= htmlspecialchars($edit['barcode'] ?? '') ?>">
        <input type="hidden" name="simpan" value="1">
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

    <form method="POST" id="form-massal">
        <div class="aksi-massal">
            <span class="info-pilih" id="info-pilih">0 buku dipilih</span>
            <button type="submit" name="cetak_massal" value="1"
                    formaction="cetak_massal.php" formtarget="_blank"
                    class="btn btn-info btn-sm" id="btn-cetak" disabled>
                Cetak Label Terpilih
            </button>
            <button type="submit" name="hapus_massal" value="1"
                    class="btn btn-danger btn-sm" id="btn-hapus" disabled
                    onclick="return confirm('Hapus semua buku yang dipilih?')">
                Hapus Terpilih
            </button>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="kolom-pilih">
                        <input type="checkbox" id="pilih-semua" title="Pilih semua">
                    </th>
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
                    <td class="kolom-pilih">
                        <input type="checkbox" name="pilih[]" value="<?= htmlspecialchars($b['barcode']) ?>" class="cb-pilih">
                    </td>
                    <td><code><?= htmlspecialchars($b['barcode']) ?></code></td>
                    <td><?= htmlspecialchars($b['judul']) ?></td>
                    <td><?= htmlspecialchars($b['pengarang'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($b['kategori'] ?? '-') ?></td>
                    <td class="text-center"><?= $b['stok'] ?></td>
                    <td class="text-center"><?= $b['tersedia'] ?></td>
                    <td style="white-space: nowrap;">
                        <a href="buku.php?edit=<?= urlencode($b['barcode']) ?>" class="btn btn-warning btn-icon" title="Edit">E</a>
                        <a href="cetak_label.php?barcode=<?= urlencode($b['barcode']) ?>" target="_blank" class="btn btn-info btn-icon" title="Cetak Label">C</a>
                        <a href="buku.php?hapus=<?= urlencode($b['barcode']) ?>" class="btn btn-danger btn-icon"
                           onclick="return confirm('Hapus buku ini?')" title="Hapus">H</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($buku)): ?>
                <tr><td colspan="8" class="text-center">Belum ada buku</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </form>
</main>

<script>
const pilihSemua = document.getElementById('pilih-semua');
const cbs = document.querySelectorAll('.cb-pilih');
const info = document.getElementById('info-pilih');
const btnCetak = document.getElementById('btn-cetak');
const btnHapus = document.getElementById('btn-hapus');

function updateInfo() {
    const jumlah = document.querySelectorAll('.cb-pilih:checked').length;
    info.textContent = jumlah + ' buku dipilih';
    btnCetak.disabled = jumlah === 0;
    btnHapus.disabled = jumlah === 0;

    if (cbs.length > 0 && jumlah === cbs.length) {
        pilihSemua.checked = true;
        pilihSemua.indeterminate = false;
    } else if (jumlah > 0) {
        pilihSemua.checked = false;
        pilihSemua.indeterminate = true;
    } else {
        pilihSemua.checked = false;
        pilihSemua.indeterminate = false;
    }
}

pilihSemua.addEventListener('change', function () {
    cbs.forEach(cb => cb.checked = this.checked);
    updateInfo();
});

cbs.forEach(cb => cb.addEventListener('change', updateInfo));

updateInfo();
</script>
</body>
</html>