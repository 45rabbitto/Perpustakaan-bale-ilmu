<?php
session_start();
require 'config.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = "Username dan password wajib diisi!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'nama_lengkap' => $user['nama_lengkap'],
                'role' => $user['role'],
            ];
            header('Location: index.php');
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= $NAMA_APLIKASI ?></title>
<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background: linear-gradient(135deg, #1e3a5f, #2563eb);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
    }
    .login-box {
        background: white;
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        width: 90%;
        max-width: 400px;
    }
    .login-box h1 {
        color: #1e3a5f;
        text-align: center;
        margin: 0 0 10px;
        font-size: 1.8rem;
    }
    .login-box p.subtitle {
        text-align: center;
        color: #64748b;
        margin: 0 0 30px;
        font-size: 0.9rem;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 6px;
        font-size: 0.95rem;
    }
    .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 1rem;
        box-sizing: border-box;
    }
    .form-group input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
    }
    .btn-login {
        width: 100%;
        padding: 14px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 1.05rem;
        font-weight: bold;
        cursor: pointer;
        transition: background 0.2s;
    }
    .btn-login:hover {
        background: #1e3a5f;
    }
    .error {
        background: #fee2e2;
        color: #991b1b;
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 20px;
        border-left: 4px solid #dc2626;
        font-size: 0.9rem;
    }
    .info {
        text-align: center;
        margin-top: 20px;
        font-size: 0.85rem;
        color: #64748b;
    }
</style>
</head>
<body>
<div class="login-box">
    <h1><?= $NAMA_APLIKASI ?></h1>
    <p class="subtitle">Silakan login untuk melanjutkan</p>

    <?php if ($error): ?>
        <div class="error"> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autofocus
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn-login">Masuk</button>
    </form>

    <div class="info">
        *Lupa password? Hubungi admin desa.
    </div>
</div>
</body>
</html>