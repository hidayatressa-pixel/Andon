<?php
/**
 * PDO Database Connection - Singleton Pattern
 * Menggunakan Prepared Statements untuk mencegah SQL Injection
 */

class Database {
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private string $error = '';

    private function __construct() {
        $this->connect();
    }

    /**
     * Singleton pattern - dapatkan instance database
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Koneksi ke database menggunakan PDO
     */
    private function connect(): void {
        $host = 'localhost';
        $user = 'root';
        $pass = '';
        $database = 'andon_db';

        try {
            $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->pdo = null;
        }
    }

    /**
     * Dapatkan PDO instance
     */
    public function getConnection(): ?PDO {
        return $this->pdo;
    }

    /**
     * Cek apakah database terkoneksi
     */
    public function isConnected(): bool {
        return $this->pdo !== null;
    }

    /**
     * Dapatkan error message
     */
    public function getError(): string {
        return $this->error;
    }

    /**
     * Jalankan query SELECT dengan prepared statement
     */
    public function query(string $sql, array $params = []): array {
        if (!$this->isConnected()) {
            return [];
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return [];
        }
    }

    /**
     * Jalankan query SELECT single row
     */
    public function queryOne(string $sql, array $params = []): ?array {
        if (!$this->isConnected()) {
            return null;
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return null;
        }
    }

    /**
     * Jalankan query INSERT/UPDATE/DELETE
     */
    public function execute(string $sql, array $params = []): bool {
        if (!$this->isConnected()) {
            return false;
        }

        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * Dapatkan last insert ID
     */
    public function lastInsertId(): ?int {
        if (!$this->isConnected()) {
            return null;
        }

        try {
            $id = $this->pdo->lastInsertId();
            return $id ? (int)$id : null;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return null;
        }
    }

    /**
     * Jalankan multiple queries dalam satu transaksi
     */
    public function transaction(callable $callback): bool {
        if (!$this->isConnected()) {
            return false;
        }

        try {
            $this->pdo->beginTransaction();
            $callback($this);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            $this->error = $e->getMessage();
            return false;
        }
    }
}

// Initialize database connection
$db = Database::getInstance();

function addColumnIfMissing($conn, $table, $columnName, $definition)
{
    $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$columnName'");
    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN `$columnName` $definition");
    }
}

function initializeDatabase($conn, $database)
{
    $conn->query("CREATE DATABASE IF NOT EXISTS `$database`");
    $conn->select_db($database);

    $conn->query("CREATE TABLE IF NOT EXISTS master_area (
        id INT AUTO_INCREMENT PRIMARY KEY,
        area_name VARCHAR(100) NOT NULL UNIQUE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS master_line (
        id INT AUTO_INCREMENT PRIMARY KEY,
        line_code VARCHAR(50) NOT NULL UNIQUE,
        area_id INT NOT NULL,
        FOREIGN KEY (area_id) REFERENCES master_area(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        operator_id VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'Operator',
        shift VARCHAR(50) NOT NULL DEFAULT 'Shift 1',
        area_id INT DEFAULT NULL,
        line_id INT DEFAULT NULL,
        FOREIGN KEY (area_id) REFERENCES master_area(id) ON DELETE SET NULL,
        FOREIGN KEY (line_id) REFERENCES master_line(id) ON DELETE SET NULL
    )");

    addColumnIfMissing($conn, 'users', 'role', "VARCHAR(20) NOT NULL DEFAULT 'Operator'");
    addColumnIfMissing($conn, 'users', 'shift', "VARCHAR(50) NOT NULL DEFAULT 'Shift 1'");
    addColumnIfMissing($conn, 'users', 'area_id', 'INT DEFAULT NULL');
    addColumnIfMissing($conn, 'users', 'line_id', 'INT DEFAULT NULL');

    $conn->query("CREATE TABLE IF NOT EXISTS andon (
        id INT AUTO_INCREMENT PRIMARY KEY,
        operator VARCHAR(100) NOT NULL,
        leader VARCHAR(100) DEFAULT NULL,
        leader_id INT DEFAULT NULL,
        line VARCHAR(50) NOT NULL,
        shift VARCHAR(50) NOT NULL,
        area VARCHAR(100) NOT NULL,
        line_id INT DEFAULT NULL,
        area_id INT DEFAULT NULL,
        call_type VARCHAR(50) NOT NULL,
        status VARCHAR(50) NOT NULL,
        call_time DATETIME DEFAULT NULL,
        arrive_time DATETIME DEFAULT NULL,
        finish_time DATETIME DEFAULT NULL,
        response_time INT DEFAULT 0,
        handling_time INT DEFAULT 0,
        phenomena TEXT DEFAULT NULL,
        cause TEXT DEFAULT NULL,
        countermeasure TEXT DEFAULT NULL,
        pic VARCHAR(100) DEFAULT NULL,
        created_at DATETIME NOT NULL,
        FOREIGN KEY (line_id) REFERENCES master_line(id) ON DELETE SET NULL,
        FOREIGN KEY (area_id) REFERENCES master_area(id) ON DELETE SET NULL
    )");

    addColumnIfMissing($conn, 'andon', 'line_id', 'INT DEFAULT NULL');
    addColumnIfMissing($conn, 'andon', 'area_id', 'INT DEFAULT NULL');
    addColumnIfMissing($conn, 'andon', 'area', "VARCHAR(100) NOT NULL DEFAULT 'Assy 1'");

    $conn->query("CREATE TABLE IF NOT EXISTS andon_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        call_id INT NOT NULL,
        leader_id INT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'PENDING',
        created_at DATETIME NOT NULL
    )");

    $conn->query("INSERT IGNORE INTO master_area (area_name) VALUES
        ('Assy 1'),
        ('Assy 2'),
        ('Assy 3'),
        ('Assy 4')");

    $conn->query("INSERT IGNORE INTO master_line (line_code, area_id) VALUES
        ('ULM 1', 1),
        ('ULM 2', 1),
        ('ULM 3', 1),
        ('ULM 4', 2),
        ('ULM 5', 2),
        ('ULM 6', 2)");

    $conn->query("INSERT IGNORE INTO users (operator_id, password, nama, role, shift, area_id, line_id) VALUES
        ('OP001', '123456', 'Budi Santoso', 'Operator', 'Shift 1', 1, 1),
        ('OP002', '123456', 'Siti Aminah', 'Operator', 'Shift 2', 2, 4),
        ('OP003', '123456', 'Dewi Lestari', 'Operator', 'Shift 3', 1, 3),
        ('LD001', '123456', 'Ressa', 'Leader', 'Shift B', 1, 1),
        ('LD002', '123456', 'Rifqi', 'Leader', 'Shift B', 2, 4)");
}

try {
    if ($dbError) {
        throw new Exception($dbError);
    }

    $conn = new mysqli($host, $username, $password);

    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }

    $conn->set_charset('utf8mb4');
    initializeDatabase($conn, $database);
    $dbAvailable = true;
} catch (Exception $e) {
    $dbError = $e->getMessage();
    $conn = null;
}
