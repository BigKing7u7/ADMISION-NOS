<?php
// Script para reparar configurar_modalidades.php
$file = 'views/configurar_modalidades.php';
$content = file_get_contents($file);

// Buscar y reemplazar la sección corrupta (línea 47-83 aproximadamente)
$search = "/\\/\\/ Obtener datos de modalidades.*?Configurar Modalidades.*?<\\/h1>/s";

$replacement = <<<'EOD'
// Obtener datos de modalidades
try {
    $stmt = $dbh->query("SELECT * FROM modalidad ORDER BY nombre");
    $modalidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $modalidades = [];
    error_log("Error al obtener modalidades: " . $e->getMessage());
}

// Contar inscripciones por modalidad
try {
    $stmt = $dbh->query("
        SELECT m.id, COUNT(i.id) as total 
        FROM modalidad m 
        LEFT JOIN inscripcion i ON i.modalidad_id = m.id AND i.activo = 1
        GROUP BY m.id
    ");
    $statsModalidades = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statsModalidades[$row['id']] = $row['total'];
    }
} catch (PDOException $e) {
    $statsModalidades = [];
}

$activePage = 'configurar_modalidades';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Dark Mode Específico -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/configurar_modalidades_dark.css">

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header - Diseño Moderno Azul -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="flex-grow-1">
                        <h1 class="page-title">
                            <i class="fas fa-layer-group"></i> 
                            Configurar Modalidades
                        </h1>
EOD;

$fixed = preg_replace($search, $replacement, $content);

if ($fixed) {
    file_put_contents($file, $fixed);
    echo "✅ Archivo reparado correctamente\n";
} else {
    echo "❌ No se pudo reparar automáticamente\n";
}
