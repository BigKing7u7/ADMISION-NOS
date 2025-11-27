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
    $stmt = $dbh->query("SELECT * FROM genero ORDER BY nombre");
    $generos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $generos = [];
}

// Contar postulantes por género
try {
    $stmt = $dbh->query("
        SELECT g.id, COUNT(p.id) as total 
        FROM genero g 
        LEFT JOIN postulante p ON p.genero_id = g.id AND p.activo = 1
        GROUP BY g.id
    ");
    $statsGeneros = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statsGeneros[$row['id']] = $row['total'];
    }
} catch (PDOException $e) {
    $statsGeneros = [];
}

$activePage = 'gestion_generos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-generos-theme.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-venus-mars"></i> 
                        Gestión de Géneros
                    </h1>
                    <p class="page-subtitle">Administra los géneros disponibles en el sistema</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#generoModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nuevo Género</span>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($generos); ?></div>
                <div class="stats-label">Total Géneros</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($generos, function($g) { return $g['activo'] == 1; })); ?></div>
                <div class="stats-label">Activos</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo array_sum($statsGeneros); ?></div>
                <div class="stats-label">Total Postulantes</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i>
                    Lista de Géneros
                </h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table table-hover" id="generosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Postulantes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($generos as $genero): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($genero['nombre']); ?></strong></td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($genero['descripcion'] ?? ''); ?></small></td>
                                <td>
                                    <?php if ($genero['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-info"><?php echo isset($statsGeneros[$genero['id']]) ? $statsGeneros[$genero['id']] : 0; ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="editarGenero(<?php echo $genero['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarGenero(<?php echo $genero['id']; ?>, '<?php echo htmlspecialchars($genero['nombre']); ?>')">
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

<!-- Modal para Agregar/Editar Género -->
<div class="modal fade" id="generoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%); color: white;">
                <h5 class="modal-title">
                    <i class="fas fa-venus-mars"></i>
                    <span id="modalTitle">Nuevo Género</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="generoForm">
                <div class="modal-body">
                    <input type="hidden" id="genero_id" name="genero_id">
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="activo" class="form-label">Estado</label>
                        <select class="form-select" id="activo" name="activo">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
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
                <p>¿Estás seguro de que deseas eliminar el género <strong id="generoNombre"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarEliminar">Eliminar</button>
            </div>
        </div>
    </div>
</div>

<script>
let generoAEliminar = null;

function limpiarFormulario() {
    document.getElementById('generoForm').reset();
    document.getElementById('genero_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nuevo Género';
    document.getElementById('btnText').textContent = 'Guardar';
}

function editarGenero(id) {
    fetch(`../controllers/generoController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const genero = data.genero;
                document.getElementById('genero_id').value = genero.id;
                document.getElementById('nombre').value = genero.nombre;
                document.getElementById('descripcion').value = genero.descripcion || '';
                document.getElementById('activo').value = genero.activo;
                
                document.getElementById('modalTitle').textContent = 'Editar Género';
                document.getElementById('btnText').textContent = 'Actualizar';
                
                new bootstrap.Modal(document.getElementById('generoModal')).show();
            } else {
                alert('Error al cargar el género');
            }
        });
}

function eliminarGenero(id, nombre) {
    generoAEliminar = id;
    document.getElementById('generoNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (generoAEliminar) {
        fetch('../controllers/generoController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete&id=${generoAEliminar}`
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

document.getElementById('generoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', document.getElementById('genero_id').value ? 'update' : 'create');
    
    fetch('../controllers/generoController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('generoModal')).hide();
            setTimeout(() => location.reload(), 500);
        } else {
            alert('❌ ' + data.message);
        }
    });
});

$(document).ready(function() {
    $('#generosTable').DataTable({
        language: {url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'},
        responsive: true,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?>

