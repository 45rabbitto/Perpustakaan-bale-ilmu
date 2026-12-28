<?php
require 'config.php';

// Cek apakah sudah ada user
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$total = $stmt->fetchColumn();

if ($total > 0) {
    die("<h1>Admin Sudah Ada!</h1>
         <p>Sudah ada $total user terdaftar. Hapus file install_admin.php setelah selesai untuk keamanan.</p>
         <p><a href='login.php'>Ke Halaman Login →</a></p>");
}

$pesan = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $nama = trim($_POST['nama'] ?? '');

    if (!$username || !$password || !$nama) {
        $pesan = "Semua field wajib diisi!";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter!";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Password dan konfirmasi tidak sama!";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$username, $hash, $nama]);
        $sukses = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Setup Admin — Perpustakaan Desa</title>
<style>
    body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; padding: 40px; }
    .box { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
    h1 { color: #1e3a5f; margin-top: 0; }
    .info { background: #dbeafe; color: #1e40af; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; }
    .error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
    .success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
    label { display: block; font-weight: 600; margin-bottom: 5px; margin-top: 15px; }
    input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem; box-sizing: border-box; }
    button { background: #16a34a; color: white; border: none; padding: 12px 24px; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; margin-top: 20px; width: 100%; }
    button:hover { background: #15803d; }
    a { display: block; text-align: center; margin-top: 15px; color: #2563eb; }
    .warning { background: #fef3c7; color: #92400e; padding: 12px; border-radius: 6px; margin-top: 20px; font-size: 0.9rem; }
</style>
</head>
<body>
<div class="box">
    <h1>Setup Admin Pertama</h1>
    <div class="info">Buat akun admin pertama untuk aplikasi ini.</div>

    <?php if ($sukses): ?>
        <div class="success">
            <strong>Admin berhasil dibuat!</strong><br>
            Silakan login dengan akun baru Anda.
        </div>
        <a href="login.php" style="background: #16a34a; color: white; padding: 12px; border-radius: 6px; text-decoration: none; font-weight: bold;">🔐 Ke Halaman Login →</a>
        <div class="warning">
            <strong>PENTING:</strong> Hapus file <code>install_admin.php</code> sekarang untuk keamanan!
        </div>
    <?php else: ?>
        <?php if ($pesan): ?>
            <div class="error"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>
        <form method="POST">
            <label>Nama Lengkap *</label>
            <input type="text" name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
            <label>Username *</label>
            <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            <label>Password (min 6 karakter) *</label>
            <input type="password" name="password" required minlength="6">
            <label>Konfirmasi Password *</label>
            <input type="password" name="konfirmasi" required minlength="6">
            <button type="submit">Buat Admin</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>