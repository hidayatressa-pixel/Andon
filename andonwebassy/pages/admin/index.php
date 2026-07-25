<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role'] ?? 'operator') !== 'leader') {
    header('Location: ../dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_area' && $conn !== null) {
        $areaName = trim($_POST['area_name'] ?? '');
        if ($areaName !== '') {
            $stmt = $conn->prepare('INSERT INTO master_area (area_name) VALUES (?)');
            $stmt->bind_param('s', $areaName);
            $stmt->execute();
            $stmt->close();
            $message = 'Area berhasil ditambahkan.';
        }
    }

    if ($action === 'add_line' && $conn !== null) {
        $lineCode = trim($_POST['line_code'] ?? '');
        $areaId = (int)($_POST['area_id'] ?? 0);
        if ($lineCode !== '' && $areaId > 0) {
            $stmt = $conn->prepare('INSERT INTO master_line (line_code, area_id) VALUES (?, ?)');
            $stmt->bind_param('si', $lineCode, $areaId);
            $stmt->execute();
            $stmt->close();
            $message = 'Line berhasil ditambahkan.';
        }
    }

    if ($action === 'add_user' && $conn !== null) {
        $operatorId = trim($_POST['operator_id'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $role = trim($_POST['role'] ?? 'Operator');
        $shift = trim($_POST['shift'] ?? 'Shift 1');
        $areaId = (int)($_POST['area_id'] ?? 0);
        $lineId = (int)($_POST['line_id'] ?? 0);

        if ($operatorId !== '' && $password !== '' && $nama !== '') {
            $stmt = $conn->prepare('INSERT INTO users (operator_id, password, nama, role, shift, area_id, line_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('sssssii', $operatorId, $password, $nama, $role, $shift, $areaId, $lineId);
            $stmt->execute();
            $stmt->close();
            $message = 'User berhasil ditambahkan.';
        }
    }
}

$areas = [];
$lines = [];
$users = [];

if ($conn !== null) {
    $areasResult = $conn->query('SELECT id, area_name FROM master_area ORDER BY id');
    while ($row = $areasResult->fetch_assoc()) {
        $areas[] = $row;
    }

    $linesResult = $conn->query('SELECT ml.id, ml.line_code, ma.area_name FROM master_line ml JOIN master_area ma ON ma.id = ml.area_id ORDER BY ml.id');
    while ($row = $linesResult->fetch_assoc()) {
        $lines[] = $row;
    }

    $usersResult = $conn->query('SELECT u.id, u.operator_id, u.nama, u.role, u.shift, ma.area_name, ml.line_code FROM users u LEFT JOIN master_area ma ON ma.id = u.area_id LEFT JOIN master_line ml ON ml.id = u.line_id ORDER BY u.id');
    while ($row = $usersResult->fetch_assoc()) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Area Authority</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="../dashboard.php"><i class="fa-solid fa-arrow-left me-2"></i>Kembali</a>
            <span class="text-white">Admin Area Authority</span>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card p-4">
                    <h4 class="fw-bold mb-3">Tambah Area</h4>
                    <form method="post">
                        <input type="hidden" name="action" value="add_area">
                        <div class="mb-3">
                            <label class="form-label">Nama Area</label>
                            <input type="text" class="form-control" name="area_name" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Area</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card p-4">
                    <h4 class="fw-bold mb-3">Tambah Line</h4>
                    <form method="post">
                        <input type="hidden" name="action" value="add_line">
                        <div class="mb-3">
                            <label class="form-label">Kode Line</label>
                            <input type="text" class="form-control" name="line_code" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pilih Area</label>
                            <select class="form-select" name="area_id" required>
                                <?php foreach ($areas as $area): ?>
                                    <option value="<?php echo (int)$area['id']; ?>"><?php echo htmlspecialchars($area['area_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Line</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card p-4">
                    <h4 class="fw-bold mb-3">Tambah User</h4>
                    <form method="post">
                        <input type="hidden" name="action" value="add_user">
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" class="form-control" name="nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Operator ID</label>
                            <input type="text" class="form-control" name="operator_id" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role">
                                <option value="Operator">Operator</option>
                                <option value="Leader">Leader</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Shift</label>
                            <input type="text" class="form-control" name="shift" value="Shift 1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Area</label>
                            <select class="form-select" name="area_id" required>
                                <?php foreach ($areas as $area): ?>
                                    <option value="<?php echo (int)$area['id']; ?>"><?php echo htmlspecialchars($area['area_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Line</label>
                            <select class="form-select" name="line_id" required>
                                <?php foreach ($lines as $line): ?>
                                    <option value="<?php echo (int)$line['id']; ?>"><?php echo htmlspecialchars($line['line_code'] . ' (' . $line['area_name'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan User</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card p-4 mt-4">
            <h4 class="fw-bold mb-3">Daftar Area, Line, dan User</h4>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Area</th>
                            <th>Line</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Shift</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo (int)$user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['area_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['line_code'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['nama']); ?></td>
                                <td><?php echo htmlspecialchars($user['role']); ?></td>
                                <td><?php echo htmlspecialchars($user['shift']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
