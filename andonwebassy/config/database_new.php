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

// Redirect to login if not connected
if (!$db->isConnected()) {
    // Database connection error - bisa ditampilkan di error page
    // For now, akan di-handle di setiap page yang butuh
}
?>
