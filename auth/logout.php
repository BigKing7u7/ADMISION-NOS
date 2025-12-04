<?php
session_start();

// REGISTRAR LOGOUT
if (isset($_SESSION['user_id'])) {
    require_once '../config.php';
    require_once '../includes/dbconnection.php';
    
    try {
        $logStmt = $dbh->prepare("INSERT INTO historial_accesos (usuario_id, username, evento, ip_address, user_agent) VALUES (?, ?, 'LOGOUT', ?, ?)");
        $logStmt->execute([
            $_SESSION['user_id'],
            $_SESSION['username'] ?? 'Unknown',
            $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
            $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
        ]);
    } catch (Exception $e) {
        // Silenciar error
    }
}

session_unset();
session_destroy();
header('Location: login.php');
exit;
