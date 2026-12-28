<?php
$target = $_GET['target'] ?? 'pinjam';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scanner Barcode</title>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<style>
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f8fafc;
        margin: 0;
        color: #1e293b;
    }
    header {
        background: linear-gradient(135deg, #1e3a8a, #2563eb);
        color: white;
        padding: 18px 24px;
    }
    header h1 {
        margin: 0;
        font-size: 1.3rem;
    }
    main {
        padding: 24px;
        max-width: 600px;
        margin: 0 auto;
    }
    .info {
        background: #dbeafe;
        color: #1e40af;
        padding: 14px 18px;
        border-radius: 8px;
        border-left: 4px solid #2563eb;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    #reader {
        width: 100%;
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .hasil {
        background: #16a34a;
        color: white;
        padding: 16px;
        border-radius: 8px;
        text-align: center;
        font-size: 1.1rem;
        font-weight: bold;
        margin-top: 20px;
        display: none;
    }
    .btn-kembali {
        display: inline-block;
        margin-top: 16px;
        padding: 10px 20px;
        background: #64748b;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
    }
</style>
</head>
<body>
<header>
    <h1>Scanner Barcode</h1>
</header>

<main>
    <div class="info">
        Arahkan kamera ke barcode buku. Hasil scan akan otomatis masuk ke form
        <?= $target === 'kembali' ? 'pengembalian' : 'peminjaman' ?>.
    </div>

    <div id="reader"></div>
    <div id="hasil" class="hasil"></div>

    <a href="<?= $target === 'kembali' ? 'kembali.php' : 'pinjam.php' ?>" class="btn-kembali">
        Kembali ke Form
    </a>
</main>

<script>
const target = "<?= htmlspecialchars($target) ?>";
let sudahScan = false;

function onScanSuccess(decodedText) {
    if (sudahScan) return;
    sudahScan = true;

    const hasil = document.getElementById('hasil');
    hasil.style.display = 'block';
    hasil.textContent = 'Terbaca: ' + decodedText;

    setTimeout(() => {
        if (target === 'kembali') {
            window.location.href = 'kembali.php?barcode=' + encodeURIComponent(decodedText);
        } else {
            window.location.href = 'pinjam.php?barcode=' + encodeURIComponent(decodedText);
        }
    }, 1200);
}

function onScanError(error) {
    // abaikan error kecil saat frame belum fokus
}

const config = {
    fps: 10,
    qrbox: { width: 250, height: 150 },
    aspectRatio: 1.0
};

const scanner = new Html5QrcodeScanner("reader", config, false);
scanner.render(onScanSuccess, onScanError);
</script>
</body>
</html>