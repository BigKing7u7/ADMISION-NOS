<?php
// Controlador para operaciones CRUD de períodos de admisión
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
            $estado = $_POST['estado'] ?? 1;
            
            if (empty($nombre)) {
                throw new Exception('El nombre del período de admisión es requerido');
            }
            
            $stmt = $dbh->prepare("INSERT INTO proceso_admision (nombre, estado) VALUES (?, ?)");
            $stmt->execute([$nombre, $estado]);
            
            echo json_encode(['success' => true, 'message' => 'Período de admisión creado exitosamente']);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de período de admisión requerido');
            }
            
            $stmt = $dbh->prepare("SELECT * FROM proceso_admision WHERE id = ?");
            $stmt->execute([$id]);
            $periodo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$periodo) {
                throw new Exception('Período de admisión no encontrado');
            }
            
            echo json_encode(['success' => true, 'periodo' => $periodo]);
            break;
            
        case 'update':
            $id = $_POST['periodo_id'] ?? 0;
            $nombre = $_POST['nombre'] ?? '';
            $estado = $_POST['estado'] ?? 1;
            
            if (!$id || empty($nombre)) {
                throw new Exception('ID y nombre del período de admisión son requeridos');
            }
            
            $stmt = $dbh->prepare("UPDATE proceso_admision SET nombre = ?, estado = ? WHERE id = ?");
            $stmt->execute([$nombre, $estado, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Período de admisión actualizado exitosamente']);
            break;
            
        case 'delete':
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID de período de admisión requerido');
            }
            
            $stmt = $dbh->prepare("DELETE FROM proceso_admision WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Período de admisión eliminado exitosamente']);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 