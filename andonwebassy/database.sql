-- ============================================================================
-- APLIKASI ANDON DIGITAL - DATABASE SCHEMA (RENOVATED MVP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS andon_db;
USE andon_db;

-- Drop existing tables (untuk reset/fresh install)
DROP TABLE IF EXISTS andon_logs;
DROP TABLE IF EXISTS lines;
DROP TABLE IF EXISTS users;

-- ============================================================================
-- Tabel: users
-- Menampung data operator dengan password hashed
-- ============================================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    operator_id VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_operator_id (operator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Tabel: lines
-- Menampung data production line yang dinamis
-- ============================================================================
CREATE TABLE lines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    line_name VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_line_name (line_name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Tabel: andon_logs
-- Menampung riwayat semua call/request andon
-- ============================================================================
CREATE TABLE andon_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    operator_id VARCHAR(50) NOT NULL,
    line VARCHAR(100) NOT NULL,
    shift VARCHAR(10) NOT NULL,
    call_type ENUM('LEADER', 'ENGINEERING', 'MATERIAL') NOT NULL,
    status ENUM('NORMAL', 'WAITING_LEADER', 'WAITING_ENGINEERING', 'WAITING_MATERIAL', 'RESOLVED') NOT NULL DEFAULT 'NORMAL',
    phenomena LONGTEXT NULL,
    cause LONGTEXT NULL,
    countermeasure LONGTEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (operator_id) REFERENCES users(operator_id) ON DELETE RESTRICT,
    INDEX idx_operator_id (operator_id),
    INDEX idx_line (line),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_composite (operator_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY / SEEDER
-- ============================================================================

-- Insert dummy operator (Password: 12345 -> hashed dengan password_hash)
INSERT INTO users (operator_id, password, nama) VALUES
('OP001', '$2y$10$3VBXzLvQqVMy.u.vTLVMZOlZqMvbvRqMIzOvJlKQiU5fGFJp1pYIa', 'Budi Operator'),
('OP002', '$2y$10$3VBXzLvQqVMy.u.vTLVMZOlZqMvbvRqMIzOvJlKQiU5fGFJp1pYIa', 'Siti Operator'),
('OP003', '$2y$10$3VBXzLvQqVMy.u.vTLVMZOlZqMvbvRqMIzOvJlKQiU5fGFJp1pYIa', 'Ahmad Operator');

-- Insert dummy production lines
INSERT INTO lines (line_name, is_active) VALUES
('ULM 1', 1),
('ULM 2', 1),
('ULM 3', 1),
('ULM 4', 1),
('ULM 5', 1),
('ULM 6', 0);

-- Insert dummy andon logs (untuk testing history)
INSERT INTO andon_logs (operator_id, line, shift, call_type, status, phenomena, cause, countermeasure, created_at) VALUES
('OP001', 'ULM 1', '1', 'LEADER', 'RESOLVED', 'Motor rusak', 'Bearing macet', 'Ganti bearing baru', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('OP001', 'ULM 1', '2', 'MATERIAL', 'RESOLVED', 'Material habis', 'Stok terbatas', 'Order material', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('OP002', 'ULM 2', '1', 'ENGINEERING', 'RESOLVED', 'Sensor error', 'Kabel putus', 'Ganti kabel sensor', DATE_SUB(NOW(), INTERVAL 2 DAY));
