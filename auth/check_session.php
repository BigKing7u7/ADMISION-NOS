<?php
// includes/check_session.php
// Solo iniciar la sesión si aún no ha sido iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que la sesión esté activa
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol'])) {
    // No hay sesión activa, redirigir al login
    header('Location: ../auth/login.php');
    exit;
}

// =====================================================
// TIMEOUT DE SESIÓN (Seguridad)
// =====================================================

// Verificar si la sesión ha expirado por inactividad
if (isset($_SESSION['LAST_ACTIVITY'])) {
    $inactive_time = time() - $_SESSION['LAST_ACTIVITY'];
    
    // Si ha pasado más tiempo del permitido (SESSION_TIMEOUT)
    if ($inactive_time > SESSION_TIMEOUT) {
        // Destruir la sesión
        session_unset();
        session_destroy();
        
        // Redirigir al login con mensaje de timeout
        header('Location: ../auth/login.php?timeout=1');
        exit;
    }
}

// Actualizar el timestamp de última actividad
$_SESSION['LAST_ACTIVITY'] = time();
