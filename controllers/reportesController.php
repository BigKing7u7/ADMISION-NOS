<?php
// controllers/reportesController.php - Controlador completo de reportes
require_once '../config.php';
require_once '../includes/dbconnection.php';

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'listado_postulantes':
            echo json_encode(listado_postulantes($dbh));
            break;
            
        case 'inscripciones_por_programa':
            echo json_encode(inscripciones_por_programa($dbh));
            break;
            
        case 'inscripciones_por_modalidad':
            echo json_encode(inscripciones_por_modalidad($dbh));
            break;
            
        case 'inscripciones_por_genero':
            echo json_encode(inscripciones_por_genero($dbh));
            break;
            
        case 'inscripciones_por_estado':
            echo json_encode(inscripciones_por_estado($dbh));
            break;
            
        case 'inscripciones_por_periodo':
            echo json_encode(inscripciones_por_periodo($dbh));
            break;
            
        case 'edad_promedio':
            echo json_encode(edad_promedio($dbh));
            break;
            
        case 'documentos_estado':
            echo json_encode(documentos_estado($dbh));
            break;
            
        case 'exonerados_por_tipo':
            echo json_encode(exonerados_por_tipo($dbh));
            break;
            
        case 'estadisticas_generales':
            echo json_encode(estadisticas_generales($dbh));
            break;
            
        case 'tendencias_mensuales':
            echo json_encode(tendencias_mensuales($dbh));
            break;
            
        case 'programas_top':
            echo json_encode(programas_top($dbh));
            break;
            
        default:
            throw new Exception('Acción no válida: ' . $action);
    }
} catch (Exception $e) {
    http_response_code(500);
    error_log("Error en reportesController: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
} catch (Error $e) {
    http_response_code(500);
    error_log("Error fatal en reportesController: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
}

function listado_postulantes($dbh) {
    try {
        $stmt = $dbh->query("
            SELECT 
                p.dni,
                CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) as nombre,
                pr.nombre_programa as programa,
                m.nombre as modalidad,
                ei.nombre as estado
            FROM inscripcion i
            LEFT JOIN postulante p ON i.postulante_id = p.id
            LEFT JOIN inscripcion_programa ip ON i.id = ip.inscripcion_id AND ip.orden = 1
            LEFT JOIN programa pr ON ip.programa_id = pr.id
            LEFT JOIN modalidad m ON i.modalidad_id = m.id
            LEFT JOIN estado_inscripcion ei ON i.estado_inscripcion_id = ei.id
            WHERE i.activo = 1
            ORDER BY p.apellido_paterno, p.apellido_materno
        ");
        
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function inscripciones_por_programa($dbh) {
    try {
        $stmt = $dbh->query("
            SELECT 
                pr.nombre_programa as programa,
                COUNT(i.id) as total
            FROM programa pr
            LEFT JOIN inscripcion_programa ip ON pr.id = ip.programa_id
            LEFT JOIN inscripcion i ON ip.inscripcion_id = i.id AND i.activo = 1
            WHERE pr.activo = 1
            GROUP BY pr.id
            ORDER BY total DESC, pr.nombre_programa
        ");
        
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function inscripciones_por_modalidad($dbh) {
    try {
        $stmt = $dbh->query("
            SELECT 
                m.nombre as modalidad,
                COUNT(i.id) as total
            FROM modalidad m
            LEFT JOIN inscripcion i ON m.id = i.modalidad_id AND i.activo = 1
            WHERE m.activo = 1
            GROUP BY m.id
            ORDER BY total DESC
        ");
        
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function inscripciones_por_genero($dbh) {
    try {
        $stmt = $dbh->query("
            SELECT 
                g.nombre as genero,
                COUNT(i.id) as total
            FROM genero g
            LEFT JOIN postulante p ON g.id = p.genero_id
            LEFT JOIN inscripcion i ON p.id = i.postulante_id AND i.activo = 1
            WHERE g.activo = 1
            GROUP BY g.id
            ORDER BY total DESC
        ");
        
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function inscripciones_por_estado($dbh) {
    try {
        $stmt = $dbh->query("
            SELECT 
                ei.nombre as estado,
                ei.color,
                COUNT(i.id) as total
            FROM estado_inscripcion ei
            LEFT JOIN inscripcion i ON ei.id = i.estado_inscripcion_id AND i.activo = 1
            WHERE ei.activo = 1
            GROUP BY ei.id
            ORDER BY total DESC
        ");
        
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function inscripciones_por_periodo($dbh) {
    $stmt = $dbh->query("
        SELECT 
            pa.nombre as periodo,
            COUNT(i.id) as total
        FROM proceso_admision pa
        LEFT JOIN inscripcion i ON pa.id = i.proceso_admision_id AND i.activo = 1
        WHERE pa.activo = 1
        GROUP BY pa.id
        ORDER BY pa.nombre DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function edad_promedio($dbh) {
    $stmt = $dbh->query("
        SELECT 
            AVG(YEAR(CURDATE()) - YEAR(p.fecha_nacimiento)) as edad_promedio,
            MIN(YEAR(CURDATE()) - YEAR(p.fecha_nacimiento)) as edad_minima,
            MAX(YEAR(CURDATE()) - YEAR(p.fecha_nacimiento)) as edad_maxima
        FROM postulante p
        LEFT JOIN inscripcion i ON p.id = i.postulante_id AND i.activo = 1
        WHERE i.id IS NOT NULL
    ");
    
    return ['success' => true, 'data' => $stmt->fetch(PDO::FETCH_ASSOC)];
}

function documentos_estado($dbh) {
    $stmt = $dbh->query("
        SELECT 
            di.estado,
            COUNT(*) as total
        FROM documento_inscripcion di
        LEFT JOIN inscripcion i ON di.inscripcion_id = i.id AND i.activo = 1
        WHERE i.id IS NOT NULL AND di.es_ultima_version = 1
        GROUP BY di.estado
        ORDER BY total DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function exonerados_por_tipo($dbh) {
    $stmt = $dbh->query("
        SELECT 
            te.nombre as tipo_exoneracion,
            COUNT(i.id) as total
        FROM tipo_exoneracion te
        LEFT JOIN inscripcion i ON te.id = i.tipo_exoneracion_id AND i.activo = 1
        WHERE te.activo = 1
        GROUP BY te.id
        ORDER BY total DESC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function estadisticas_generales($dbh) {
    try {
        $stats = [];
        
        // Total de postulantes con inscripciones activas
        $stmt = $dbh->query("SELECT COUNT(DISTINCT p.id) as total FROM postulante p INNER JOIN inscripcion i ON p.id = i.postulante_id WHERE i.activo = 1");
        $stats['total_postulantes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Inscripciones activas
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM inscripcion WHERE activo = 1");
        $stats['inscripciones_activas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Matriculados
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM inscripcion WHERE estado_inscripcion_id = 2 AND activo = 1");
        $stats['matriculados'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Programas activos
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM programa WHERE activo = 1");
        $stats['programas_activos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Documentos pendientes
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM documento_inscripcion di INNER JOIN inscripcion i ON di.inscripcion_id = i.id WHERE di.estado = 'Pendiente' AND di.es_ultima_version = 1 AND i.activo = 1");
        $stats['documentos_pendientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Inscripciones hoy
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM inscripcion WHERE DATE(fecha_inscripcion) = CURDATE() AND activo = 1");
        $stats['inscripciones_hoy'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        return ['success' => true, 'data' => $stats];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function tendencias_mensuales($dbh) {
    $stmt = $dbh->query("
        SELECT 
            DATE_FORMAT(fecha_inscripcion, '%Y-%m') as mes,
            COUNT(*) as total
        FROM inscripcion
        WHERE activo = 1 AND fecha_inscripcion >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(fecha_inscripcion, '%Y-%m')
        ORDER BY mes ASC
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function programas_top($dbh) {
    $stmt = $dbh->query("
        SELECT 
            pr.nombre_programa as programa,
            COUNT(i.id) as total
        FROM programa pr
        LEFT JOIN inscripcion_programa ip ON pr.id = ip.programa_id AND ip.orden = 1
        LEFT JOIN inscripcion i ON ip.inscripcion_id = i.id AND i.activo = 1
        WHERE pr.activo = 1
        GROUP BY pr.id
        ORDER BY total DESC
        LIMIT 5
    ");
    
    return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}
?>
