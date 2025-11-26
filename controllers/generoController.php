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
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre del género es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO genero (nombre, descripcion, activo) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $descripcion, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Género creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception('ID requerido');
            
            $stmt = $dbh->prepare("SELECT * FROM genero WHERE id = ?");
            $stmt->execute([$id]);
            $genero = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$genero) throw new Exception('Género no encontrado');
            
            echo json_encode(['success' => true, 'genero' => $genero]);
            break;
            
        case 'update':
            $id = $_POST['genero_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE genero SET nombre = ?, descripcion = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Género actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            if (!$id) throw new Exception('ID requerido');
            
            // Verificar si hay postulantes con este género
            $stmt = $dbh->prepare("SELECT COUNT(*) as total FROM postulante WHERE genero_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception('No se puede eliminar porque hay ' . $result['total'] . ' postulante(s) con este género');
            }
            
            $stmt = $dbh->prepare("DELETE FROM genero WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Género eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

