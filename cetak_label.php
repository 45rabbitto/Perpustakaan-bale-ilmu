<?php
require 'auth.php';
require 'config.php';

$barcode = $_GET['barcode'] ?? '';
if (!$barcode) {
    die("Barcode tidak ada.");
}

$stmt = $pdo->prepare("SELECT * FROM buku WHERE barcode = ?");
$stmt->execute([$barcode]);
$b = $stmt->fetch();
if (!$b) {
    die("Buku tidak ditemukan.");
}

$img_path = "barcodes/{$b['barcode']}.png";
if (!file_exists(__DIR__ . "/$img_path")) {
    generate_barcode_png($b['barcode'], __DIR__ . "/barcodes/{$b['barcode']}.png");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Label - <?= htmlspecialchars($b['judul']) ?></title>
<style>
    @page { size: A4; margin: 10mm; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        padding: 20px;
        background: #f8fafc;
    }
    .no-print {
        text-align: center;
        margin-bottom: 20px;
    }
    .no-print button {
        padding: 12px 24px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        margin-right: 8px;
    }
    .no-print button:hover { background: #1e40af; }
    .no-print a {
        padding: 12px 24px;
        background: #64748b;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
        display: inline-block;
    }
    .label {
        border: 2px solid #000;
        padding: 14px;
        width: 9cm;
        height: 5cm;
        margin: 10px auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: white;
        box-sizing: border-box;
    }
    .judul {
        font-size: 15px;
        font-weight: bold;
        line-height: 1.3;
        color: #000;
    }
    .pengarang {
        font-size: 12px;
        color: #333;
        margin-top: 4px;
    }
    .kategori {
        font-size: 11px;
        color: #666;
        margin-top: 2px;
    }
    .barcode-img {
        text-align: center;
        margin-top: 6px;
    }
    .barcode-img img {
        max-width: 100%;
        height: auto;
    }
    .kode {
        font-size: 11px;
        text-align: center;
        color: #000;
        margin-top: 4px;
        font-family: monospace;
    }
    @media print {
        body { padding: 0; background: white; }
        .no-print { display: none; }
        .label { margin: 0 auto; page-break-inside: avoid; }
    }
</style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()">Cetak Label</button>
    <a href="buku.php">Kembali</a>
</div>

<div class="label">
    <div>
        <div class="judul"><?= htmlspecialchars($b['judul']) ?></div>
        <div class="pengarang">Pengarang: <?= htmlspecialchars($b['pengarang'] ?? '-') ?></div>
        <div class="kategori">Kategori: <?= htmlspecialchars($b['kategori'] ?? '-') ?></div>
    </div>
    <div class="barcode-img">
        <?php if (file_exists($img_path)): ?>
            <img src="<?= $img_path ?>?t=<?= time() ?>" alt="Barcode">
        <?php else: ?>
            <em>Barcode belum di-generate</em>
        <?php endif; ?>
    </div>
    <div class="kode"><?= htmlspecialchars($b['barcode']) ?></div>
</div>

</body>
</html>