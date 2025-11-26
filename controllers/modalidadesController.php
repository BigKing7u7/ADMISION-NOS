<?php
// Controlador para operaciones CRUD de modalidades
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
            $descripcion = $_POST['descripcion'] ?? '';
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre de la modalidad es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO modalidad (nombre, descripcion, activo) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $descripcion, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Modalidad creada exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de modalidad requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM modalidad WHERE id = ?");
            $stmt->execute([$id]);
            $modalidad = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$modalidad) {
                throw new Exception('Modalidad no encontrada');
            }
            
            echo json_encode(['success' => true, 'modalidad' => $modalidad]);
            break;
            
        case 'update':
            $id = $_POST['modalidad_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre de la modalidad son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE modalidad SET nombre = ?, descripcion = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Modalidad actualizada exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de modalidad requerido');
            }
            
            $stmt = $dbh->prepare("DELETE FROM modalidad WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Modalidad eliminada exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 