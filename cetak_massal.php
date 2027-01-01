<?php
require 'auth.php';
require 'config.php';

$barcodes = $_POST['pilih'] ?? [];
if (empty($barcodes)) {
    die("Tidak ada buku yang dipilih.");
}

$placeholders = implode(',', array_fill(0, count($barcodes), '?'));
$stmt = $pdo->prepare("SELECT * FROM buku WHERE barcode IN ($placeholders) ORDER BY judul");
$stmt->execute($barcodes);
$buku = $stmt->fetchAll();

if (empty($buku)) {
    die("Buku tidak ditemukan.");
}

// Pastikan semua barcode punya file PNG
foreach ($buku as $b) {
    $img = __DIR__ . "/barcodes/{$b['barcode']}.png";
    if (!file_exists($img)) {
        generate_barcode_png($b['barcode'], $img);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Label Massal</title>
<style>
    @page { size: A4; margin: 10mm; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        padding: 20px;
        background: #f8fafc;
        margin: 0;
    }
    .no-print {
        text-align: center;
        margin-bottom: 20px;
    }
    .no-print button {
        padding: 12px 24px;
        background: #4b6bfb;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        margin-right: 8px;
        font-family: inherit;
    }
    .no-print button:hover { background: #3b56d4; }
    .no-print a {
        padding: 12px 24px;
        background: #64748b;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
        display: inline-block;
    }
    .grid-label {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8mm;
        max-width: 200mm;
        margin: 0 auto;
    }
    .label {
        border: 1.5px solid #000;
        padding: 12px;
        width: 90mm;
        height: 50mm;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: white;
        box-sizing: border-box;
        page-break-inside: avoid;
    }
    .judul { font-size: 13px; font-weight: bold; line-height: 1.3; color: #000; }
    .pengarang { font-size: 11px; color: #333; margin-top: 3px; }
    .kategori { font-size: 10px; color: #666; margin-top: 2px; }
    .barcode-img { text-align: center; margin-top: 4px; }
    .barcode-img img { max-width: 100%; height: auto; }
    .kode { font-size: 10px; text-align: center; color: #000; margin-top: 2px; font-family: monospace; }
    @media print {
        body { padding: 0; background: white; }
        .no-print { display: none; }
        .grid-label { gap: 6mm; }
    }
</style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()">Cetak Semua Label (<?= count($buku) ?>)</button>
    <a href="buku.php">Kembali</a>
</div>

<div class="grid-label">
    <?php foreach ($buku as $b): ?>
        <div class="label">
            <div>
                <div class="judul"><?= htmlspecialchars($b['judul']) ?></div>
                <div class="pengarang">Pengarang: <?= htmlspecialchars($b['pengarang'] ?? '-') ?></div>
                <div class="kategori">Kategori: <?= htmlspecialchars($b['kategori'] ?? '-') ?></div>
            </div>
            <div class="barcode-img">
                <img src="barcodes/<?= htmlspecialchars($b['barcode']) ?>.png?t=<?= time() ?>" alt="Barcode">
            </div>
            <div class="kode"><?= htmlspecialchars($b['barcode']) ?></div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>