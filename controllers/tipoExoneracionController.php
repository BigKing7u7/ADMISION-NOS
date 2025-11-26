<?php
// Controlador para operaciones CRUD de tipos de exoneración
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
            $descuento_porcentaje = $_POST['descuento_porcentaje'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre del tipo de exoneración es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO tipo_exoneracion (nombre, descripcion, descuento_porcentaje, activo) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $descripcion, $descuento_porcentaje, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exoneración creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de tipo de exoneración requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM tipo_exoneracion WHERE id = ?");
            $stmt->execute([$id]);
            $tipo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$tipo) {
                throw new Exception('Tipo de exoneración no encontrado');
            }
            
            echo json_encode(['success' => true, 'tipo' => $tipo]);
            break;
            
        case 'update':
            $id = $_POST['tipo_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $descuento_porcentaje = $_POST['descuento_porcentaje'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre del tipo de exoneración son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE tipo_exoneracion SET nombre = ?, descripcion = ?, descuento_porcentaje = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $descuento_porcentaje, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exoneración actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de tipo de exoneración requerido');
            }
            
            // Verificar si hay inscripciones usando este tipo
            $stmt = $dbh->prepare("SELECT COUNT(*) as total FROM inscripcion WHERE tipo_exoneracion_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception('No se puede eliminar porque hay ' . $result['total'] . ' inscripción(es) usando este tipo');
            }
            
            $stmt = $dbh->prepare("DELETE FROM tipo_exoneracion WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Tipo de exoneración eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

