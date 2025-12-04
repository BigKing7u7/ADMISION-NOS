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

// Verificar permisos
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'secretario', 'revisor'])) {
    http_response_code(403);
    die('No autorizado');
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Método no permitido');
}

try {
    // Obtener filtros del POST
    $estado = $_POST['estado'] ?? '';
    $programa = $_POST['programa'] ?? '';
    $proceso = $_POST['proceso'] ?? '';
    $modalidad = $_POST['modalidad'] ?? '';
    $search = $_POST['search'] ?? '';
    
    // Construir consulta con filtros
    $where = [];
    $bind = [];
    
    // Filtro base: Solo matriculados (estado 2) y observados (estado 3)
    $where[] = 'i.estado_inscripcion_id IN (2, 3)';
    
    // Aplicar filtros adicionales
    if (!empty($estado) && $estado !== '') {
        $where[] = 'i.estado_inscripcion_id = :estado';
        $bind[':estado'] = $estado;
    }
    if (!empty($programa) && $programa !== '') {
        $where[] = 'ip.programa_id = :programa';
        $bind[':programa'] = $programa;
    }
    if (!empty($proceso) && $proceso !== '') {
        $where[] = 'i.proceso_admision_id = :proceso';
        $bind[':proceso'] = $proceso;
    }
    if (!empty($modalidad) && $modalidad !== '') {
        $where[] = 'i.modalidad_id = :modalidad';
        $bind[':modalidad'] = $modalidad;
    }
    if (!empty($search)) {
        $where[] = '(
            p.dni LIKE :search OR
            p.nombres LIKE :search OR
            p.apellido_paterno LIKE :search OR
            p.apellido_materno LIKE :search OR
            p.email LIKE :search OR
            pr.nombre_programa LIKE :search
        )';
        $bind[':search'] = '%' . $search . '%';
    }

    $whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // Consulta optimizada con todas las columnas necesarias
    $sql = "SELECT 
        p.dni,
        CONCAT(p.nombres, ' ', p.apellido_paterno, ' ', p.apellido_materno) as nombre_completo,
        p.email,
        p.telefono,
        i.fecha_inscripcion,
        pr.nombre_programa AS programa_principal,
        (
            SELECT GROUP_CONCAT(pr2.nombre_programa ORDER BY ip2.orden SEPARATOR ' | ')
            FROM inscripcion_programa ip2
            JOIN programa pr2 ON ip2.programa_id = pr2.id
            WHERE ip2.inscripcion_id = i.id
        ) AS programas_seleccionados,
        CASE 
            WHEN i.estado_inscripcion_id = 1 THEN 'Inscrito'
            WHEN i.estado_inscripcion_id = 2 THEN 'Matriculado'
            WHEN i.estado_inscripcion_id = 3 THEN 'Observado'
            ELSE 'Desconocido'
        END as estado,
        m.nombre as modalidad,
        te.nombre as tipo_exoneracion,
        pa.nombre as proceso_admision,
        p.direccion,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) as edad,
        i.discapacidad,
        i.medio_difusion
    FROM postulante p
    LEFT JOIN inscripcion i ON p.id = i.postulante_id
    LEFT JOIN inscripcion_programa ip ON i.id = ip.inscripcion_id AND ip.orden = 1
    LEFT JOIN programa pr ON ip.programa_id = pr.id
    LEFT JOIN modalidad m ON i.modalidad_id = m.id
    LEFT JOIN tipo_exoneracion te ON i.tipo_exoneracion_id = te.id
    LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
    $whereSQL
    ORDER BY p.apellido_paterno, p.apellido_materno, p.nombres";

    $stmt = $dbh->prepare($sql);
    foreach ($bind as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $matriculados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Configurar headers para descarga de CSV (con punto y coma)
    $filename = 'Matriculados_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    // BOM para UTF-8
    echo "\xEF\xBB\xBF";

    // Crear archivo CSV
    $output = fopen('php://output', 'w');
    
    // Headers del CSV (columnas ampliadas)
    $headers = [
        'DNI',
        'Nombre Completo',
        'Email',
        'Teléfono',
        'Fecha de Inscripción',
        'Programa Principal',
        'Programas Seleccionados',
        'Estado',
        'Modalidad',
        'Tipo de Exoneración',
        'Proceso de Admisión',
        'Dirección',
        'Edad',
        'Discapacidad',
        'Medio de Difusión'
    ];
    
    // Escribir headers usando punto y coma como delimitador
    fputcsv($output, $headers, ';');

    // Datos
    foreach ($matriculados as $matriculado) {
        $row = [
            $matriculado['dni'],
            $matriculado['nombre_completo'],
            $matriculado['email'] ?? '',
            $matriculado['telefono'] ?? '',
            $matriculado['fecha_inscripcion'] ? date('d/m/Y H:i', strtotime($matriculado['fecha_inscripcion'])) : '',
            $matriculado['programa_principal'] ?? '',
            $matriculado['programas_seleccionados'] ?? '',
            $matriculado['estado'] ?? '',
            $matriculado['modalidad'] ?? '',
            $matriculado['tipo_exoneracion'] ?? 'Ninguna',
            $matriculado['proceso_admision'] ?? '',
            $matriculado['direccion'] ?? '',
            $matriculado['edad'] ?? '',
            $matriculado['discapacidad'] ?? 'Ninguna',
            $matriculado['medio_difusion'] ?? ''
        ];
        
        // Escribir fila usando punto y coma como delimitador
        fputcsv($output, $row, ';');
    }
    
    fclose($output);
    
} catch (Exception $e) {
    error_log("ERROR en exportación de matriculados: " . $e->getMessage());
    http_response_code(500);
    die('Error en la exportación: ' . $e->getMessage());
}
?>