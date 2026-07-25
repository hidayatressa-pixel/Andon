<?php
/**
 * Detail Problem Form
 * Input: Phenomena, Cause, Countermeasure
 * Save dan update status ke RESOLVED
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
$log_data = null;
$message = '';
$message_type = '';

// Validasi bahwa log_id ini milik user yang sedang login
if ($db->isConnected()) {
    $log_data = $db->queryOne(
        "SELECT id, operator_id, line, shift, call_type, phenomena, cause, countermeasure 
         FROM andon_logs WHERE id = ? LIMIT 1",
        [$log_id]
    );

    if (!$log_data || $log_data['operator_id'] !== $_SESSION['operator_id']) {
        http_response_code(403);
        exit('Akses Terlarang');
    }
} else {
    header('Location: dashboard.php', true, 302);
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phenomena = isset($_POST['phenomena']) ? trim($_POST['phenomena']) : '';
    $cause = isset($_POST['cause']) ? trim($_POST['cause']) : '';
    $countermeasure = isset($_POST['countermeasure']) ? trim($_POST['countermeasure']) : '';

    // Validasi input (optional tapi minimal 10 character untuk kualitas)
    $errors = [];
    if (empty($phenomena)) {
        $errors[] = 'Deskripsi fenomena harus diisi';
    } elseif (strlen($phenomena) < 10) {
        $errors[] = 'Fenomena minimal 10 karakter';
    }

    if (empty($cause)) {
        $errors[] = 'Analisa penyebab harus diisi';
    } elseif (strlen($cause) < 10) {
        $errors[] = 'Penyebab minimal 10 karakter';
    }

    if (empty($countermeasure)) {
        $errors[] = 'Tindakan perbaikan harus diisi';
    } elseif (strlen($countermeasure) < 10) {
        $errors[] = 'Tindakan perbaikan minimal 10 karakter';
    }

    if (!empty($errors)) {
        $message = implode('. ', $errors);
        $message_type = 'error';
    } else {
        // Update database
        if ($db->isConnected()) {
            $result = $db->execute(
                "UPDATE andon_logs 
                 SET phenomena = ?, cause = ?, countermeasure = ?, status = 'RESOLVED', updated_at = NOW() 
                 WHERE id = ? AND operator_id = ?",
                [$phenomena, $cause, $countermeasure, $log_id, $_SESSION['operator_id']]
            );

            if ($result) {
                $message = 'Detail masalah berhasil disimpan. Redirect ke dashboard...';
                $message_type = 'success';

                // Redirect setelah 2 detik
                echo '<script>
                    setTimeout(function() {
                        window.location.href = "dashboard.php";
                    }, 2000);
                </script>';
            } else {
                $message = 'Gagal menyimpan data. Silakan coba lagi.';
                $message_type = 'error';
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
    <title>Detail Problem - Andon Digital</title>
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
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin: 30px 0;
        }
        .form-label {
            color: #003366;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .form-control, .form-textarea {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            padding: 12px;
            font-size: 14px;
        }
        .form-control:focus, .form-textarea:focus {
            border-color: #003366;
            box-shadow: none;
        }
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        .btn-save {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            min-height: 48px;
        }
        .btn-save:hover {
            background: #20c997;
        }
        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-cancel:hover {
            background: #5a6268;
        }
        .info-section {
            background: #f0f7ff;
            border-left: 4px solid #003366;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1 style="margin: 0;"><i class="fas fa-file-alt"></i> Input Detail Masalah</h1>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo ($message_type === 'error') ? 'danger' : 'success'; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="info-section">
                <strong>Informasi Andon</strong>
                <div style="display: flex; gap: 30px; margin-top: 10px; flex-wrap: wrap;">
                    <div>
                        <span style="color: #666; font-size: 12px;">Line</span>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($log_data['line'] ?? ''); ?></div>
                    </div>
                    <div>
                        <span style="color: #666; font-size: 12px;">Shift</span>
                        <div style="font-weight: 600;">Shift <?php echo htmlspecialchars($log_data['shift'] ?? ''); ?></div>
                    </div>
                    <div>
                        <span style="color: #666; font-size: 12px;">Jenis Call</span>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($log_data['call_type'] ?? ''); ?></div>
                    </div>
                </div>
            </div>

            <form method="POST" action="detail.php?id=<?php echo $log_id; ?>">
                <div class="form-group mb-3">
                    <label class="form-label">Deskripsi Fenomena</label>
                    <textarea class="form-control form-textarea" name="phenomena" placeholder="Jelaskan fenomena/masalah yang terjadi..." required><?php echo htmlspecialchars($log_data['phenomena'] ?? ''); ?></textarea>
                    <small class="text-muted">Minimal 10 karakter</small>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Analisa Penyebab</label>
                    <textarea class="form-control form-textarea" name="cause" placeholder="Analisa akar penyebab masalah..." required><?php echo htmlspecialchars($log_data['cause'] ?? ''); ?></textarea>
                    <small class="text-muted">Minimal 10 karakter</small>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Tindakan Perbaikan</label>
                    <textarea class="form-control form-textarea" name="countermeasure" placeholder="Tindakan / Solusi yang dilakukan..." required><?php echo htmlspecialchars($log_data['countermeasure'] ?? ''); ?></textarea>
                    <small class="text-muted">Minimal 10 karakter</small>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Simpan & Selesai
                    </button>
                    <a href="dashboard.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
