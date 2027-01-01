<?php
require 'auth.php';
require 'config.php';
cek_csrf();

$pesan = '';
$tipe = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_csv'])) {
    $file = $_FILES['file_csv']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['file_csv']['name'], PATHINFO_EXTENSION));
    $ukuran = $_FILES['file_csv']['size'];

    if ($ext !== 'csv') {
        $pesan = "File harus berformat CSV.";
        $tipe = 'error';
    } elseif ($ukuran > 10 * 1024 * 1024) {
        $pesan = "Ukuran file maksimal 2MB.";
        $tipe = 'error';
    } elseif (!is_uploaded_file($file)) {
        $pesan = "Upload gagal.";
        $tipe = 'error';
    } else {
        $handle = fopen($file, 'r');
        if (!$handle) {
            $pesan = "Tidak bisa membaca file.";
            $tipe = 'error';
        } else {
            $berhasil = 0;
            $gagal = 0;
            $baris = 0;

            // Deteksi delimiter (koma atau titik koma)
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';

            // Baca header
            $header = fgetcsv($handle, 0, $delimiter);
            $headerDikenali = false;
            if ($header && stripos($header[0] ?? '', 'judul') !== false) {
                $headerDikenali = true;
            }
            if (!$headerDikenali) {
                rewind($handle);
            }

            // Helper: konversi encoding jika perlu
            $konversi = function($str) {
                if ($str === null) return '';
                $str = trim($str);
                // Jika bukan UTF-8 valid, coba convert dari Windows-1252
                if (!mb_check_encoding($str, 'UTF-8')) {
                    $str = mb_convert_encoding($str, 'UTF-8', 'Windows-1252');
                }
                return $str;
            };

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $baris++;

                // Skip baris kosong
                if (count($row) === 1 && trim($row[0] ?? '') === '') {
                    continue;
                }

                $judul = $konversi($row[0] ?? '');
                $pengarang = $konversi($row[1] ?? '');
                $penerbit = $konversi($row[2] ?? '');
                $tahun = $konversi($row[3] ?? '');
                $kategori = $konversi($row[4] ?? '');
                $stok = (int)($row[5] ?? 1);

                if (!$judul) { $gagal++; continue; }
                if ($stok < 1) $stok = 1;

                // Validasi tahun jika diisi
                if ($tahun !== '' && (!is_numeric($tahun) || (int)$tahun < 1000 || (int)$tahun > 2100)) {
                    $tahun = '';
                }

                try {
                    $barcode = buat_barcode_otomatis();
                    $stmt = $pdo->prepare("INSERT INTO buku (barcode, judul, pengarang, penerbit, tahun, kategori, stok, tersedia, tanggal_masuk) VALUES (?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([
                        $barcode,
                        $judul,
                        $pengarang ?: null,
                        $penerbit ?: null,
                        $tahun !== '' ? (int)$tahun : null,
                        $kategori ?: null,
                        $stok,
                        $stok,
                        date('Y-m-d')
                    ]);
                    generate_barcode_png($barcode, __DIR__ . "/barcodes/$barcode.png");
                    $berhasil++;
                } catch (Exception $e) {
                    $gagal++;
                }

                // Jeda kecil agar barcode tidak bentrok
                usleep(1000);
            }

            fclose($handle);
            $pesan = "Import selesai: $berhasil berhasil, $gagal gagal dari $baris baris.";
            $tipe = $berhasil > 0 ? 'success' : 'error';
        }
    }
}

$DAFTAR_KATEGORI = $DAFTAR_KATEGORI ?? [
    'Fiksi', 'Non-Fiksi', 'Novel', 'Cerpen', 'Puisi',
    'Agama', 'Pelajaran', 'Sejarah', 'Biografi',
    'Anak-Anak', 'Komik', 'Referensi', 'Lainnya'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import CSV</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header>
    <h1>Perpustakaan Bale Ilmu</h1>
    <div class="user-info">
        <?= htmlspecialchars($user['nama_lengkap'] ?? $user['username']) ?>
        (<?= $user['role'] ?>)
        <a href="logout.php" class="logout" onclick="return confirm('Yakin keluar?')">Logout</a>
    </div>
</header>
<?php include 'navbar.php'; ?>

<main>
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <h2>Import Buku dari CSV</h2>

    <div class="form-box">
        <p style="margin-top:0;">
            Format CSV: <code>judul,pengarang,penerbit,tahun,kategori,stok</code><br>
            Baris pertama boleh header, boleh langsung data. Barcode dibuat otomatis.
            Delimiter koma atau titik koma didukung. Ukuran file maksimal 2MB.
        </p>

        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-row">
                <label>File CSV *</label>
                <input type="file" name="file_csv" accept=".csv" required>
            </div>
            <div class="form-row">
                <label></label>
                <button type="submit" class="btn btn-success btn-lg">Import Sekarang</button>
            </div>
        </form>

        <details style="margin-top:20px;">
            <summary style="cursor:pointer; font-weight:600; color:#2563eb;">Contoh isi CSV</summary>
            <pre style="background:#f8fafc; padding:15px; border-radius:6px; overflow:auto; margin-top:10px;">judul,pengarang,penerbit,tahun,kategori,stok
Laskar Pelangi,Andrea Hirata,Bentang,2005,Novel,3
Bumi Manusia,Pramoedya Ananta Toer,Hasta Mitra,1980,Novel,2
Cantik Itu Luka,Eka Kurniawan,Grasindo,2002,Novel,1
Matematika Kelas 7,Kemendikbud,Kemendikbud,2020,Pelajaran,10</pre>
        </details>

        <details style="margin-top:10px;">
            <summary style="cursor:pointer; font-weight:600; color:#2563eb;">Kategori yang disarankan</summary>
            <p style="margin:10px 0 0; font-size:0.9rem;">
                <?= implode(', ', $DAFTAR_KATEGORI) ?>
            </p>
        </details>
    </div>

    <p style="color:#64748b; font-style:italic; font-size:0.9rem;">
        Setelah import, buka Data Buku untuk cetak label barcode.
    </p>
</main>
</body>
</html>