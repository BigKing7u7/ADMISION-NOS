<?php
// controllers/inscripcionController.php
// Fecha: 2025-10-25

// Verificar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario esté logueado
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Cargar configuración y conexión
require_once '../config.php';
require_once '../includes/dbconnection.php';

// Verificar método de petición
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener datos de la petición
$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    $input = $_POST;
}

try {
    // Procesar según el tipo de controlador
    $resultado = procesar_inscripcion($input, $dbh);
    
    // Enviar respuesta
    header('Content-Type: application/json');
    echo json_encode($resultado);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage()
    ]);
}

function procesar_inscripcion($input, $dbh) {
    // Implementar lógica específica del controlador
    return [
        'success' => true,
        'message' => 'Operación completada',
        'data' => []
    ];
}
?>