<?php
// Incluir archivos necesarios
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

// Verificar permisos
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'secretario', 'revisor'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Obtener filtros del POST
$estado = $_POST['estado'] ?? '';
$programa = $_POST['programa'] ?? '';
$proceso = $_POST['proceso'] ?? '';
$modalidad = $_POST['modalidad'] ?? '';
$search = $_POST['search'] ?? '';

// Construir la consulta con filtros
$where = [];
$bind = [];

// IMPORTANTE: Por defecto, excluir matriculados (estado 2) de Ver Postulantes
// Solo mostrar INSCRITOS (1) y OBSERVADOS (3)
if (!empty($estado) && $estado !== '') {
    $where[] = 'i.estado_inscripcion_id = :estado';
    $bind[':estado'] = $estado;
} else {
    $where[] = 'i.estado_inscripcion_id IN (1, 3)';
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
    ) AS programas,
    CASE 
        WHEN i.estado_inscripcion_id = 1 THEN 'Inscrito'
        WHEN i.estado_inscripcion_id = 2 THEN 'Matriculado'
        WHEN i.estado_inscripcion_id = 3 THEN 'Observado'
        ELSE 'Desconocido'
    END as estado,
    m.nombre as modalidad,
    te.nombre as tipo_exoneracion,
    pa.nombre as proceso_admision,
    p.ano_egreso,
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
$stmt->execute($bind);
$postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Configurar headers para descarga de Excel (CSV con separador punto y coma)
// Este formato se abre automáticamente en Excel sin advertencias
$filename = 'Postulantes_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

// Agregar BOM para UTF-8 (asegura correcta visualización de tildes)
echo "\xEF\xBB\xBF";

// Usar punto y coma (;) como separador - Excel lo detecta automáticamente
// y lo muestra en columnas separadas correctamente
$output = fopen('php://output', 'w');

// Headers del CSV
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
    'Año de Egreso',
    'Dirección',
    'Edad',
    'Discapacidad',
    'Medio de Difusión'
];

// Escribir headers usando punto y coma como delimitador
fputcsv($output, $headers, ';');

// Datos
foreach ($postulantes as $postulante) {
    $row = [
        $postulante['dni'],
        $postulante['nombre_completo'],
        $postulante['email'] ?? '',
        $postulante['telefono'] ?? '',
        $postulante['fecha_inscripcion'] ? date('d/m/Y H:i', strtotime($postulante['fecha_inscripcion'])) : '',
        $postulante['programa_principal'] ?? '',
        $postulante['programas'] ?? '',
        $postulante['estado'] ?? '',
        $postulante['modalidad'] ?? '',
        $postulante['tipo_exoneracion'] ?? 'Ninguna',
        $postulante['proceso_admision'] ?? '',
        $postulante['ano_egreso'] ?? '',
        $postulante['direccion'] ?? '',
        $postulante['edad'] ?? '',
        $postulante['discapacidad'] ?? 'Ninguna',
        $postulante['medio_difusion'] ?? ''
    ];
    
    // Escribir fila usando punto y coma como delimitador
    fputcsv($output, $row, ';');
}

fclose($output);
exit;
?>