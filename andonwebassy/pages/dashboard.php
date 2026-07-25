<?php
/**
 * Dashboard - Halaman Utama Operator
 * Menampilkan status andon dan tombol call - MVP VERSION
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// Validasi session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php', true, 302);
    exit;
}

// Validasi data session yang diperlukan
if (!isset($_SESSION['user_id']) || !isset($_SESSION['operator_id'])) {
    session_destroy();
    header('Location: ../login.php', true, 302);
    exit;
}

$db = Database::getInstance();
$operator_id = htmlspecialchars($_SESSION['operator_id']);
$nama = htmlspecialchars($_SESSION['nama'] ?? 'Operator');
$line = htmlspecialchars($_SESSION['line'] ?? '-');
$shift = htmlspecialchars($_SESSION['shift'] ?? '-');

// Get status terakhir dari andon_logs
$current_status = 'NORMAL';
$current_log_id = null;
$current_call_type = null;

if ($db->isConnected()) {
    $last_log = $db->queryOne(
        "SELECT id, status, call_type FROM andon_logs 
         WHERE operator_id = ? 
         ORDER BY created_at DESC LIMIT 1",
        [$_SESSION['operator_id']]
    );

    if ($last_log) {
        $current_status = $last_log['status'];
        $current_log_id = $last_log['id'];
        $current_call_type = $last_log['call_type'];
    }
}

// Status display config
$status_info = [
    'NORMAL' => ['color' => '#28a745', 'text' => 'STATUS NORMAL', 'icon' => 'check-circle'],
    'WAITING_LEADER' => ['color' => '#ffc107', 'text' => 'MENUNGGU LEADER', 'icon' => 'exclamation-circle'],
    'WAITING_ENGINEERING' => ['color' => '#dc3545', 'text' => 'MENUNGGU ENGINEERING', 'icon' => 'exclamation-triangle'],
    'WAITING_MATERIAL' => ['color' => '#17a2b8', 'text' => 'MENUNGGU MATERIAL', 'icon' => 'hourglass-half'],
    'RESOLVED' => ['color' => '#6c757d', 'text' => 'SELESAI', 'icon' => 'check']
];

$status_display = $status_info[$current_status] ?? $status_info['NORMAL'];

// Handle call button action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if (empty($action) || !in_array($action, ['call_leader', 'call_engineering', 'request_material', 'mark_resolved'])) {
        http_response_code(400);
        exit;
    }

    if ($db->isConnected()) {
        $call_type_map = [
            'call_leader' => 'LEADER',
            'call_engineering' => 'ENGINEERING',
            'request_material' => 'MATERIAL'
        ];

        $call_type = $call_type_map[$action] ?? null;

        if ($call_type) {
            $status_map = [
                'LEADER' => 'WAITING_LEADER',
                'ENGINEERING' => 'WAITING_ENGINEERING',
                'MATERIAL' => 'WAITING_MATERIAL'
            ];
            $new_status = $status_map[$call_type];

            $result = $db->execute(
                "INSERT INTO andon_logs (operator_id, line, shift, call_type, status, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())",
                [$_SESSION['operator_id'], $_SESSION['line'], $_SESSION['shift'], $call_type, $new_status]
            );

            if ($result) {
                $current_log_id = $db->lastInsertId();
                $current_status = $new_status;
                $current_call_type = $call_type;
                header('Location: dashboard.php', true, 302);
                exit;
            }
        }
    }
}

?>

$user = $_SESSION['user'];
$line = $_SESSION['line'] ?? 'ULM 1';
$shift = $_SESSION['shift'] ?? 'Shift 1';
$role = $_SESSION['role'] ?? 'operator';
$leaderId = $_SESSION['leader_id'] ?? null;
$dbAvailable = $conn !== null;

function getLineArea($conn, $lineCode)
{
    $result = $conn->prepare('SELECT ml.id AS line_id, ml.line_code, ma.id AS area_id, ma.area_name FROM master_line ml JOIN master_area ma ON ma.id = ml.area_id WHERE ml.line_code = ? LIMIT 1');
    $result->bind_param('s', $lineCode);
    $result->execute();
    $data = $result->get_result()->fetch_assoc();
    $result->close();
    return $data ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $callId = $_SESSION['andon_id'] ?? null;

    if ($dbAvailable) {
        if (in_array($action, ['leader', 'engineering', 'material'], true)) {
            $lineArea = getLineArea($conn, $line);
            $areaName = $lineArea['area_name'] ?? 'Assy 1';
            $areaId = $lineArea['area_id'] ?? null;
            $lineId = $lineArea['line_id'] ?? null;

            $callType = $action === 'leader' ? 'CALL LEADER' : ($action === 'engineering' ? 'CALL ENGINEERING' : 'REQUEST MATERIAL');
            $status = $action === 'leader' ? 'WAITING LEADER' : ($action === 'engineering' ? 'WAITING ENGINEERING' : 'WAITING MATERIAL');

            $stmt = $conn->prepare('INSERT INTO andon (operator, leader, leader_id, line, shift, area, line_id, area_id, call_type, status, call_time, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
            $leaderName = null;
            $leaderIdValue = null;
            $stmt->bind_param('ssissssiss', $user['nama'], $leaderName, $leaderIdValue, $line, $shift, $areaName, $lineId, $areaId, $callType, $status);
            $stmt->execute();
            $newCallId = $conn->insert_id;
            $stmt->close();

            $_SESSION['andon_id'] = $newCallId;
            $callId = $newCallId;

            $leaderStmt = $conn->prepare('SELECT id, nama FROM users WHERE role = "Leader" AND shift = ? AND area_id = ?');
            $leaderStmt->bind_param('si', $shift, $areaId);
            $leaderStmt->execute();
            $leaderResult = $leaderStmt->get_result();

            while ($leaderRow = $leaderResult->fetch_assoc()) {
                $notifStmt = $conn->prepare('INSERT INTO andon_notifications (call_id, leader_id, status, created_at) VALUES (?, ?, ?, NOW())');
                $notifStatus = 'PENDING';
                $notifStmt->bind_param('iis', $newCallId, $leaderRow['id'], $notifStatus);
                $notifStmt->execute();
                $notifStmt->close();
            }

            $leaderStmt->close();
        }

        if (empty($callId) && $user['role'] !== 'Leader') {
            $activeStmt = $conn->prepare('SELECT id FROM andon WHERE operator = ? AND status LIKE "WAITING%" ORDER BY created_at DESC LIMIT 1');
            $activeStmt->bind_param('s', $user['nama']);
            $activeStmt->execute();
            $activeResult = $activeStmt->get_result();
            $activeRow = $activeResult->fetch_assoc();
            $activeStmt->close();
            $callId = $activeRow['id'] ?? null;
            if ($callId) {
                $_SESSION['andon_id'] = $callId;
            }
        }

        if ($action === 'arrive' && $callId) {
            $callIdValue = (int)$callId;
            $stmt = $conn->prepare('SELECT call_type FROM andon WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $callIdValue);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && in_array($row['call_type'], ['CALL LEADER', 'CALL ENGINEERING'], true)) {
                $updateStmt = $conn->prepare('UPDATE andon SET status = ?, arrive_time = NOW(), response_time = TIMESTAMPDIFF(SECOND, call_time, NOW()) WHERE id = ?');
                $status = 'ON HANDLING';
                $updateStmt->bind_param('si', $status, $callIdValue);
                $updateStmt->execute();
                $updateStmt->close();

                $_SESSION['andon_id'] = $callIdValue;
                header('Location: scan.php');
                exit;
            }

            $updateStmt = $conn->prepare('UPDATE andon SET status = ? WHERE id = ?');
            $status = 'NORMAL';
            $updateStmt->bind_param('si', $status, $callIdValue);
            $updateStmt->execute();
            $updateStmt->close();
        }
    }

    header('Location: dashboard.php');
    exit;
}


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Andon Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header { background: #003366; color: white; padding: 20px 0; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }
        .header-content { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .header h1 { font-size: 28px; font-weight: bold; margin: 0; }
        .digital-clock { font-size: 24px; font-weight: bold; font-family: 'Courier New', monospace; min-width: 200px; }
        .operator-info { display: flex; gap: 30px; flex-wrap: wrap; }
        .info-item { display: flex; flex-direction: column; }
        .info-label { font-size: 12px; opacity: 0.9; text-transform: uppercase; }
        .info-value { font-size: 18px; font-weight: 600; }
        .status-card { background: white; border-radius: 10px; padding: 40px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); margin: 30px 0; }
        .status-icon { font-size: 80px; margin-bottom: 20px; }
        .status-text { font-size: 36px; font-weight: bold; margin-bottom: 10px; }
        .buttons-container { display: flex; flex-direction: column; gap: 20px; margin-top: 30px; }
        .btn-action { padding: 20px; font-size: 18px; font-weight: 600; border: none; border-radius: 8px; color: white; cursor: pointer; transition: all 0.3s; min-height: 100px; display: flex; align-items: center; justify-content: center; gap: 15px; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2); }
        .btn-leader { background: #ffc107; color: #000; }
        .btn-engineering { background: #dc3545; }
        .btn-material { background: #17a2b8; }
        .btn-arrive { background: #28a745; }
        .btn-logout { background: #6c757d; padding: 10px 20px; min-height: auto; font-size: 14px; margin-top: 20px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; margin-top: 40px; }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="header-content">
                <h1><i class="fas fa-bell"></i> Andon Digital</h1>
                <div class="digital-clock" id="clock">00:00:00</div>
            </div>
            <div class="operator-info" style="margin-top: 15px;">
                <div class="info-item">
                    <span class="info-label">Operator</span>
                    <span class="info-value"><?php echo $nama; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Line</span>
                    <span class="info-value"><?php echo $line; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Shift</span>
                    <span class="info-value">Shift <?php echo $shift; ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Status Card -->
        <div class="status-card">
            <div class="status-icon" style="color: <?php echo $status_display['color']; ?>;">
                <i class="fas fa-<?php echo $status_display['icon']; ?>"></i>
            </div>
            <div class="status-text" style="color: <?php echo $status_display['color']; ?>;">
                <?php echo $status_display['text']; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="buttons-container">
            <!-- Call Buttons (Hanya muncul jika status NORMAL) -->
            <?php if ($current_status === 'NORMAL'): ?>
                <form method="POST" action="dashboard.php">
                    <button type="submit" name="action" value="call_leader" class="btn-action btn-leader w-100">
                        <i class="fas fa-phone"></i>
                        <div>
                            <div>HUBUNGI LEADER</div>
                            <small>Lapor masalah kepada leader</small>
                        </div>
                    </button>
                </form>

                <form method="POST" action="dashboard.php">
                    <button type="submit" name="action" value="call_engineering" class="btn-action btn-engineering w-100">
                        <i class="fas fa-tools"></i>
                        <div>
                            <div>HUBUNGI ENGINEERING</div>
                            <small>Masalah teknis perlu engineering</small>
                        </div>
                    </button>
                </form>

                <form method="POST" action="dashboard.php">
                    <button type="submit" name="action" value="request_material" class="btn-action btn-material w-100">
                        <i class="fas fa-box"></i>
                        <div>
                            <div>MINTA MATERIAL</div>
                            <small>Material tidak tersedia</small>
                        </div>
                    </button>
                </form>
            <?php elseif ($current_status !== 'NORMAL' && $current_status !== 'RESOLVED'): ?>
                <!-- ARRIVE/SELESAI Button -->
                <?php if ($current_call_type === 'MATERIAL'): ?>
                    <!-- Untuk MATERIAL: Langsung mark as RESOLVED tanpa scan -->
                    <form method="POST" action="dashboard.php">
                        <button type="submit" name="action" value="mark_resolved" class="btn-action btn-arrive w-100">
                            <i class="fas fa-check"></i>
                            <div>
                                <div>SELESAI</div>
                                <small>Material sudah diterima</small>
                            </div>
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Untuk LEADER/ENGINEERING: Ke scan page -->
                    <a href="scan.php?id=<?php echo $current_log_id; ?>" class="btn-action btn-arrive w-100" style="text-decoration: none;">
                        <i class="fas fa-check"></i>
                        <div>
                            <div>SELESAI - SCAN BARCODE</div>
                            <small>Konfirmasi penyelesaian dengan scan</small>
                        </div>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Menu Links -->
        <div style="margin-top: 30px; display: flex; gap: 15px; flex-wrap: wrap; justify-content: center;">
            <a href="settings.php" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-cog"></i> Kelola Line
            </a>
            <a href="history.php" class="btn btn-sm btn-outline-info">
                <i class="fas fa-history"></i> Riwayat
            </a>
            <a href="logout.php" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="footer">
        <p>Aplikasi Andon Digital | Version 1.0 MVP | &copy; 2026</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Digital Clock - Real-time update
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('clock').textContent = `${hours}:${minutes}:${seconds}`;
        }
        updateClock();
        setInterval(updateClock, 1000);
    </script>
</body>
</html>

