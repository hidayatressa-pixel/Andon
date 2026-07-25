<?php
/**
 * Scan Barcode Page
 * Placeholder untuk scanning barcode (simulasi)
 * Setelah simulasi berhasil, redirect ke detail.php
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// Validasi session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php', true, 302);
    exit;
}

// Validasi parameter id
$log_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($log_id <= 0) {
    header('Location: dashboard.php', true, 302);
    exit;
}

$db = Database::getInstance();

// Validasi bahwa log_id ini milik user yang sedang login
if ($db->isConnected()) {
    $log = $db->queryOne(
        "SELECT id, operator_id FROM andon_logs WHERE id = ? LIMIT 1",
        [$log_id]
    );

    if (!$log || $log['operator_id'] !== $_SESSION['operator_id']) {
        http_response_code(403);
        exit('Akses Terlarang');
    }
} else {
    header('Location: dashboard.php', true, 302);
    exit;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Barcode - Andon Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f5f5;
        }
        .header {
            background: #003366;
            color: white;
            padding: 20px 0;
        }
        .scan-container {
            background: white;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin: 30px 0;
        }
        .scan-box {
            border: 3px dashed #003366;
            border-radius: 10px;
            padding: 60px 40px;
            margin: 30px 0;
            background: #f9f9f9;
        }
        .scan-icon {
            font-size: 80px;
            color: #003366;
            margin-bottom: 20px;
        }
        .btn-simulate {
            background: #28a745;
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 18px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            min-width: 200px;
        }
        .btn-simulate:hover {
            background: #20c997;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1 style="margin: 0;"><i class="fas fa-qrcode"></i> Scan Barcode</h1>
        </div>
    </div>

    <div class="container">
        <div class="scan-container">
            <h2>Tempat Kamera Akan Ditampilkan Di Sini</h2>
            
            <div class="scan-box">
                <div class="scan-icon">
                    <i class="fas fa-camera"></i>
                </div>
                <h3>Silakan Arahkan Barcode</h3>
                <p style="color: #666;">Barcode akan terdeteksi secara otomatis</p>
            </div>

            <p style="color: #666; font-size: 14px; margin: 20px 0;">
                <i class="fas fa-info-circle"></i> Ini adalah simulasi. Dalam implementasi real, akan menggunakan WebRTC atau library barcode reader.
            </p>

            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <form method="GET" action="detail.php" style="display: inline;">
                    <input type="hidden" name="id" value="<?php echo $log_id; ?>">
                    <button type="submit" class="btn-simulate">
                        <i class="fas fa-check"></i> SIMULASI SCAN BERHASIL
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
