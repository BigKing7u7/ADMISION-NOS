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
                    <div class="table-container">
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
            <div class="modal-header bg-success text-white">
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
            <div class="modal-header bg-danger text-white">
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

<style>
/* Reutilizar estilos modernos de modalidades */
.page-header {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border-color: #28a745;
}

.btn-success:hover {
    background: linear-gradient(135deg, #20c997 0%, #198754 100%);
    transform: translateY(-2px);
}

.modal-header {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
}

.badge.bg-warning {
    background: linear-gradient(135deg, #ffc107 0%, #ff8c00 100%) !important;
    color: #000;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 32px;
}

.stats-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    border: 1px solid #e5e7eb;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #28a745, #20c997);
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
}

.stats-label {
    font-size: 0.875rem;
    color: #6b7280;
    font-weight: 500;
}

.table-container {
    overflow-x: auto;
    position: relative;
}

.table thead th {
    background: #343a40;
    color: white;
    border: none;
    padding: 16px;
    font-weight: 600;
}

.table tbody td {
    padding: 16px;
    vertical-align: middle;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 576px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
let tipoAEliminar = null;

function limpiarFormulario() {
    document.getElementById('exoneradoForm').reset();
    document.getElementById('tipo_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nuevo Tipo de Exoneración';
    document.getElementById('btnText').textContent = 'Guardar Tipo';
}

function editarExonerado(id) {
    fetch(`../controllers/tipoExoneracionController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const tipo = data.tipo;
                document.getElementById('tipo_id').value = tipo.id;
                document.getElementById('nombre').value = tipo.nombre;
                document.getElementById('descripcion').value = tipo.descripcion || '';
                document.getElementById('descuento_porcentaje').value = tipo.descuento_porcentaje || 0;
                document.getElementById('activo').value = tipo.activo !== undefined ? tipo.activo : 1;
                
                document.getElementById('modalTitle').textContent = 'Editar Tipo de Exoneración';
                document.getElementById('btnText').textContent = 'Actualizar Tipo';
                
                new bootstrap.Modal(document.getElementById('exoneradoModal')).show();
            } else {
                alert('Error al cargar el tipo de exoneración');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar el tipo de exoneración');
        });
}

function eliminarExonerado(id, nombre) {
    tipoAEliminar = id;
    document.getElementById('exoneradoNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (tipoAEliminar) {
        fetch('../controllers/tipoExoneracionController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete&id=${tipoAEliminar}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Error al eliminar el tipo de exoneración');
        });
    }
    bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
});

document.getElementById('exoneradoForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const isUpdate = document.getElementById('tipo_id').value ? true : false;
    formData.append('action', isUpdate ? 'update' : 'create');
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    submitBtn.disabled = true;
    
    fetch('../controllers/tipoExoneracionController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            bootstrap.Modal.getInstance(document.getElementById('exoneradoModal')).hide();
            setTimeout(() => {
                window.location.reload();
            }, 500);
        } else {
            alert('❌ Error: ' + (data.message || 'Error al guardar el tipo de exoneración'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error de conexión al guardar el tipo de exoneración');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// Inicializar DataTable
$(document).ready(function() {
    $('#exoneradosTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        order: [[0, 'asc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?>
