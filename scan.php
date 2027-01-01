<?php
require 'auth.php';
require 'config.php';

$target = $_GET['target'] ?? 'pinjam';
$judul = $target === 'kembali' ? 'Pengembalian Buku' : 'Peminjaman Buku';
$kembali_url = $target === 'kembali' ? 'kembali.php' : 'pinjam.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scanner Barcode - Perpustakaan Bale Ilmu</title>
<link rel="stylesheet" href="assets/style.css">
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<style>
    .scan-wrapper {
        max-width: 520px;
        margin: 0 auto;
    }
    .scan-header {
        text-align: center;
        margin-bottom: 20px;
    }
    .scan-header h2 {
        margin: 0 0 6px;
        font-size: 1.2rem;
        color: var(--text);
    }
    .scan-header p {
        color: var(--text-muted);
        font-size: 0.88rem;
        margin: 0;
    }
    .scan-frame {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 12px;
        box-shadow: var(--shadow-sm);
        margin-bottom: 16px;
    }
    #reader {
        width: 100%;
        border-radius: var(--radius-sm);
        overflow: hidden;
        background: #000;
    }
    #reader video {
        border-radius: var(--radius-sm) !important;
    }
    #reader button {
        background: var(--primary) !important;
        color: white !important;
        border: none !important;
        border-radius: var(--radius-sm) !important;
        padding: 10px 20px !important;
        font-family: inherit !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        font-size: 0.9rem !important;
        margin: 8px !important;
    }
    #reader button:hover {
        background: var(--primary-dark) !important;
    }
    #reader select {
        padding: 8px 12px !important;
        border-radius: var(--radius-sm) !important;
        border: 1px solid var(--border) !important;
        font-family: inherit !important;
        margin: 8px !important;
    }
    #reader a {
        color: var(--primary) !important;
        text-decoration: none !important;
        font-weight: 600 !important;
        margin: 8px !important;
    }
    .status-box {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 16px;
        text-align: center;
        margin-bottom: 14px;
        transition: all 0.2s;
    }
    .status-box.waiting {
        border-color: var(--border);
    }
    .status-box.success {
        background: var(--success-soft);
        border-color: #cfe7d8;
        color: #2c6e4a;
    }
    .status-box .status-label {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
        font-weight: 600;
        margin-bottom: 6px;
    }
    .status-box .status-value {
        font-size: 1.1rem;
        font-weight: 700;
        font-family: 'Consolas', monospace;
    }
    .status-box.waiting .status-value {
        color: var(--text-muted);
        font-weight: 500;
    }
    .action-row {
        display: flex;
        gap: 10px;
        justify-content: center;
    }
    .action-row .btn {
        flex: 1;
        justify-content: center;
    }
    .tips {
        background: var(--primary-soft);
        border: 1px solid #d6dcfb;
        color: var(--primary-dark);
        padding: 12px 16px;
        border-radius: var(--radius-sm);
        font-size: 0.82rem;
        margin-top: 14px;
        line-height: 1.5;
    }
</style>
</head>
<body>
<header>
    <h1>Perpustakaan Bale Ilmu</h1>
    <div class="user-info">
        Scanner Barcode
    </div>
</header>
<?php include 'navbar.php'; ?>

<main>
    <div class="scan-wrapper">
        <div class="scan-header">
            <h2>Scan Barcode</h2>
            <p>Arahkan kamera ke barcode buku untuk <?= strtolower($judul) ?></p>
        </div>

        <div class="scan-frame">
            <div id="reader"></div>
        </div>

        <div class="status-box waiting" id="status-box">
            <div class="status-label">Status</div>
            <div class="status-value" id="status-value">Menunggu scan...</div>
        </div>

        <div class="action-row">
            <a href="<?= $kembali_url ?>" class="btn btn-warning">Kembali ke Form</a>
        </div>

        <div class="tips">
            <strong>Tips agar cepat terbaca:</strong>
            dekatkan kamera ke barcode, pastikan cahaya cukup, dan barcode berada di dalam kotak panduan. Jika sulit terbaca, cetak ulang label lebih besar.
        </div>
    </div>
</main>

<script>
const target = "<?= htmlspecialchars($target) ?>";
const kembaliUrl = "<?= $kembali_url ?>";
let sudahScan = false;

function onScanSuccess(decodedText) {
    if (sudahScan) return;
    sudahScan = true;

    // Ubah tampilan status
    const box = document.getElementById('status-box');
    box.classList.remove('waiting');
    box.classList.add('success');
    document.getElementById('status-value').textContent = decodedText;

    // Hentikan scanner
    scanner.clear().catch(() => {});

    // Redirect ke form
    setTimeout(() => {
        window.location.href = kembaliUrl + '?barcode=' + encodeURIComponent(decodedText);
    }, 1000);
}

function onScanError(error) {
    // Pesan error normal terjadi tiap frame, abaikan
}

const config = {
    fps: 10,
    qrbox: { width: 280, height: 180 },
    aspectRatio: 1.0,
    rememberLastUsedCamera: true
};

const scanner = new Html5QrcodeScanner("reader", config, false);
scanner.render(onScanSuccess, onScanError);
</script>
</body>
</html>