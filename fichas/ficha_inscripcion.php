<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/dbconnection.php';
require_once __DIR__ . '/../includes/functions.php';
require_once(__DIR__ . '/../includes/fpdf/fpdf.php');

$codigo = $_GET['codigo'] ?? '';
$id = $_GET['id'] ?? '';
$dniFallback = $_GET['dni'] ?? '';
$format = isset($_GET['format']) ? strtolower($_GET['format']) : 'pdf';

if (!$codigo && !$id && $dniFallback) {
    // Permitir abrir por DNI: tomar la última inscripción del postulante
    try {
        $stmtTmp = $dbh->prepare("SELECT i.id FROM inscripcion i JOIN postulante p ON p.id = i.postulante_id WHERE p.dni = :dni ORDER BY i.created_at DESC, i.id DESC LIMIT 1");
        $stmtTmp->execute([':dni' => $dniFallback]);
        $lastId = $stmtTmp->fetchColumn();
        if ($lastId) {
            $id = $lastId; // Usar ID encontrado
        }
    } catch (Exception $e) {
        // Ignorar
    }
}

// Lógica de búsqueda
$inscripcion = null;

if ($id) {
    // Búsqueda directa por ID (Prioridad 1)
    $stmt = $dbh->prepare("
        SELECT i.id AS inscripcion_id, i.proceso_admision_id, i.modalidad_id, i.created_at, i.discapacidad, i.desc_discapacidad, i.medio_difusion, i.medio_otro,
               p.dni, p.nombres, p.apellido_paterno, p.apellido_materno, p.email, p.telefono, p.foto, p.fecha_nacimiento, p.genero_id, p.direccion, p.ano_egreso, i.estado_inscripcion_id AS estado_inscripcion, p.ubigeo_id, p.ubigeo_nacimiento_id,
               pr.nombre_programa,
               m.nombre AS modalidad,
               pa.nombre AS proceso_admision_nombre,
               i.codigo_inscripcion
        FROM inscripcion i
        JOIN postulante p ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        LEFT JOIN modalidad m ON i.modalidad_id = m.id
        LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
        WHERE i.id = :id
    ");
    $stmt->execute([':id' => $id]);
    $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($inscripcion) {
        $codigo = $inscripcion['codigo_inscripcion']; // Para uso posterior
    }

} elseif ($codigo) {
    // Búsqueda por código (Prioridad 2)
    $stmt = $dbh->prepare("
        SELECT i.id AS inscripcion_id, i.proceso_admision_id, i.modalidad_id, i.created_at, i.discapacidad, i.desc_discapacidad, i.medio_difusion, i.medio_otro,
               p.dni, p.nombres, p.apellido_paterno, p.apellido_materno, p.email, p.telefono, p.foto, p.fecha_nacimiento, p.genero_id, p.direccion, p.ano_egreso, i.estado_inscripcion_id AS estado_inscripcion, p.ubigeo_id, p.ubigeo_nacimiento_id,
               pr.nombre_programa,
               m.nombre AS modalidad,
               pa.nombre AS proceso_admision_nombre,
               i.codigo_inscripcion
        FROM inscripcion i
        JOIN postulante p ON i.postulante_id = p.id
        LEFT JOIN inscripcion_programa ip ON ip.inscripcion_id = i.id AND ip.orden = 1
        LEFT JOIN programa pr ON ip.programa_id = pr.id
        LEFT JOIN modalidad m ON i.modalidad_id = m.id
        LEFT JOIN proceso_admision pa ON i.proceso_admision_id = pa.id
        WHERE i.codigo_inscripcion = :codigo
    ");
    $stmt->execute([':codigo' => $codigo]);
    $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$inscripcion) {
    if ($id) die('No se encontró la inscripción con el ID proporcionado: ' . htmlspecialchars($id));
    if ($codigo) die('No se encontró la inscripción con el código proporcionado: ' . htmlspecialchars($codigo));
    die('No se proporcionó un código de inscripción, ID o DNI válido.');
}

// ✅ Función mejorada para manejar caracteres UTF-8 en PDF
$defaultVal = function($v) {
    if ($v === null|| $v === '') return '-';
    // Convertir de UTF-8 a ISO-8859-1 (Latin1) que es compatible con FPDF
    // Esto maneja mejor ñ, tildes y otros caracteres especiales
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $v);
};

// Obtener datos de ubigeo de nacimiento y domicilio
function obtenerUbigeo($dbh, $ubigeo_id) {
    if (!$ubigeo_id) return '-';
    $stmt = $dbh->prepare("SELECT departamento, provincia, distrito FROM ubigeo WHERE id = :id");
    $stmt->execute([':id' => $ubigeo_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return '-';
    $ubigeoStr = $row['departamento'] . ' / ' . $row['provincia'] . ' / ' . $row['distrito'];
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $ubigeoStr);
}
$ubigeo_nacimiento = obtenerUbigeo($dbh, $inscripcion['ubigeo_nacimiento_id']);
$ubigeo_domicilio = obtenerUbigeo($dbh, $inscripcion['ubigeo_id']);

// Obtener género
$genero = '-';
if ($inscripcion['genero_id']) {
    $stmt = $dbh->prepare("SELECT nombre FROM genero WHERE id = :id");
    $stmt->execute([':id' => $inscripcion['genero_id']]);
    $generoRaw = $stmt->fetchColumn();
    $genero = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $generoRaw);
}

// Calcular edad
$edad = '-';
if (!empty($inscripcion['fecha_nacimiento'])) {
    $edad = calcularEdad($inscripcion['fecha_nacimiento']);
}

// Estado inscripción
$estado = 'Desconocido';
if (isset($inscripcion['estado_inscripcion'])) {
    $estados = [0 => 'INSCRITO', 1 => 'MATRICULADO', 2 => 'OBSERVADO'];
    $estadoRaw = $estados[$inscripcion['estado_inscripcion']] ?? 'Desconocido';
    $estado = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $estadoRaw);
}

// Foto
$foto_path = __DIR__ . '/../uploads/fotos/' . $inscripcion['foto'];
$foto_exists = !empty($inscripcion['foto']) && file_exists($foto_path);

// Logo
$logo_path = __DIR__ . '/../images/logo-mejor.jpg';

// --- Si se solicita HTML, devolver una vista ligera en lugar de PDF ---
if ($format === 'html') {
    $codigo_visible = (defined('CODIGO_PREFIX') ? CODIGO_PREFIX : 'INS-') . (defined('CODIGO_YEAR') ? CODIGO_YEAR : date('Y')) . '-' . str_pad($inscripcion['inscripcion_id'], 3, '0', STR_PAD_LEFT);
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ficha de Inscripción (Vista)</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background:#fff; }
            .ficha { max-width: 900px; margin: 16px auto; padding: 20px; border:1px solid #e5e7eb; border-radius:12px; }
            .ficha h2 { font-weight: 700; color:#16a34a; }
            .badge-code { background:#e0f2fe; color:#0369a1; font-weight:700; }
            .label { color:#64748b; font-weight:600; }
        </style>
    </head>
    <body>
        <div class="ficha">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="m-0">Ficha de Inscripción</h2>
                <span class="badge badge-code">Código: <?= htmlspecialchars($codigo_visible) ?></span>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="label">Nombres</div>
                    <div><?= htmlspecialchars($inscripcion['nombres']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="label">Apellidos</div>
                    <div><?= htmlspecialchars(trim(($inscripcion['apellido_paterno'] ?? '') . ' ' . ($inscripcion['apellido_materno'] ?? ''))) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">DNI</div>
                    <div><?= htmlspecialchars($inscripcion['dni']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">Fecha Nacimiento</div>
                    <div><?= !empty($inscripcion['fecha_nacimiento']) ? date('d/m/Y', strtotime($inscripcion['fecha_nacimiento'])) . " (".$edad." años)" : '-' ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">Sexo</div>
                    <div><?= htmlspecialchars($genero) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="label">Dirección</div>
                    <div><?= htmlspecialchars($inscripcion['direccion'] ?? '-') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="label">Teléfono</div>
                    <div><?= htmlspecialchars($inscripcion['telefono'] ?? '-') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="label">Lugar de Nacimiento</div>
                    <div><?= htmlspecialchars($ubigeo_nacimiento) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="label">Domicilio</div>
                    <div><?= htmlspecialchars($ubigeo_domicilio) ?></div>
                </div>
            </div>
            <hr class="my-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="label">Programa de Estudio</div>
                    <div><?= htmlspecialchars($inscripcion['nombre_programa'] ?? '-') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="label">Modalidad</div>
                    <div><?= htmlspecialchars($inscripcion['modalidad'] ?? '-') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="label">Proceso</div>
                    <div><?= htmlspecialchars($inscripcion['proceso_admision_nombre'] ?? '-') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="label">Año Egreso</div>
                    <div><?= htmlspecialchars($inscripcion['ano_egreso'] ?? '-') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="label">Fecha Inscripción</div>
                    <div><?= !empty($inscripcion['created_at']) ? date('d/m/Y', strtotime($inscripcion['created_at'])) : '-' ?></div>
                </div>
            </div>
            <hr class="my-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="label">Discapacidad</div>
                    <div><?= htmlspecialchars($inscripcion['discapacidad'] ?? '-') ?></div>
                </div>
                <div class="col-md-8">
                    <div class="label">Descripción</div>
                    <div><?= htmlspecialchars($inscripcion['desc_discapacidad'] ?? '-') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="label">Medio Difusión</div>
                    <div><?= htmlspecialchars($inscripcion['medio_difusion'] ?? '-') ?></div>
                </div>
                <div class="col-md-8">
                    <div class="label">Otro</div>
                    <div><?= htmlspecialchars($inscripcion['medio_otro'] ?? '-') ?></div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// --- PDF ---
class PDF extends FPDF {
    function Header() {
        global $logo_path;
        if (file_exists($logo_path)) {
            $this->Image($logo_path, 15, 10, 28);
        }
        $this->SetFont('Arial', 'B', 18);
        $this->Cell(0, 15, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Ficha de Matrícula'), 0, 1, 'C');
        $this->Ln(2);
    }
    function Footer() {
        $this->SetY(-18);
        $this->SetFont('Arial', 'I', 9);
        $this->SetTextColor(120,120,120);
        $this->Cell(0, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Documento generado automáticamente - Admisión NOS'), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 25);

// --- Código de inscripción ---
$codigo_prefix = defined('CODIGO_PREFIX') ? CODIGO_PREFIX : 'INS-';
$codigo_year = defined('CODIGO_YEAR') ? CODIGO_YEAR : date('Y');
$codigo_completo = $codigo_prefix . $codigo_year . '-' . str_pad($inscripcion['inscripcion_id'], 3, '0', STR_PAD_LEFT);

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(34, 34, 34);
$pdf->Cell(0, 10, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', "Código de Inscripción: ") . $codigo_completo, 0, 1, 'R');
$pdf->Ln(2);

// --- Foto y datos personales alineados ---
$yStart = $pdf->GetY();
if ($foto_exists) {
    $pdf->Image($foto_path, 15, $yStart, 32, 38);
}
$pdf->SetXY(50, $yStart);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Datos Personales'), 0, 1, 'L');
$pdf->SetFont('Arial', '', 11);
$pdf->SetFillColor(245, 245, 245);

$pdf->SetX(50);
$pdf->Cell(35, 8, 'Nombres:', 0, 0, 'L', true);
$pdf->Cell(50, 8, $defaultVal($inscripcion['nombres']), 0, 0, 'L', true);
$pdf->Cell(25, 8, 'Apellidos:', 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['apellido_paterno'] . ' ' . $inscripcion['apellido_materno']), 0, 1, 'L', true);

$pdf->SetX(50);
$pdf->Cell(35, 8, 'DNI:', 0, 0, 'L', true);
$pdf->Cell(50, 8, $defaultVal($inscripcion['dni']), 0, 0, 'L', true);
$pdf->Cell(25, 8, 'Fecha Nac.:', 0, 0, 'L', true);
$pdf->Cell(0, 8, (!empty($inscripcion['fecha_nacimiento']) ? date('d/m/Y', strtotime($inscripcion['fecha_nacimiento'])) . " ($edad años)" : '-'), 0, 1, 'L', true);

$pdf->SetX(50);
$pdf->Cell(35, 8, 'Sexo:', 0, 0, 'L', true);
$pdf->Cell(50, 8, $defaultVal($genero), 0, 0, 'L', true);
$pdf->Cell(25, 8, 'Estado:', 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($estado), 0, 1, 'L', true);

$pdf->SetX(50);
$pdf->Cell(35, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Dirección:'), 0, 0, 'L', true);
$pdf->Cell(50, 8, $defaultVal($inscripcion['direccion']), 0, 0, 'L', true);
$pdf->Cell(25, 8, 'Domicilio:', 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($ubigeo_domicilio), 0, 1, 'L', true);

$pdf->SetX(50);
$pdf->Cell(35, 8, 'Lugar Nac.:', 0, 0, 'L', true);
$pdf->Cell(50, 8, $defaultVal($ubigeo_nacimiento), 0, 0, 'L', true);
$pdf->Cell(25, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Teléfono:'), 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['telefono']), 0, 1, 'L', true);

$pdf->SetX(50);
$pdf->Cell(35, 8, 'Email:', 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['email']), 0, 1, 'L', true);

$pdf->Ln(2);

// --- Datos académicos ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Datos Académicos'), 0, 1, 'L');
$pdf->SetFont('Arial', '', 11);

// Primera opción de programa
$pdf->Cell(35, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Programa (1° opc.):'), 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['nombre_programa']), 0, 1, 'L', true);

// Segunda opción de programa (si existe)
$stmt = $dbh->prepare("
    SELECT pr.nombre_programa 
    FROM inscripcion_programa ip
    JOIN programa pr ON ip.programa_id = pr.id
    WHERE ip.inscripcion_id = :ins_id AND ip.orden = 2
");
$stmt->execute([':ins_id' => $inscripcion['inscripcion_id']]);
$programa2 = $stmt->fetchColumn();
if ($programa2) {
    $pdf->Cell(35, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Programa (2° opc.):'), 0, 0, 'L', true);
    $pdf->Cell(0, 8, $defaultVal($programa2), 0, 1, 'L', true);
}

$pdf->Cell(35, 8, 'Modalidad:', 0, 0, 'L', true);
$pdf->Cell(60, 8, $defaultVal($inscripcion['modalidad']), 0, 0, 'L', true);
$pdf->Cell(25, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Año egreso:'), 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['ano_egreso']), 0, 1, 'L', true);

$pdf->Cell(35, 8, 'Proceso Adm.:', 0, 0, 'L', true);
$pdf->Cell(60, 8, $defaultVal($inscripcion['proceso_admision_nombre']), 0, 0, 'L', true);
$pdf->Cell(25, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Fecha Insc.:'), 0, 0, 'L', true);
$pdf->Cell(0, 8, (!empty($inscripcion['created_at']) ? date('d/m/Y', strtotime($inscripcion['created_at'])) : '-'), 0, 1, 'L', true);

$pdf->Ln(2);

// --- Apoderado (si existe) ---
$stmt = $dbh->prepare("SELECT * FROM apoderado WHERE inscripcion_id = :ins_id");
$stmt->execute([':ins_id' => $inscripcion['inscripcion_id']]);
$apoderado = $stmt->fetch(PDO::FETCH_ASSOC);

if ($apoderado) {
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Datos del Apoderado'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 11);
    
    $pdf->Cell(35, 8, 'Parentesco:', 0, 0, 'L', true);
    $pdf->Cell(60, 8, $defaultVal($apoderado['parentesco']), 0, 0, 'L', true);
    $pdf->Cell(25, 8, 'DNI:', 0, 0, 'L', true);
    $pdf->Cell(0, 8, $defaultVal($apoderado['dni']), 0, 1, 'L', true);
    
    $pdf->Cell(35, 8, 'Nombres:', 0, 0, 'L', true);
    $pdf->Cell(0, 8, $defaultVal($apoderado['nombres'] . ' ' . $apoderado['apellido_paterno'] . ' ' . $apoderado['apellido_materno']), 0, 1, 'L', true);
    
    $pdf->Cell(35, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Teléfono:'), 0, 0, 'L', true);
    $pdf->Cell(60, 8, $defaultVal($apoderado['telefono']), 0, 0, 'L', true);
    $pdf->Cell(25, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Dirección:'), 0, 0, 'L', true);
    $pdf->Cell(0, 8, $defaultVal($apoderado['direccion']), 0, 1, 'L', true);
    
    $pdf->Ln(2);
}

// --- Información adicional ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Información Adicional'), 0, 1, 'L');
$pdf->SetFont('Arial', '', 11);

$pdf->Cell(35, 8, 'Discapacidad:', 0, 0, 'L', true);
$pdf->Cell(60, 8, $defaultVal($inscripcion['discapacidad']), 0, 0, 'L', true);
$pdf->Cell(25, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Descripción:'), 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['desc_discapacidad']), 0, 1, 'L', true);

$pdf->Cell(35, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Medio Difusión:'), 0, 0, 'L', true);
$pdf->Cell(60, 8, $defaultVal($inscripcion['medio_difusion']), 0, 0, 'L', true);
$pdf->Cell(25, 8, 'Otro:', 0, 0, 'L', true);
$pdf->Cell(0, 8, $defaultVal($inscripcion['medio_otro']), 0, 1, 'L', true);

$pdf->Ln(4);

$pdf->SetFont('Arial', 'I', 10);
$pdf->SetTextColor(120,120,120);
$pdf->Cell(0, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Firma del postulante: _____________________________________________'), 0, 1, 'L');
$pdf->Ln(2);

// Mostrar en navegador (no forzar descarga)
$pdf->Output('I', 'ficha_inscripcion_'.$codigo.'.pdf');
exit;