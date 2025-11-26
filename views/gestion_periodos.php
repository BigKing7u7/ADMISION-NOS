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
            <div class="modal-header bg-primary text-white">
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
            <div class="modal-header bg-danger text-white">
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

<style>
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
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 32px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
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
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-color: #3b82f6;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            border-color: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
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
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
            line-height: 1;
        }
        
        .stats-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        /* Card principal */
        .card {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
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
        
        .btn-outline-primary {
            border-color: #3b82f6;
            color: #3b82f6;
        }
        
        .btn-outline-primary:hover {
            background: #3b82f6;
            border-color: #3b82f6;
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
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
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
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        order: [[0, 'desc']]
    });
});
</script>

<?php include '../templates/footer.php'; ?> 