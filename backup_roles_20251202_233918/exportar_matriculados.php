<?php
session_start();

// Determinar la ruta correcta
$base_path = dirname(__DIR__);
require_once $base_path . '/config.php';
require_once $base_path . '/includes/check_roles.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once $base_path . '/includes/dbconnection.php';
}

// Verificar permisos
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'secretaria', 'verificador'])) {
    http_response_code(403);
    die('No autorizado');
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Método no permitido');
}

try {
    error_log("DEBUG: Iniciando exportación con POST: " . json_encode($_POST));
    
    // Obtener datos con los mismos filtros que listarMatriculados
    $where = [];
    $bind = [];
    
    // Filtros - Solo mostrar matriculados (estado 2) y observados (estado 3)
    $where[] = 'i.estado_inscripcion_id IN (2, 3)';
    
    // Aplicar filtros (solo si no están vacíos)
    if (isset($_POST['estado']) && $_POST['estado'] !== '' && $_POST['estado'] !== null) {
        $where[] = 'i.estado_inscripcion_id = :estado';
        $bind[':estado'] = $_POST['estado'];
        error_log("DEBUG: Aplicando filtro estado: " . $_POST['estado']);
    }
    if (isset($_POST['programa']) && $_POST['programa'] !== '' && $_POST['programa'] !== null) {
        $where[] = 'ip.programa_id = :programa';
        $bind[':programa'] = $_POST['programa'];
        error_log("DEBUG: Aplicando filtro programa: " . $_POST['programa']);
    }
    if (isset($_POST['proceso']) && $_POST['proceso'] !== '' && $_POST['proceso'] !== null) {
        $where[] = 'i.proceso_admision_id = :proceso';
        $bind[':proceso'] = $_POST['proceso'];
        error_log("DEBUG: Aplicando filtro proceso: " . $_POST['proceso']);
    }
    if (isset($_POST['modalidad']) && $_POST['modalidad'] !== '' && $_POST['modalidad'] !== null) {
        $where[] = 'i.modalidad_id = :modalidad';
        $bind[':modalidad'] = $_POST['modalidad'];
        error_log("DEBUG: Aplicando filtro modalidad: " . $_POST['modalidad']);
    }
    if (isset($_POST['search']) && $_POST['search'] !== '' && $_POST['search'] !== null) {
        $where[] = '(
            p.dni LIKE :search OR
            p.nombres LIKE :search OR
            p.apellido_paterno LIKE :search OR
            p.apellido_materno LIKE :search OR
            p.email LIKE :search OR
            pr.nombre_programa LIKE :search
        )';
        $bind[':search'] = '%' . $_POST['search'] . '%';
        error_log("DEBUG: Aplicando filtro búsqueda: " . $_POST['search']);
    }

    $whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT 
        p.dni,
        CONCAT(p.nombres, ' ', p.apellido_paterno, ' ', p.apellido_materno) as nombre_completo,
        p.email,
        p.telefono,
        pr.nombre_programa AS programa_principal,
        m.nombre AS modalidad,
        te.nombre AS tipo_exoneracion,
        pa.nombre AS proceso_admision_nombre,
        i.estado_inscripcion_id as estado_inscripcion,
        i.fecha_inscripcion AS fecha_inscripcion
    FROM postulante p
    LEFT JOIN inscripcion i ON i.postulante_id = p.id
    LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
    LEFT JOIN programa pr ON ip.programa_id = pr.id
    LEFT JOIN modalidad m ON i.modalidad_id = m.id
    LEFT JOIN tipo_exoneracion te ON i.tipo_exoneracion_id = te.id
    LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
    $whereSQL
    ORDER BY pr.nombre_programa, m.nombre, te.nombre, i.fecha_inscripcion ASC";

    $stmt = $dbh->prepare($sql);
    foreach ($bind as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $matriculados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("DEBUG: Consulta ejecutada. Registros encontrados: " . count($matriculados));

    // Función para obtener texto del estado
    function obtenerTextoEstado($estado) {
        switch ($estado) {
            case 1: return 'Inscrito';
            case 2: return 'Matriculado';
            case 3: return 'Observado';
            default: return 'Desconocido';
        }
    }

    // Configurar headers para descarga de CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="matriculados_' . date('Y-m-d_H-i-s') . '.csv"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    // Crear archivo CSV
    $output = fopen('php://output', 'w');
    
    // BOM para UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers del CSV
    fputcsv($output, [
        'DNI', 'Nombre Completo', 'Email', 'Teléfono', 'Programa', 
        'Modalidad', 'Tipo Exoneración', 'Proceso Admisión', 'Estado', 'Fecha Inscripción'
    ]);

    // Datos
    foreach ($matriculados as $matriculado) {
        fputcsv($output, [
            $matriculado['dni'],
            $matriculado['nombre_completo'],
            $matriculado['email'] ?? '',
            $matriculado['telefono'] ?? '',
            $matriculado['programa_principal'] ?? '',
            $matriculado['modalidad'] ?? '',
            $matriculado['tipo_exoneracion'] ?? '',
            $matriculado['proceso_admision_nombre'] ?? '',
            obtenerTextoEstado($matriculado['estado_inscripcion']),
            $matriculado['fecha_inscripcion'] ? date('d/m/Y', strtotime($matriculado['fecha_inscripcion'])) : ''
        ]);
    }
    
    fclose($output);
    
    error_log("DEBUG: Exportación completada exitosamente. Registros exportados: " . count($matriculados));
    
} catch (Exception $e) {
    error_log("ERROR en exportación: " . $e->getMessage());
    http_response_code(500);
    die('Error en la exportación: ' . $e->getMessage());
}
?>