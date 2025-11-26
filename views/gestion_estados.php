<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

$rol = $_SESSION['rol'];
if ($rol !== 'admin') {
    header('Location: ../auth/error.php');
    exit;
}

try {
    $stmt = $dbh->query("SELECT * FROM estado_inscripcion ORDER BY orden, nombre");
    $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $estados = [];
}

// Contar inscripciones por estado
try {
    $stmt = $dbh->query("
        SELECT ei.id, COUNT(i.id) as total 
        FROM estado_inscripcion ei 
        LEFT JOIN inscripcion i ON i.estado_inscripcion_id = ei.id AND i.activo = 1
        GROUP BY ei.id
    ");
    $statsEstados = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statsEstados[$row['id']] = $row['total'];
    }
} catch (PDOException $e) {
    $statsEstados = [];
}

$activePage = 'gestion_estados';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-tags"></i> 
                        Gestión de Estados de Inscripción
                    </h1>
                    <p class="page-subtitle">Administra los estados posibles de las inscripciones</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#estadoModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nuevo Estado</span>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($estados); ?></div>
                <div class="stats-label">Total Estados</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($estados, function($e) { return $e['activo'] == 1; })); ?></div>
                <div class="stats-label">Estados Activos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo array_sum($statsEstados); ?></div>
                <div class="stats-label">Total Inscripciones</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i>
                    Estados de Inscripción
                </h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table table-hover" id="estadosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Orden</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Color</th>
                                <th>Estado</th>
                                <th>Inscripciones</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estados as $estado): ?>
                            <tr>
                                <td><?php echo $estado['orden']; ?></td>
                                <td><strong><?php echo htmlspecialchars($estado['nombre']); ?></strong></td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($estado['descripcion'] ?? ''); ?></small></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $estado['color']; ?>;">&nbsp;&nbsp;&nbsp;</span>
                                    <small><?php echo $estado['color']; ?></small>
                                </td>
                                <td>
                                    <?php if ($estado['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary"><?php echo isset($statsEstados[$estado['id']]) ? $statsEstados[$estado['id']] : 0; ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="editarEstado(<?php echo $estado['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarEstado(<?php echo $estado['id']; ?>, '<?php echo htmlspecialchars($estado['nombre']); ?>')">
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

<!-- Modal para Agregar/Editar Estado -->
<div class="modal fade" id="estadoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-tags"></i>
                    <span id="modalTitle">Nuevo Estado</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="estadoForm">
                <div class="modal-body">
                    <input type="hidden" id="estado_id" name="estado_id">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="orden" class="form-label">Orden</label>
                                <input type="number" class="form-control" id="orden" name="orden" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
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
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="color" class="form-label">Color</label>
                        <input type="color" class="form-control form-control-color" id="color" name="color" value="#007bff">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <span id="btnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Confirmación -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar el estado <strong id="estadoNombre"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarEliminar">Eliminar</button>
            </div>
        </div>
    </div>
</div>

<style>
.page-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.btn-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.modal-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 32px;
}

.stats-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    border: 1px solid #e5e7eb;
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
}

.stats-label {
    font-size: 0.875rem;
    color: #6b7280;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
let estadoAEliminar = null;

function limpiarFormulario() {
    document.getElementById('estadoForm').reset();
    document.getElementById('estado_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nuevo Estado';
    document.getElementById('btnText').textContent = 'Guardar';
}

function editarEstado(id) {
    fetch(`../controllers/estadoInscripcionController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const estado = data.estado;
                document.getElementById('estado_id').value = estado.id;
                document.getElementById('nombre').value = estado.nombre;
                document.getElementById('descripcion').value = estado.descripcion || '';
                document.getElementById('color').value = estado.color || '#007bff';
                document.getElementById('orden').value = estado.orden || 0;
                document.getElementById('activo').value = estado.activo;
                
                document.getElementById('modalTitle').textContent = 'Editar Estado';
                document.getElementById('btnText').textContent = 'Actualizar';
                
                new bootstrap.Modal(document.getElementById('estadoModal')).show();
            } else {
                alert('Error al cargar el estado');
            }
        });
}

function eliminarEstado(id, nombre) {
    estadoAEliminar = id;
    document.getElementById('estadoNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (estadoAEliminar) {
        fetch('../controllers/estadoInscripcionController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete&id=${estadoAEliminar}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ ' + data.message);
            }
        });
    }
    bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
});

document.getElementById('estadoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', document.getElementById('estado_id').value ? 'update' : 'create');
    
    fetch('../controllers/estadoInscripcionController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('estadoModal')).hide();
            setTimeout(() => location.reload(), 500);
        } else {
            alert('❌ ' + data.message);
        }
    });
});

$(document).ready(function() {
    $('#estadosTable').DataTable({
        language: {url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'},
        responsive: true,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?>

