<?php
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

// Obtener datos del usuario actual
$rol = $_SESSION['rol'];
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nombre_completo = $_SESSION['nombre'] ?? 'Usuario';

// Obtener datos adicionales del usuario
try {
    $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE id_usuario = :user_id");
    $stmt->execute([':user_id' => $user_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($usuario) {
        $nombre_completo = $usuario['nombre_completo'] ?: $username;
    }
} catch (Exception $e) {
    $nombre_completo = $_SESSION['nombre'] ?? $username;
}

// Generar iniciales
$iniciales = '';
if ($nombre_completo) {
    $nombres = explode(' ', $nombre_completo);
    $iniciales = strtoupper(substr($nombres[0], 0, 1));
    if (count($nombres) > 1) {
        $iniciales .= strtoupper(substr($nombres[1], 0, 1));
    }
} else {
    $iniciales = strtoupper(substr($username, 0, 2));
}

// Verificar permisos
if ($rol !== 'admin') {
    header('Location: ../auth/error.php');
    exit;
}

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

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div class="page-header" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-layer-group"></i> 
                        Configurar Modalidades
                    </h1>
                    <p class="page-subtitle">Gestiona las modalidades de admisión del sistema</p>
                </div>
            </div>
        </div>
        
        <!-- Cards de Estadísticas Minimalistas -->
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($modalidades); ?></div>
                <div class="stats-label">Total de Modalidades</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($modalidades, function($m) { return isset($m['activo']) && $m['activo'] == 1; })); ?></div>
                <div class="stats-label">Modalidades Activas</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($modalidades, function($m) { return !isset($m['activo']) || $m['activo'] == 0; })); ?></div>
                <div class="stats-label">Modalidades Inactivas</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo array_sum($statsModalidades); ?></div>
                <div class="stats-label">Total Inscripciones</div>
            </div>
        </div>

        <!-- Tabla de Modalidades -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i>
                        Lista de Modalidades
                    </h3>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalidadModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        Nueva Modalidad
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="modalidadesTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                                <th>Inscripciones</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modalidades as $modalidad): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($modalidad['nombre']); ?></strong>
                                </td>
                                <td>
                                    <?php if (isset($modalidad['activo']) && $modalidad['activo'] == 1): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($modalidad['descripcion'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo isset($statsModalidades[$modalidad['id']]) ? $statsModalidades[$modalidad['id']] . ' inscripciones' : '0 inscripciones'; ?></span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="editarModalidad(<?php echo $modalidad['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarModalidad(<?php echo $modalidad['id']; ?>, '<?php echo htmlspecialchars($modalidad['nombre']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal para Agregar/Editar Modalidad -->
<div class="modal fade" id="modalidadModal" tabindex="-1" aria-labelledby="modalidadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalidadModalLabel">
                    <i class="fas fa-layer-group"></i>
                    <span id="modalTitle">Nueva Modalidad</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="modalidadForm">
                <div class="modal-body">
                    <input type="hidden" id="modalidad_id" name="modalidad_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre de la Modalidad *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="activo" class="form-label">Estado</label>
                                <select class="form-select" id="activo" name="activo">
                                    <option value="1">Activa</option>
                                    <option value="0">Inactiva</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                        <div class="form-text">Descripción detallada de la modalidad de admisión</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <span id="btnText">Guardar Modalidad</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Confirmación de Eliminación -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-danger bg-danger text-white">
                <h5 class="modal-title" id="confirmModalLabel">
                    <i class="fas fa-exclamation-triangle"></i>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar la modalidad <strong id="modalidadNombre"></strong>?</p>
                <p class="text-muted">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i>
                    Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="confirmarEliminar">
                    <i class="fas fa-trash"></i>
                    Eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>

<script src="<?= BASE_URL ?>js/gestion_crud.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    GestionCRUD.init({
        tableId: 'modalidadesTable',
        modalId: 'modalidadModal',
        formId: 'modalidadForm',
        confirmModalId: 'confirmModal',
        deleteNameSpanId: 'modalidadNombre',
        controllerUrl: '../controllers/modalidadesController.php',
        idFieldId: 'modalidad_id',
        titles: {
            new: 'Nueva Modalidad',
            edit: 'Editar Modalidad'
        },
        mapDataToForm: function(data) {
            document.getElementById('modalidad_id').value = data.id;
            document.getElementById('nombre').value = data.nombre;
            document.getElementById('activo').value = data.activo !== undefined ? data.activo : 1;
            document.getElementById('descripcion').value = data.descripcion || '';
        }
    });

    // Exponer funciones globalmente
    window.limpiarFormulario = () => GestionCRUD.limpiarFormulario();
    window.editarModalidad = (id) => GestionCRUD.editar(id);
    window.eliminarModalidad = (id, nombre) => GestionCRUD.eliminar(id, nombre);
});
</script>
