<?php
// Fuerza respuestas JSON y captura errores para evitar HTML en la respuesta AJAX
header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (!ini_get('error_log')) {
    ini_set('error_log', __DIR__ . '/php-error.log');
}
// Convierte warnings/notices en excepciones para que caigan al catch
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$codigo = '';

// controllers/guardar_inscripcion.php
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/dbconnection.php';
require_once __DIR__ . '/../includes/functions.php';
require_once(__DIR__ . '/../includes/fpdf/fpdf.php');

// Función para generar y guardar la ficha PDF (diseño similar a ver_inscripcion.php)
function generarYGuardarFichaPDF($dbh, $codigo, $inscripcion_id) {
    // Obtener datos básicos de la inscripción (similar a ver_inscripcion.php)
    $stmt = $dbh->prepare("
        SELECT i.id, i.proceso_admision_id, i.modalidad_id, i.discapacidad, i.medio_difusion, 
               i.codigo_inscripcion, i.estado_inscripcion_id,
               p.dni, p.nombres, p.apellido_paterno, p.apellido_materno, p.email, p.telefono, p.foto
        FROM inscripcion i
        JOIN postulante p ON i.postulante_id = p.id
        WHERE i.codigo_inscripcion = :codigo
    ");
    $stmt->execute([':codigo' => $codigo]);
    $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$inscripcion) return;
    
    // Obtener datos adicionales
    $stmt2 = $dbh->prepare("SELECT p.nombre_programa FROM inscripcion_programa ip JOIN programa p ON ip.programa_id = p.id WHERE ip.inscripcion_id = :ins AND ip.orden = 1");
    $stmt2->execute([':ins' => $inscripcion['id']]);
    $carrera = $stmt2->fetchColumn() ?: '-';
    
    $stmt3 = $dbh->prepare("SELECT nombre FROM modalidad WHERE id = :id");
    $stmt3->execute([':id' => $inscripcion['modalidad_id']]);
    $modalidad = $stmt3->fetchColumn() ?: '-';
    
    $stmt4 = $dbh->prepare("SELECT nombre FROM proceso_admision WHERE id = :id");
    $stmt4->execute([':id' => $inscripcion['proceso_admision_id']]);
    $proceso_admision = $stmt4->fetchColumn() ?: '-';
    
    $stmt5 = $dbh->prepare("SELECT nombre FROM estado_inscripcion WHERE id = :id");
    $stmt5->execute([':id' => $inscripcion['estado_inscripcion_id']]);
    $estado_nombre = $stmt5->fetchColumn() ?: '-';
    
    $foto_path = __DIR__ . '/../uploads/fotos/' . $inscripcion['foto'];
    $foto_exists = !empty($inscripcion['foto']) && file_exists($foto_path);
    
    // Clase PDF con diseño tipo "Detalle de Inscripción"
    class FichaDetallePDF extends FPDF {
        function Header() {
            $this->SetFont('Arial', 'B', 20);
            $this->SetTextColor(22, 163, 74); // Verde #16a34a
            $this->Cell(0, 15, utf8_decode('Detalle de Inscripción'), 0, 1, 'L');
            $this->Ln(5);
        }
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 9);
            $this->SetTextColor(120,120,120);
            $this->Cell(0, 10, utf8_decode('Documento generado automáticamente - Admisión NOS'), 0, 0, 'C');
        }
    }
    
    $pdf = new FichaDetallePDF();
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 20);
    
    // Foto centrada (circular en PDF es complejo, se muestra rectangular)
    if ($foto_exists) {
        $pdf->Image($foto_path, 85, 35, 30, 30);
    }
    $pdf->Ln(50);
    
    // Tabla de datos (similar a ver_inscripcion.php)
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetFillColor(245, 245, 245);
    $pdf->SetDrawColor(200, 200, 200);
    
    $datos = [
        ['Código', $inscripcion['codigo_inscripcion'] ?? $codigo],
        ['Nombres', $inscripcion['nombres']],
        ['Apellidos', trim(($inscripcion['apellido_paterno'] ?? '') . ' ' . ($inscripcion['apellido_materno'] ?? ''))],
        ['DNI', $inscripcion['dni']],
        ['Proceso de Admisión', $proceso_admision],
        ['Carrera', $carrera],
        ['Modalidad', $modalidad],
        ['Email', $inscripcion['email']],
        ['Teléfono', $inscripcion['telefono']],
        ['Estado', $estado_nombre]
    ];
    
    foreach ($datos as $fila) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(245, 245, 245);
        $pdf->Cell(60, 10, utf8_decode($fila[0] . ':'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Cell(0, 10, utf8_decode($fila[1]), 1, 1, 'L', true);
    }
    
    // Guardar PDF usando el código EXACTO de la BD (sin normalizar)
    $fichasDir = __DIR__ . '/../fichas/';
    if (!is_dir($fichasDir)) {
        mkdir($fichasDir, 0755, true);
    }
    $nombreArchivo = 'ficha_' . $codigo . '.pdf';
    $rutaCompleta = $fichasDir . $nombreArchivo;
    
    $pdf->Output('F', $rutaCompleta);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Método no permitido']));
}

// Configuración de archivos (usando constantes centralizadas)
const FILE_CONFIG = [
    'maxSize' => MAX_UPLOAD_SIZE,
    'allowedExtensions' => ALLOWED_EXTENSIONS,
    'documentosObligatorios' => DOCUMENTOS_OBLIGATORIOS
];

try {
    $dbh->beginTransaction();

    // 1) Datos principales del postulante
    $dni               = limpiarEntrada($_POST['dni'] ?? '');
    $nombres           = limpiarEntrada($_POST['nombres'] ?? '');
    $apellido_paterno  = limpiarEntrada($_POST['apellido_paterno'] ?? '');
    $apellido_materno  = limpiarEntrada($_POST['apellido_materno'] ?? '');
    $fecha_nacimiento  = $_POST['fecha_nacimiento'] ?? null;
    $ano_egreso        = intval($_POST['ano_egreso'] ?? 0);
    $genero_nombre     = $_POST['genero'] ?? '';
    $telefono          = limpiarEntrada($_POST['telefono'] ?? '');
    $email             = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
    $direccion         = limpiarEntrada($_POST['direccion'] ?? '');

    // Información adicional (estas van en la tabla inscripcion)
    $discapacidad      = $_POST['discapacidad'] ?? 'Ninguna';
    $desc_discapacidad = ($discapacidad === 'Sí') ? limpiarEntrada($_POST['desc_discapacidad'] ?? '') : '';
    $medio             = $_POST['medio'] ?? 'Internet';
    $medio_otro        = ($medio === 'Otro') ? limpiarEntrada($_POST['medio_otro'] ?? '') : '';

    // Ubigeos
    $nac_dep   = limpiarEntrada($_POST['nacimiento_departamento'] ?? '');
    $nac_prov  = limpiarEntrada($_POST['nacimiento_provincia'] ?? '');
    $nac_dist  = limpiarEntrada($_POST['nacimiento_distrito'] ?? '');
    
    $dom_dep   = limpiarEntrada($_POST['domicilio_departamento'] ?? '');
    $dom_prov  = limpiarEntrada($_POST['domicilio_provincia'] ?? '');
    $dom_dist  = limpiarEntrada($_POST['domicilio_distrito'] ?? '');

    // Validaciones básicas
    if (!preg_match('/^\d{8}$/', $dni)) {
        throw new Exception('DNI inválido');
    }
    if (empty($nombres) || empty($apellido_paterno) || empty($fecha_nacimiento) || !$email) {
        throw new Exception('Faltan datos obligatorios del postulante');
    }
    if ($ano_egreso < 1900 || $ano_egreso > intval(date('Y'))) {
        throw new Exception('Año de egreso inválido');
    }

    // Verificar si el DNI ya existe
    $stmt = $dbh->prepare("SELECT id FROM postulante WHERE dni = :dni");
    $stmt->execute([':dni' => $dni]);
    if ($stmt->fetchColumn()) {
        throw new Exception('Ya existe un postulante con este DNI');
    }

    // Verificar si el email ya existe
    $stmt = $dbh->prepare("SELECT id FROM postulante WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetchColumn()) {
        throw new Exception('Ya existe un postulante con este email');
    }

    // Obtener ubigeo de nacimiento
    $stmt = $dbh->prepare("SELECT id FROM ubigeo WHERE departamento = :dep AND provincia = :prov AND distrito = :dist");
    $stmt->execute([':dep' => $nac_dep, ':prov' => $nac_prov, ':dist' => $nac_dist]);
    $ubigeo_nacimiento_id = $stmt->fetchColumn();
    if (!$ubigeo_nacimiento_id) {
        throw new Exception('Ubigeo de nacimiento no encontrado');
    }

    // Obtener ubigeo de domicilio
    $stmt->execute([':dep' => $dom_dep, ':prov' => $dom_prov, ':dist' => $dom_dist]);
    $ubigeo_domicilio_id = $stmt->fetchColumn();
    if (!$ubigeo_domicilio_id) {
        throw new Exception('Ubigeo de domicilio no encontrado');
    }

    // Obtener el ID de género
    $stmt = $dbh->prepare("SELECT id FROM genero WHERE nombre = :nom");
    $stmt->execute([':nom' => $genero_nombre]);
    $genero_id = $stmt->fetchColumn();
    if (!$genero_id) {
        throw new Exception('Género inválido');
    }

    // Manejo de foto del postulante
    $foto_filename = null;
    if (isset($_FILES['foto_postulante']) && $_FILES['foto_postulante']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/fotos';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $foto_ext = strtolower(pathinfo($_FILES['foto_postulante']['name'], PATHINFO_EXTENSION));
        if (!in_array($foto_ext, FILE_CONFIG['allowedExtensions'])) {
            throw new Exception('Formato de foto no válido. Solo JPG, JPEG o PNG');
        }
        
        // 🔒 VALIDACIÓN DE SEGURIDAD: Verificar tipo MIME real del archivo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['foto_postulante']['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($mimeType, $allowedMimes)) {
            throw new Exception('❌ Tipo de archivo no permitido. Solo se aceptan imágenes JPG y PNG reales. Tipo detectado: ' . $mimeType);
        }
        
        if ($_FILES['foto_postulante']['size'] > FILE_CONFIG['maxSize']) {
            throw new Exception('La foto es demasiado grande. Máximo 2MB');
        }
        
        $foto_filename = $dni . '_' . time() . '.' . $foto_ext;
        $foto_path = $uploadDir . '/' . $foto_filename;
        
        if (!move_uploaded_file($_FILES['foto_postulante']['tmp_name'], $foto_path)) {
            throw new Exception('Error al guardar la foto');
        }
    }

    // Insertar postulante (solo con las columnas que existen en la tabla)
    $stmt = $dbh->prepare("
        INSERT INTO postulante (
            dni, apellido_paterno, apellido_materno, nombres, fecha_nacimiento, 
            genero_id, telefono, email, direccion, ubigeo_id, ubigeo_nacimiento_id, ano_egreso, 
            foto
        ) VALUES (
            :dni, :apPat, :apMat, :nom, :fNac, :gen, :tel, :email, :dir, 
            :ubi_dom, :ubi_nac, :ano, :foto
        )
    ");
    $stmt->execute([
        ':dni'         => $dni,
        ':apPat'       => $apellido_paterno,
        ':apMat'       => $apellido_materno,
        ':nom'         => $nombres,
        ':fNac'        => $fecha_nacimiento,
        ':gen'         => $genero_id,
        ':tel'         => $telefono,
        ':email'       => $email,
        ':dir'         => $direccion,
        ':ubi_dom'     => $ubigeo_domicilio_id,
        ':ubi_nac'     => $ubigeo_nacimiento_id,
        ':ano'         => $ano_egreso,
        ':foto'        => $foto_filename
    ]);
    $postulante_id = $dbh->lastInsertId();

    // 2) Insertar en inscripcion (aquí van discapacidad, desc_discapacidad, medio_difusion, medio_otro)
    $proceso_admision = intval($_POST['proceso_admision'] ?? 0);
    $modalidad_id     = intval($_POST['modalidad_id'] ?? 0);
    $tipo_exoneracion_id = !empty($_POST['tipo_exoneracion_id']) ? intval($_POST['tipo_exoneracion_id']) : null;

    // Validar que los IDs existan en las tablas correspondientes
    $stmt = $dbh->prepare("SELECT id FROM modalidad WHERE id = :id");
    $stmt->execute([':id' => $modalidad_id]);
    if (!$stmt->fetchColumn()) {
        throw new Exception('Modalidad inválida');
    }

    // Validar proceso de admisión
    $stmt = $dbh->prepare("SELECT id FROM proceso_admision WHERE id = :id AND estado = 1");
    $stmt->execute([':id' => $proceso_admision]);
    if (!$stmt->fetchColumn()) {
        throw new Exception('Proceso de admisión inválido o inactivo');
    }

    if ($tipo_exoneracion_id !== null) {
        $stmt = $dbh->prepare("SELECT id FROM tipo_exoneracion WHERE id = :id");
        $stmt->execute([':id' => $tipo_exoneracion_id]);
        if (!$stmt->fetchColumn()) {
            throw new Exception('Tipo de exoneración inválido');
        }
    }

    // Insertar inscripcion (con discapacidad, desc_discapacidad, medio_difusion, medio_otro)
    $stmt = $dbh->prepare("
        INSERT INTO inscripcion (
            postulante_id, proceso_admision_id, modalidad_id, tipo_exoneracion_id,
            discapacidad, desc_discapacidad, medio_difusion, medio_otro
        ) VALUES (
            :post, :proc, :mod, :tipo, :disc, :desc_disc, :medio, :medio_otro
        )
    ");
    $stmt->execute([
        ':post'       => $postulante_id, 
        ':proc'       => $proceso_admision, 
        ':mod'        => $modalidad_id, 
        ':tipo'       => $tipo_exoneracion_id,
        ':disc'       => $discapacidad,
        ':desc_disc'  => $desc_discapacidad,
        ':medio'      => $medio,
        ':medio_otro' => $medio_otro
    ]);
$inscripcion_id = (int)$dbh->lastInsertId();

// === Leer el código real generado por el trigger ===

$stmt_codigo = $dbh->prepare('SELECT codigo_inscripcion FROM inscripcion WHERE id = :id');
$stmt_codigo->execute([':id' => $inscripcion_id]);
$codigo = (string)$stmt_codigo->fetchColumn();

    // 3) Insertar programas
    $stmt = $dbh->prepare("INSERT INTO inscripcion_programa (inscripcion_id, programa_id, orden) VALUES (:ins, :prog, :ord)");

    // Validar que los programas existan
    $programa1_id = intval($_POST['programa1_id'] ?? 0);
    $stmt_check = $dbh->prepare("SELECT id FROM programa WHERE id = :id");
    $stmt_check->execute([':id' => $programa1_id]);
    if (!$stmt_check->fetchColumn()) {
        throw new Exception('El primer programa seleccionado no existe');
    }

    // Primera opción
    $stmt->execute([':ins' => $inscripcion_id, ':prog' => $programa1_id, ':ord' => 1]);

    // Segunda opción, si aplica
    if (!empty($_POST['segunda_opcion']) && !empty($_POST['programa2_id'])) {
        $programa2_id = intval($_POST['programa2_id']);
        $stmt_check->execute([':id' => $programa2_id]);
        if (!$stmt_check->fetchColumn()) {
            throw new Exception('El segundo programa seleccionado no existe');
        }
        
        // Verificar que no sea el mismo programa
        if ($programa1_id === $programa2_id) {
            throw new Exception('Los programas de primera y segunda opción deben ser diferentes');
        }
        
        $stmt->execute([':ins' => $inscripcion_id, ':prog' => $programa2_id, ':ord' => 2]);
    }

    // 4) Apoderado (si corresponde)
    if (($_POST['ap_parentesco'] ?? '') !== 'Ninguno') {
        $par       = limpiarEntrada($_POST['ap_parentesco'] ?? '');
        $ap_dni    = limpiarEntrada($_POST['ap_dni'] ?? '');
        $ap_nom    = limpiarEntrada($_POST['ap_nombres'] ?? '');
        $ap_apPat  = limpiarEntrada($_POST['ap_apellido_paterno'] ?? '');
        $ap_apMat  = limpiarEntrada($_POST['ap_apellido_materno'] ?? '');
        $ap_fnac   = $_POST['ap_fecha_nacimiento'] ?? null;
        $ap_tel    = limpiarEntrada($_POST['ap_telefono'] ?? '');
        $ap_dir    = limpiarEntrada($_POST['ap_direccion'] ?? '');

        // ✅ VALIDACIÓN REFORZADA: Verificar todos los campos obligatorios del apoderado
        $erroresApoderado = [];
        
        if (empty($ap_dni)) {
            $erroresApoderado[] = 'DNI del apoderado';
        }
        if (empty($ap_nom)) {
            $erroresApoderado[] = 'Nombres del apoderado';
        }
        if (empty($ap_apPat)) {
            $erroresApoderado[] = 'Apellido paterno del apoderado';
        }
        if (empty($ap_fnac)) {
            $erroresApoderado[] = 'Fecha de nacimiento del apoderado';
        }
        if (empty($ap_tel)) {
            $erroresApoderado[] = 'Teléfono del apoderado';
        }
        if (empty($ap_dir)) {
            $erroresApoderado[] = 'Dirección del apoderado';
        }
        
        // Validar ubigeo del apoderado
        $ap_dep = limpiarEntrada($_POST['apoderado_departamento'] ?? '');
        $ap_prov = limpiarEntrada($_POST['apoderado_provincia'] ?? '');
        $ap_dist = limpiarEntrada($_POST['apoderado_distrito'] ?? '');
        
        if (empty($ap_dep)) {
            $erroresApoderado[] = 'Departamento del apoderado';
        }
        if (empty($ap_prov)) {
            $erroresApoderado[] = 'Provincia del apoderado';
        }
        if (empty($ap_dist)) {
            $erroresApoderado[] = 'Distrito del apoderado';
        }
        
        if (!empty($erroresApoderado)) {
            throw new Exception(
                "❌ INSCRIPCIÓN BLOQUEADA\n\n" .
                "📋 Faltan datos obligatorios del apoderado:\n• " .
                implode("\n• ", $erroresApoderado) .
                "\n\n🔒 Complete todos los datos del apoderado para continuar."
            );
        }

        // Validar formato DNI del apoderado
        if (!preg_match('/^\d{8}$/', $ap_dni)) {
            throw new Exception('❌ DNI del apoderado inválido: debe tener exactamente 8 dígitos numéricos');
        }
        
        // Validar formato teléfono del apoderado
        if (!preg_match('/^\d{9}$/', $ap_tel)) {
            throw new Exception('❌ Teléfono del apoderado inválido: debe tener exactamente 9 dígitos');
        }
        
        // Validar edad del apoderado (debe ser mayor de edad)
        $edad_apoderado = calcularEdad($ap_fnac);
        if ($edad_apoderado < 18) {
            throw new Exception('❌ El apoderado debe ser mayor de 18 años. Edad actual: ' . $edad_apoderado . ' años');
        }

        $stmt = $dbh->prepare("SELECT id FROM ubigeo WHERE departamento = :dep AND provincia = :prov AND distrito = :dist");
        $stmt->execute([':dep' => $ap_dep, ':prov' => $ap_prov, ':dist' => $ap_dist]);
        $ub_ap = $stmt->fetchColumn();
        if (!$ub_ap) {
            throw new Exception('Ubigeo del apoderado no encontrado en la base de datos');
        }

        // Insertar en apoderado
        $stmt = $dbh->prepare("
            INSERT INTO apoderado (
                inscripcion_id, parentesco, dni, apellido_paterno, apellido_materno, 
                nombres, fecha_nacimiento, telefono, direccion, ubigeo_id
            ) VALUES (
                :ins, :par, :dni, :apPat, :apMat, :nom, :fNac, :tel, :dir, :ubi
            )
        ");
        $stmt->execute([
            ':ins'   => $inscripcion_id, 
            ':par'   => $par, 
            ':dni'   => $ap_dni, 
            ':apPat' => $ap_apPat, 
            ':apMat' => $ap_apMat, 
            ':nom'   => $ap_nom, 
            ':fNac'  => $ap_fnac, 
            ':tel'   => $ap_tel, 
            ':dir'   => $ap_dir, 
            ':ubi'   => $ub_ap
        ]);
    }

    // 5) Carga de documentos
    $uploadDir = __DIR__ . '/../uploads/documentos';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Obtener documentos de la BD
    $docs = $dbh->query("SELECT id, nombre_doc FROM documento ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $dbh->prepare("
        INSERT INTO documento_inscripcion (
            inscripcion_id, documento_id, archivo_path
        ) VALUES (
            :ins, :doc, :archivo
        )
    ");

    // Documentos obligatorios (IDs 1-5 según la BD)
    $documentos_obligatorios = FILE_CONFIG['documentosObligatorios'];
    
    // Array para rastrear documentos subidos
    $documentos_subidos = [];
    $documentos_faltantes = [];

    foreach ($docs as $d) {
        $field = 'doc_' . $d['id'];
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $origName = $_FILES[$field]['name'];
            $fileSize = $_FILES[$field]['size'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            
            // Validar extensión
            if (!in_array($ext, FILE_CONFIG['allowedExtensions'])) {
                throw new Exception("❌ INSCRIPCIÓN BLOQUEADA\n\n🚫 Extensión de archivo no permitida para {$d['nombre_doc']}.\n\n✅ Solo se permiten: " . implode(', ', FILE_CONFIG['allowedExtensions']));
            }
            
            // Validar tamaño
            if ($fileSize > FILE_CONFIG['maxSize']) {
                throw new Exception("❌ INSCRIPCIÓN BLOQUEADA\n\n🚫 El archivo {$d['nombre_doc']} es demasiado grande.\n\n📏 Máximo permitido: " . (FILE_CONFIG['maxSize'] / 1024 / 1024) . "MB");
            }
            
            // Validar que el archivo no esté vacío
            if ($fileSize === 0) {
                throw new Exception("❌ INSCRIPCIÓN BLOQUEADA\n\n🚫 El archivo {$d['nombre_doc']} está vacío.\n\n📋 Por favor, suba un archivo válido.");
            }
            
            $storage = bin2hex(random_bytes(16));
            $filename = "{$storage}.{$ext}";
            $dest = "$uploadDir/{$filename}";
            
            if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
                throw new Exception("❌ INSCRIPCIÓN BLOQUEADA\n\n🚫 Error al subir el archivo {$d['nombre_doc']}.\n\n🔄 Por favor, intente nuevamente.");
            }
            
            // Guardar la ruta relativa completa para el archivo (desde la raíz del proyecto)
            $archivo_path = "uploads/documentos/{$filename}";
            
            $stmt->execute([
                ':ins'     => $inscripcion_id, 
                ':doc'     => $d['id'], 
                ':archivo' => $archivo_path
            ]);
            
            // Marcar como subido
            $documentos_subidos[] = $d['id'];
        }
    }
    
    // ✅ VALIDACIÓN CENTRALIZADA: Usar función de functions.php
    $validacion = validarDocumentosObligatorios($documentos_subidos, $documentos_obligatorios);
    
    if (!$validacion['valido']) {
        // Obtener nombres de documentos faltantes para mensaje más claro
        $nombresFaltantes = [];
        foreach ($validacion['documentos_faltantes'] as $docId) {
            foreach ($docs as $doc) {
                if ($doc['id'] == $docId) {
                    $nombresFaltantes[] = $doc['nombre_doc'];
                    break;
                }
            }
        }
        throw new Exception(
            "❌ INSCRIPCIÓN BLOQUEADA\n\n" .
            "📋 Falta subir documentos obligatorios:\n• " . 
            implode("\n• ", $nombresFaltantes) . 
            "\n\n🔄 Por favor, suba todos los documentos requeridos."
        );
    }

    // Generar código de inscripción usando constantes centralizadas
    // $codigo ya fue obtenido desde BD (trigger). No recalcular manualmente.
    
    // Obtener nombre del programa principal para la respuesta
    $stmt = $dbh->prepare("
        SELECT p.nombre_programa 
        FROM programa p 
        JOIN inscripcion_programa ip ON p.id = ip.programa_id 
        WHERE ip.inscripcion_id = :ins AND ip.orden = 1
    ");
    $stmt->execute([':ins' => $inscripcion_id]);
    $carrera = $stmt->fetchColumn() ?: 'Carrera seleccionada';

    $dbh->commit();
    
    // Generar y guardar automáticamente la ficha PDF
    try {
        generarYGuardarFichaPDF($dbh, $codigo, $inscripcion_id);
    } catch (Exception $e) {
        error_log("Error al generar ficha PDF: " . $e->getMessage());
        // No fallar la inscripción si falla el PDF
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Inscripción guardada correctamente.', 
        'inscripcion_id' => $inscripcion_id,
        'postulante_id' => $postulante_id,
        'codigo' => $codigo,
        'carrera' => $carrera
    ]);

} catch (Exception $e) {
    $dbh->rollBack();
    error_log("Error en guardar_inscripcion.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'codigo' => $codigo]);
} catch (PDOException $e) {
    $dbh->rollBack();
    error_log("Error de base de datos en guardar_inscripcion.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage(), 'codigo' => $codigo]);
}
?>