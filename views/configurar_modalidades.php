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
                        <p class="page-subtitle">Administra las modalidades de admisión de la institución</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button class="btn btn-light" id="btnExportar" title="Exportar">
                            <i class="fas fa-download"></i>
                            <span class="btn-text d-none d-sm-inline">Exportar</span>
                        </button>
                        <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modalidadModal" onclick="limpiarFormulario()" title="Nueva Modalidad">
                            <i class="fas fa-plus"></i>
                            <span class="btn-text d-none d-sm-inline">Nueva Modalidad</span>
                        </button>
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
                        <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modalidadModal" onclick="limpiarFormulario()">
                            <i class="fas fa-plus"></i>
                            Nueva Modalidad
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-container">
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
                                        <span class="badge bg-info"><?php echo isset($statsModalidades[$modalidad['id']]) ? $statsModalidades[$modalidad['id']] : 0; ?> inscripciones</span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-info" 
                                                    onclick="editarModalidad(<?php echo $modalidad['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="eliminarModalidad(<?php echo $modalidad['id']; ?>, '<?php echo htmlspecialchars($modalidad['nombre']); ?>')">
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
            <div class="modal-header bg-info text-white">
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
                        <div class="form-text">Descripción detallada de la modalidad</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-info">
                        <i class="fas fa-save"></i>
                        <span id="btnText">Guardar Modalidad</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>



<style>
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border-radius: 0.5rem;
}

.card-header {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    border-radius: 0.5rem 0.5rem 0 0 !important;
    border: none;
}

.table th {
    border-top: none;
    font-weight: 600;
}

.btn-group .btn {
    margin-right: 2px;
}

.modal-header {
    border-radius: 0.5rem 0.5rem 0 0;
}

.small-box {
    border-radius: 0.5rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

        .small-box .icon {
            opacity: 0.3;
        }
        
        /* Layout principal moderno */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            transition: margin-left 0.3s ease;
        }
        
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }
        
        /* Header moderno y elegante */
        .page-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            padding: 32px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 10px 25px rgba(23, 162, 184, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
        
        .page-title {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.025em;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-subtitle {
            opacity: 0.95;
            font-size: 1.125rem;
            font-weight: 400;
            position: relative;
            z-index: 1;
        }
        
        /* Botones modernos */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            border-color: #17a2b8;
            box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
        }
        
        .btn-info:hover {
            background: linear-gradient(135deg, #138496 0%, #0f7a8a 100%);
            border-color: #138496;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(23, 162, 184, 0.4);
        }
        
        .btn-light {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.2);
            color: white;
            backdrop-filter: blur(10px);
        }
        
        .btn-light:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }
        
        /* Cards de estadísticas minimalistas */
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
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8, #138496);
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
        
        /* Tabla moderna con columna fija */
        .card {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        /* Tabla con scroll horizontal y columna fija */
        .table-container {
            overflow-x: auto;
            position: relative;
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .table {
            margin: 0;
            min-width: 600px; /* Ancho mínimo para forzar scroll */
            width: 100%;
        }
        
        /* Columna Nombre fija */
        .table thead th:first-child,
        .table tbody td:first-child {
            position: sticky;
            left: 0;
            background: white;
            z-index: 10;
            min-width: 200px;
            max-width: 300px;
        }
        
        /* Sombra para indicar que hay más contenido */
        .table thead th:first-child::after,
        .table tbody td:first-child::after {
            content: '';
            position: absolute;
            top: 0;
            right: -5px;
            width: 5px;
            height: 100%;
            background: linear-gradient(to right, rgba(0,0,0,0.1), transparent);
            pointer-events: none;
        }
        
        /* Asegurar que el header tenga el mismo fondo */
        .table thead th:first-child {
            background: #343a40 !important;
            color: white;
        }
        
        /* Hover effect para la columna fija */
        .table tbody tr:hover td:first-child {
            background: #f8f9fa;
        }
        
        .card-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            border: none;
            padding: 24px;
            position: relative;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain2" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain2)"/></svg>');
            opacity: 0.2;
        }
        
        .card-title {
            margin: 0;
            font-weight: 600;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        
        .table {
            margin: 0;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: none;
            font-weight: 600;
            color: #374151;
            padding: 16px;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .table tbody td {
            padding: 16px;
            vertical-align: middle;
            border-color: #f1f5f9;
            font-size: 0.875rem;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: scale(1.01);
        }
        
        /* Badges modernos */
        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        }
        
        .badge.bg-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
        }
        
        /* Botones de acción */
        .btn-group .btn {
            margin-right: 4px;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 0.875rem;
        }
        
        .btn-outline-info {
            border-color: #17a2b8;
            color: #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: #17a2b8;
            border-color: #17a2b8;
            transform: translateY(-1px);
        }
        
        .btn-outline-danger {
            border-color: #ef4444;
            color: #ef4444;
        }
        
        .btn-outline-danger:hover {
            background: #ef4444;
            border-color: #ef4444;
            transform: translateY(-1px);
        }
        
        /* Modales modernos */
        .modal-content {
            border: none;
            border-radius: 16px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            border: none;
            padding: 24px;
            border-radius: 16px 16px 0 0;
        }
        
        .modal-footer {
            border: none;
            padding: 24px;
            border-radius: 0 0 16px 16px;
            background: #f8fafc;
        }
        
        /* Formularios modernos */
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 12px 16px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #17a2b8;
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
            outline: none;
        }
        
        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.875rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .page-header {
                padding: 24px;
            }
            
            .page-title {
                font-size: 1.75rem;
            }
            
            .content-wrapper {
                padding: 16px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .stats-card {
                padding: 20px;
            }
            
            .stats-number {
                font-size: 1.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .table-container {
                font-size: 0.875rem;
            }
            
            .table-container th,
            .table-container td {
                padding: 8px 4px;
            }
            
            .btn-group .btn {
                padding: 4px 8px;
                font-size: 0.75rem;
            }
        }
</style>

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

<script>
let modalidadAEliminar = null;

function limpiarFormulario() {
    document.getElementById('modalidadForm').reset();
    document.getElementById('modalidad_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nueva Modalidad';
    document.getElementById('btnText').textContent = 'Guardar Modalidad';
}

function editarModalidad(id) {
    // Aquí harías una llamada AJAX para obtener los datos de la modalidad
    fetch(`../controllers/modalidadesController.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modalidad = data.modalidad;
                document.getElementById('modalidad_id').value = modalidad.id;
                document.getElementById('nombre').value = modalidad.nombre;
                document.getElementById('descripcion').value = modalidad.descripcion || '';
                document.getElementById('activo').value = modalidad.activo !== undefined ? modalidad.activo : 1;
                
                document.getElementById('modalTitle').textContent = 'Editar Modalidad';
                document.getElementById('btnText').textContent = 'Actualizar Modalidad';
                
                new bootstrap.Modal(document.getElementById('modalidadModal')).show();
            } else {
                alert('Error al cargar la modalidad');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar la modalidad');
        });
}

function eliminarModalidad(id, nombre) {
    modalidadAEliminar = id;
    document.getElementById('modalidadNombre').textContent = nombre;
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

document.getElementById('confirmarEliminar').addEventListener('click', function() {
    if (modalidadAEliminar) {
        fetch('../controllers/modalidadesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete&id=${modalidadAEliminar}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error al eliminar la modalidad');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al eliminar la modalidad');
        });
    }
    bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
});

document.getElementById('modalidadForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const isUpdate = document.getElementById('modalidad_id').value ? true : false;
    formData.append('action', isUpdate ? 'update' : 'create');
    
    // Mostrar indicador de carga
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    submitBtn.disabled = true;
    
    fetch('../controllers/modalidadesController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar mensaje de éxito
            alert('✅ ' + data.message);
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalidadModal')).hide();
            // Recargar página
            setTimeout(() => {
                window.location.reload();
            }, 500);
        } else {
            alert('❌ Error: ' + (data.message || 'Error al guardar la modalidad'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error de conexión al guardar la modalidad');
    })
    .finally(() => {
        // Restaurar botón
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

// Inicializar DataTable
$(document).ready(function() {
    $('#modalidadesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        order: [[0, 'desc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?> 