<?php
// controllers/profileController.php - Controlador de perfil de usuario
require_once '../config.php';
require_once '../includes/dbconnection.php';

session_start();

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// MEJORA #5: Validar CSRF token para operaciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'get_profile') {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Token de seguridad inválido']);
        exit;
    }
}

try {
    switch ($action) {
        case 'get_profile':
            echo json_encode(obtenerPerfil($dbh, $_SESSION['user_id']));
            break;
            
        case 'update_profile':
            echo json_encode(actualizarPerfil($dbh, $_SESSION['user_id'], $_POST));
            break;
            
        case 'change_password':
            echo json_encode(cambiarPassword($dbh, $_SESSION['user_id'], $_POST));
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Obtener información del perfil del usuario actual
 */
function obtenerPerfil($dbh, $userId) {
    $stmt = $dbh->prepare("
        SELECT 
            id_usuario,
            username,
            email,
            nombres,
            apellidos,
            CONCAT(nombres, ' ', apellidos) as nombre_completo,
            rol,
            estado,
            activo,
            ultimo_acceso,
            created_at
        FROM usuarios
        WHERE id_usuario = ?
    ");
    
    $stmt->execute([$userId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        throw new Exception('Usuario no encontrado');
    }
    
    return ['success' => true, 'data' => $usuario];
}

/**
 * Actualizar información del perfil
 */
function actualizarPerfil($dbh, $userId, $data) {
    $nombres = trim($data['nombres'] ?? '');
    $apellidos = trim($data['apellidos'] ?? '');
    $email = trim($data['email'] ?? '');
    
    // Validaciones
    if (empty($nombres) || empty($apellidos)) {
        throw new Exception('Nombres y apellidos son requeridos');
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email válido es requerido');
    }
    
    // Verificar si el email ya está en uso por otro usuario
    $stmt = $dbh->prepare("SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        throw new Exception('El email ya está en uso por otro usuario');
    }
    
    // Actualizar perfil
    $stmt = $dbh->prepare("
        UPDATE usuarios 
        SET nombres = ?, apellidos = ?, email = ?
        WHERE id_usuario = ?
    ");
    
    $stmt->execute([$nombres, $apellidos, $email, $userId]);
    
    // Actualizar nombre en sesión
    $_SESSION['nombre'] = $nombres . ' ' . $apellidos;
    $_SESSION['nombre_completo'] = $nombres . ' ' . $apellidos;
    
    return [
        'success' => true, 
        'message' => 'Perfil actualizado exitosamente',
        'data' => [
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'email' => $email,
            'nombre_completo' => $nombres . ' ' . $apellidos
        ]
    ];
}

/**
 * Cambiar contraseña del usuario
 */
function cambiarPassword($dbh, $userId, $data) {
    $passwordActual = $data['password_actual'] ?? '';
    $passwordNuevo = $data['password_nuevo'] ?? '';
    $passwordConfirmar = $data['password_confirmar'] ?? '';
    
    // Validaciones
    if (empty($passwordActual)) {
        throw new Exception('Contraseña actual es requerida');
    }
    
    if (empty($passwordNuevo) || strlen($passwordNuevo) < 8) {
        throw new Exception('La nueva contraseña debe tener al menos 8 caracteres');
    }
    
    if ($passwordNuevo !== $passwordConfirmar) {
        throw new Exception('Las contraseñas no coinciden');
    }
    
    // Obtener contraseña actual del usuario
    $stmt = $dbh->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$userId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        throw new Exception('Usuario no encontrado');
    }
    
    // Verificar contraseña actual
    if (!password_verify($passwordActual, $usuario['password_hash'])) {
        throw new Exception('La contraseña actual es incorrecta');
    }
    
    // Hash de la nueva contraseña
    $passwordHash = password_hash($passwordNuevo, PASSWORD_BCRYPT);
    
    // Actualizar contraseña
    $stmt = $dbh->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?");
    $stmt->execute([$passwordHash, $userId]);
    
    return [
        'success' => true, 
        'message' => 'Contraseña actualizada exitosamente'
    ];
}
?>
