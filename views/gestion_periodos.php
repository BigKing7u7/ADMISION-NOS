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

// Obtener datos de períodos de admisión
try {
    $stmt = $dbh->query("SELECT * FROM proceso_admision ORDER BY nombre");
    $periodos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $periodos = [];
    error_log("Error al obtener períodos de admisión: " . $e->getMessage());
}

$activePage = 'gestion_periodos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header - Diseño Moderno Azul -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="flex-grow-1">
                        <h1 class="page-title">
                            <i class="fas fa-calendar-alt"></i> 
                            Gestión de Períodos de Admisión
                        </h1>
                        <p class="page-subtitle">Administra los períodos de admisión de la institución</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button class="btn btn-light" id="btnExportar" title="Exportar">
                            <i class="fas fa-download"></i>
                            <span class="btn-text d-none d-sm-inline">Exportar</span>
                        </button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#periodoModal" onclick="limpiarFormulario()" title="Nuevo Período">
                            <i class="fas fa-plus"></i>
                            <span class="btn-text d-none d-sm-inline">Nuevo Período</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Cards de Estadísticas Minimalistas -->
            <div class="stats-grid">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($periodos); ?></div>
                    <div class="stats-label">Total de Períodos</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo count(array_filter($periodos, function($p) { return isset($p['estado']) && $p['estado'] == 1; })); ?></div>
                    <div class="stats-label">Períodos Activos</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo count(array_filter($periodos, function($p) { return !isset($p['estado']) || $p['estado'] == 0; })); ?></div>
                    <div class="stats-label">Períodos Inactivos</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number">0</div>
                    <div class="stats-label">Inscripciones Activas</div>
                </div>
            </div>

            <!-- Tabla de Períodos de Admisión -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i>
                            Lista de Períodos de Admisión
                        </h3>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#periodoModal" onclick="limpiarFormulario()">
                            <i class="fas fa-plus"></i>
                            Nuevo Período
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table table-hover" id="periodosTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>Nombre</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($periodos as $periodo): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($periodo['nombre']); ?></strong>
                                    </td>
                                    <td>
                                        <?php if (isset($periodo['estado']) && $periodo['estado'] == 1): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="editarPeriodo(<?php echo $periodo['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="eliminarPeriodo(<?php echo $periodo['id']; ?>, '<?php echo htmlspecialchars($periodo['nombre']); ?>')">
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

<!-- Modal para Agregar/Editar Período de Admisión -->
<div class="modal fade" id="periodoModal" tabindex="-1" aria-labelledby="periodoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header modal-info">
                <h5 class="modal-title" id="periodoModalLabel">
                    <i class="fas fa-calendar-alt"></i>
                    <span id="modalTitle">Nuevo Período de Admisión</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="periodoForm">
                <div class="modal-body">
                    <input type="hidden" id="periodo_id" name="periodo_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Período *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado">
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
                        <span id="btnText">Guardar Período</span>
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
                <p>¿Estás seguro de que deseas eliminar el período de admisión <strong id="periodoNombre"></strong>?</p>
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
<script>
let periodoAEliminar = null;

function limpiarFormulario() {
    document.getElementById('periodoForm').reset();
    document.getElementById('periodo_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nuevo Período de Admisión';
    document.getElementById('btnText').textContent = 'Guardar Período';
}

function editarPeriodo(id) {
    // Aquí harías una llamada AJAX para obtener los datos del período
    fetch(`../controllers/periodosController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const periodo = data.periodo;
                document.getElementById('periodo_id').value = periodo.id;
                document.getElementById('nombre').value = periodo.nombre;
                document.getElementById('estado').value = periodo.estado || 1;
                
                document.getElementById('modalTitle').textContent = 'Editar Período de Admisión';
                document.getElementById('btnText').textContent = 'Actualizar Período';
                
                new bootstrap.Modal(document.getElementById('periodoModal')).show();
            } else {
                alert('Error al cargar el período de admisión');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar el período de admisión');
        });
}

function eliminarPeriodo(id, nombre) {
    periodoAEliminar = id;
    document.getElementById('periodoNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (periodoAEliminar) {
        fetch('../controllers/periodosController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete&id=${periodoAEliminar}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error al eliminar el período de admisión');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al eliminar el período de admisión');
        });
    }
    bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
});

document.getElementById('periodoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const isUpdate = document.getElementById('periodo_id').value ? true : false;
    formData.append('action', isUpdate ? 'update' : 'create');
    
    // Mostrar indicador de carga
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    submitBtn.disabled = true;
    
    fetch('../controllers/periodosController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar mensaje de éxito
            alert('✅ ' + data.message);
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('periodoModal')).hide();
            // Recargar página
            setTimeout(() => {
                window.location.reload();
            }, 500);
        } else {
            alert('❌ Error: ' + (data.message || 'Error al guardar el período de admisión'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error de conexión al guardar el período de admisión');
    })
    .finally(() => {
        // Restaurar botón
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// Inicializar DataTable
$(document).ready(function() {
    $('#periodosTable').DataTable({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        order: [[0, 'desc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?> 