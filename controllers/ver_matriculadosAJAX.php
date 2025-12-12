<?php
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

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'secretario', 'revisor'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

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
        case 'obtener_programas':
            obtenerProgramas($dbh);
            break;
            
        case 'obtener_procesos':
            obtenerProcesos($dbh);
            break;
            
        case 'obtener_estadisticas_vacantes':
            obtenerEstadisticasVacantes($dbh);
            break;
            
        case 'listar_matriculados':
            listarMatriculados($dbh, $input);
            break;
            
        case 'obtener_estadisticas_matriculados':
            obtenerEstadisticasMatriculados($dbh, $input);
            break;
            
        case 'obtener_matriculado':
            obtenerMatriculado($dbh, $input);
            break;
            
        case 'obtener_documentos':
            obtenerDocumentos($dbh, $input);
            break;
            
        case 'eliminar_matriculado':
            eliminarMatriculado($dbh, $input);
            break;
            
        default:
            throw new Exception('Acción no válida: ' . $action);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Función para obtener programas
function obtenerProgramas($dbh) {
    $sql = "SELECT id, nombre_programa FROM programa WHERE activo = 1 ORDER BY nombre_programa";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $programas]);
}

// Función para obtener procesos de admisión
function obtenerProcesos($dbh) {
    $sql = "SELECT id, nombre FROM proceso_admision WHERE activo = 1 ORDER BY nombre DESC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $procesos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $procesos]);
}

// Función para obtener estadísticas de vacantes
function obtenerEstadisticasVacantes($dbh) {
    // Incluir JOIN con tabla vacantes para obtener límites dinámicos
    $sql = "SELECT 
                pr.id as programa_id,
                pr.nombre_programa,
                pr.codigo,
                pr.facultad,
                COALESCE(v.vacantes_ordinarios, 20) as limite_ordinarios_config,
                COALESCE(v.vacantes_exonerados, 10) as limite_exonerados_config,
                COALESCE(v.icono, 'bi-mortarboard') as icono_programa,
                COALESCE(ordinarios.contador, 0) as ordinarios_matriculados,
                COALESCE(exonerados.contador, 0) as exonerados_matriculados,
                COALESCE(observados.contador, 0) as observados,
                (COALESCE(ordinarios.contador, 0) + COALESCE(exonerados.contador, 0)) as total_matriculados
            FROM programa pr
            LEFT JOIN vacantes v ON v.programa_id = pr.id AND v.activo = 1 AND v.proceso_admision_id IS NULL
            LEFT JOIN (
                SELECT ip.programa_id, COUNT(*) as contador
                FROM postulante p
                JOIN inscripcion i ON i.postulante_id = p.id
                JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
                WHERE i.estado_inscripcion_id = 2 AND i.modalidad_id = 1 AND i.activo = 1 AND p.activo = 1
                GROUP BY ip.programa_id
            ) ordinarios ON ordinarios.programa_id = pr.id
            LEFT JOIN (
                SELECT ip.programa_id, COUNT(*) as contador
                FROM postulante p
                JOIN inscripcion i ON i.postulante_id = p.id
                JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
                WHERE i.estado_inscripcion_id = 2 AND i.modalidad_id != 1 AND i.activo = 1 AND p.activo = 1
                GROUP BY ip.programa_id
            ) exonerados ON exonerados.programa_id = pr.id
            LEFT JOIN (
                SELECT ip.programa_id, COUNT(*) as contador
                FROM postulante p
                JOIN inscripcion i ON i.postulante_id = p.id
                JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
                WHERE i.estado_inscripcion_id = 3 AND i.activo = 1 AND p.activo = 1
                GROUP BY ip.programa_id
            ) observados ON observados.programa_id = pr.id
            WHERE pr.activo = 1
            ORDER BY pr.nombre_programa";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $vacantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($vacantes as &$vacante) {
        // LÍMITES POR PROGRAMA - AHORA DINÁMICOS DESDE LA TABLA VACANTES
        // Si no existe configuración, usa valores por defecto (20/10)
        $limite_ordinarios = intval($vacante['limite_ordinarios_config'] ?? 20);
        $limite_exonerados = intval($vacante['limite_exonerados_config'] ?? 10);
        $limite_total = $limite_ordinarios + $limite_exonerados;
        
        $ordinarios_matriculados = intval($vacante['ordinarios_matriculados']);
        $exonerados_matriculados = intval($vacante['exonerados_matriculados']);
        $total_observados = intval($vacante['observados']);
        
        // FLEXIBILIDAD: Transferir cupos no usados de exonerados a ordinarios
        $exonerados_no_utilizados = max(0, $limite_exonerados - $exonerados_matriculados);
        $cupos_ordinarios_efectivos = $limite_ordinarios + $exonerados_no_utilizados;
        $hay_flexibilidad = $exonerados_no_utilizados > 0;
        
        // Total de matriculados (ordinarios + exonerados)
        $total_matriculados = $ordinarios_matriculados + $exonerados_matriculados;
        
        // Cupos disponibles totales
        $ordinarios_disponibles = max(0, $cupos_ordinarios_efectivos - $ordinarios_matriculados);
        $exonerados_disponibles = max(0, $limite_exonerados - $exonerados_matriculados);
        $cupos_disponibles = max(0, $limite_total - $total_matriculados);
        
        // Estado del programa
        if ($total_matriculados >= $limite_total) {
            $estado = 'completo';
            $estado_texto = 'Completo';
        } elseif ($total_matriculados >= ($limite_total * 0.8)) {
            $estado = 'casi_completo';
            $estado_texto = 'Casi Completo';
        } else {
            $estado = 'disponible';
            $estado_texto = 'Disponible';
        }
        
        // Asignar valores para el frontend
        $vacante['estado_programa'] = $estado;
        $vacante['estado_texto'] = $estado_texto;
        $vacante['limite_total'] = $limite_total;
        $vacante['limite_ordinarios'] = $limite_ordinarios;
        $vacante['limite_exonerados'] = $limite_exonerados;
        $vacante['total_matriculados'] = $total_matriculados;
        $vacante['cupos_disponibles'] = $cupos_disponibles;
        $vacante['ordinarios_matriculados'] = $ordinarios_matriculados;
        $vacante['exonerados_matriculados'] = $exonerados_matriculados;
        $vacante['total_observados'] = $total_observados;
        $vacante['ordinarios_disponibles'] = $ordinarios_disponibles;
        $vacante['exonerados_disponibles'] = $exonerados_disponibles;
        $vacante['cupos_ordinarios_efectivos'] = $cupos_ordinarios_efectivos;
        $vacante['exonerados_no_utilizados'] = $exonerados_no_utilizados;
        $vacante['hay_flexibilidad'] = $hay_flexibilidad;
        $vacante['porcentaje_ocupacion'] = $limite_total > 0 ? round(($total_matriculados / $limite_total) * 100, 1) : 0;
    }
    
    echo json_encode(['success' => true, 'data' => $vacantes]);
}

// Función para listar matriculados con paginación
function listarMatriculados($dbh, $params) {
    $page = intval($params['page'] ?? 1);
    $limit = intval($params['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    $where = [];
    $bind = [];

    // Los matriculados son inscripciones con estado_inscripcion_id = 2 (MATRICULADO)
    $where[] = 'i.id IS NOT NULL';
    $where[] = 'i.estado_inscripcion_id = 2';
    $where[] = 'i.activo = 1';
    $where[] = 'p.activo = 1';

    // Filtros
    if (!empty($params['estado']) && $params['estado'] !== '') {
        // Si es 1 = INSCRITO, pero queremos solo matriculados, no aplicamos
        // Si es 2 = MATRICULADO, ya está aplicado arriba
        // Si es 3 = OBSERVADO, cambiamos el filtro
        if ($params['estado'] == '3') {
            $where[1] = 'i.estado_inscripcion_id = 3';
        }
    }
    
    if (!empty($params['programa']) && $params['programa'] !== '') {
        $where[] = 'ip.programa_id = :programa';
        $bind[':programa'] = $params['programa'];
    }
    
    if (!empty($params['proceso']) && $params['proceso'] !== '') {
        $where[] = 'i.proceso_admision_id = :proceso';
        $bind[':proceso'] = $params['proceso'];
    }
    
    if (!empty($params['modalidad']) && $params['modalidad'] !== '') {
        $where[] = 'i.modalidad_id = :modalidad';
        $bind[':modalidad'] = $params['modalidad'];
    }
    
    if (!empty($params['search']) && $params['search'] !== '') {
        $where[] = '(
            p.dni LIKE :search OR
            p.nombres LIKE :search OR
            p.apellido_paterno LIKE :search OR
            p.apellido_materno LIKE :search OR
            p.email LIKE :search OR
            pr.nombre_programa LIKE :search
        )';
        $bind[':search'] = '%' . $params['search'] . '%';
    }

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT 
        p.dni,
        CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) as nombre_completo,
        p.email,
        p.telefono,
        i.codigo_inscripcion,
        i.fecha_inscripcion,
        pr.nombre_programa AS programa_principal,
        m.nombre AS modalidad,
        m.id AS modalidad_id,
        te.nombre AS tipo_exoneracion,
        pa.nombre AS proceso_admision,
        ei.nombre AS estado_inscripcion,
        ei.color AS estado_color,
        i.estado_inscripcion_id,
        CASE WHEN i.estado_inscripcion_id = 3 THEN 1 ELSE 0 END as es_observado,
        CASE WHEN i.modalidad_id = 1 THEN 1 ELSE 0 END as es_ordinario,
        CASE WHEN te.id = 6 THEN 1 ELSE 0 END as es_cepre,
        i.fecha_inscripcion AS fecha_inscripcion_formatted
    FROM postulante p
    JOIN inscripcion i ON i.postulante_id = p.id
    LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
    LEFT JOIN programa pr ON ip.programa_id = pr.id
    LEFT JOIN modalidad m ON i.modalidad_id = m.id
    LEFT JOIN tipo_exoneracion te ON i.tipo_exoneracion_id = te.id
    LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
    LEFT JOIN estado_inscripcion ei ON i.estado_inscripcion_id = ei.id
    $whereSQL
    ORDER BY i.fecha_inscripcion DESC
    LIMIT :limit OFFSET :offset";

    $stmt = $dbh->prepare($sql);
    foreach ($bind as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $matriculados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear datos para el frontend
    foreach ($matriculados as &$mat) {
        $mat['estado_texto'] = $mat['estado_inscripcion'];
        $mat['estado_clase'] = $mat['es_observado'] ? 'observado' : 'matriculado';
        $mat['tipo_exoneracion'] = $mat['tipo_exoneracion'] ?? 'Sin exoneración';
        
        if ($mat['fecha_inscripcion']) {
            $fecha = new DateTime($mat['fecha_inscripcion']);
            $mat['fecha_inscripcion'] = $fecha->format('d/m/Y');
        }
    }

    // Obtener total de registros
    $sqlTotal = "SELECT COUNT(*) as total
        FROM postulante p
        JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        $whereSQL";
    
    $stmtTotal = $dbh->prepare($sqlTotal);
    foreach ($bind as $k => $v) {
        $stmtTotal->bindValue($k, $v);
    }
    $stmtTotal->execute();
    $total = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];

    // Totales
    $sqlTotals = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN i.estado_inscripcion_id = 3 THEN 1 ELSE 0 END) as observados
        FROM postulante p
        JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        WHERE i.estado_inscripcion_id = 2 AND i.activo = 1 AND p.activo = 1";
    
    // Aplicar mismos filtros menos el de estado
    $whereTotals = [];
    foreach ($where as $idx => $w) {
        if ($idx != 1) { // Excluir el filtro de estado_inscripcion_id
            $whereTotals[] = $w;
        }
    }
    if (!empty($whereTotals)) {
        $sqlTotals .= ' AND ' . implode(' AND ', $whereTotals);
    }
    
    $stmtTotals = $dbh->prepare($sqlTotals);
    foreach ($bind as $k => $v) {
        if (strpos($k, ':estado') === false) { // Excluir bind de estado
            $stmtTotals->bindValue($k, $v);
        }
    }
    $stmtTotals->execute();
    $totals = $stmtTotals->fetch(PDO::FETCH_ASSOC);

    $total_pages = ceil($total / $limit);

    echo json_encode([
        'success' => true,
        'data' => $matriculados,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => intval($total),
            'per_page' => $limit
        ],
        'totals' => [
            'total' => intval($totals['total']),
            'observados' => intval($totals['observados'])
        ]
    ]);
}

// Función para obtener estadísticas de matriculados
function obtenerEstadisticasMatriculados($dbh, $params) {
    $where = [];
    $bind = [];

    $where[] = 'i.id IS NOT NULL';
    $where[] = 'i.estado_inscripcion_id = 2';
    $where[] = 'i.activo = 1';
    $where[] = 'p.activo = 1';

    // Aplicar filtros si existen
    if (!empty($params['programa']) && $params['programa'] !== '') {
        $where[] = 'ip.programa_id = :programa';
        $bind[':programa'] = $params['programa'];
    }
    
    if (!empty($params['proceso']) && $params['proceso'] !== '') {
        $where[] = 'i.proceso_admision_id = :proceso';
        $bind[':proceso'] = $params['proceso'];
    }

    $whereSQL = 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT 
        COUNT(*) as total_matriculados,
        SUM(CASE WHEN i.estado_inscripcion_id = 3 THEN 1 ELSE 0 END) as total_observados
        FROM postulante p
        JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        $whereSQL";

    $stmt = $dbh->prepare($sql);
    foreach ($bind as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => [
            'total_matriculados' => intval($stats['total_matriculados']),
            'total_observados' => intval($stats['total_observados'])
        ]
    ]);
}

// Función para obtener un matriculado específico
function obtenerMatriculado($dbh, $params) {
    if (empty($params['dni'])) {
        throw new Exception('DNI no especificado');
    }

    $sql = "SELECT 
        p.dni,
        CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) as nombre_completo,
        p.email,
        p.telefono,
        p.fecha_nacimiento,
        i.codigo_inscripcion,
        pr.nombre_programa AS programa_principal,
        m.nombre AS modalidad,
        te.nombre AS tipo_exoneracion,
        ei.nombre AS estado_inscripcion,
        i.fecha_inscripcion
    FROM postulante p
    JOIN inscripcion i ON i.postulante_id = p.id
    LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
    LEFT JOIN programa pr ON ip.programa_id = pr.id
    LEFT JOIN modalidad m ON i.modalidad_id = m.id
    LEFT JOIN tipo_exoneracion te ON i.tipo_exoneracion_id = te.id
    LEFT JOIN estado_inscripcion ei ON i.estado_inscripcion_id = ei.id
    WHERE p.dni = :dni AND i.estado_inscripcion_id = 2 AND i.activo = 1 AND p.activo = 1
    LIMIT 1";

    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':dni', $params['dni']);
    $stmt->execute();
    $matriculado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$matriculado) {
        throw new Exception('Matriculado no encontrado');
    }

    $matriculado['estado_texto'] = $matriculado['estado_inscripcion'];
    $matriculado['estado_clase'] = 'matriculado';

    echo json_encode([
        'success' => true,
        'data' => $matriculado
    ]);
}

// Función para obtener documentos de un matriculado
function obtenerDocumentos($dbh, $params) {
    if (empty($params['dni'])) {
        throw new Exception('DNI no especificado');
    }

    $sql = "SELECT 
        d.id AS documento_id,
        d.nombre_doc AS tipo_documento,
        di.archivo_path,
        di.estado AS estado_documento,
        di.observaciones AS comentario,
        di.fecha_subida,
        di.fecha_revision,
        SUBSTRING_INDEX(di.archivo_path, '/', -1) AS nombre_archivo
    FROM postulante p
    JOIN inscripcion i ON i.postulante_id = p.id
    JOIN documento_inscripcion di ON di.inscripcion_id = i.id AND di.es_ultima_version = 1
    JOIN documento d ON di.documento_id = d.id
    WHERE p.dni = :dni AND i.estado_inscripcion_id = 2 AND i.activo = 1
    ORDER BY d.orden";

    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':dni', $params['dni']);
    $stmt->execute();
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $documentos
    ]);
}

// Función para eliminar un matriculado (marcar como inactivo)
function eliminarMatriculado($dbh, $params) {
    if (empty($params['dni'])) {
        throw new Exception('DNI no especificado');
    }

    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, ['admin', 'secretario'])) {
        throw new Exception('No tiene permisos para eliminar matriculados');
    }

    // Obtener la inscripción del postulante
    $sql = "SELECT i.id 
        FROM postulante p
        JOIN inscripcion i ON i.postulante_id = p.id
        WHERE p.dni = :dni AND i.estado_inscripcion_id = 2 AND i.activo = 1
        LIMIT 1";

    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':dni', $params['dni']);
    $stmt->execute();
    $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$inscripcion) {
        throw new Exception('Matriculado no encontrado');
    }

    // Marcar inscripción como inactiva y cambiar estado a INSCRITO (1)
    $sqlUpdate = "UPDATE inscripcion 
        SET activo = 0, 
            estado_inscripcion_id = 1,
            updated_at = NOW()
        WHERE id = :inscripcion_id";

    $stmtUpdate = $dbh->prepare($sqlUpdate);
    $stmtUpdate->bindValue(':inscripcion_id', $inscripcion['id']);
    $stmtUpdate->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Matriculado eliminado exitosamente'
    ]);
}
?>
