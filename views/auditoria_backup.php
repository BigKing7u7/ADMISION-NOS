<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

// Obtener lista de backups
try {
    $stmt = $dbh->query("SELECT * FROM config_backups ORDER BY fecha_creacion DESC");
    $backups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $backups = [];
}

$activePage = 'auditoria_backup';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/auditoria-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title mb-2" style="font-size: 2.25rem; font-weight: 700;">
                        <i class="fas fa-database"></i>
                        Gestión de Backups
                    </h1>
                    <p class="page-subtitle mb-0 opacity-90" style="font-size: 1.125rem;">Resguardos y respaldos del sistema</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="crearBackup()">
                        <i class="fas fa-plus"></i>
                        Nuevo Backup
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #059669, #047857); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-database fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0"><?php echo count($backups); ?></div>
                        <small class="opacity-75">Total Backups</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #28a745, #198754); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0"><?php echo count(array_filter($backups, function($b) { return $b['estado'] === 'activo'; })); ?></div>
                        <small class="opacity-75">Activos</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #ffc107, #ffb300); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0"><?php echo count(array_filter($backups, function($b) { return $b['estado'] === 'expirado'; })); ?></div>
                        <small class="opacity-75">Expirados</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #dc3545, #c82333); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-trash fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0"><?php echo count(array_filter($backups, function($b) { return $b['estado'] === 'eliminado'; })); ?></div>
                        <small class="opacity-75">Eliminados</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Backups -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header d-flex justify-content-between align-items-center" style="background: #343a40; color: white; padding: 20px; border-radius: 16px 16px 0 0;">
                <h3 class="mb-0">
                    <i class="fas fa-list"></i>
                    Lista de Backups
                </h3>
                <button class="btn btn-success btn-sm" onclick="crearBackup()">
                    <i class="fas fa-plus"></i>
                    Crear Backup
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="backupsTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Fecha de Creación</th>
                                <th>Tamaño</th>
                                <th>Usuario</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $backup): ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
                            <tr>
                                <td><strong><?php echo htmlspecialchars($backup['nombre_archivo']); ?></strong></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo ucfirst($backup['tipo_backup']); ?></span>
                                </td>
                                <td><small><?php echo date('d/m/Y H:i', strtotime($backup['fecha_creacion'])); ?></small></td>
                                <td>
                                    <?php 
                                    $size = $backup['tamaño_bytes'] ?? 0;
                                    echo $size > 0 ? number_format($size / 1024 / 1024, 2) . ' MB' : '-';
                                    ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
                                </td>
                                <td><small><?php echo htmlspecialchars($backup['usuario_id']); ?></small></td>
                                <td>
                                    <?php
                                    $estadoColor = [
                                        'activo' => 'success',
                                        'expirado' => 'warning',
                                        'eliminado' => 'danger'
                                    ];
                                    $color = $estadoColor[$backup['estado']] ?? 'secondary';
                                    ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
                                    <span class="badge bg-<?php echo $color; ?>"><?php echo ucfirst($backup['estado']); ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" onclick="descargarBackup(<?php echo $backup['id']; ?>)">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="eliminarBackup(<?php echo $backup['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
$(document).ready(function() {
    $('#backupsTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        responsive: true,
        pageLength: 25,
        order: [[2, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
});

function crearBackup() {
    if (confirm('¿Deseas crear un nuevo backup de la base de datos?')) {
        window.location.href = '../controllers/backupController.php?action=crear';
    }
}

function descargarBackup(id) {
    window.location.href = '../controllers/backupController.php?action=descargar&id=' + id;
}

function eliminarBackup(id) {
    if (confirm('¿Estás seguro de eliminar este backup?')) {
        window.location.href = '../controllers/backupController.php?action=eliminar&id=' + id;
    }
}
</script>

<style>
.page-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.card {
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-2px);
}

.table th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.875rem;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}
</style>

<?php include '../templates/footer.php'; ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
