<?php
// controllers/auditoriaController.php - Controlador completo de auditoría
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
        case 'cambios':
            echo json_encode(obtenerCambios($dbh));
            break;
            
        case 'accesos':
            echo json_encode(obtenerAccesos($dbh));
            break;
            
        case 'actividad':
            echo json_encode(obtenerActividad($dbh));
            break;
            
        case 'estadisticas':
            echo json_encode(obtenerEstadisticas($dbh));
            break;
            
        case 'por_tabla':
            echo json_encode(obtenerPorTabla($dbh));
            break;
            
        case 'por_usuario':
            echo json_encode(obtenerPorUsuario($dbh));
            break;
            
        case 'timeline':
            echo json_encode(obtenerTimeline($dbh));
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function obtenerCambios($dbh) {
    $filtroTabla = $_POST['tabla'] ?? null;
    $filtroUsuario = $_POST['usuario'] ?? null;
    $filtroFechaInicio = $_POST['fecha_inicio'] ?? null;
    $filtroFechaFin = $_POST['fecha_fin'] ?? null;
    
    $where = [];
    $params = [];
    
    if ($filtroTabla) {
        $where[] = 'tabla = :tabla';
        $params[':tabla'] = $filtroTabla;
    }
    
    if ($filtroUsuario) {
        $where[] = 'usuario LIKE :usuario';
        $params[':usuario'] = '%' . $filtroUsuario . '%';
    }
    
    if ($filtroFechaInicio) {
        $where[] = 'DATE(fecha_hora) >= :fecha_inicio';
        $params[':fecha_inicio'] = $filtroFechaInicio;
    }
    
    if ($filtroFechaFin) {
        $where[] = 'DATE(fecha_hora) <= :fecha_fin';
        $params[':fecha_fin'] = $filtroFechaFin;
    }
    
    $whereSQL = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "SELECT 
        id,
        tabla,
        registro_id,
        usuario,
        accion,
        campo,
        valor_anterior,
        valor_nuevo,
        fecha_hora,
        ip_address
    FROM auditoria_general
    $whereSQL
    ORDER BY fecha_hora DESC
    LIMIT 1000";
    
    if (count($params) > 0) {
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);
    } else {
        $stmt = $dbh->query($sql);
    }
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerAccesos($dbh) {
    // Los accesos se obtienen de auditoria_general filtrando por acciones específicas
    // Por ahora devolvemos los últimos eventos
    $stmt = $dbh->query("
        SELECT DISTINCT
            usuario,
            DATE(fecha_hora) as fecha,
            TIME(fecha_hora) as hora,
            ip_address as ip,
            CASE 
                WHEN accion = 'UPDATE' THEN 'Acceso'
                ELSE 'Otro'
            END as tipo
        FROM auditoria_general
        WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY usuario, DATE(fecha_hora), TIME(fecha_hora), ip_address, accion
        ORDER BY fecha DESC, hora DESC
        LIMIT 500
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerActividad($dbh) {
    $stmt = $dbh->query("
        SELECT 
            usuario,
            accion,
            CONCAT(tabla, ' - ', campo) as detalle,
            DATE_FORMAT(fecha_hora, '%Y-%m-%d %H:%i:%s') as fecha,
            ip_address as ip
        FROM auditoria_general
        WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY fecha_hora DESC
        LIMIT 500
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerEstadisticas($dbh) {
    $stats = [];
    
    // Total de registros en auditoría
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM auditoria_general");
    $stats['total_registros'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Registros hoy
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM auditoria_general WHERE DATE(fecha_hora) = CURDATE()");
    $stats['registros_hoy'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Registros esta semana
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM auditoria_general WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['registros_semana'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Registros este mes
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM auditoria_general WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stats['registros_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Tablas más auditadas
    $stmt = $dbh->query("SELECT tabla, COUNT(*) as total FROM auditoria_general GROUP BY tabla ORDER BY total DESC LIMIT 5");
    $stats['tablas_auditadas'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Acciones más frecuentes
    $stmt = $dbh->query("SELECT accion, COUNT(*) as total FROM auditoria_general GROUP BY accion ORDER BY total DESC");
    $stats['acciones_frecuentes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Usuarios más activos
    $stmt = $dbh->query("SELECT usuario, COUNT(*) as total FROM auditoria_general WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY usuario ORDER BY total DESC LIMIT 10");
    $stats['usuarios_activos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return ['success' => true, 'data' => $stats];
}

function obtenerPorTabla($dbh) {
    $stmt = $dbh->query("
        SELECT 
            tabla,
            COUNT(*) as total
        FROM auditoria_general
        GROUP BY tabla
        ORDER BY total DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerPorUsuario($dbh) {
    $stmt = $dbh->query("
        SELECT 
            usuario,
            COUNT(*) as total
        FROM auditoria_general
        WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY usuario
        ORDER BY total DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function obtenerTimeline($dbh) {
    $stmt = $dbh->query("
        SELECT 
            id,
            tabla,
            registro_id,
            usuario,
            accion,
            campo,
            DATE_FORMAT(fecha_hora, '%Y-%m-%d %H:%i:%s') as fecha,
            ip_address
        FROM auditoria_general
        WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY fecha_hora DESC
        LIMIT 100
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}
?>

