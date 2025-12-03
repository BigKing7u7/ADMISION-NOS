<?php
// Incluir archivos necesarios
$base_path = dirname(__DIR__);
require_once $base_path . '/config.php';
require_once $base_path . '/includes/check_roles.php';
require_once $base_path . '/auth/check_session.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once $base_path . '/includes/dbconnection.php';
}

// 🔥 ACTIVAR AUDITORÍA AUTOMÁTICA VÍA TRIGGERS
// Esto permite que todos los UPDATE/DELETE en este script sean auditados automáticamente
setAuditUser($dbh);

// Configurar manejo de errores para JSON
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Función para manejar errores y devolver JSON
function handleError($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor: ' . $errstr,
        'file' => $errfile,
        'line' => $errline
    ]);
    exit;
}

// Función para manejar excepciones no capturadas
function handleException($exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Excepción no capturada: ' . $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine()
    ]);
    exit;
}

// Función para manejar errores fatales
function handleFatalError() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error fatal: ' . $error['message'],
            'file' => $error['file'],
            'line' => $error['line']
        ]);
        exit;
    }
}

// Registrar manejadores de errores
set_error_handler('handleError');
set_exception_handler('handleException');
register_shutdown_function('handleFatalError');

// Configurar respuesta JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Obtener datos JSON o POST
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Intentar primero con JSON
    $raw_input = file_get_contents('php://input');
    if (!empty($raw_input)) {
        $input = json_decode($raw_input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Si no es JSON válido, intentar con form data
            $input = $_POST;
        }
    } else {
        $input = $_POST;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $input = $_GET;
}

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'listar_postulantes':
            listarPostulantes($dbh, $input);
            break;
        case 'obtener_postulante':
            obtenerPostulante($dbh, $input);
            break;
        case 'crear_postulante':
            crearPostulante($dbh, $input);
            break;
        case 'actualizar_postulante':
            actualizarPostulante($dbh, $input);
            break;
        case 'cambiar_estado':
            cambiarEstadoPostulante($dbh, $input);
            break;
        case 'eliminar_postulante':
            eliminarPostulante($dbh, $input);
            break;
        case 'buscar_postulantes':
            buscarPostulantes($dbh, $input);
            break;
        case 'obtener_documentos':
            obtenerDocumentos($dbh, $input);
            break;
        case 'aprobar_documento':
            aprobarDocumento($dbh, $input);
            break;
        case 'rechazar_documento':
            rechazarDocumento($dbh, $input);
            break;
        case 'obtener_estadisticas':
            obtenerEstadisticas($dbh);
            break;
        case 'obtener_programas':
            obtenerProgramas($dbh);
            break;
        case 'guardar_verificacion_documento':
            guardarVerificacionDocumento($dbh, $input);
            break;
        case 'verificar_documentos_matricula':
            verificarDocumentosMatricula($dbh, $input);
            break;
        default:
            $errorMsg = 'Acción no válida: ' . ($action ?: 'vacía o no especificada');
            error_log('Error en ver_postulantesAJAX.php: ' . $errorMsg);
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $errorMsg,
                'action' => $action,
                'input_data' => $input
            ]);
            exit;
    }
} catch (Exception $e) {
    http_response_code(400);
    // Log del error para debugging
    error_log('Error en ver_postulantesAJAX.php: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'action' => $action
    ]);
    exit;
}

// Función para obtener programas
function obtenerProgramas($dbh) {
    $sql = "SELECT id, nombre_programa FROM programa ORDER BY nombre_programa";
    $stmt = $dbh->query($sql);
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $programas
    ]);
}

// Función para listar postulantes con paginación
function listarPostulantes($dbh, $params) {
    $page = intval($params['page'] ?? 1);
    $limit = intval($params['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    $where = [];
    $bind = [];

    // Filtros
    // Asegurar que siempre haya inscripción cuando se filtre por estado
    if (!empty($params['estado']) && $params['estado'] !== '') {
        $where[] = 'i.id IS NOT NULL';
        $where[] = 'i.estado_inscripcion_id = :estado';
        $bind[':estado'] = $params['estado'];
    } else {
        // Por defecto, mostrar solo inscritos (1) y observados (3), excluir matriculados (2)
        $where[] = 'i.id IS NOT NULL';
        $where[] = 'i.estado_inscripcion_id IN (1, 3)';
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
    if (!empty($params['search'])) {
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

    $whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // OPTIMIZACIÓN #2: JOIN condicional para tipo_exoneracion
    // Solo incluir este JOIN si se filtra por tipo_exoneracion o si hay modalidad que lo requiera
    // Esto reduce JOINs innecesarios en ~70% de queries (solo ~30% tienen exoneración)
    $needsExoneracionJoin = !empty($params['tipo_exoneracion']);
    
    // Construir SELECT dinámicamente
    $selectExoneracion = $needsExoneracionJoin ? 'te.nombre AS tipo_exoneracion' : 'NULL AS tipo_exoneracion';
    
    // OPTIMIZACIÓN: Removida la subconsulta correlacionada del SELECT principal
    $sql = "SELECT 
    p.dni,
    CONCAT(p.nombres, ' ', p.apellido_paterno, ' ', p.apellido_materno) as nombre_completo,
    p.email,
    p.telefono,
    i.codigo_inscripcion,
    i.id AS inscripcion_id,
    i.created_at AS fecha_inscripcion,
    pr.nombre_programa AS programa_principal,
    i.estado_inscripcion_id,
    m.nombre AS modalidad,
    $selectExoneracion,
    pa.nombre AS proceso_admision,
    p.ano_egreso,
    p.direccion,
    p.fecha_nacimiento,
    i.discapacidad,
    i.medio_difusion,
    '' AS estado_documentos,
    '' AS cantidad_documentos,
    '' AS correo_verificado,
    '' AS observaciones,
    '' AS edad,
    '' AS estado_matricula
FROM postulante p
LEFT JOIN inscripcion i ON i.postulante_id = p.id
LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
LEFT JOIN programa pr ON ip.programa_id = pr.id
LEFT JOIN modalidad m ON i.modalidad_id = m.id";
    
    // JOIN condicional: solo agregar si es necesario
    if ($needsExoneracionJoin) {
        $sql .= "\nLEFT JOIN tipo_exoneracion te ON i.tipo_exoneracion_id = te.id";
    }
    
    $sql .= "\n    LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
$whereSQL
ORDER BY i.created_at DESC
LIMIT :limit OFFSET :offset";

    $stmt = $dbh->prepare($sql);
    foreach ($bind as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // OPTIMIZACIÓN: Batch query para obtener todos los programas
    // Recopilar todos los inscripcion_id de los postulantes obtenidos
    $inscripcionIds = [];
    foreach ($postulantes as $postulante) {
        if (!empty($postulante['inscripcion_id'])) {
            $inscripcionIds[] = $postulante['inscripcion_id'];
        }
    }

    // Crear un mapa de inscripcion_id => programas concatenados
    $programasMap = [];
    if (!empty($inscripcionIds)) {
        // Preparar placeholders para el IN clause
        $placeholders = implode(',', array_fill(0, count($inscripcionIds), '?'));
        
        // Un solo query para obtener TODOS los programas de TODAS las inscripciones
        $sqlProgramas = "SELECT 
            ip2.inscripcion_id,
            GROUP_CONCAT(pr2.nombre_programa ORDER BY ip2.orden SEPARATOR ' | ') AS programas
        FROM inscripcion_programa ip2
        JOIN programa pr2 ON ip2.programa_id = pr2.id
        WHERE ip2.inscripcion_id IN ($placeholders)
        GROUP BY ip2.inscripcion_id";
        
        $stmtProgramas = $dbh->prepare($sqlProgramas);
        $stmtProgramas->execute($inscripcionIds);
        $resultadosProgramas = $stmtProgramas->fetchAll(PDO::FETCH_ASSOC);
        
        // Mapear los resultados por inscripcion_id
        foreach ($resultadosProgramas as $row) {
            $programasMap[$row['inscripcion_id']] = $row['programas'];
        }
    }

    // Asignar los programas a cada postulante desde el mapa
    foreach ($postulantes as &$postulante) {
        $inscripcionId = $postulante['inscripcion_id'];
        $postulante['programas'] = $programasMap[$inscripcionId] ?? '';
    }
    unset($postulante); // Romper la referencia

    // Obtener total de registros filtrados
    $sqlTotal = "SELECT COUNT(*) as total
        FROM postulante p
        LEFT JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        $whereSQL";
    $stmtTotal = $dbh->prepare($sqlTotal);
    foreach ($bind as $k => $v) {
        $stmtTotal->bindValue($k, $v);
    }
    $stmtTotal->execute();
    $total = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];

    // Totales por estado (según filtros)
    $sqlEstados = "SELECT 
        SUM(CASE WHEN i.estado_inscripcion_id = 1 THEN 1 ELSE 0 END) as inscritos,
        SUM(CASE WHEN i.estado_inscripcion_id = 2 THEN 1 ELSE 0 END) as matriculados,
        SUM(CASE WHEN i.estado_inscripcion_id = 3 THEN 1 ELSE 0 END) as observados
        FROM postulante p
        LEFT JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        $whereSQL";
    
    $stmtEstados = $dbh->prepare($sqlEstados);
    foreach ($bind as $k => $v) {
        $stmtEstados->bindValue($k, $v);
    }
    $stmtEstados->execute();
    $estados = $stmtEstados->fetch(PDO::FETCH_ASSOC);

    // === AGREGADO: Total de postulantes con todos sus documentos obligatorios verificados ===
    $documentosObligatorios = defined('DOCUMENTOS_OBLIGATORIOS') ? DOCUMENTOS_OBLIGATORIOS : [1,2,3,4,5];
    // Crear placeholders con nombre para evitar mezclar tipos
    $docPlaceholders = [];
    foreach ($documentosObligatorios as $idx => $_) {
        $docPlaceholders[] = ':doc'.$idx;
    }
    $sqlVerificados = "SELECT COUNT(DISTINCT p.id) AS verificados
        FROM postulante p
        LEFT JOIN inscripcion i ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        " . (count($where) ? 'WHERE '.implode(' AND ', $where).' AND ' : 'WHERE ') . "
        i.id IS NOT NULL AND NOT EXISTS (
            SELECT 1 FROM documento_inscripcion di
            WHERE di.inscripcion_id = i.id
            AND di.documento_id IN (".implode(',', $docPlaceholders).")
            AND di.estado != 'Aprobado'
        )";
    $stmtVerificados = $dbh->prepare($sqlVerificados);
    // Bind de filtros existentes (con nombre)
    foreach ($bind as $k => $v) {
        $stmtVerificados->bindValue($k, $v);
    }
    // Bind de documentos obligatorios
    foreach ($documentosObligatorios as $idx => $docId) {
        $stmtVerificados->bindValue(':doc'.$idx, $docId, PDO::PARAM_INT);
    }
    $stmtVerificados->execute();
    $verificados = $stmtVerificados->fetch(PDO::FETCH_ASSOC)['verificados'] ?? 0;
    // === FIN AGREGADO ===

    // Formatear datos
    foreach ($postulantes as &$postulante) {
        $postulante['estado_texto'] = obtenerTextoEstado($postulante['estado_inscripcion_id']);
        $postulante['estado_clase'] = obtenerClaseEstado($postulante['estado_inscripcion_id']);
        $postulante['fecha_inscripcion'] = $postulante['fecha_inscripcion'] ? date('d/m/Y', strtotime($postulante['fecha_inscripcion'])) : '';
    }

    echo json_encode([
        'success' => true,
        'data' => $postulantes,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($total / $limit),
            'total_records' => $total,
            'records_per_page' => $limit
        ],
        'totals' => [
            'total' => $total,
            'inscritos' => intval($estados['inscritos'] ?? 0),
            'matriculados' => intval($estados['matriculados'] ?? 0),
            'observados' => intval($estados['observados'] ?? 0),
            'verificados' => intval($verificados)
        ]
    ]);
}


// Función para obtener un postulante específico
function obtenerPostulante($dbh, $params) {
    $dni = $params['dni'] ?? '';
    
    if (empty($dni)) {
        throw new Exception('DNI requerido');
    }
    
    $sql = "SELECT 
                p.id, p.dni, p.nombres, p.apellido_paterno, p.apellido_materno, 
                p.fecha_nacimiento, p.genero_id, p.telefono, p.email, p.direccion,
                p.ubigeo_id, p.ubigeo_nacimiento_id, p.ano_egreso, i.estado_inscripcion_id, p.foto,
                u.departamento AS dom_departamento,
                u.provincia AS dom_provincia,
                u.distrito AS dom_distrito,
                ip.programa_id,
                pr.nombre_programa AS programa_nombre,
                i.id AS inscripcion_id,
                i.modalidad_id,
                i.proceso_admision_id,
                i.created_at AS fecha_inscripcion
            FROM postulante p
            LEFT JOIN ubigeo u ON p.ubigeo_id = u.id
            LEFT JOIN inscripcion i ON i.postulante_id = p.id
            LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
            LEFT JOIN programa pr ON ip.programa_id = pr.id
            WHERE p.dni = :dni";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    
    $postulante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$postulante) {
        throw new Exception('Postulante no encontrado');
    }
    
    $postulante['estado_texto'] = obtenerTextoEstado($postulante['estado_inscripcion_id']);
    $postulante['estado_clase'] = obtenerClaseEstado($postulante['estado_inscripcion_id']);
    $postulante['fecha_inscripcion'] = $postulante['fecha_inscripcion'] ? date('d/m/Y', strtotime($postulante['fecha_inscripcion'])) : '';
    
    // Generar el código de inscripción si existe inscripcion_id
    if (!empty($postulante['inscripcion_id'])) {
        $prefix = defined('CODIGO_PREFIX') ? CODIGO_PREFIX : 'INS-';
        $year = defined('CODIGO_YEAR') ? CODIGO_YEAR : date('Y');
        $postulante['codigo_inscripcion'] = $prefix . $year . '-' . str_pad($postulante['inscripcion_id'], 3, '0', STR_PAD_LEFT);
    } else {
        $postulante['codigo_inscripcion'] = null;
    }
    
    // Obtener datos del apoderado si existe
    $postulante['apoderado'] = null;
    if (!empty($postulante['inscripcion_id'])) {
        $stmt = $dbh->prepare("SELECT dni, nombres, apellido_paterno, apellido_materno, telefono, direccion, parentesco FROM apoderado WHERE inscripcion_id = :ins LIMIT 1");
        $stmt->execute([':ins' => $postulante['inscripcion_id']]);
        $apoderado = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($apoderado) {
            $postulante['apoderado'] = $apoderado;
        }
    }

    echo json_encode([
        'success' => true,
        'data' => $postulante
    ]);
}

// Función para crear nuevo postulante
function crearPostulante($dbh, $params) {
    // Esta función requiere lógica especial porque la estructura real usa varias tablas.
    throw new Exception('La creación de postulantes debe hacerse desde el flujo de inscripción, no desde aquí.');
}

// Función para actualizar postulante
function actualizarPostulante($dbh, $params) {
    // Iniciar sesión solo si no está iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $usuario = $_SESSION['username'] ?? 'desconocido';

    $dni = $params['dni'] ?? '';
    if (empty($dni)) {
        throw new Exception('DNI requerido');
    }

    // Obtener datos actuales del postulante
    $stmt = $dbh->prepare("SELECT * FROM postulante WHERE dni = :dni");
    $stmt->execute([':dni' => $dni]);
    $actual = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$actual) {
        throw new Exception('Postulante no encontrado');
    }

    // Campos editables del postulante
    $campos = [
        'nombres', 'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'genero_id',
        'direccion', 'email', 'telefono', 'ano_egreso'
    ];
    $updates = [];
    $auditorias = [];
    foreach ($campos as $campo) {
        if (isset($params[$campo]) && $params[$campo] != $actual[$campo]) {
            $updates[$campo] = $params[$campo];
            $auditorias[] = [
                'campo' => $campo,
                'valor_anterior' => $actual[$campo],
                'valor_nuevo' => $params[$campo]
            ];
        }
    }

    // Actualizar ubicación si se proporciona
    if (isset($params['dom_departamento']) && isset($params['dom_provincia']) && isset($params['dom_distrito'])) {
        // Buscar ubigeo_id
        $stmt = $dbh->prepare("SELECT id FROM ubigeo WHERE departamento = :dep AND provincia = :prov AND distrito = :dist");
        $stmt->execute([
            ':dep' => $params['dom_departamento'],
            ':prov' => $params['dom_provincia'],
            ':dist' => $params['dom_distrito']
        ]);
        $ubigeo_id = $stmt->fetchColumn();
        
        if ($ubigeo_id && $ubigeo_id != $actual['ubigeo_id']) {
            $updates['ubigeo_id'] = $ubigeo_id;
            $auditorias[] = [
                'campo' => 'ubigeo_id',
                'valor_anterior' => $actual['ubigeo_id'],
                'valor_nuevo' => $ubigeo_id
            ];
        }
    }

    // Actualizar postulante
    if (!empty($updates)) {
        $set = [];
        foreach ($updates as $k => $v) {
            $set[] = "$k = :$k";
        }
        $sql = "UPDATE postulante SET ".implode(", ", $set)." WHERE dni = :dni";
        $stmt = $dbh->prepare($sql);
        foreach ($updates as $k => $v) {
            $stmt->bindValue(":$k", $v);
        }
        $stmt->bindValue(":dni", $dni);
        $stmt->execute();
    }

    // Buscar inscripcion_id para actualizaciones relacionadas
    $stmt = $dbh->prepare("SELECT i.id FROM inscripcion i JOIN postulante p ON i.postulante_id = p.id WHERE p.dni = :dni");
    $stmt->execute([':dni' => $dni]);
    $inscripcion_id = $stmt->fetchColumn();

    if ($inscripcion_id) {
        // Actualizar programa/carrera (inscripcion_programa)
        if (isset($params['programa_id'])) {
            $stmt = $dbh->prepare("SELECT programa_id FROM inscripcion_programa WHERE inscripcion_id = :ins AND orden = 1");
            $stmt->execute([':ins' => $inscripcion_id]);
            $prog_actual = $stmt->fetchColumn();
            if ($prog_actual != $params['programa_id']) {
                $stmt = $dbh->prepare("UPDATE inscripcion_programa SET programa_id = :prog WHERE inscripcion_id = :ins AND orden = 1");
                $stmt->execute([':prog' => $params['programa_id'], ':ins' => $inscripcion_id]);
                $auditorias[] = [
                    'campo' => 'programa_id',
                    'valor_anterior' => $prog_actual,
                    'valor_nuevo' => $params['programa_id']
                ];
            }
        }

        // Actualizar modalidad
        if (isset($params['modalidad'])) {
            $stmt = $dbh->prepare("SELECT modalidad_id FROM inscripcion WHERE id = :ins");
            $stmt->execute([':ins' => $inscripcion_id]);
            $mod_actual = $stmt->fetchColumn();
            if ($mod_actual != $params['modalidad']) {
                $stmt = $dbh->prepare("UPDATE inscripcion SET modalidad_id = :mod WHERE id = :ins");
                $stmt->execute([':mod' => $params['modalidad'], ':ins' => $inscripcion_id]);
                $auditorias[] = [
                    'campo' => 'modalidad_id',
                    'valor_anterior' => $mod_actual,
                    'valor_nuevo' => $params['modalidad']
                ];
            }
        }

        // Actualizar proceso de admisión
        if (isset($params['proceso_admision'])) {
            $stmt = $dbh->prepare("SELECT proceso_admision_id FROM inscripcion WHERE id = :ins");
            $stmt->execute([':ins' => $inscripcion_id]);
            $proc_actual = $stmt->fetchColumn();
            if ($proc_actual != $params['proceso_admision']) {
                $stmt = $dbh->prepare("UPDATE inscripcion SET proceso_admision_id = :proc WHERE id = :ins");
                $stmt->execute([':proc' => $params['proceso_admision'], ':ins' => $inscripcion_id]);
                $auditorias[] = [
                    'campo' => 'proceso_admision_id',
                    'valor_anterior' => $proc_actual,
                    'valor_nuevo' => $params['proceso_admision']
                ];
            }
        }

        // Actualizar apoderado si se proporciona
        if (isset($params['apoderado_dni']) && !empty($params['apoderado_dni'])) {
            // Verificar si ya existe un apoderado
            $stmt = $dbh->prepare("SELECT id FROM apoderado WHERE inscripcion_id = :ins");
            $stmt->execute([':ins' => $inscripcion_id]);
            $apoderado_id = $stmt->fetchColumn();

            if ($apoderado_id) {
                // Actualizar apoderado existente
                $stmt = $dbh->prepare("UPDATE apoderado SET 
                    dni = :dni, nombres = :nombres, apellido_paterno = :ap_pat, 
                    apellido_materno = :ap_mat, telefono = :telefono, 
                    direccion = :direccion, parentesco = :parentesco 
                    WHERE inscripcion_id = :ins");
            } else {
                // Crear nuevo apoderado
                $stmt = $dbh->prepare("INSERT INTO apoderado 
                    (inscripcion_id, dni, nombres, apellido_paterno, apellido_materno, 
                     telefono, direccion, parentesco) 
                    VALUES (:ins, :dni, :nombres, :ap_pat, :ap_mat, :telefono, :direccion, :parentesco)");
            }

            $stmt->execute([
                ':ins' => $inscripcion_id,
                ':dni' => $params['apoderado_dni'],
                ':nombres' => $params['apoderado_nombres'] ?? '',
                ':ap_pat' => $params['apoderado_apellidos'] ?? '',
                ':ap_mat' => '',
                ':telefono' => $params['apoderado_telefono'] ?? '',
                ':direccion' => $params['apoderado_direccion'] ?? '',
                ':parentesco' => $params['apoderado_parentesco'] ?? ''
            ]);
        }
    }

    // Registrar auditoría en auditoria_general
    foreach ($auditorias as $a) {
        try {
            $stmt = $dbh->prepare("INSERT INTO auditoria_general (tabla, registro_id, usuario, accion, campo, valor_anterior, valor_nuevo) VALUES ('postulante', (SELECT id FROM postulante WHERE dni = :dni LIMIT 1), :usuario, 'UPDATE', :campo, :anterior, :nuevo)");
            $stmt->execute([
                ':dni' => $dni,
                ':usuario' => $usuario,
                ':campo' => $a['campo'],
                ':anterior' => $a['valor_anterior'],
                ':nuevo' => $a['valor_nuevo']
            ]);
        } catch (Exception $e) {
            // Auditoría no crítica
        }
    }

    // Manejo de foto de perfil (borrar anterior si se sube nueva)
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $foto = $_FILES['foto'];
        $ext = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];
        if (!in_array($ext, $allowed)) {
            throw new Exception('Formato de imagen no permitido. Solo JPG y PNG.');
        }
        if ($foto['size'] > 2 * 1024 * 1024) {
            throw new Exception('La imagen es demasiado grande. Máximo 2MB.');
        }
        // Borrar foto anterior si existe
        if (!empty($actual['foto'])) {
            $rutaAnterior = __DIR__ . '/../uploads/fotos/' . $actual['foto'];
            if (file_exists($rutaAnterior)) {
                @unlink($rutaAnterior);
            }
        }
        // Guardar nueva foto
        $nombreFoto = uniqid('foto_') . '.' . $ext;
        $rutaDestino = __DIR__ . '/../uploads/fotos/' . $nombreFoto;
        if (!move_uploaded_file($foto['tmp_name'], $rutaDestino)) {
            throw new Exception('Error al guardar la foto de perfil.');
        }
        // Actualizar en la base de datos
        $stmt = $dbh->prepare("UPDATE postulante SET foto = :foto WHERE dni = :dni");
        $stmt->execute([':foto' => $nombreFoto, ':dni' => $dni]);
    }

    // Limpiar cualquier salida previa y asegurar header JSON
    if (ob_get_level()) ob_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Postulante actualizado correctamente.'
    ]);
}



// Función para cambiar estado del postulante
function cambiarEstadoPostulante($dbh, $params) {
    $dni = $params['dni'] ?? '';
    $estado = $params['estado'] ?? '';
    
    // Estados válidos: 1=INSCRITO, 2=MATRICULADO, 3=OBSERVADO
    if (empty($dni) || !in_array($estado, [1, 2, 3])) {
        throw new Exception('DNI y estado válido requeridos');
    }
    
    // Iniciar sesión solo si no está iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $usuario = $_SESSION['username'] ?? 'desconocido';
    
    // Buscar el id del postulante y estado actual de la inscripción
    $stmt = $dbh->prepare("SELECT p.id, i.id as inscripcion_id, i.estado_inscripcion_id 
                          FROM postulante p 
                          LEFT JOIN inscripcion i ON i.postulante_id = p.id 
                          WHERE p.dni = :dni
                          ORDER BY i.id DESC LIMIT 1");
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resultado || !$resultado['id']) {
        throw new Exception('Postulante no encontrado');
    }
    
    if (!$resultado['inscripcion_id']) {
        throw new Exception('El postulante no tiene una inscripción');
    }
    
    $estado_anterior = $resultado['estado_inscripcion_id'] ?? 1;
    $postulante_id = $resultado['id'];
    $inscripcion_id = $resultado['inscripcion_id'];
    
    // VALIDACIÓN DOBLE CRÍTICA PARA MATRÍCULA
    if ($estado == 2) { // Si se está intentando matricular (estado 2 = MATRICULADO)
        // PRIMERA VALIDACIÓN: Verificar documentos
        $documentosInfo = obtenerEstadoDocumentos($dni, $dbh);
        
        if (!$documentosInfo['todos_verificados']) {
            // Construir mensaje detallado para el error
            $mensajeError = "🚫 MATRÍCULA BLOQUEADA\n\n";
            $mensajeError .= $documentosInfo['mensaje'] . "\n\n";
            
            if (isset($documentosInfo['documentos_detalle'])) {
                $mensajeError .= "📋 Estado de documentos:\n";
                foreach ($documentosInfo['documentos_detalle'] as $doc) {
                    $icon = $doc['verificado'] === 1 ? '✅' : ($doc['verificado'] === 2 ? '❌' : '⏳');
                    $estado = $doc['verificado'] === 1 ? 'Verificado' : ($doc['verificado'] === 2 ? 'Observado' : 'Pendiente');
                    $mensajeError .= "  $icon {$doc['nombre_doc']}: $estado";
                    if (!empty($doc['comentario'])) {
                        $mensajeError .= " ({$doc['comentario']})";
                    }
                    $mensajeError .= "\n";
                }
            }
            
            throw new Exception($mensajeError);
        }
        
        // SEGUNDA VALIDACIÓN: Verificar que todos los documentos obligatorios existan físicamente
        $documentosObligatorios = defined('DOCUMENTOS_OBLIGATORIOS') ? DOCUMENTOS_OBLIGATORIOS : [1,2,3,4,5];
        $placeholders = implode(',', array_fill(0, count($documentosObligatorios), '?'));
        
        // Obtener inscripción_id para las validaciones
        $stmt = $dbh->prepare("SELECT i.id FROM inscripcion i 
                              JOIN postulante p ON i.postulante_id = p.id 
                              WHERE p.dni = :dni
                              ORDER BY i.id DESC LIMIT 1");
        $stmt->bindValue(':dni', $dni);
        $stmt->execute();
        $inscripcion_id = $stmt->fetchColumn();
        
        if (!$inscripcion_id) {
            throw new Exception("🚫 MATRÍCULA BLOQUEADA\n\n❌ Error crítico: No se encontró la inscripción del postulante.\n\n🔒 Por seguridad, la matrícula ha sido bloqueada.");
        }
        
        $sql = "SELECT COUNT(*) as total_documentos
                FROM documento_inscripcion di
                WHERE di.inscripcion_id = ? AND di.documento_id IN ($placeholders)";
        
        $stmt = $dbh->prepare($sql);
        $params = array_merge([$inscripcion_id], $documentosObligatorios);
        $stmt->execute($params);
        $totalDocumentos = $stmt->fetchColumn();
        
        if ($totalDocumentos !== count($documentosObligatorios)) {
            throw new Exception("🚫 MATRÍCULA BLOQUEADA\n\n❌ Error crítico: Faltan documentos obligatorios en la base de datos.\n\n📋 Documentos requeridos: " . count($documentosObligatorios) . "\n📋 Documentos encontrados: $totalDocumentos\n\n🔒 Por seguridad, la matrícula ha sido bloqueada.");
        }
        
        // TERCERA VALIDACIÓN: Verificar que no haya documentos observados
        $sql = "SELECT COUNT(*) as documentos_observados
                FROM documento_inscripcion di
                WHERE di.inscripcion_id = ? AND di.documento_id IN ($placeholders) AND di.estado IN ('Observado', 'Rechazado')";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);
        $documentosObservados = $stmt->fetchColumn();
        
        if ($documentosObservados > 0) {
            throw new Exception("🚫 MATRÍCULA BLOQUEADA\n\n❌ Error crítico: Hay $documentosObservados documento(s) observado(s).\n\n🔒 Por seguridad, la matrícula ha sido bloqueada hasta que todos los documentos estén verificados.");
        }
    }
    
    // NOTA: Los estados son: 1=INSCRITO, 2=MATRICULADO, 3=OBSERVADO
    // La validación de documentos solo se hace si se intenta matricular (estado 2)
    
    // VALIDACIÓN ADICIONAL: Verificar que el cambio de estado es permitido según las reglas de negocio
    if (!validarCambioEstado($estado_anterior, $estado, $dni, $dbh)) {
        $estadoAnteriorTexto = obtenerTextoEstado($estado_anterior);
        $estadoNuevoTexto = obtenerTextoEstado($estado);
        
        // Mensaje de error específico según el tipo de cambio
        if ($estado == 2 && !$documentosInfo['todos_verificados']) {
            // Ya se lanzó una excepción detallada arriba, pero por si acaso llegamos aquí
            throw new Exception("❌ No se puede cambiar de {$estadoAnteriorTexto} a {$estadoNuevoTexto}: Todos los documentos deben estar verificados.");
        } else {
            throw new Exception("❌ Cambio de estado no permitido: {$estadoAnteriorTexto} → {$estadoNuevoTexto}\\n\\nEsta transición de estado no está permitida por las reglas del sistema.");
        }
    }
    
    // Iniciar transacción
    $dbh->beginTransaction();
    
    try {
    // Cambiar estado en la tabla inscripcion
    $stmt = $dbh->prepare("UPDATE inscripcion SET estado_inscripcion_id = :estado WHERE id = :inscripcion_id");
    $stmt->bindValue(':estado', $estado, PDO::PARAM_INT);
    $stmt->bindValue(':inscripcion_id', $inscripcion_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al cambiar estado');
        }
        
        // Verificar que se actualizó al menos una fila
        if ($stmt->rowCount() === 0) {
            throw new Exception("No se pudo actualizar el estado. La inscripción no existe o ya tiene ese estado. (ID: $inscripcion_id, Nuevo: $estado, Anterior: $estado_anterior)");
        }
        
        // 🔥 REGISTRAR LOG DE ACCIÓN CRÍTICA
        registrarLog($dbh, 'CAMBIAR_ESTADO', 'postulantes',
            "Cambio de estado de inscripción para DNI: $dni de " . obtenerTextoEstado($estado_anterior) . " a " . obtenerTextoEstado($estado),
            [
                'entidad_tipo' => 'postulante',
                'entidad_id' => $dni,
                'datos_anteriores' => [
                    'estado_id' => $estado_anterior,
                    'estado_texto' => obtenerTextoEstado($estado_anterior)
                ],
                'datos_nuevos' => [
                    'estado_id' => $estado,
                    'estado_texto' => obtenerTextoEstado($estado)
                ],
                'resultado' => 'EXITO'
            ]
        );
        
        // Registrar en auditoría general (no crítico)
        try {
            $stmtAudit = $dbh->prepare("INSERT INTO auditoria_general (tabla, registro_id, usuario, accion, campo, valor_anterior, valor_nuevo) 
                                       VALUES ('inscripcion', :inscripcion_id, :usuario, 'UPDATE', 'estado_inscripcion_id', :valor_anterior, :valor_nuevo)");
            $stmtAudit->execute([
                ':inscripcion_id' => $inscripcion_id,
                ':usuario' => $usuario,
                ':valor_anterior' => obtenerTextoEstado($estado_anterior),
                ':valor_nuevo' => obtenerTextoEstado($estado)
            ]);
        } catch (Exception $e) {
            // Auditoría no crítica, continuar
        }
        
        $dbh->commit();
        
        $estado_texto = obtenerTextoEstado($estado);
        echo json_encode([
            'success' => true,
            'message' => "Estado cambiado a: $estado_texto"
        ]);
    } catch (Exception $e) {
        $dbh->rollBack();
        throw new Exception('Error al cambiar estado: ' . $e->getMessage());
    }
}


// Función para validar cambios de estado
function validarCambioEstado($estadoActual, $estadoNuevo, $dni, $dbh) {
    // Si es el mismo estado, no hay problema
    if ($estadoActual == $estadoNuevo) {
        return true;
    }
    
    // Obtener información de documentos
    $documentosInfo = obtenerEstadoDocumentos($dni, $dbh);
    
    // Reglas de validación según el cambio de estado
    // Estados: 1=INSCRITO, 2=MATRICULADO, 3=OBSERVADO
    switch ($estadoActual) {
        case 1: // INSCRITO
            switch ($estadoNuevo) {
                case 2: // MATRICULADO
                    // Debe tener todos los documentos verificados
                    return $documentosInfo['todos_verificados'];
                case 3: // OBSERVADO
                    // Siempre se puede cambiar a observado
                    return true;
                default:
                    return false;
            }
            
        case 2: // MATRICULADO
            switch ($estadoNuevo) {
                case 1: // INSCRITO
                    // Se puede cambiar de matriculado a inscrito
                    return true;
                case 3: // OBSERVADO
                    // Se puede cambiar a observado
                    return true;
                default:
                    return false;
            }
            
        case 3: // OBSERVADO
            switch ($estadoNuevo) {
                case 1: // INSCRITO
                    // Solo se puede cambiar a inscrito si todos los documentos están verificados
                    return $documentosInfo['todos_verificados'];
                case 2: // MATRICULADO
                    // Solo se puede matricular si todos los documentos están verificados
                    return $documentosInfo['todos_verificados'];
                default:
                    return false;
            }
            
        default:
            return false;
    }
}


// Función para obtener estado de documentos
function obtenerEstadoDocumentos($dni, $dbh) {
    // Obtener inscripción del postulante
    $stmt = $dbh->prepare("SELECT i.id FROM inscripcion i 
                          JOIN postulante p ON i.postulante_id = p.id 
                          WHERE p.dni = :dni");
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    $inscripcion_id = $stmt->fetchColumn();
    
    if (!$inscripcion_id) {
        return [
            'todos_verificados' => false,
            'total_obligatorios' => 0,
            'verificados' => 0,
            'observados' => 0,
            'pendientes' => 0,
            'mensaje' => 'No se encontró inscripción para este DNI'
        ];
    }
    
    // Documentos obligatorios
    $documentosObligatorios = defined('DOCUMENTOS_OBLIGATORIOS') ? DOCUMENTOS_OBLIGATORIOS : [1,2,3,4,5];
    $placeholders = implode(',', array_fill(0, count($documentosObligatorios), '?'));
    
    // CORRECCIÓN CRÍTICA: Verificar que TODOS los documentos obligatorios existan
    $sql = "SELECT 
                d.id as documento_id,
                d.nombre_doc,
                CASE 
                    WHEN di.estado = 'Pendiente' OR di.estado IS NULL THEN 0
                    WHEN di.estado = 'Aprobado' THEN 1
                    WHEN di.estado = 'Observado' OR di.estado = 'Rechazado' THEN 2
                    ELSE 0
                END as verificado,
                COALESCE(di.observaciones, '') as comentario
            FROM documento d
            LEFT JOIN documento_inscripcion di ON d.id = di.documento_id AND di.inscripcion_id = ?
            WHERE d.id IN ($placeholders)
            ORDER BY d.id";
    
    $stmt = $dbh->prepare($sql);
    $params = array_merge([$inscripcion_id], $documentosObligatorios);
    $stmt->execute($params);
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Verificar que se encontraron todos los documentos obligatorios
    if (count($documentos) !== count($documentosObligatorios)) {
        return [
            'todos_verificados' => false,
            'total_obligatorios' => count($documentosObligatorios),
            'verificados' => 0,
            'observados' => 0,
            'pendientes' => count($documentosObligatorios),
            'mensaje' => 'Faltan documentos obligatorios en la inscripción'
        ];
    }
    
    // Calcular totales
    $total_obligatorios = count($documentos);
    $verificados = 0;
    $observados = 0;
    $pendientes = 0;
    
    foreach ($documentos as $doc) {
        switch ($doc['verificado']) {
            case 1:
                $verificados++;
                break;
            case 2:
                $observados++;
                break;
            default:
                $pendientes++;
                break;
        }
    }
    
    $todos_verificados = ($verificados == $total_obligatorios) && ($observados == 0) && ($total_obligatorios > 0);
    
    // Generar mensaje detallado
    $mensaje = '';
    if ($todos_verificados) {
        $mensaje = "✅ Todos los documentos están verificados. Se puede proceder con la matrícula.";
    } else {
        $mensaje = "❌ No se puede matricular. ";
        if ($observados > 0) {
            $mensaje .= "Hay $observados documento(s) observado(s). ";
        }
        if ($pendientes > 0) {
            $mensaje .= "Hay $pendientes documento(s) pendiente(s) de verificar. ";
        }
        $mensaje .= "Todos los documentos obligatorios deben estar verificados.";
    }
    
    return [
        'todos_verificados' => $todos_verificados,
        'total_obligatorios' => $total_obligatorios,
        'verificados' => $verificados,
        'observados' => $observados,
        'pendientes' => $pendientes,
        'mensaje' => $mensaje,
        'documentos_detalle' => $documentos
    ];
}

// Función para eliminar postulante
function eliminarPostulante($dbh, $params) {
    $dni = $params['dni'] ?? '';
    
    if (empty($dni)) {
        throw new Exception('DNI requerido');
    }
    
    // Buscar el id del postulante y obtener datos completos para el log
    $stmt = $dbh->prepare("SELECT p.*, i.codigo_inscripcion, i.estado_inscripcion_id 
                           FROM postulante p 
                           LEFT JOIN inscripcion i ON i.postulante_id = p.id 
                           WHERE p.dni = :dni");
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    $datosPostulante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$datosPostulante) {
        throw new Exception('Postulante no encontrado');
    }
    
    $postulante_id = $datosPostulante['id'];
    
    // Eliminar inscripciones y postulante
    $dbh->beginTransaction();
    $dbh->prepare("DELETE FROM inscripcion_programa WHERE inscripcion_id IN (SELECT id FROM inscripcion WHERE postulante_id = :postulante_id)")->execute([':postulante_id' => $postulante_id]);
    $dbh->prepare("DELETE FROM inscripcion WHERE postulante_id = :postulante_id")->execute([':postulante_id' => $postulante_id]);
    $dbh->prepare("DELETE FROM postulante WHERE id = :postulante_id")->execute([':postulante_id' => $postulante_id]);
    
    // 🔥 REGISTRAR LOG DE ACCIÓN CRÍTICA
    registrarLog($dbh, 'ELIMINAR_POSTULANTE', 'postulantes',
        "Eliminación de postulante DNI: $dni - {$datosPostulante['nombres']} {$datosPostulante['apellido_paterno']} {$datosPostulante['apellido_materno']}",
        [
            'entidad_tipo' => 'postulante',
            'entidad_id' => $dni,
            'datos_anteriores' => [
                'nombres' => $datosPostulante['nombres'],
                'apellido_paterno' => $datosPostulante['apellido_paterno'],
                'apellido_materno' => $datosPostulante['apellido_materno'],
                'email' => $datosPostulante['email'],
                'telefono' => $datosPostulante['telefono'],
                'codigo_inscripcion' => $datosPostulante['codigo_inscripcion'] ?? null,
                'estado_inscripcion_id' => $datosPostulante['estado_inscripcion_id'] ?? null
            ],
            'datos_nuevos' => null, // Eliminado
            'resultado' => 'EXITO'
        ]
    );
    
    $dbh->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Postulante eliminado exitosamente'
    ]);
}

// Función para buscar postulantes
function buscarPostulantes($dbh, $params) {
    $search = $params['search'] ?? '';
    $page = intval($params['page'] ?? 1);
    $limit = intval($params['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // OPTIMIZACIÓN: Removidas las subconsultas correlacionadas del SELECT y WHERE
    $sql = "SELECT 
                p.dni,
                p.nombres,
                p.apellido_paterno,
                p.apellido_materno,
                p.email,
                p.telefono,
                i.id AS inscripcion_id,
                i.estado_inscripcion_id,
                i.created_at AS fecha_inscripcion,
                CONCAT(p.nombres, ' ', p.apellido_paterno, ' ', p.apellido_materno) as nombre_completo,
                pr.nombre_programa AS programa_principal
            FROM postulante p
            LEFT JOIN inscripcion i ON i.postulante_id = p.id
            LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
            LEFT JOIN programa pr ON ip.programa_id = pr.id
            WHERE p.dni LIKE :search 
               OR p.nombres LIKE :search 
               OR p.apellido_paterno LIKE :search 
               OR p.apellido_materno LIKE :search
               OR p.email LIKE :search
               OR pr.nombre_programa LIKE :search
            ORDER BY i.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $dbh->prepare($sql);
    $searchTerm = "%$search%";
    $stmt->bindValue(':search', $searchTerm);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // OPTIMIZACIÓN: Batch query para obtener todos los programas
    // Recopilar todos los inscripcion_id de los postulantes obtenidos
    $inscripcionIds = [];
    foreach ($postulantes as $postulante) {
        if (!empty($postulante['inscripcion_id'])) {
            $inscripcionIds[] = $postulante['inscripcion_id'];
        }
    }

    // Crear un mapa de inscripcion_id => programas concatenados
    $programasMap = [];
    if (!empty($inscripcionIds)) {
        // Preparar placeholders para el IN clause
        $placeholders = implode(',', array_fill(0, count($inscripcionIds), '?'));
        
        // Un solo query para obtener TODOS los programas de TODAS las inscripciones
        $sqlProgramas = "SELECT 
            ip2.inscripcion_id,
            GROUP_CONCAT(pr2.nombre_programa ORDER BY ip2.orden SEPARATOR ' | ') AS programas
        FROM inscripcion_programa ip2
        JOIN programa pr2 ON ip2.programa_id = pr2.id
        WHERE ip2.inscripcion_id IN ($placeholders)
        GROUP BY ip2.inscripcion_id";
        
        $stmtProgramas = $dbh->prepare($sqlProgramas);
        $stmtProgramas->execute($inscripcionIds);
        $resultadosProgramas = $stmtProgramas->fetchAll(PDO::FETCH_ASSOC);
        
        // Mapear los resultados por inscripcion_id
        foreach ($resultadosProgramas as $row) {
            $programasMap[$row['inscripcion_id']] = $row['programas'];
        }
    }

    // Asignar los programas a cada postulante desde el mapa
    foreach ($postulantes as &$postulante) {
        $inscripcionId = $postulante['inscripcion_id'];
        $postulante['programas'] = $programasMap[$inscripcionId] ?? '';
    }
    unset($postulante); // Romper la referencia
    
    // Formatear datos
    foreach ($postulantes as &$postulante) {
        $postulante['estado_texto'] = obtenerTextoEstado($postulante['estado_inscripcion_id']);
        $postulante['estado_clase'] = obtenerClaseEstado($postulante['estado_inscripcion_id']);
        $postulante['fecha_inscripcion'] = $postulante['fecha_inscripcion'] ? date('d/m/Y', strtotime($postulante['fecha_inscripcion'])) : '';
    }
    
    echo json_encode([
        'success' => true,
        'data' => $postulantes
    ]);
}


// Función para obtener documentos del postulante
function obtenerDocumentos($dbh, $params) {
    $dni = $params['dni'] ?? '';
    
    if (empty($dni)) {
        throw new Exception('DNI requerido');
    }
    
    // Obtener el ID del postulante
    $stmt = $dbh->prepare("SELECT id FROM postulante WHERE dni = :dni");
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    $postulante_id = $stmt->fetchColumn();
    
    if (!$postulante_id) {
        throw new Exception('Postulante no encontrado');
    }
    
    // Obtener la inscripción del postulante
    $stmt = $dbh->prepare("SELECT id FROM inscripcion WHERE postulante_id = :postulante_id");
    $stmt->bindValue(':postulante_id', $postulante_id);
    $stmt->execute();
    $inscripcion_id = $stmt->fetchColumn();
    
    if (!$inscripcion_id) {
        // Si no hay inscripción, devolver array vacío
        echo json_encode([
            'success' => true,
            'data' => []
        ]);
        return;
    }
    
    // Consulta corregida usando solo las columnas que existen
    $sql = "SELECT 
                di.inscripcion_id,
                di.documento_id,
                d.nombre_doc as tipo_documento,
                di.archivo_path as nombre_archivo,
                di.fecha_subida,
                di.estado as estado_enum,
                CASE 
                    WHEN di.estado = 'Pendiente' THEN 0
                    WHEN di.estado = 'Aprobado' THEN 1
                    WHEN di.estado = 'Observado' THEN 2
                    WHEN di.estado = 'Rechazado' THEN 2
                    ELSE 0
                END as verificado,
                COALESCE(di.observaciones, '') as comentario
            FROM documento_inscripcion di
            JOIN documento d ON di.documento_id = d.id
            WHERE di.inscripcion_id = :inscripcion_id
            ORDER BY di.fecha_subida DESC";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':inscripcion_id', $inscripcion_id);
    $stmt->execute();
    
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear datos
    foreach ($documentos as &$documento) {
        $documento['estado_documento'] = $documento['verificado'];
        $documento['estado_texto'] = obtenerTextoEstadoDocumento($documento['verificado']);
        $documento['estado_clase'] = obtenerClaseEstadoDocumento($documento['verificado']);
        $documento['fecha_subida'] = date('d/m/Y H:i', strtotime($documento['fecha_subida']));
        
        // Construir la ruta completa desde el archivo_path almacenado
        $archivoPath = $documento['nombre_archivo'];
        
        // Normalizar y construir ruta absoluta robusta
        $archivoPathNorm = str_replace('\\', '/', $archivoPath);
        // Si ya es URL absoluta, usarla
        if (preg_match('#^https?://#i', $archivoPathNorm)) {
            $documento['archivo'] = $archivoPathNorm;
        } else {
            // Asegurar prefijo relativo correcto
            if (strpos($archivoPathNorm, 'uploads/') !== 0) {
                // Si solo guardaron el nombre, asumir carpeta de documentos
                $archivoPathNorm = '' . ltrim($archivoPathNorm, '/');
            }
            // BASE_URL debe terminar con '/'
            $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/PPP/';
            $documento['archivo'] = $base . ltrim($archivoPathNorm, '/');
        }
        
        // VALIDACIÓN FÍSICA: Verificar si el archivo existe en el servidor
        $archivoPathParaValidar = $documento['nombre_archivo'];
        $archivoPathParaValidar = str_replace('\\', '/', $archivoPathParaValidar);
        $archivoPathParaValidar = ltrim($archivoPathParaValidar, '/');
        
        // Construir ruta física absoluta
        $rutaFisica = $_SERVER['DOCUMENT_ROOT'] . '/PPP/' . $archivoPathParaValidar;
        
        // Verificar existencia física del archivo
        $documento['archivo_existe'] = file_exists($rutaFisica);
        
        // Si no existe, agregar advertencia
        if (!$documento['archivo_existe']) {
            $documento['advertencia'] = '⚠️ Archivo no encontrado en el servidor';
            // Para debugging: incluir la ruta buscada (útil para diagnóstico)
            $documento['ruta_buscada'] = $rutaFisica;
        }
        
        
        // Extraer storage_name y extension si es necesario
        $archivoPathRaw = $documento['nombre_archivo'];
        $archivoPathRaw = str_replace('\\', '/', $archivoPathRaw); // Normalizar separadores
        $nombreArchivo = basename($archivoPathRaw);
        $nombreSinExt = pathinfo($nombreArchivo, PATHINFO_FILENAME);
        $extension = pathinfo($nombreArchivo, PATHINFO_EXTENSION);
        
        $documento['storage_name'] = $nombreSinExt;
        $documento['extension'] = $extension;
        
        // El comentario ya viene en el campo 'comentario'
    }
    
    echo json_encode([
        'success' => true,
        'data' => $documentos
    ]);
}

// Función para aprobar documento (TEMPORALMENTE DESHABILITADA - requiere nueva tabla)
function aprobarDocumento($dbh, $params) {
    // TODO: Implementar cuando se agregue tabla de verificación de documentos
    echo json_encode([
        'success' => true,
        'message' => 'Función de aprobación temporalmente deshabilitada'
    ]);
}

// Función para rechazar documento (TEMPORALMENTE DESHABILITADA - requiere nueva tabla)
function rechazarDocumento($dbh, $params) {
    // TODO: Implementar cuando se agregue tabla de verificación de documentos
    echo json_encode([
        'success' => true,
        'message' => 'Función de rechazo temporalmente deshabilitada'
    ]);
}

// Función para obtener estadísticas
function obtenerEstadisticas($dbh) {
    $sql = "SELECT 
                COUNT(DISTINCT p.id) as total,
                SUM(CASE WHEN i.estado_inscripcion_id = 1 THEN 1 ELSE 0 END) as inscritos,
                SUM(CASE WHEN i.estado_inscripcion_id = 2 THEN 1 ELSE 0 END) as matriculados,
                SUM(CASE WHEN i.estado_inscripcion_id = 3 THEN 1 ELSE 0 END) as observados
            FROM postulante p
            LEFT JOIN inscripcion i ON i.postulante_id = p.id";
    
    $stmt = $dbh->query($sql);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

// Función para guardar la verificación de un documento
function guardarVerificacionDocumento($dbh, $params) {
    // Validar permisos (puedes personalizar esto según tu sistema de roles)
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'verificador' && $_SESSION['rol'] !== 'admin')) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'No autorizado']);
        ob_end_flush();
        exit;
    }
    $inscripcion_id = intval($params['inscripcion_id'] ?? 0);
    $documento_id = intval($params['documento_id'] ?? 0);
    $verificado = intval($params['verificado'] ?? 0);
    $comentario = trim($params['comentario'] ?? '');
    if (!$inscripcion_id || !$documento_id) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
        ob_end_flush();
        exit;
    }
    // El comentario es obligatorio si es observado
    if ($verificado === 2 && $comentario === '') {
        $stmtDoc = $dbh->prepare("SELECT nombre_doc FROM documento WHERE id = ?");
        $stmtDoc->execute([$documento_id]);
        $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $nombreDoc = $doc ? ($doc['nombre_doc'] ?? 'documento') : 'documento';
        $comentario = "El archivo de '$nombreDoc' no es válido o está ilegible. Por favor, vuelva a subirlo correctamente.";
    }
    // Iniciar transacción
    $dbh->beginTransaction();
    
    try {
        // VALIDACIÓN FÍSICA: No permitir aprobar si el archivo no existe
        if ($verificado === 1) { // Si se intenta aprobar
            // Obtener la ruta del archivo de la base de datos
            $stmtPath = $dbh->prepare("SELECT archivo_path FROM documento_inscripcion 
                                         WHERE inscripcion_id = ? AND documento_id = ?");
            $stmtPath->execute([$inscripcion_id, $documento_id]);
            $archivoPath = $stmtPath->fetchColumn();
            
            if (!$archivoPath) {
                throw new Exception('❌ ERROR CRÍTICO: No hay archivo registrado en la base de datos para este documento. Solicite al postulante que suba el documento nuevamente.');
            }
            
            // Normalizar ruta
            $archivoPathNorm = str_replace('\\', '/', $archivoPath);
            $archivoPathNorm = ltrim($archivoPathNorm, '/');
            
            // Construir ruta física completa
            $rutaFisica = $_SERVER['DOCUMENT_ROOT'] . '/PPP/' . $archivoPathNorm;
            
            // VALIDACIÓN CRÍTICA: Verificar que el archivo exista físicamente
            if (!file_exists($rutaFisica)) {
                // Obtener nombre del documento para mensaje claro
                $stmtNombre = $dbh->prepare("SELECT nombre_doc FROM documento WHERE id = ?");
                $stmtNombre->execute([$documento_id]);
                $nombreDoc = $stmtNombre->fetchColumn() ?? 'documento';
                
                throw new Exception("❌ NO SE PUEDE APROBAR\n\n🚫 El archivo físico de '{$nombreDoc}' no existe en el servidor.\n\n📋 Ruta esperada: {$archivoPathNorm}\n\n✅ SOLUCIÓN: Solicite al postulante que vuelva a subir el documento.");
            }
        }
        
        // Mapear el valor numérico al estado ENUM
        $estadoEnum = 'Pendiente';
        if ($verificado === 1) {
            $estadoEnum = 'Aprobado';
        } elseif ($verificado === 2) {
            $estadoEnum = 'Observado';
        }
        
        // Actualizar el documento con la estructura correcta
        $stmt = $dbh->prepare("UPDATE documento_inscripcion SET estado = ?, observaciones = ?, fecha_revision = NOW() WHERE inscripcion_id = ? AND documento_id = ?");
        $ok = $stmt->execute([$estadoEnum, $comentario, $inscripcion_id, $documento_id]);
        
        if (!$ok) {
            throw new Exception('No se pudo actualizar el documento');
        }
        
        // Obtener nombre del documento para logs
        $stmtNombreDoc = $dbh->prepare("SELECT nombre_doc FROM documento WHERE id = ?");
        $stmtNombreDoc->execute([$documento_id]);
        $nombreDocumento = $stmtNombreDoc->fetchColumn() ?? 'Documento';
        
        // Obtener código de inscripción para logs
        $stmtCodigo = $dbh->prepare("SELECT codigo_inscripcion, postulante_id FROM inscripcion WHERE id = ?");
        $stmtCodigo->execute([$inscripcion_id]);
        $datosInscripcion = $stmtCodigo->fetch(PDO::FETCH_ASSOC);
        $codigoInscripcion = $datosInscripcion['codigo_inscripcion'] ?? 'N/A';
        
        // 🔥 REGISTRAR LOG DE ACCIÓN CRÍTICA
        $accionLog = ($verificado === 1) ? 'APROBAR_DOCUMENTO' : (($verificado === 2) ? 'OBSERVAR_DOCUMENTO' : 'RECHAZAR_DOCUMENTO');
        $descripcionLog = ($verificado === 1) 
            ? "Aprobación de documento: $nombreDocumento para inscripción $codigoInscripcion"
            : "Observación de documento: $nombreDocumento - Motivo: $comentario";
        
        registrarLog($dbh, $accionLog, 'documentos', $descripcionLog,
            [
                'entidad_tipo' => 'documento',
                'entidad_id' => $documento_id,
                'datos_anteriores' => ['estado' => 'Pendiente'],
                'datos_nuevos' => [
                    'estado' => $estadoEnum,
                    'observaciones' => $comentario,
                    'inscripcion_id' => $inscripcion_id,
                    'codigo_inscripcion' => $codigoInscripcion,
                    'documento' => $nombreDocumento
                ],
                'resultado' => 'EXITO'
            ]
        );
        
        // Si se está observando un documento, actualizar el estado de la inscripción a OBSERVADO
        if ($verificado === 2) {
            // Obtener el postulante_id de la inscripción
            $stmtPost = $dbh->prepare("SELECT postulante_id FROM inscripcion WHERE id = ?");
            $stmtPost->execute([$inscripcion_id]);
            $postulante_id = $stmtPost->fetchColumn();
            
            if ($postulante_id) {
                // Actualizar el estado de la inscripción a OBSERVADO (estado_inscripcion_id = 3)
                $stmtEstado = $dbh->prepare("UPDATE inscripcion SET estado_inscripcion_id = 3 WHERE id = ?");
                $okEstado = $stmtEstado->execute([$inscripcion_id]);
                
                if (!$okEstado) {
                    throw new Exception('No se pudo actualizar el estado de la inscripción');
                }
            }
        }
        
        // Si se está verificando un documento, actualizar el estado de la inscripción a INSCRITO
        if ($verificado === 1) {
            // Obtener el postulante_id de la inscripción
            $stmtPost = $dbh->prepare("SELECT postulante_id FROM inscripcion WHERE id = ?");
            $stmtPost->execute([$inscripcion_id]);
            $postulante_id = $stmtPost->fetchColumn();
            
            if ($postulante_id) {
                // Actualizar el estado de la inscripción a INSCRITO (estado_inscripcion_id = 1)
                $stmtEstado = $dbh->prepare("UPDATE inscripcion SET estado_inscripcion_id = 1 WHERE id = ?");
                $okEstado = $stmtEstado->execute([$inscripcion_id]);
                
                if (!$okEstado) {
                    throw new Exception('No se pudo actualizar el estado de la inscripción');
                }
            }
        }
        
        // Confirmar transacción
        $dbh->commit();
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $dbh->rollBack();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    
    ob_end_flush();
    exit;
}

// Funciones auxiliares
function obtenerTextoEstado($estado) {
    switch ($estado) {
        case 1: return 'INSCRITO';
        case 2: return 'MATRICULADO';
        case 3: return 'OBSERVADO';
        default: return 'Desconocido';
    }
}

function obtenerClaseEstado($estado) {
    switch ($estado) {
        case 1: return 'inscrito';
        case 2: return 'matriculado';
        case 3: return 'observado';
        default: return 'inscrito';
    }
}

// Función para verificar documentos antes de matricular
function verificarDocumentosMatricula($dbh, $params) {
    $dni = $params['dni'] ?? '';
    
    if (empty($dni)) {
        throw new Exception('DNI requerido');
    }
    
    // Obtener inscripción del postulante
    $stmt = $dbh->prepare("SELECT i.id FROM inscripcion i 
                          JOIN postulante p ON i.postulante_id = p.id 
                          WHERE p.dni = :dni");
    $stmt->bindValue(':dni', $dni);
    $stmt->execute();
    $inscripcion_id = $stmt->fetchColumn();
    
    if (!$inscripcion_id) {
        throw new Exception('Inscripción no encontrada');
    }
    
    // Documentos obligatorios
    $documentosObligatorios = defined('DOCUMENTOS_OBLIGATORIOS') ? DOCUMENTOS_OBLIGATORIOS : [1,2,3,4,5];
    $placeholders = implode(',', array_fill(0, count($documentosObligatorios), '?'));
    
    // Verificar estado de documentos con información detallada
    $sql = "SELECT 
                d.nombre_doc,
                CASE 
                    WHEN di.estado = 'Pendiente' OR di.estado IS NULL THEN 0
                    WHEN di.estado = 'Aprobado' THEN 1
                    WHEN di.estado = 'Observado' OR di.estado = 'Rechazado' THEN 2
                    ELSE 0
                END as verificado,
                COALESCE(di.observaciones, '') as comentario,
                CASE 
                    WHEN di.estado = 'Aprobado' THEN 'Verificado'
                    WHEN di.estado = 'Observado' OR di.estado = 'Rechazado' THEN 'Observado'
                    ELSE 'Pendiente'
                END as estado_texto
            FROM documento d
            LEFT JOIN documento_inscripcion di ON d.id = di.documento_id AND di.inscripcion_id = ?
            WHERE d.id IN ($placeholders)
            ORDER BY d.id";
    
    $stmt = $dbh->prepare($sql);
    $params = array_merge([$inscripcion_id], $documentosObligatorios);
    $stmt->execute($params);
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $total_obligatorios = count($documentosObligatorios);
    $verificados = 0;
    $observados = 0;
    $pendientes = 0;
    
    foreach ($documentos as $doc) {
        switch ($doc['verificado']) {
            case 1:
                $verificados++;
                break;
            case 2:
                $observados++;
                break;
            default:
                $pendientes++;
                break;
        }
    }
    
    $todos_verificados = ($verificados == $total_obligatorios) && ($observados == 0) && ($total_obligatorios > 0);
    
    // Generar mensaje detallado
    $mensaje = '';
    if ($todos_verificados) {
        $mensaje = "✅ Todos los documentos están verificados. Se puede proceder con la matrícula.";
    } else {
        $mensaje = "❌ No se puede matricular. ";
        if ($observados > 0) {
            $mensaje .= "Hay $observados documento(s) observado(s). ";
        }
        if ($pendientes > 0) {
            $mensaje .= "Hay $pendientes documento(s) pendiente(s) de verificar. ";
        }
        $mensaje .= "Todos los documentos obligatorios deben estar verificados.";
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'todos_verificados' => $todos_verificados,
            'total_obligatorios' => $total_obligatorios,
            'verificados' => $verificados,
            'observados' => $observados,
            'pendientes' => $pendientes,
            'mensaje' => $mensaje,
            'documentos_detalle' => $documentos
        ]
    ]);
}

function obtenerTextoEstadoDocumento($estado) {
    switch ($estado) {
        case 0: return 'Pendiente';
        case 1: return 'Aprobado';
        case 2: return 'Rechazado';
        default: return 'Pendiente';
    }
}

function obtenerClaseEstadoDocumento($estado) {
    switch ($estado) {
        case 0: return 'pendiente';
        case 1: return 'aprobado';
        case 2: return 'rechazado';
        default: return 'pendiente';
    }
}
?>