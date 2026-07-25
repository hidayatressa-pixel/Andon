<?php
/**
 * Login Page - Aplikasi Andon Digital
 * Autentikasi operator dengan Operator ID + Password (Hashed)
 * Validasi Line dan Shift dari database
 */

session_start();
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance();
$message = '';
$message_type = ''; // 'error' atau 'success'
$lines = [];

// Redirect jika sudah login
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: pages/dashboard.php', true, 302);
    exit;
}

// Get available lines untuk dropdown
if ($db->isConnected()) {
    $lines = $db->query("SELECT id, line_name FROM lines WHERE is_active = 1 ORDER BY line_name ASC");
}


// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operator_id = isset($_POST['operator_id']) ? trim($_POST['operator_id']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $line = isset($_POST['line']) ? trim($_POST['line']) : '';
    $shift = isset($_POST['shift']) ? trim($_POST['shift']) : '';

    // Validasi input
    $errors = [];
    if (empty($operator_id)) {
        $errors[] = 'Operator ID harus diisi';
    } elseif (strlen($operator_id) > 50) {
        $errors[] = 'Operator ID tidak valid';
    }

    if (empty($password)) {
        $errors[] = 'Password harus diisi';
    }

    if (empty($line)) {
        $errors[] = 'Line harus dipilih';
    } elseif (strlen($line) > 100) {
        $errors[] = 'Line tidak valid';
    }

    if (empty($shift)) {
        $errors[] = 'Shift harus dipilih';
    } elseif (!in_array($shift, ['1', '2', '3'])) {
        $errors[] = 'Shift tidak valid';
    }

    // Jika ada error validasi
    if (!empty($errors)) {
        $message = implode('. ', $errors);
        $message_type = 'error';
    } else {
        // Query user dari database
        if ($db->isConnected()) {
            $user = $db->queryOne(
                "SELECT id, operator_id, password, nama FROM users WHERE operator_id = ? LIMIT 1",
                [$operator_id]
            );

            if ($user && password_verify($password, $user['password'])) {
                // Validasi line ada di database
                $line_record = $db->queryOne(
                    "SELECT id, line_name FROM lines WHERE line_name = ? AND is_active = 1 LIMIT 1",
                    [$line]
                );

                if ($line_record) {
                    // Login sukses - set session
                    $_SESSION['logged_in'] = true;
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['operator_id'] = $user['operator_id'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['line'] = $line;
                    $_SESSION['shift'] = $shift;

                    // Redirect ke dashboard
                    header('Location: pages/dashboard.php', true, 302);
                    exit;
                } else {
                    $message = 'Line yang dipilih tidak valid atau tidak aktif';
                    $message_type = 'error';
                }
            } else {
                $message = 'Operator ID atau password salah';
                $message_type = 'error';
            }
        } else {
            $message = 'Koneksi database gagal. Hubungi administrator.';
            $message_type = 'error';
        }
    }
}

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Andon Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #003366 0%, #004488 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            padding: 40px;
            width: 100%;
            max-width: 450px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            color: #003366;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            color: #003366;
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            padding: 10px 15px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-control:focus {
            border-color: #003366;
            box-shadow: none;
            outline: none;
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            font-weight: 600;
            background: #003366;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            transition: background 0.3s;
            min-height: 48px;
        }
        .btn-login:hover {
            background: #002244;
        }
        .btn-login:active {
            transform: scale(0.98);
        }
        .alert {
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .demo-info {
            background: #f0f7ff;
            border-left: 4px solid #003366;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 13px;
            color: #333;
        }
        .demo-info strong {
            color: #003366;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-bell"></i> Andon Digital</h1>
            <p>Sistem Pelaporan Masalah Produksi</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo ($message_type === 'error') ? 'danger' : 'success'; ?> alert-dismissible fade show">
                <i class="fas fa-<?php echo ($message_type === 'error') ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label">Operator ID</label>
                <input type="text" class="form-control" name="operator_id" 
                       value="<?php echo htmlspecialchars($_POST['operator_id'] ?? ''); ?>" 
                       placeholder="Contoh: OP001" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" 
                       placeholder="Masukkan password" required>
            </div>

            <div class="form-group">
                <label class="form-label">Pilih Line</label>
                <select class="form-control" name="line" required>
                    <option value="">-- Pilih Line --</option>
                    <?php foreach ($lines as $line_opt): ?>
                        <option value="<?php echo htmlspecialchars($line_opt['line_name']); ?>" 
                            <?php echo (isset($_POST['line']) && $_POST['line'] === $line_opt['line_name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($line_opt['line_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Pilih Shift</label>
                <select class="form-control" name="shift" required>
                    <option value="">-- Pilih Shift --</option>
                    <option value="1" <?php echo (isset($_POST['shift']) && $_POST['shift'] === '1') ? 'selected' : ''; ?>>Shift 1 (06:00 - 14:00)</option>
                    <option value="2" <?php echo (isset($_POST['shift']) && $_POST['shift'] === '2') ? 'selected' : ''; ?>>Shift 2 (14:00 - 22:00)</option>
                    <option value="3" <?php echo (isset($_POST['shift']) && $_POST['shift'] === '3') ? 'selected' : ''; ?>>Shift 3 (22:00 - 06:00)</option>
                </select>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div class="demo-info">
            <strong>Demo Credentials:</strong><br>
            Operator ID: <strong>OP001</strong><br>
            Password: <strong>12345</strong>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
