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

// Obtener datos adicionales del usuario desde la base de datos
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

// Generar iniciales del usuario para el avatar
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

// Obtener datos de programas
try {
    $stmt = $dbh->query("SELECT * FROM programa ORDER BY nombre_programa");
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $programas = [];
    error_log("Error al obtener programas: " . $e->getMessage());
}

$activePage = 'gestion_programas';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header - Diseño Moderno -->
        <div class="page-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-graduation-cap"></i> 
                        Gestión de Programas
                    </h1>
                    <p class="page-subtitle">Administra los programas académicos de la institución</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" id="btnExportar" title="Exportar">
                        <i class="fas fa-download"></i>
                        <span class="btn-text d-none d-sm-inline">Exportar</span>
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#programaModal" onclick="limpiarFormulario()" title="Nuevo Programa">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nuevo Programa</span>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Cards de Estadísticas Minimalistas -->
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($programas); ?></div>
                <div class="stats-label">Total de Programas</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($programas, function($p) { return isset($p['activo']) && $p['activo'] == 1; })); ?></div>
                <div class="stats-label">Programas Activos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($programas, function($p) { return !isset($p['activo']) || $p['activo'] == 0; })); ?></div>
                <div class="stats-label">Programas Inactivos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number">0</div>
                <div class="stats-label">Estudiantes Matriculados</div>
            </div>
        </div>

        <!-- Tabla de Programas -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i>
                        Lista de Programas
                    </h3>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#programaModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        Nuevo Programa
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="programasTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($programas as $programa): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($programa['nombre_programa']); ?></strong>
                                </td>
                                <td>
                                    <?php if (isset($programa['activo']) && $programa['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                onclick="editarPrograma(<?php echo $programa['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="eliminarPrograma(<?php echo $programa['id']; ?>, '<?php echo htmlspecialchars($programa['nombre_programa']); ?>')">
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

<!-- Modal para Agregar/Editar Programa -->
<div class="modal fade" id="programaModal" tabindex="-1" aria-labelledby="programaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header modal-info">
                <h5 class="modal-title" id="programaModalLabel">
                    <i class="fas fa-graduation-cap"></i>
                    <span id="modalTitle">Nuevo Programa</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="programaForm">
                <div class="modal-body">
                    <input type="hidden" id="programa_id" name="programa_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Programa *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="activo" class="form-label">Estado</label>
                                <select class="form-select" id="activo" name="activo">
                                    <option value="1">Activo</option>
                                    <option value="0">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <span id="btnText">Guardar Programa</span>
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
                <p>¿Estás seguro de que deseas eliminar el programa <strong id="programaNombre"></strong>?</p>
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
        tableId: 'programasTable',
        modalId: 'programaModal',
        formId: 'programaForm',
        confirmModalId: 'confirmModal',
        deleteNameSpanId: 'programaNombre',
        controllerUrl: '../controllers/programasController.php',
        idFieldId: 'programa_id',
        titles: {
            new: 'Nuevo Programa',
            edit: 'Editar Programa'
        },
        mapDataToForm: function(data) {
            document.getElementById('programa_id').value = data.id;
            document.getElementById('nombre').value = data.nombre_programa;
            document.getElementById('activo').value = data.activo !== undefined ? data.activo : 1;
        }
    });

    // Exponer funciones globalmente
    window.limpiarFormulario = () => GestionCRUD.limpiarFormulario();
    window.editarPrograma = (id) => GestionCRUD.editar(id);
    window.eliminarPrograma = (id, nombre) => GestionCRUD.eliminar(id, nombre);
});
</script>
<script src="<?= BASE_URL ?>js/exportar-programas.js"></script>
