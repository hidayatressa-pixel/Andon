<?php
/**
 * Settings Page - Management Data Line (CRUD)
 * Tambah dan Hapus Production Line
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// Validasi session (bisa ditambahkan admin-only check di masa depan)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php', true, 302);
    exit;
}

$db = Database::getInstance();
$lines = [];
$message = '';
$message_type = '';

// Get all lines
if ($db->isConnected()) {
    $lines = $db->query("SELECT id, line_name, is_active FROM lines ORDER BY line_name ASC");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if ($action === 'add_line') {
        $line_name = isset($_POST['line_name']) ? trim($_POST['line_name']) : '';

        // Validasi
        $errors = [];
        if (empty($line_name)) {
            $errors[] = 'Nama line harus diisi';
        } elseif (strlen($line_name) < 3 || strlen($line_name) > 100) {
            $errors[] = 'Nama line harus 3-100 karakter';
        } elseif (strlen($line_name) > 100) {
            $errors[] = 'Nama line terlalu panjang';
        }

        if (!empty($errors)) {
            $message = implode('. ', $errors);
            $message_type = 'error';
        } else {
            if ($db->isConnected()) {
                $result = $db->execute(
                    "INSERT INTO lines (line_name, is_active) VALUES (?, 1)",
                    [$line_name]
                );

                if ($result) {
                    $message = "Line '$line_name' berhasil ditambahkan";
                    $message_type = 'success';
                    // Refresh lines
                    $lines = $db->query("SELECT id, line_name, is_active FROM lines ORDER BY line_name ASC");
                } else {
                    $message = 'Gagal menambahkan line. Mungkin nama sudah ada.';
                    $message_type = 'error';
                }
            }
        }
    } elseif ($action === 'delete_line') {
        $line_id = isset($_POST['line_id']) ? (int)$_POST['line_id'] : 0;

        if ($line_id <= 0) {
            $message = 'ID line tidak valid';
            $message_type = 'error';
        } else {
            if ($db->isConnected()) {
                // Soft delete: set is_active = 0
                $result = $db->execute(
                    "UPDATE lines SET is_active = 0 WHERE id = ?",
                    [$line_id]
                );

                if ($result) {
                    $message = 'Line berhasil dihapus';
                    $message_type = 'success';
                    // Refresh lines
                    $lines = $db->query("SELECT id, line_name, is_active FROM lines ORDER BY line_name ASC");
                } else {
                    $message = 'Gagal menghapus line';
                    $message_type = 'error';
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Line - Andon Digital</title>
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
        .container-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin: 30px 0;
        }
        .form-label {
            color: #003366;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            padding: 10px 15px;
        }
        .form-control:focus {
            border-color: #003366;
            box-shadow: none;
        }
        .btn-add {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-add:hover {
            background: #20c997;
        }
        .table-responsive {
            margin-top: 30px;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 3px;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .badge-active {
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        .badge-inactive {
            background: #6c757d;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1 style="margin: 0;"><i class="fas fa-cog"></i> Kelola Production Line</h1>
        </div>
    </div>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo ($message_type === 'error') ? 'danger' : 'success'; ?> alert-dismissible fade show mt-3">
                <i class="fas fa-<?php echo ($message_type === 'error') ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add Line Form -->
        <div class="container-section">
            <h4 style="color: #003366; margin-bottom: 20px;">
                <i class="fas fa-plus-circle"></i> Tambah Production Line Baru
            </h4>

            <form method="POST" action="settings.php">
                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label">Nama Line</label>
                        <input type="text" class="form-control" name="line_name" 
                               placeholder="Contoh: ULM 1, Assembly Line A, dll" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <input type="hidden" name="action" value="add_line">
                        <button type="submit" class="btn-add w-100">
                            <i class="fas fa-plus"></i> Tambah Line
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lines List -->
        <div class="container-section">
            <h4 style="color: #003366; margin-bottom: 20px;">
                <i class="fas fa-list"></i> Daftar Production Line
            </h4>

            <?php if (!empty($lines)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background: #f0f0f0;">
                            <tr>
                                <th style="width: 5%;">No.</th>
                                <th style="width: 60%;">Nama Line</th>
                                <th style="width: 15%;">Status</th>
                                <th style="width: 20%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($lines as $line): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($line['line_name']); ?></td>
                                    <td>
                                        <span class="<?php echo $line['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $line['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($line['is_active']): ?>
                                            <form method="POST" action="settings.php" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_line">
                                                <input type="hidden" name="line_id" value="<?php echo $line['id']; ?>">
                                                <button type="submit" class="btn-delete" 
                                                        onclick="return confirm('Yakin ingin menghapus line ini?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 12px;">Sudah dihapus</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; color: #999; padding: 40px;">
                    <p><i class="fas fa-info-circle"></i> Belum ada production line</p>
                </div>
            <?php endif; ?>
        </div>

        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
