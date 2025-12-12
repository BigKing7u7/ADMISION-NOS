<?php
/**
 * Controlador de Vacantes - CRUD completo
 * Maneja las operaciones de gestión de vacantes por programa
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base_path = dirname(__DIR__);
require_once $base_path . '/config.php';
require_once $base_path . '/includes/check_roles.php';
require_once $base_path . '/auth/check_session.php';

if (!isset($dbh)) {
    require_once $base_path . '/includes/dbconnection.php';
}

// Verificar autenticación
if (!isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Obtener input
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_input = file_get_contents('php://input');
    if (!empty($raw_input)) {
        $input = json_decode($raw_input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $input = $_POST;
        }
    } else {
        $input = $_POST;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $input = $_GET;
}

$action = $input['action'] ?? '';

if (empty($action)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Acción no especificada']);
    exit;
}

try {
    switch ($action) {
        case 'list':
            listarVacantes($dbh);
            break;
            
        case 'get':
            obtenerVacante($dbh, $input);
            break;
            
        case 'create':
            crearVacante($dbh, $input);
            break;
            
        case 'update':
            actualizarVacante($dbh, $input);
            break;
            
        case 'delete':
            eliminarVacante($dbh, $input);
            break;
            
        case 'getPublic':
            obtenerVacantesPublicas($dbh);
            break;
            
        case 'getProgramasSinVacantes':
            obtenerProgramasSinVacantes($dbh);
            break;
            
        case 'getEstadisticas':
            obtenerEstadisticas($dbh);
            break;
            
        case 'updateMasivo':
            actualizarVacantesMasivo($dbh, $input);
            break;
            
        default:
            throw new Exception('Acción no válida: ' . $action);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Lista todas las vacantes con información del programa
 */
function listarVacantes($dbh) {
    $sql = "SELECT 
                v.id,
                v.programa_id,
                p.nombre_programa,
                v.vacantes_ordinarios,
                v.vacantes_exonerados,
                (v.vacantes_ordinarios + v.vacantes_exonerados) as total_vacantes,
                v.icono,
                v.activo,
                v.created_at,
                v.updated_at
            FROM vacantes v
            JOIN programa p ON v.programa_id = p.id
            ORDER BY p.nombre_programa";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $vacantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $totalOrdinarios = 0;
    $totalExonerados = 0;
    $totalGeneral = 0;
    $activos = 0;
    
    foreach ($vacantes as $v) {
        if ($v['activo']) {
            $totalOrdinarios += intval($v['vacantes_ordinarios']);
            $totalExonerados += intval($v['vacantes_exonerados']);
            $totalGeneral += intval($v['total_vacantes']);
            $activos++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $vacantes,
        'totales' => [
            'ordinarios' => $totalOrdinarios,
            'exonerados' => $totalExonerados,
            'total' => $totalGeneral,
            'programas_activos' => $activos
        ]
    ]);
}

/**
 * Obtiene una vacante específica por ID
 */
function obtenerVacante($dbh, $params) {
    $id = intval($params['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('ID no válido');
    }
    
    $sql = "SELECT 
                v.id,
                v.programa_id,
                p.nombre_programa,
                v.vacantes_ordinarios,
                v.vacantes_exonerados,
                v.icono,
                v.activo
            FROM vacantes v
            JOIN programa p ON v.programa_id = p.id
            WHERE v.id = :id";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vacante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$vacante) {
        throw new Exception('Vacante no encontrada');
    }
    
    echo json_encode(['success' => true, 'data' => $vacante]);
}

/**
 * Crea una nueva configuración de vacantes para un programa
 */
function crearVacante($dbh, $params) {
    // Verificar permisos
    if (!in_array($_SESSION['rol'], ['admin'])) {
        throw new Exception('No tiene permisos para crear vacantes');
    }
    
    $programa_id = intval($params['programa_id'] ?? 0);
    $vacantes_ordinarios = intval($params['vacantes_ordinarios'] ?? 20);
    $vacantes_exonerados = intval($params['vacantes_exonerados'] ?? 10);
    $icono = trim($params['icono'] ?? 'bi-mortarboard');
    $activo = isset($params['activo']) ? intval($params['activo']) : 1;
    
    if ($programa_id <= 0) {
        throw new Exception('Programa no válido');
    }
    
    if ($vacantes_ordinarios < 0 || $vacantes_exonerados < 0) {
        throw new Exception('Las vacantes no pueden ser negativas');
    }
    
    // Verificar que el programa existe
    $stmtCheck = $dbh->prepare("SELECT id FROM programa WHERE id = :id");
    $stmtCheck->execute([':id' => $programa_id]);
    if (!$stmtCheck->fetch()) {
        throw new Exception('El programa no existe');
    }
    
    // Verificar que no exista ya una configuración
    $stmtExist = $dbh->prepare("SELECT id FROM vacantes WHERE programa_id = :programa_id AND proceso_admision_id IS NULL");
    $stmtExist->execute([':programa_id' => $programa_id]);
    if ($stmtExist->fetch()) {
        throw new Exception('Ya existe una configuración de vacantes para este programa');
    }
    
    $sql = "INSERT INTO vacantes (programa_id, vacantes_ordinarios, vacantes_exonerados, icono, activo)
            VALUES (:programa_id, :vacantes_ordinarios, :vacantes_exonerados, :icono, :activo)";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([
        ':programa_id' => $programa_id,
        ':vacantes_ordinarios' => $vacantes_ordinarios,
        ':vacantes_exonerados' => $vacantes_exonerados,
        ':icono' => $icono,
        ':activo' => $activo
    ]);
    
    $newId = $dbh->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Vacantes creadas exitosamente',
        'id' => $newId
    ]);
}

/**
 * Actualiza una configuración de vacantes existente
 */
function actualizarVacante($dbh, $params) {
    // Verificar permisos
    if (!in_array($_SESSION['rol'], ['admin'])) {
        throw new Exception('No tiene permisos para actualizar vacantes');
    }
    
    $id = intval($params['id'] ?? 0);
    $vacantes_ordinarios = intval($params['vacantes_ordinarios'] ?? 20);
    $vacantes_exonerados = intval($params['vacantes_exonerados'] ?? 10);
    $icono = trim($params['icono'] ?? 'bi-mortarboard');
    $activo = isset($params['activo']) ? intval($params['activo']) : 1;
    
    if ($id <= 0) {
        throw new Exception('ID no válido');
    }
    
    if ($vacantes_ordinarios < 0 || $vacantes_exonerados < 0) {
        throw new Exception('Las vacantes no pueden ser negativas');
    }
    
    // Verificar que existe
    $stmtCheck = $dbh->prepare("SELECT id FROM vacantes WHERE id = :id");
    $stmtCheck->execute([':id' => $id]);
    if (!$stmtCheck->fetch()) {
        throw new Exception('Configuración de vacantes no encontrada');
    }
    
    $sql = "UPDATE vacantes 
            SET vacantes_ordinarios = :vacantes_ordinarios,
                vacantes_exonerados = :vacantes_exonerados,
                icono = :icono,
                activo = :activo,
                updated_at = NOW()
            WHERE id = :id";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([
        ':id' => $id,
        ':vacantes_ordinarios' => $vacantes_ordinarios,
        ':vacantes_exonerados' => $vacantes_exonerados,
        ':icono' => $icono,
        ':activo' => $activo
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Vacantes actualizadas exitosamente'
    ]);
}

/**
 * Elimina una configuración de vacantes
 */
function eliminarVacante($dbh, $params) {
    // Verificar permisos
    if (!in_array($_SESSION['rol'], ['admin'])) {
        throw new Exception('No tiene permisos para eliminar vacantes');
    }
    
    $id = intval($params['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('ID no válido');
    }
    
    $sql = "DELETE FROM vacantes WHERE id = :id";
    $stmt = $dbh->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Configuración de vacantes no encontrada');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Vacantes eliminadas exitosamente'
    ]);
}

/**
 * Obtiene vacantes para la vista pública (about_content.php)
 */
function obtenerVacantesPublicas($dbh) {
    $sql = "SELECT 
                p.nombre_programa,
                v.vacantes_ordinarios,
                v.vacantes_exonerados,
                (v.vacantes_ordinarios + v.vacantes_exonerados) as total_vacantes,
                v.icono
            FROM vacantes v
            JOIN programa p ON v.programa_id = p.id
            WHERE v.activo = 1 AND p.activo = 1
            ORDER BY p.nombre_programa";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $vacantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular total
    $total = 0;
    foreach ($vacantes as $v) {
        $total += intval($v['total_vacantes']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $vacantes,
        'total' => $total
    ]);
}

/**
 * Obtiene programas que no tienen configuración de vacantes
 */
function obtenerProgramasSinVacantes($dbh) {
    $sql = "SELECT p.id, p.nombre_programa
            FROM programa p
            LEFT JOIN vacantes v ON p.id = v.programa_id AND v.proceso_admision_id IS NULL
            WHERE p.activo = 1 AND v.id IS NULL
            ORDER BY p.nombre_programa";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $programas]);
}

/**
 * Obtiene estadísticas generales de vacantes
 */
function obtenerEstadisticas($dbh) {
    $sql = "SELECT 
                SUM(v.vacantes_ordinarios) as total_ordinarios,
                SUM(v.vacantes_exonerados) as total_exonerados,
                SUM(v.vacantes_ordinarios + v.vacantes_exonerados) as total_general,
                COUNT(*) as total_programas
            FROM vacantes v
            JOIN programa p ON v.programa_id = p.id
            WHERE v.activo = 1 AND p.activo = 1";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total_ordinarios' => intval($stats['total_ordinarios'] ?? 0),
            'total_exonerados' => intval($stats['total_exonerados'] ?? 0),
            'total_general' => intval($stats['total_general'] ?? 0),
            'total_programas' => intval($stats['total_programas'] ?? 0)
        ]
    ]);
}

/**
 * Obtiene las vacantes de un programa específico (para uso interno)
 * Esta función puede ser llamada desde otros controladores
 */
function getVacantesPorPrograma($dbh, $programa_id) {
    $sql = "SELECT vacantes_ordinarios, vacantes_exonerados, icono
            FROM vacantes 
            WHERE programa_id = :programa_id AND activo = 1 AND proceso_admision_id IS NULL
            LIMIT 1";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([':programa_id' => $programa_id]);
    $vacante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($vacante) {
        return [
            'ordinarios' => intval($vacante['vacantes_ordinarios']),
            'exonerados' => intval($vacante['vacantes_exonerados']),
            'total' => intval($vacante['vacantes_ordinarios']) + intval($vacante['vacantes_exonerados']),
            'icono' => $vacante['icono']
        ];
    }
    
    // Valores por defecto si no existe configuración
    return [
        'ordinarios' => 20,
        'exonerados' => 10,
        'total' => 30,
        'icono' => 'bi-mortarboard'
    ];
}

/**
 * Actualiza múltiples vacantes a la vez (edición masiva)
 */
function actualizarVacantesMasivo($dbh, $params) {
    // Verificar permisos
    if (!in_array($_SESSION['rol'], ['admin'])) {
        throw new Exception('No tiene permisos para actualizar vacantes');
    }
    
    $ids = $params['ids'] ?? [];
    $vacantes_ordinarios = intval($params['vacantes_ordinarios'] ?? 20);
    $vacantes_exonerados = intval($params['vacantes_exonerados'] ?? 10);
    $activo = $params['activo'] ?? null;
    
    if (empty($ids) || !is_array($ids)) {
        throw new Exception('No se seleccionaron programas');
    }
    
    if ($vacantes_ordinarios < 0 || $vacantes_exonerados < 0) {
        throw new Exception('Las vacantes no pueden ser negativas');
    }
    
    // Sanitizar IDs
    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, function($id) { return $id > 0; });
    
    if (empty($ids)) {
        throw new Exception('IDs no válidos');
    }
    
    // Construir la consulta de actualización
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $sql = "UPDATE vacantes 
            SET vacantes_ordinarios = ?,
                vacantes_exonerados = ?,
                updated_at = NOW()";
    
    $bindParams = [$vacantes_ordinarios, $vacantes_exonerados];
    
    // Solo actualizar estado si se especificó
    if ($activo !== null && $activo !== '') {
        $sql .= ", activo = ?";
        $bindParams[] = intval($activo);
    }
    
    $sql .= " WHERE id IN ($placeholders)";
    $bindParams = array_merge($bindParams, $ids);
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute($bindParams);
    
    $affectedRows = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => "Se actualizaron $affectedRows programa(s) exitosamente",
        'affected' => $affectedRows
    ]);
}
