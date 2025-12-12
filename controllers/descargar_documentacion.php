<?php
/**
 * controllers/descargar_documentacion.php
 * Genera y descarga un ZIP con toda la documentación
 */

// Desactivar manejo de errores personalizado para este script
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

// Verificar sesión manualmente
if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Solo admin puede descargar
if ($_SESSION['rol'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Acceso denegado');
}

$docsDir = __DIR__ . '/../docs/';
$zipName = 'Documentacion_Sistema_Admision_NOS.zip';

// Verificar que la extensión ZIP esté habilitada
if (!class_exists('ZipArchive')) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Error: La extensión ZIP de PHP no está habilitada.');
}

// Archivos a incluir en el ZIP
$files = [
    'index.html',
    '01_DOCUMENTACION_FUNCIONAL.html',
    '02_DOCUMENTACION_TECNICA.html',
    '03_DOCUMENTACION_QA_OPERACION.html',
    'LOGO_FISI.png',
    'LOGO_UNSM.png',
    'LOGO_NOS.png'
];

// Crear archivo temporal para el ZIP
$tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'doc_' . uniqid() . '.zip';

$zip = new ZipArchive();
$result = $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

if ($result !== TRUE) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Error al crear el archivo ZIP. Código: ' . $result);
}

// Agregar archivos al ZIP
$filesAdded = 0;
foreach ($files as $file) {
    $filePath = $docsDir . $file;
    if (file_exists($filePath)) {
        $zip->addFile($filePath, $file);
        $filesAdded++;
    }
}

$zip->close();

// Verificar que el archivo se creó
if (!file_exists($tempFile) || filesize($tempFile) === 0) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Error: No se pudo crear el archivo ZIP o está vacío.');
}

// Limpiar cualquier salida anterior
if (ob_get_level()) {
    ob_end_clean();
}

// Enviar el ZIP al navegador
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipName . '"');
header('Content-Length: ' . filesize($tempFile));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($tempFile);

// Limpiar archivo temporal
@unlink($tempFile);
exit;
