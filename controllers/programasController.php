<?php
// Controlador para operaciones CRUD de programas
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
            $activo = $_POST['activo'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre del programa es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO programa (nombre_programa, activo) VALUES (?, ?)");
            $stmt->execute([$nombre, $activo]);
            
            echo json_encode(['success' => true, 'message' => 'Programa creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de programa requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM programa WHERE id = ?");
            $stmt->execute([$id]);
            $programa = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$programa) {
                throw new Exception('Programa no encontrado');
            }
            
            echo json_encode(['success' => true, 'programa' => $programa]);
            break;
            
        case 'update':
            $id = $_POST['programa_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $activo = $_POST['activo'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre del programa son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE programa SET nombre_programa = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $activo, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Programa actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de programa requerido');
            }
            
            $stmt = $dbh->prepare("DELETE FROM programa WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Programa eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 