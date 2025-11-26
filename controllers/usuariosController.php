<?php
// controllers/usuariosController.php - Controlador completo de usuarios
require_once '../config.php';
require_once '../includes/dbconnection.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($action) {
        case 'listar':
            echo json_encode(listarUsuarios($dbh));
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            echo json_encode(obtenerUsuario($dbh, $id));
            break;
            
        case 'create':
            echo json_encode(crearUsuario($dbh, $_POST));
            break;
            
        case 'update':
            echo json_encode(actualizarUsuario($dbh, $_POST));
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            echo json_encode(eliminarUsuario($dbh, $id));
            break;
            
        case 'toggle_estado':
            $id = $_POST['id'] ?? 0;
            echo json_encode(toggleEstado($dbh, $id));
            break;
            
        case 'reset_password':
            echo json_encode(resetearPassword($dbh, $_POST));
            break;
            
        case 'estadisticas':
            echo json_encode(obtenerEstadisticas($dbh));
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function listarUsuarios($dbh) {
    $stmt = $dbh->query("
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
            intentos_fallidos,
            created_at
        FROM usuarios
        ORDER BY created_at DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerUsuario($dbh, $id) {
    $stmt = $dbh->prepare("
        SELECT 
            id_usuario,
            username,
            email,
            nombres,
            apellidos,
            rol,
            estado,
            activo,
            ultimo_acceso,
            intentos_fallidos,
            bloqueado_hasta
        FROM usuarios
        WHERE id_usuario = ?
    ");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ['success' => true, 'usuario' => $usuario];
}

function crearUsuario($dbh, $data) {
    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $nombres = $data['nombres'] ?? '';
    $apellidos = $data['apellidos'] ?? '';
    $rol = $data['rol'] ?? 'consultor';
    $activo = $data['activo'] ?? 1;
    
    if (empty($username) || empty($email) || empty($password)) {
        throw new Exception('Username, email y password son requeridos');
    }
    
    // Verificar si el usuario ya existe
    $stmt = $dbh->prepare("SELECT id_usuario FROM usuarios WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        throw new Exception('El usuario o email ya existe');
    }
    
    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Insertar usuario
    $stmt = $dbh->prepare("
        INSERT INTO usuarios (username, email, password_hash, nombres, apellidos, rol, activo, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$username, $email, $password_hash, $nombres, $apellidos, $rol, $activo, 1]);
    
    return ['success' => true, 'message' => 'Usuario creado exitosamente'];
}

function actualizarUsuario($dbh, $data) {
    $id = $data['id_usuario'] ?? 0;
    $nombres = $data['nombres'] ?? '';
    $apellidos = $data['apellidos'] ?? '';
    $email = $data['email'] ?? '';
    $rol = $data['rol'] ?? 'consultor';
    $activo = $data['activo'] ?? 1;
    $estado = $data['estado'] ?? 1;
    
    if (!$id) {
        throw new Exception('ID de usuario requerido');
    }
    
    $stmt = $dbh->prepare("
        UPDATE usuarios 
        SET nombres = ?, apellidos = ?, email = ?, rol = ?, activo = ?, estado = ?
        WHERE id_usuario = ?
    ");
    
    $stmt->execute([$nombres, $apellidos, $email, $rol, $activo, $estado, $id]);
    
    return ['success' => true, 'message' => 'Usuario actualizado exitosamente'];
}

function eliminarUsuario($dbh, $id) {
    if (!$id) {
        throw new Exception('ID de usuario requerido');
    }
    
    // No eliminar físicamente, solo desactivar
    $stmt = $dbh->prepare("UPDATE usuarios SET activo = 0, estado = 0 WHERE id_usuario = ?");
    $stmt->execute([$id]);
    
    return ['success' => true, 'message' => 'Usuario eliminado exitosamente'];
}

function toggleEstado($dbh, $id) {
    if (!$id) {
        throw new Exception('ID de usuario requerido');
    }
    
    // Obtener estado actual
    $stmt = $dbh->prepare("SELECT estado FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        throw new Exception('Usuario no encontrado');
    }
    
    $nuevoEstado = $usuario['estado'] ? 0 : 1;
    
    $stmt = $dbh->prepare("UPDATE usuarios SET estado = ? WHERE id_usuario = ?");
    $stmt->execute([$nuevoEstado, $id]);
    
    return ['success' => true, 'message' => 'Estado actualizado', 'estado' => $nuevoEstado];
}

function resetearPassword($dbh, $data) {
    $id = $data['id'] ?? 0;
    $nuevoPassword = $data['password'] ?? '';
    
    if (!$id || empty($nuevoPassword)) {
        throw new Exception('ID y nuevo password requeridos');
    }
    
    $password_hash = password_hash($nuevoPassword, PASSWORD_BCRYPT);
    
    $stmt = $dbh->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?");
    $stmt->execute([$password_hash, $id]);
    
    return ['success' => true, 'message' => 'Password actualizado exitosamente'];
}

function obtenerEstadisticas($dbh) {
    $stats = [];
    
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM usuarios");
    $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1");
    $stats['activos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM usuarios WHERE estado = 1");
    $stats['habilitados'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'admin'");
    $stats['admins'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    return ['success' => true, 'data' => $stats];
}
?>
