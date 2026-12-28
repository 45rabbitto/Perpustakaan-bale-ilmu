<?php
require 'auth.php';
require 'config.php';

// Hanya admin yang boleh akses
if ($user['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$pesan = '';
$tipe = '';

// Hapus user
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id === $user['id']) {
        $pesan = "Tidak bisa menghapus akun sendiri!";
        $tipe = 'error';
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $pesan = "User berhasil dihapus!";
        $tipe = 'success';
    }
}

// Tambah / Edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $role = $_POST['role'] ?? 'petugas';
    $password = $_POST['password'] ?? '';

    if (!$username || !$nama) {
        $pesan = "Username dan nama wajib diisi!";
        $tipe = 'error';
    } else {
        try {
            if ($id) {
                // UPDATE
                if ($password) {
                    if (strlen($password) < 6) {
                        $pesan = "Password minimal 6 karakter!";
                        $tipe = 'error';
                    } else {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, role=?, password=? WHERE id=?")
                            ->execute([$username, $nama, $role, $hash, $id]);
                        $pesan = "User diperbarui!";
                        $tipe = 'success';
                    }
                } else {
                    $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id=?")
                        ->execute([$username, $nama, $role, $id]);
                    $pesan = "User diperbarui!";
                    $tipe = 'success';
                }
            } else {
                // INSERT
                if (strlen($password) < 6) {
                    $pesan = "Password minimal 6 karakter!";
                    $tipe = 'error';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?,?,?,?)")
                        ->execute([$username, $hash, $nama, $role]);
                    $pesan = "User baru ditambahkan!";
                    $tipe = 'success';
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $pesan = "Username '$username' sudah dipakai!";
                $tipe = 'error';
            } else {
                $pesan = "Error: " . $e->getMessage();
                $tipe = 'error';
            }
        }
    }
}

// Ambil data edit
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

$users = $pdo->query("SELECT * FROM users ORDER BY role, username")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User</title>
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
    <a href="laporan.php">Laporan</a>
    <a href="users.php" class="active">Users</a>
    <a href="backup.php" class="active">Backup</a>
</nav>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <h2><?= $edit ? ' Edit User' : 'Tambah User' ?></h2>
    <form method="POST" class="form-box">
        <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? '') ?>">
        <div class="form-row">
            <label>Nama Lengkap *</label>
            <input type="text" name="nama" required value="<?= htmlspecialchars($edit['nama_lengkap'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Username *</label>
            <input type="text" name="username" required value="<?= htmlspecialchars($edit['username'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label>Role</label>
            <select name="role">
                <option value="petugas" <?= ($edit['role'] ?? '') === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                <option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>
        <div class="form-row">
            <label><?= $edit ? 'Password (kosongkan jika tidak diubah)' : 'Password *' ?></label>
            <input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="6"
                   placeholder="<?= $edit ? 'Biarkan kosong jika tidak ganti' : 'Min 6 karakter' ?>">
        </div>
        <div style="text-align:right; margin-top:15px;">
            <?php if ($edit): ?>
                <a href="users.php" class="btn btn-warning">Batal</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-success btn-lg">Simpan</button>
        </div>
    </form>

    <h2>Daftar User (<?= count($users) ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>Nama Lengkap</th>
                <th>Username</th>
                <th>Role</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?>
                        <span style="background:#2563eb; color:white; padding:3px 10px; border-radius:12px; font-size:0.85rem;"> Admin</span>
                    <?php else: ?>
                        <span style="background:#64748b; color:white; padding:3px 10px; border-radius:12px; font-size:0.85rem;"> Petugas</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d-m-Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <a href="users.php?edit=<?= $u['id'] ?>" class="btn btn-warning">edit</a>
                    <?php if ($u['id'] !== $user['id']): ?>
                        <a href="users.php?hapus=<?= $u['id'] ?>" class="btn btn-danger"
                           onclick="return confirm('Hapus user ini?')"></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top:20px; color:#64748b; font-style:italic;">
        *Hanya <strong>Admin</strong> yang bisa mengelola user.
    </p>
</main>
</body>
</html>