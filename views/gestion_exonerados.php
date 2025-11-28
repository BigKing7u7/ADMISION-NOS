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
        $nombre_completo = $usuario['nombres'] . ' ' . $usuario['apellidos'];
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

// Obtener datos de tipos de exonerados
try {
    $stmt = $dbh->query("SELECT * FROM tipo_exoneracion ORDER BY nombre");
    $exonerados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $exonerados = [];
    error_log("Error al obtener tipos de exonerados: " . $e->getMessage());
}

// Contar inscripciones por tipo de exoneración
try {
    $stmt = $dbh->query("
        SELECT te.id, COUNT(i.id) as total 
        FROM tipo_exoneracion te 
        LEFT JOIN inscripcion i ON i.tipo_exoneracion_id = te.id AND i.activo = 1
        GROUP BY te.id
    ");
    $statsExonerados = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statsExonerados[$row['id']] = $row['total'];
    }
} catch (PDOException $e) {
    $statsExonerados = [];
}

$activePage = 'gestion_exonerados';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header - Diseño Moderno Verde -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-medal"></i> 
                        Gestión de Tipos de Exoneración
                    </h1>
                    <p class="page-subtitle">Administra los tipos de exoneración de pago disponibles</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" id="btnExportar" title="Exportar">
                        <i class="fas fa-download"></i>
                        <span class="btn-text d-none d-sm-inline">Exportar</span>
                    </button>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#exoneradoModal" onclick="limpiarFormulario()" title="Nuevo Tipo de Exoneración">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nuevo Tipo</span>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Cards de Estadísticas -->
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($exonerados); ?></div>
                <div class="stats-label">Total de Tipos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($exonerados, function($e) { return $e['activo'] == 1; })); ?></div>
                <div class="stats-label">Tipos Activos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo array_sum($statsExonerados); ?></div>
                <div class="stats-label">Inscripciones Exoneradas</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($exonerados, function($e) { return $e['descuento_porcentaje'] > 0; })); ?></div>
                <div class="stats-label">Con Descuento</div>
            </div>
        </div>

        <!-- Tabla de Tipos de Exoneración -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i>
                        Lista de Tipos de Exoneración
                    </h3>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#exoneradoModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        Nuevo Tipo
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="exoneradosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Descuento (%)</th>
                                <th>Estado</th>
                                <th>Inscripciones</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exonerados as $exonerado): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($exonerado['nombre']); ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($exonerado['descripcion'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <?php if ($exonerado['descuento_porcentaje'] > 0): ?>
                                        <span class="badge bg-warning"><?php echo number_format($exonerado['descuento_porcentaje'], 2); ?>%</span>
                                    <?php else: ?>
                                        <span class="badge bg-info">100%</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($exonerado['activo']) && $exonerado['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo isset($statsExonerados[$exonerado['id']]) ? $statsExonerados[$exonerado['id']] : 0; ?> inscripciones</span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                onclick="editarExonerado(<?php echo $exonerado['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="eliminarExonerado(<?php echo $exonerado['id']; ?>, '<?php echo htmlspecialchars($exonerado['nombre']); ?>')">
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

<!-- Modal para Agregar/Editar Tipo de Exoneración -->
<div class="modal fade" id="exoneradoModal" tabindex="-1" aria-labelledby="exoneradoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header modal-success">
                <h5 class="modal-title" id="exoneradoModalLabel">
                    <i class="fas fa-medal"></i>
                    <span id="modalTitle">Nuevo Tipo de Exoneración</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="exoneradoForm">
                <div class="modal-body">
                    <input type="hidden" id="tipo_id" name="tipo_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Tipo *</label>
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
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                        <div class="form-text">Descripción detallada del tipo de exoneración</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descuento_porcentaje" class="form-label">Porcentaje de Descuento (%)</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="descuento_porcentaje" name="descuento_porcentaje" min="0" max="100" step="0.01" value="0">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text">Ingrese 0 para exoneración total (100%) o un porcentaje específico de descuento</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i>
                        <span id="btnText">Guardar Tipo</span>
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
            <div class="modal-header modal-danger">
                <h5 class="modal-title" id="confirmModalLabel">
                    <i class="fas fa-exclamation-triangle"></i>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar el tipo de exoneración <strong id="exoneradoNombre"></strong>?</p>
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
        tableId: 'exoneradosTable',
        modalId: 'exoneradoModal',
        formId: 'exoneradoForm',
        confirmModalId: 'confirmModal',
        deleteNameSpanId: 'exoneradoNombre',
        controllerUrl: '../controllers/tipoExoneracionController.php',
        idFieldId: 'tipo_id',
        titles: {
            new: 'Nuevo Tipo de Exoneración',
            edit: 'Editar Tipo de Exoneración'
        },
        mapDataToForm: function(data) {
            document.getElementById('tipo_id').value = data.id;
            document.getElementById('nombre').value = data.nombre;
            document.getElementById('descripcion').value = data.descripcion || '';
            document.getElementById('descuento_porcentaje').value = data.descuento_porcentaje || 0;
            document.getElementById('activo').value = data.activo !== undefined ? data.activo : 1;
        }
    });

    // Exponer funciones globalmente
    window.limpiarFormulario = () => GestionCRUD.limpiarFormulario();
    window.editarExonerado = (id) => GestionCRUD.editar(id);
    window.eliminarExonerado = (id, nombre) => GestionCRUD.eliminar(id, nombre);
});
</script>
