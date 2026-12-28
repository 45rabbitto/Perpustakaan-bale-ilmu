<?php
require 'auth.php';
require 'config.php';

$folder_backup = __DIR__ . '/backup';
if (!is_dir($folder_backup)) {
    mkdir($folder_backup, 0777, true);
}

$pesan = '';
$tipe = '';

// Backup manual (klik tombol)
if (isset($_GET['backup'])) {
    $ts = date('Ymd_His');
    $filename = "perpus_backup_{$ts}.sql";
    $filepath = $folder_backup . '/' . $filename;

    // Cari lokasi mysqldump
    $kandidat = [
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        'D:\\Aplikasi\\xampp\\mysql\\bin\\mysqldump.exe',
        'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump',
    ];
    $mysqldump = 'mysqldump';
    foreach ($kandidat as $k) {
        if (file_exists($k)) {
            $mysqldump = $k;
            break;
        }
    }

    $cmd = "\"$mysqldump\" -h $DB_HOST -u $DB_USER " . ($DB_PASS ? "-p$DB_PASS " : '')
         . "$DB_NAME > \"$filepath\" 2>&1";
    exec($cmd, $output, $return);

    if ($return === 0 && file_exists($filepath) && filesize($filepath) > 0) {
        $size = round(filesize($filepath) / 1024, 2);
        $pesan = "Backup berhasil! File: $filename ($size KB)";
        $tipe = 'success';
    } else {
        $pesan = "Backup gagal! Coba cara manual di bawah.";
        $tipe = 'error';
        // Hapus file kosong jika ada
        if (file_exists($filepath)) @unlink($filepath);
    }
}

// Hapus backup lama (>30 hari)
$files = glob($folder_backup . '/*.sql');
$dihapus = 0;
foreach ($files as $f) {
    if (filemtime($f) < time() - 30 * 86400) {
        @unlink($f);
        $dihapus++;
    }
}

// Refresh daftar setelah penghapusan
$files = glob($folder_backup . '/*.sql');

// Daftar backup
$daftar = [];
foreach ($files as $f) {
    if (file_exists($f)) {
        $daftar[] = [
            'nama' => basename($f),
            'ukuran' => round(filesize($f) / 1024, 2),
            'tanggal' => date('d-m-Y H:i', filemtime($f)),
            'file' => $f,
        ];
    }
}
usort($daftar, fn($a, $b) => strcmp($b['nama'], $a['nama']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Backup Database</title>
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
    <a href="index.php">Beranda</a>
    <a href="buku.php">Data Buku</a>
    <a href="pinjam.php">Peminjaman</a>
    <a href="kembali.php">Pengembalian</a>
    <a href="laporan.php">Laporan</a>
    <a href="backup.php" class="active">Backup</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a href="users.php">Users</a>
    <?php endif; ?>
</nav>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <h2>Backup Database</h2>

    <div class="form-box">
        <p style="margin-top:0;">
            <strong>Penting:</strong> Backup rutin mencegah kehilangan data.
            Lakukan minimal <strong>1x seminggu</strong>.
        </p>

        <a href="backup.php?backup=1" class="btn btn-success btn-lg"
           onclick="return confirm('Buat backup sekarang?')">
           Buat Backup Sekarang
        </a>

        <?php if ($dihapus > 0): ?>
            <p style="color:#64748b; font-size:0.9rem;">
                <?= $dihapus ?> backup lama (>30 hari) otomatis dihapus.
            </p>
        <?php endif; ?>

        <details style="margin-top:20px;">
            <summary style="cursor:pointer; font-weight:600; color:#2563eb;">
                Backup Manual (jika tombol gagal)
            </summary>
            <div style="margin-top:15px; padding:15px; background:#f8fafc; border-radius:6px;">
                <ol style="margin:0; padding-left:20px; line-height:1.8;">
                    <li>Buka <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>
                    <li>Pilih database <strong>perpustakaan_desa</strong></li>
                    <li>Klik tab <strong>Export</strong></li>
                    <li>Klik <strong>Go/Kirim</strong> (format SQL default)</li>
                    <li>Simpan file .sql yang terunduh ke flashdisk</li>
                </ol>
            </div>
        </details>
    </div>

    <h2>Riwayat Backup (<?= count($daftar) ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>Nama File</th>
                <th class="text-center">Ukuran</th>
                <th class="text-center">Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $d): ?>
            <tr>
                <td><code><?= htmlspecialchars($d['nama']) ?></code></td>
                <td class="text-center"><?= $d['ukuran'] ?> KB</td>
                <td class="text-center"><?= $d['tanggal'] ?></td>
                <td>
                    <a href="download_backup.php?file=<?= urlencode($d['nama']) ?>"
                       class="btn btn-primary btn-sm">Download</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($daftar)): ?>
            <tr><td colspan="4" class="text-center">Belum ada backup</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <p style="margin-top:20px; color:#64748b; font-style:italic; font-size:0.9rem;">
        Folder backup: <code>perpustakaan/backup/</code> —
        Backup &gt;30 hari otomatis dihapus untuk hemat ruang.
    </p>
</main>
</body>
</html>