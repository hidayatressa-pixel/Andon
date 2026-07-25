<?php
/**
 * Entry Point - Redirect Logic
 * Mengarahkan user ke login atau dashboard berdasarkan session
 */

session_start();

// Cek apakah sudah login dengan validasi ketat
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Validasi semua required session data
    if (isset($_SESSION['user_id']) && isset($_SESSION['operator_id']) && 
        isset($_SESSION['nama']) && isset($_SESSION['line']) && isset($_SESSION['shift'])) {
        
        // Redirect ke dashboard
        header('Location: pages/dashboard.php', true, 302);
        exit;
    }
}

// Jika tidak login atau session tidak valid, redirect ke login
header('Location: login.php', true, 302);
exit;
?>
