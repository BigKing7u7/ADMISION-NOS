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

// Obtener datos de vacantes
try {
    $stmt = $dbh->query("
        SELECT 
            v.id,
            v.programa_id,
            p.nombre_programa,
            v.vacantes_ordinarios,
            v.vacantes_exonerados,
            (v.vacantes_ordinarios + v.vacantes_exonerados) as total_vacantes,
            v.icono,
            v.activo
        FROM vacantes v
        JOIN programa p ON v.programa_id = p.id
        ORDER BY p.nombre_programa
    ");
    $vacantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $vacantes = [];
    error_log("Error al obtener vacantes: " . $e->getMessage());
}

// Calcular totales
$totalOrdinarios = 0;
$totalExonerados = 0;
$totalGeneral = 0;
$activos = 0;

foreach ($vacantes as $v) {
    if ($v['activo']) {
        $totalOrdinarios += intval($v['vacantes_ordinarios']);
        $totalExonerados += intval($v['vacantes_exonerados']);
        $totalGeneral += intval($v['total_vacantes']);
        $activos++;
    }
}

// Obtener programas sin vacantes configuradas
try {
    $stmtSinVacantes = $dbh->query("
        SELECT p.id, p.nombre_programa
        FROM programa p
        LEFT JOIN vacantes v ON p.id = v.programa_id AND v.proceso_admision_id IS NULL
        WHERE p.activo = 1 AND v.id IS NULL
        ORDER BY p.nombre_programa
    ");
    $programasSinVacantes = $stmtSinVacantes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $programasSinVacantes = [];
}

$activePage = 'gestion_vacantes';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Premium para Gestión -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/gestion-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header - Diseño Moderno -->
        <div class="page-header" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-users-rectangle"></i> 
                        Gestión de Vacantes
                    </h1>
                    <p class="page-subtitle">Administra las vacantes por programa de estudio</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" id="btnExportar" title="Exportar">
                        <i class="fas fa-download"></i>
                        <span class="btn-text d-none d-sm-inline">Exportar</span>
                    </button>
                    <button class="btn btn-warning" id="btnEdicionMasiva" title="Edición Masiva" style="display: none;">
                        <i class="fas fa-edit"></i>
                        <span class="btn-text d-none d-sm-inline">Editar Seleccionados (<span id="countSelected">0</span>)</span>
                    </button>
                    <?php if (count($programasSinVacantes) > 0): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#vacanteModal" onclick="limpiarFormulario()" title="Nueva Configuración">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text d-none d-sm-inline">Nueva Vacante</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Cards de Estadísticas -->
        <div class="stats-grid">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($vacantes); ?></div>
                <div class="stats-label">Programas Configurados</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo $totalOrdinarios; ?></div>
                <div class="stats-label">Vacantes Ordinarios</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo $totalExonerados; ?></div>
                <div class="stats-label">Vacantes Exonerados</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo $totalGeneral; ?></div>
                <div class="stats-label">Total Vacantes</div>
            </div>
        </div>

        <?php if (count($programasSinVacantes) > 0): ?>
        <!-- Alerta de programas sin configurar -->
        <div class="alert alert-warning d-flex align-items-center mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <div>
                <strong><?php echo count($programasSinVacantes); ?> programa(s)</strong> sin configuración de vacantes. 
                <a href="#" data-bs-toggle="modal" data-bs-target="#vacanteModal" onclick="limpiarFormulario()">Configurar ahora</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabla de Vacantes -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i>
                        Configuración de Vacantes por Programa
                    </h3>
                    <?php if (count($programasSinVacantes) > 0): ?>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#vacanteModal" onclick="limpiarFormulario()">
                        <i class="fas fa-plus"></i>
                        Nueva Configuración
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="vacantesTable">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center" style="width: 40px;">
                                    <input type="checkbox" class="form-check-input" id="selectAll" title="Seleccionar todos">
                                </th>
                                <th>Programa</th>
                                <th class="text-center">Ordinarios</th>
                                <th class="text-center">Exonerados</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Icono</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vacantes as $vacante): ?>
                            <tr data-id="<?php echo $vacante['id']; ?>">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input vacante-checkbox" 
                                           value="<?php echo $vacante['id']; ?>" 
                                           data-nombre="<?php echo htmlspecialchars($vacante['nombre_programa']); ?>">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="programa-icon">
                                            <i class="<?php echo htmlspecialchars($vacante['icono']); ?>"></i>
                                        </span>
                                        <strong><?php echo htmlspecialchars($vacante['nombre_programa']); ?></strong>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary"><?php echo $vacante['vacantes_ordinarios']; ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark"><?php echo $vacante['vacantes_exonerados']; ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?php echo $vacante['total_vacantes']; ?></span>
                                </td>
                                <td class="text-center">
                                    <i class="<?php echo htmlspecialchars($vacante['icono']); ?>" style="font-size: 1.25rem; color: var(--primary);"></i>
                                </td>
                                <td class="text-center">
                                    <?php if ($vacante['activo'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                onclick="editarVacante(<?php echo $vacante['id']; ?>)" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="eliminarVacante(<?php echo $vacante['id']; ?>, '<?php echo htmlspecialchars($vacante['nombre_programa']); ?>')" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($vacantes)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p class="mb-0">No hay vacantes configuradas</p>
                                    <small>Ejecuta el script SQL para inicializar las vacantes</small>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal para Agregar/Editar Vacante -->
<div class="modal fade" id="vacanteModal" tabindex="-1" aria-labelledby="vacanteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;">
                <h5 class="modal-title" id="vacanteModalLabel">
                    <i class="fas fa-users-rectangle"></i>
                    <span id="modalTitle">Nueva Configuración de Vacantes</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="vacanteForm">
                <div class="modal-body">
                    <input type="hidden" id="vacante_id" name="vacante_id">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3" id="programaSelectContainer">
                            <label for="programa_id" class="form-label">Programa de Estudio *</label>
                            <select class="form-select" id="programa_id" name="programa_id" required>
                                <option value="">-- Selecciona un programa --</option>
                                <?php foreach ($programasSinVacantes as $prog): ?>
                                    <option value="<?php echo $prog['id']; ?>"><?php echo htmlspecialchars($prog['nombre_programa']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3" id="programaInfoContainer" style="display: none;">
                            <label class="form-label">Programa de Estudio</label>
                            <div class="form-control bg-light" id="programaInfo"></div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="vacantes_ordinarios" class="form-label">Vacantes Ordinarios *</label>
                                <input type="number" class="form-control" id="vacantes_ordinarios" name="vacantes_ordinarios" 
                                       value="20" min="0" max="999" required>
                                <small class="text-muted">Cupos para modalidad ordinaria</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="vacantes_exonerados" class="form-label">Vacantes Exonerados *</label>
                                <input type="number" class="form-control" id="vacantes_exonerados" name="vacantes_exonerados" 
                                       value="10" min="0" max="999" required>
                                <small class="text-muted">Cupos para exonerados</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Total Vacantes</label>
                                <div class="form-control bg-light text-center fw-bold" id="totalVacantesPreview">30</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="icono" class="form-label">Icono (Bootstrap Icons)</label>
                                <select class="form-select" id="icono" name="icono">
                                    <option value="bi-mortarboard">🎓 Mortarboard (Default)</option>
                                    <option value="bi-pc-display">🖥️ PC Display (Cómputo)</option>
                                    <option value="bi-building">🏢 Building (Construcción)</option>
                                    <option value="bi-cash-coin">💰 Cash Coin (Contabilidad)</option>
                                    <option value="bi-lightning-charge">⚡ Lightning (Electricidad)</option>
                                    <option value="bi-cpu">🔲 CPU (Electrónica)</option>
                                    <option value="bi-tree">🌲 Tree (Forestal)</option>
                                    <option value="bi-gear">⚙️ Gear (Mecánica)</option>
                                    <option value="bi-car-front">🚗 Car (Automotriz)</option>
                                    <option value="bi-tools">🔧 Tools (Producción)</option>
                                    <option value="bi-flower2">🌸 Flower (Agropecuaria)</option>
                                    <option value="bi-wrench">🔨 Wrench (Mantenimiento)</option>
                                </select>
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
                        <span id="btnText">Guardar</span>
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
                <p>¿Estás seguro de que deseas eliminar la configuración de vacantes para <strong id="vacanteNombre"></strong>?</p>
                <p class="text-muted">Esta acción no se puede deshacer. El programa usará valores por defecto (20/10).</p>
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

<!-- Modal para Edición Masiva -->
<div class="modal fade" id="edicionMasivaModal" tabindex="-1" aria-labelledby="edicionMasivaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                <h5 class="modal-title" id="edicionMasivaModalLabel">
                    <i class="fas fa-edit"></i>
                    Edición Masiva de Vacantes
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="edicionMasivaForm">
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Programas seleccionados: <span id="programasSeleccionadosCount">0</span></strong>
                        <div id="listaProgramasSeleccionados" class="mt-2 small"></div>
                    </div>
                    
                    <p class="text-muted mb-3">Los valores que ingreses se aplicarán a <strong>todos</strong> los programas seleccionados:</p>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="masivo_ordinarios" class="form-label">Vacantes Ordinarios *</label>
                                <input type="number" class="form-control" id="masivo_ordinarios" name="masivo_ordinarios" 
                                       value="20" min="0" max="999" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="masivo_exonerados" class="form-label">Vacantes Exonerados *</label>
                                <input type="number" class="form-control" id="masivo_exonerados" name="masivo_exonerados" 
                                       value="10" min="0" max="999" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Total por Programa</label>
                                <div class="form-control bg-light text-center fw-bold" id="masivoTotalPreview">30</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="masivo_activo" class="form-label">Estado</label>
                                <select class="form-select" id="masivo_activo" name="masivo_activo">
                                    <option value="">-- No cambiar --</option>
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
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i>
                        Aplicar a Seleccionados
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= BASE_URL ?>js/gestion_vacantes.js"></script>

<script>
// Función de Exportar a CSV
document.getElementById('btnExportar')?.addEventListener('click', function() {
    const table = document.getElementById('vacantesTable');
    if (!table) return;

    let csv = [];

    // Encabezados
    const headers = ['Programa', 'Ordinarios', 'Exonerados', 'Total', 'Estado'];
    csv.push(headers.join(','));

    // Datos de cada fila
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td');
        if (cols.length >= 6) {
            const programa = cols[0].textContent.trim();
            const ordinarios = cols[1].textContent.trim();
            const exonerados = cols[2].textContent.trim();
            const total = cols[3].textContent.trim();
            const estado = cols[5].textContent.trim();
            csv.push(`"${programa}","${ordinarios}","${exonerados}","${total}","${estado}"`);
        }
    });

    // Crear archivo y descargar
    const csvContent = csv.join('\n');
    const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);

    link.setAttribute('href', url);
    link.setAttribute('download', 'vacantes_' + new Date().toISOString().slice(0, 10) + '.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    // Notificación de éxito
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Exportación completada',
            text: 'El archivo CSV se ha descargado correctamente',
            timer: 2000,
            showConfirmButton: false
        });
    }
});
</script>

<style>
.programa-icon {
    width: 35px;
    height: 35px;
    background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
}

.page-header {
    color: white;
}

.page-header .page-title,
.page-header .page-subtitle {
    color: white !important;
}

/* Estilos para checkboxes de selección */
#vacantesTable th:first-child,
#vacantesTable td:first-child {
    width: 50px !important;
    min-width: 50px;
    max-width: 50px;
    text-align: center;
    vertical-align: middle;
}

#vacantesTable .form-check-input {
    width: 1.2em;
    height: 1.2em;
    cursor: pointer;
    margin: 0;
}

#vacantesTable .form-check-input:checked {
    background-color: #8b5cf6;
    border-color: #8b5cf6;
}

/* Resaltar filas seleccionadas */
#vacantesTable tbody tr:has(.vacante-checkbox:checked) {
    background-color: rgba(139, 92, 246, 0.1);
}

/* Botón edición masiva */
#btnEdicionMasiva {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    border: none;
    color: white;
}

#btnEdicionMasiva:hover {
    background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
}

/* ========== RESPONSIVE MÓVIL ========== */

/* Tablets y pantallas medianas */
@media (max-width: 992px) {
    /* Ocultar columna de icono */
    #vacantesTable th:nth-child(6),
    #vacantesTable td:nth-child(6) {
        display: none;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Móviles */
@media (max-width: 768px) {
    /* Ocultar columna de estado e icono */
    #vacantesTable th:nth-child(6),
    #vacantesTable td:nth-child(6),
    #vacantesTable th:nth-child(7),
    #vacantesTable td:nth-child(7) {
        display: none;
    }
    
    /* Checkbox más compacto */
    #vacantesTable th:first-child,
    #vacantesTable td:first-child {
        width: 40px !important;
        min-width: 40px;
        max-width: 40px;
        padding: 0.5rem 0.25rem !important;
    }
    
    /* Programa icon más pequeño */
    .programa-icon {
        width: 28px;
        height: 28px;
        font-size: 0.8rem;
    }
    
    /* Stats grid en 2 columnas */
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    
    .stats-card {
        padding: 1rem;
    }
    
    .stats-number {
        font-size: 1.5rem;
    }
    
    /* Badges más pequeños */
    #vacantesTable .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }
    
    /* Botones de acción más pequeños */
    #vacantesTable .btn-group .btn {
        padding: 0.25rem 0.4rem;
        font-size: 0.75rem;
    }
    
    /* Header más compacto */
    .page-header {
        padding: 1rem;
    }
    
    .page-title {
        font-size: 1.25rem;
    }
    
    /* Nombre del programa más corto */
    #vacantesTable td:nth-child(2) {
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
}

/* Móviles pequeños (iPhone SE, etc) */
@media (max-width: 480px) {
    /* Ocultar también columna Total */
    #vacantesTable th:nth-child(5),
    #vacantesTable td:nth-child(5) {
        display: none;
    }
    
    /* Tabla más compacta */
    #vacantesTable {
        font-size: 0.8rem;
    }
    
    #vacantesTable th,
    #vacantesTable td {
        padding: 0.5rem 0.25rem;
    }
    
    /* Checkbox aún más pequeño */
    #vacantesTable th:first-child,
    #vacantesTable td:first-child {
        width: 35px !important;
        min-width: 35px;
        max-width: 35px;
    }
    
    #vacantesTable .form-check-input {
        width: 1em;
        height: 1em;
    }
    
    /* Programa sin icono */
    .programa-icon {
        display: none;
    }
    
    /* Solo mostrar un botón de acción */
    #vacantesTable .btn-group .btn:not(:first-child) {
        display: none;
    }
    
    /* Nombre del programa más corto aún */
    #vacantesTable td:nth-child(2) {
        max-width: 100px;
    }
    
    /* Header botones apilados */
    .page-header .d-flex.gap-2 {
        flex-direction: column;
        width: 100%;
    }
    
    .page-header .btn {
        width: 100%;
        margin-bottom: 0.5rem;
    }
    
    /* Stats en 2x2 grid más compacto */
    .stats-grid {
        gap: 0.5rem;
    }
    
    .stats-card {
        padding: 0.75rem;
    }
    
    .stats-number {
        font-size: 1.25rem;
    }
    
    .stats-label {
        font-size: 0.7rem;
    }
    
    /* Botón edición masiva compacto */
    #btnEdicionMasiva .btn-text {
        display: none !important;
    }
    
    #btnEdicionMasiva::after {
        content: " Editar";
    }
}

/* Card header responsive */
@media (max-width: 576px) {
    .card-header .d-flex {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .card-header .card-title {
        font-size: 1rem;
    }
    
    .card-header .btn {
        width: 100%;
    }
}
</style>
