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
    $stmt = $dbh->query("SELECT * FROM documento ORDER BY orden, nombre_doc");
    $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $documentos = [];
}

// Contar documentos en inscripciones
try {
    $stmt = $dbh->query("
        SELECT d.id, COUNT(di.inscripcion_id) as total 
        FROM documento d 
        LEFT JOIN documento_inscripcion di ON di.documento_id = d.id
        GROUP BY d.id
    ");
    $statsDocumentos = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statsDocumentos[$row['id']] = $row['total'];
    }
} catch (PDOException $e) {
    $statsDocumentos = [];
}

$activePage = 'gestion_documentos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-documentos-theme.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-file-alt"></i> 
                        Gestión de Documentos
                    </h1>
                    <p class="page-subtitle">Administra los documentos requeridos para la inscripción</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#documentoModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nuevo Documento</span>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($documentos); ?></div>
                <div class="stats-label">Total Documentos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($documentos, function($d) { return $d['obligatorio'] == 1; })); ?></div>
                <div class="stats-label">Obligatorios</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($documentos, function($d) { return $d['activo'] == 1; })); ?></div>
                <div class="stats-label">Activos</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i>
                    Lista de Documentos
                </h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table table-hover" id="documentosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Orden</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Documentos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documentos as $doc): ?>
                            <tr>
                                <td><?php echo $doc['orden']; ?></td>
                                <td><strong><?php echo htmlspecialchars($doc['nombre_doc']); ?></strong></td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($doc['descripcion'] ?? ''); ?></small></td>
                                <td>
                                    <?php if ($doc['obligatorio'] == 1): ?>
                                        <span class="badge bg-danger">Obligatorio</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Opcional</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($doc['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-info"><?php echo isset($statsDocumentos[$doc['id']]) ? $statsDocumentos[$doc['id']] : 0; ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="editarDocumento(<?php echo $doc['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarDocumento(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['nombre_doc']); ?>')">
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

<!-- Modal para Agregar/Editar Documento -->
<div class="modal fade" id="documentoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%); color: white;">
                <h5 class="modal-title">
                    <i class="fas fa-file-alt"></i>
                    <span id="modalTitle">Nuevo Documento</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="documentoForm">
                <div class="modal-body">
                    <input type="hidden" id="documento_id" name="documento_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="nombre_doc" class="form-label">Nombre del Documento *</label>
                                <input type="text" class="form-control" id="nombre_doc" name="nombre_doc" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="orden" class="form-label">Orden</label>
                                <input type="number" class="form-control" id="orden" name="orden" value="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="obligatorio" class="form-label">Tipo</label>
                                <select class="form-select" id="obligatorio" name="obligatorio">
                                    <option value="1">Obligatorio</option>
                                    <option value="0">Opcional</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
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
            <div class="modal-header modal-danger">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar el documento <strong id="documentoNombre"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarEliminar">Eliminar</button>
            </div>
        </div>
    </div>
</div>

<script>
let documentoAEliminar = null;

function limpiarFormulario() {
    document.getElementById('documentoForm').reset();
    document.getElementById('documento_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nuevo Documento';
    document.getElementById('btnText').textContent = 'Guardar';
}

function editarDocumento(id) {
    fetch(`../controllers/documentoController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const doc = data.documento;
                document.getElementById('documento_id').value = doc.id;
                document.getElementById('nombre_doc').value = doc.nombre_doc;
                document.getElementById('descripcion').value = doc.descripcion || '';
                document.getElementById('obligatorio').value = doc.obligatorio;
                document.getElementById('orden').value = doc.orden;
                document.getElementById('activo').value = doc.activo;
                
                document.getElementById('modalTitle').textContent = 'Editar Documento';
                document.getElementById('btnText').textContent = 'Actualizar';
                
                new bootstrap.Modal(document.getElementById('documentoModal')).show();
            } else {
                alert('Error al cargar el documento');
            }
        });
}

function eliminarDocumento(id, nombre) {
    documentoAEliminar = id;
    document.getElementById('documentoNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (documentoAEliminar) {
        fetch('../controllers/documentoController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete&id=${documentoAEliminar}`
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

document.getElementById('documentoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', document.getElementById('documento_id').value ? 'update' : 'create');
    
    fetch('../controllers/documentoController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('documentoModal')).hide();
            setTimeout(() => location.reload(), 500);
        } else {
            alert('❌ ' + data.message);
        }
    });
});

$(document).ready(function() {
    $('#documentosTable').DataTable({
        language: {url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'},
        responsive: true,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?>

