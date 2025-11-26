<?php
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
            $nombre_doc = $_POST['nombre_doc'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $obligatorio = $_POST['obligatorio'] ?? 0;
            $orden = $_POST['orden'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre_doc)) {
                throw new Exception('El nombre del documento es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO documento (nombre_doc, descripcion, obligatorio, orden, activo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre_doc, $descripcion, $obligatorio, $orden, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Documento creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception('ID requerido');
            
            $stmt = $dbh->prepare("SELECT * FROM documento WHERE id = ?");
            $stmt->execute([$id]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$doc) throw new Exception('Documento no encontrado');
            
            echo json_encode(['success' => true, 'documento' => $doc]);
            break;
            
        case 'update':
            $id = $_POST['documento_id'] ?? 0;
            $nombre_doc = $_POST['nombre_doc'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $obligatorio = $_POST['obligatorio'] ?? 0;
            $orden = $_POST['orden'] ?? 0;
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre_doc)) {
                throw new Exception('ID y nombre son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE documento SET nombre_doc = ?, descripcion = ?, obligatorio = ?, orden = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre_doc, $descripcion, $obligatorio, $orden, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Documento actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            if (!$id) throw new Exception('ID requerido');
            
            // Verificar si hay documentos_inscripcion usando este documento
            $stmt = $dbh->prepare("SELECT COUNT(*) as total FROM documento_inscripcion WHERE documento_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception('No se puede eliminar porque hay ' . $result['total'] . ' documento(s) de inscripción asociados');
            }
            
            $stmt = $dbh->prepare("DELETE FROM documento WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Documento eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

