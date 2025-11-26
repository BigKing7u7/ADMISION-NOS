<?php
// Controlador para operaciones CRUD de tipos de exonerados
require_once '../config.php';
require_once '../includes/dbconnection.php';

// Verificar sesión
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            $nombre = $_POST['nombre'] ?? '';
            
            if (empty($nombre)) {
                throw new Exception('El nombre del tipo de exonerado es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO tipo_exoneracion (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exonerado creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de tipo de exonerado requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM tipo_exoneracion WHERE id = ?");
            $stmt->execute([$id]);
            $exonerado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exonerado) {
                throw new Exception('Tipo de exonerado no encontrado');
            }
            
            echo json_encode(['success' => true, 'exonerado' => $exonerado]);
            break;
            
        case 'update':
            $id = $_POST['exonerado_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre del tipo de exonerado son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE tipo_exoneracion SET nombre = ? WHERE id = ?");
            $stmt->execute([$nombre, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exonerado actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de tipo de exonerado requerido');
            }
            
            $stmt = $dbh->prepare("DELETE FROM tipo_exoneracion WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exonerado eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 