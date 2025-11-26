<?php
// Controlador para operaciones CRUD de estados de inscripción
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

try {
    switch ($action) {
        case 'create':
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $color = $_POST['color'] ?? '#007bff';
            $orden = $_POST['orden'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre del estado es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO estado_inscripcion (nombre, descripcion, color, orden, activo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $descripcion, $color, $orden, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Estado creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM estado_inscripcion WHERE id = ?");
            $stmt->execute([$id]);
            $estado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$estado) {
                throw new Exception('Estado no encontrado');
            }
            
            echo json_encode(['success' => true, 'estado' => $estado]);
            break;
            
        case 'update':
            $id = $_POST['estado_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $color = $_POST['color'] ?? '#007bff';
            $orden = $_POST['orden'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE estado_inscripcion SET nombre = ?, descripcion = ?, color = ?, orden = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $color, $orden, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Estado actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID requerido');
            }
            
            // Verificar si hay inscripciones con este estado
            $stmt = $dbh->prepare("SELECT COUNT(*) as total FROM inscripcion WHERE estado_inscripcion_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception('No se puede eliminar porque hay ' . $result['total'] . ' inscripción(es) con este estado');
            }
            
            $stmt = $dbh->prepare("DELETE FROM estado_inscripcion WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Estado eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

