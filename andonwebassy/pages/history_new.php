<?php
/**
 * History Page - Riwayat Andon Logs
 * Menampilkan tabel riwayat dan download Excel
 */

session_start();
require_once __DIR__ . '/../config/database.php';

// Validasi session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php', true, 302);
    exit;
}

$db = Database::getInstance();
$logs = [];

// Get logs (LIMIT 50 terbaru)
if ($db->isConnected()) {
    $logs = $db->query(
        "SELECT id, operator_id, line, shift, call_type, status, phenomena, cause, countermeasure, created_at, updated_at 
         FROM andon_logs 
         ORDER BY created_at DESC 
         LIMIT 50"
    );
}

// Handle Excel download
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    // Set headers untuk Excel download
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="andon_history_' . date('Y-m-d_His') . '.xls"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Output HTML table yang akan dibaca sebagai Excel
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>";
    ?>
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
        <style>
            table { border-collapse: collapse; width: 100%; }
            th { background: #003366; color: white; padding: 8px; border: 1px solid #000; text-align: left; font-weight: bold; }
            td { padding: 8px; border: 1px solid #ccc; }
            tr:nth-child(even) { background: #f9f9f9; }
        </style>
    </head>
    <body>
        <h2 style="color: #003366;">Riwayat Andon Digital</h2>
        <p>Tanggal Export: <?php echo date('d-m-Y H:i:s'); ?></p>

        <table border="1">
            <thead>
                <tr>
                    <th width="5%">No.</th>
                    <th width="10%">Operator ID</th>
                    <th width="10%">Line</th>
                    <th width="8%">Shift</th>
                    <th width="12%">Jenis Call</th>
                    <th width="12%">Status</th>
                    <th width="15%">Phenomena</th>
                    <th width="15%">Cause</th>
                    <th width="15%">Countermeasure</th>
                    <th width="15%">Waktu Dibuat</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if ($db->isConnected()) {
                    $all_logs = $db->query(
                        "SELECT id, operator_id, line, shift, call_type, status, phenomena, cause, countermeasure, created_at 
                         FROM andon_logs 
                         ORDER BY created_at DESC 
                         LIMIT 100"
                    );
                    foreach ($all_logs as $log):
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($log['operator_id']); ?></td>
                    <td><?php echo htmlspecialchars($log['line']); ?></td>
                    <td><?php echo htmlspecialchars($log['shift']); ?></td>
                    <td><?php echo htmlspecialchars($log['call_type']); ?></td>
                    <td><?php echo htmlspecialchars($log['status']); ?></td>
                    <td><?php echo htmlspecialchars($log['phenomena'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['cause'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['countermeasure'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                </tr>
                <?php 
                    endforeach;
                }
                ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Andon - Andon Digital</title>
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
        .btn-export {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-export:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            font-size: 13px;
        }
        table thead {
            background: #f0f0f0;
        }
        table th {
            color: #003366;
            font-weight: 600;
            border-top: 2px solid #003366;
            border-bottom: 2px solid #003366;
        }
        table tbody tr:hover {
            background: #f9f9f9;
        }
        .badge {
            font-size: 11px;
            padding: 4px 8px;
        }
        .status-normal { background: #28a745; }
        .status-waiting-leader { background: #ffc107; color: #000; }
        .status-waiting-engineering { background: #dc3545; }
        .status-waiting-material { background: #17a2b8; }
        .status-resolved { background: #6c757d; }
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
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h1 style="margin: 0;"><i class="fas fa-history"></i> Riwayat Andon</h1>
                <a href="?action=export_excel" class="btn-export">
                    <i class="fas fa-download"></i> Download Excel
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="container-section">
            <?php if (!empty($logs)): ?>
                <div class="table-wrapper">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="3%">No.</th>
                                <th width="8%">Operator ID</th>
                                <th width="8%">Line</th>
                                <th width="5%">Shift</th>
                                <th width="10%">Jenis Call</th>
                                <th width="12%">Status</th>
                                <th width="20%">Phenomena</th>
                                <th width="20%">Cause</th>
                                <th width="20%">Countermeasure</th>
                                <th width="12%">Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($logs as $log):
                                // Tentukan class badge status
                                $status_class = 'status-normal';
                                if ($log['status'] === 'WAITING_LEADER') $status_class = 'status-waiting-leader';
                                elseif ($log['status'] === 'WAITING_ENGINEERING') $status_class = 'status-waiting-engineering';
                                elseif ($log['status'] === 'WAITING_MATERIAL') $status_class = 'status-waiting-material';
                                elseif ($log['status'] === 'RESOLVED') $status_class = 'status-resolved';
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($log['operator_id']); ?></td>
                                <td><?php echo htmlspecialchars($log['line']); ?></td>
                                <td><?php echo htmlspecialchars($log['shift']); ?></td>
                                <td><?php echo htmlspecialchars($log['call_type']); ?></td>
                                <td>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php 
                                        $status_text = str_replace('_', ' ', $log['status']);
                                        echo htmlspecialchars($status_text);
                                        ?>
                                    </span>
                                </td>
                                <td title="<?php echo htmlspecialchars($log['phenomena'] ?? '-'); ?>">
                                    <?php 
                                    $phenomena = $log['phenomena'] ?? '-';
                                    echo htmlspecialchars(strlen($phenomena) > 30 ? substr($phenomena, 0, 30) . '...' : $phenomena);
                                    ?>
                                </td>
                                <td title="<?php echo htmlspecialchars($log['cause'] ?? '-'); ?>">
                                    <?php 
                                    $cause = $log['cause'] ?? '-';
                                    echo htmlspecialchars(strlen($cause) > 30 ? substr($cause, 0, 30) . '...' : $cause);
                                    ?>
                                </td>
                                <td title="<?php echo htmlspecialchars($log['countermeasure'] ?? '-'); ?>">
                                    <?php 
                                    $countermeasure = $log['countermeasure'] ?? '-';
                                    echo htmlspecialchars(strlen($countermeasure) > 30 ? substr($countermeasure, 0, 30) . '...' : $countermeasure);
                                    ?>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($log['created_at']))); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>Belum Ada Data Riwayat</h4>
                    <p>Belum ada catatan andon yang tercatat dalam sistem</p>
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
