<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';
require_once '../includes/view_helpers.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

// Obtener datos del usuario usando helper
$userData = getUserData($dbh);
// SEGURIDAD: Usar variables explícitas en lugar de extract()
$rol = $userData['rol'] ?? '';
$user_id = $userData['user_id'] ?? 0;
$username = $userData['username'] ?? '';
$nombre_completo = $userData['nombre_completo'] ?? '';
$iniciales = $userData['iniciales'] ?? 'US';

// Obtener datos para los selects usando helpers
$data = [];
$data['ubigeos'] = getUbigeos($dbh);
$data['programas'] = getProgramas($dbh);
$data['modalidades'] = getModalidades($dbh);

// Obtener procesos de admisión (solo activos)
try {
    $stmt = $dbh->query("SELECT id, nombre FROM proceso_admision WHERE estado = 1 ORDER BY fecha_inicio DESC, nombre DESC");
    $data['procesos_admision'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $data['procesos_admision'] = [];
}

$activePage = 'ver_postulantes';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Consolidado y Optimizaciones -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/data-views.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/optimization_overrides.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/modals-premium.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/modal-polish.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/change-status-modal.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/dark-mode-polish.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-users"></i> 
                        Gestión de Postulantes
                    </h1>
                    <p class="page-subtitle">Administra y visualiza todos los postulantes del sistema</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn btn-light" id="btnExportar" title="Exportar">
                        <i class="fas fa-download"></i>
                        <span class="btn-text d-none d-sm-inline">Exportar</span>
                    </button>
                    <button class="btn btn-light" id="btnConfigColumnas" title="Configurar columnas" data-bs-toggle="modal" data-bs-target="#modalConfigColumnas">
                        <i class="fas fa-columns"></i>
                        <span class="btn-text d-none d-sm-inline">Columnas</span>
                    </button>
                    <?php if ($rol != 'verificador'): ?>
                        <button class="btn btn-light" onclick="window.location.href='inscripcion.php'" title="Nuevo Postulante">
                            <i class="fas fa-plus"></i>
                            <span class="btn-text d-none d-sm-inline">Nuevo Postulante</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <div class="row mb-3">
                <div class="col-md-10">
                    <label class="form-label">
                        <i class="fas fa-search"></i> Buscar Postulante
                    </label>
                    <input type="text" class="form-control" id="searchInput" placeholder="DNI, nombre, email...">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-outline-secondary w-100" id="limpiarFiltros" title="Limpiar todos los filtros">
                        <i class="fas fa-broom"></i> Limpiar
                    </button>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label"><i class="fas fa-filter"></i> Estado</label>
                    <select class="form-select" id="filterEstado">
                        <option value="">Todos</option>
                        <option value="1">Inscrito</option>
                        <option value="3">Observado</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="fas fa-graduation-cap"></i> Programa</label>
                    <select class="form-select" id="filterPrograma">
                        <option value="">Todos</option>
                        <?php foreach($data['programas'] as $prog): ?>
                            <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['nombre_programa']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="fas fa-calendar"></i> Proceso</label>
                    <select class="form-select" id="filterProceso">
                        <option value="">Todos</option>
                        <?php foreach($data['procesos_admision'] as $proc): ?>
                            <option value="<?= $proc['id'] ?>"><?= htmlspecialchars($proc['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="fas fa-user-tag"></i> Modalidad</label>
                    <select class="form-select" id="filterModalidad">
                        <option value="">Todas</option>
                        <option value="1">Ordinarios</option>
                        <option value="2">Exonerados</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Totals Bar -->
        <div class="totals-section">
            <div class="totals-badges">
                <span class="badge bg-primary" id="badgeTotalPostulantes"><i class="fas fa-users"></i> Total: 0</span>
                <span class="badge bg-info" id="badgeTotalInscritos"><i class="fas fa-user-check"></i> Inscritos: 0</span>
                <span class="badge bg-success" id="badgeTotalObservados"><i class="fas fa-exclamation-triangle"></i> Observados: 0</span>
                <span class="badge bg-warning" id="badgeTotalVerificados"><i class="fas fa-file-check"></i> Docs. Verificados: 0</span>
            </div>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <div id="alertContainer" style="display: none;" class="alert alert-warning">¡Alerta!</div>
            <div id="loadingSpinner" style="display: none;">Cargando...</div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr id="postulantesTableHead">
                            <!-- Headers dinámicos -->
                        </tr>
                    </thead>
                    <tbody id="postulantesTableBody">
                        <!-- Datos dinámicos -->
                    </tbody>
                </table>
            </div>
            <div id="paginationContainer" class="pagination"></div>
        </div>
    </div>

    <!-- MODALES -->

    <!-- Modal Configuración de Columnas -->
    <div class="modal fade" id="modalConfigColumnas" tabindex="-1" aria-hidden="true" data-bs-backdrop="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content modal-premium-content">
                <div class="modal-header modal-premium-header modal-info">
                    <div class="d-flex align-items-center">
                        <div class="modal-header-icon">
                            <i class="fas fa-columns"></i>
                        </div>
                        <h5 class="modal-title modal-premium-title">Configurar Columnas</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-premium-body scrollable">
                    <div class="alert alert-info mb-3" role="alert">
                        <i class="fas fa-info-circle"></i>
                        <strong>Instrucciones:</strong> Selecciona las columnas que deseas mostrar en la tabla.
                    </div>
                    <form id="formConfigColumnas">
                        <div class="columns-grid">
                            <!-- Checkboxes generados o estáticos (mantenemos estáticos por ahora) -->
                            <div class="column-checkbox-item always-visible">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="dni" checked disabled>
                                    <label class="form-check-label">DNI <span class="badge bg-secondary">Obligatorio</span></label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="nombre" checked>
                                    <label class="form-check-label">Nombre Completo</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="email" checked>
                                    <label class="form-check-label">Email</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="telefono" checked>
                                    <label class="form-check-label">Teléfono</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="programa" checked>
                                    <label class="form-check-label">Programa Principal</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="programas_opciones">
                                    <label class="form-check-label">Programas Seleccionados</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="estado" checked>
                                    <label class="form-check-label">Estado</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="fecha_inscripcion">
                                    <label class="form-check-label">Fecha de Inscripción</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="modalidad">
                                    <label class="form-check-label">Modalidad de Admisión</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="tipo_exoneracion">
                                    <label class="form-check-label">Tipo de Exoneración</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="proceso_admision">
                                    <label class="form-check-label">Proceso de Admisión</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="ano_egreso">
                                    <label class="form-check-label">Año de Egreso</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="estado_documentos">
                                    <label class="form-check-label">Estado de Documentos</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="cantidad_documentos">
                                    <label class="form-check-label">Cantidad de Documentos</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="discapacidad">
                                    <label class="form-check-label">Discapacidad</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="medio_difusion">
                                    <label class="form-check-label">Medio de Difusión</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="direccion">
                                    <label class="form-check-label">Dirección</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="edad">
                                    <label class="form-check-label">Edad</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="correo_verificado">
                                    <label class="form-check-label">Correo Verificado</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="estado_matricula">
                                    <label class="form-check-label">Estado de Matrícula</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="observaciones">
                                    <label class="form-check-label">Observaciones</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="documentos" checked>
                                    <label class="form-check-label">Documentos</label>
                                </div>
                            </div>
                            <div class="column-checkbox-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="acciones" checked>
                                    <label class="form-check-label">Acciones</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer modal-premium-footer">
                    <div class="d-flex justify-content-between w-100">
                        <button type="button" class="btn btn-outline-secondary" onclick="restaurarColumnasPorDefecto()">
                            <i class="fas fa-undo"></i> Restaurar por defecto
                        </button>
                        <div class="btn-group">
                            <button type="button" class="btn btn-secondary" onclick="cerrarModalColumnas()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                            <button type="button" class="btn btn-primary" onclick="aplicarConfiguracionColumnas()">
                                <i class="fas fa-check"></i> Aplicar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Documentos -->
    <div class="modal fade" id="documentsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-premium-content">
                <div class="modal-header modal-premium-header modal-success">
                    <div class="d-flex align-items-center">
                        <div class="modal-header-icon">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <h5 class="modal-title modal-premium-title">Documentos del Postulante</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="documents-list-container modal-premium-body">
                    <div id="documentsContent">
                        <!-- Renderizado por JS -->
                    </div>
                </div>
                <div class="documents-modal-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-sm-muted">
                            <i class="fas fa-info-circle"></i> <span id="documentsCount">0 documentos</span>
                        </div>
                        <button type="button" class="btn btn-success btn-lg" data-bs-dismiss="modal" style="min-width:120px;">
                            <i class="fas fa-times"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cambiar Estado - Professional UX Design -->
    <div class="modal fade" id="changeStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 580px;">
            <div class="modal-content modal-premium-content">
                <!-- Header Premium con Gradiente Warning -->
                <div class="modal-header modal-premium-header modal-warning">
                    <div class="d-flex align-items-center">
                        <div class="modal-header-icon">
                            <i class="fa-solid fa-exchange-alt"></i>
                        </div>
                        <h5 class="modal-title modal-premium-title">Cambiar Estado</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                
                <form id="changeStatusForm">
                    <div class="modal-body modal-premium-body" style="padding: 2.5rem 2rem;">
                        <!-- Current Status Info (dinámico via JS) -->
                        <div id="estadoActualInfo" class="mb-4" style="display: none;"></div>
                        
                        <!-- Document Status Alert -->
                        <div class="status-alert status-alert-warning mb-4">
                            <div class="status-alert-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="status-alert-content">
                                <div class="status-alert-title">Importante</div>
                                <div class="status-alert-text">Al cambiar el estado, se validarán automáticamente los documentos del postulante.</div>
                            </div>
                        </div>
                        
                        <!-- Status Selection Section -->
                        <div class="mb-4">
                            <label for="estado" class="form-label-modern">
                                <i class="fas fa-clipboard-check me-2"></i>
                                Selecciona el nuevo estado
                            </label>
                            
                            <!-- Status Cards Grid -->
                            <div class="status-cards-grid mb-3">
                                <div class="status-card" data-status="1">
                                    <div class="status-card-icon status-icon-inscrito">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <div class="status-card-label">Inscrito</div>
                                    <div class="status-card-radio">
                                        <input type="radio" name="estado_radio" value="1" id="status_1">
                                    </div>
                                </div>
                                
                                <div class="status-card" data-status="2">
                                    <div class="status-card-icon status-icon-matriculado">
                                        <i class="fas fa-user-graduate"></i>
                                    </div>
                                    <div class="status-card-label">Matriculado</div>
                                    <div class="status-card-radio">
                                        <input type="radio" name="estado_radio" value="2" id="status_2">
                                    </div>
                                </div>
                                
                                <div class="status-card" data-status="3">
                                    <div class="status-card-icon status-icon-observado">
                                        <i class="fas fa-user-times"></i>
                                    </div>
                                    <div class="status-card-label">Observado</div>
                                    <div class="status-card-radio">
                                        <input type="radio" name="estado_radio" value="3" id="status_3">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Hidden select for form compatibility -->
                            <select class="form-control" id="estado" name="estado" required style="display: none;">
                                <option value="">-- Selecciona --</option>
                                <option value="1">Inscrito</option>
                                <option value="2">Matriculado</option>
                                <option value="3">Observado</option>
                            </select>
                            
                            <div class="form-helper-text">
                                <i class="fas fa-info-circle"></i>
                                <small>Inscrito/Matriculado requieren documentos verificados.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer modal-premium-footer" style="padding: 1.5rem 2rem; gap: 1rem;">
                        <button type="button" class="btn btn-secondary btn-modal-action" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-success btn-modal-action">
                            <i class="fas fa-save me-2"></i>
                            Guardar Estado
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ver Postulante (Fullscreen) -->
    <div class="modal fade" id="viewPostulanteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content modal-premium-content">
                <div class="modal-header modal-premium-header">
                    <div class="d-flex align-items-center">
                        <div class="modal-header-icon">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <h5 class="modal-title modal-premium-title">Ver Ficha de Inscripción</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-0 bg-light overflow-hidden">
                    <div class="pdf-viewer-container">
                        <iframe id="fichaPDFiframe" class="pdf-iframe" title="Ficha de Inscripción"></iframe>
                        <div class="pdf-loading-overlay" id="pdfLoading">
                            <div class="spinner-border text-success" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <span class="fw-medium">Cargando documento...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Postulante -->
    <div class="modal fade" id="updatePostulanteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content modal-premium-content">
                <div class="modal-header modal-premium-header modal-info">
                    <h5 class="modal-title modal-premium-title">
                        <i class="fa-solid fa-user-edit me-2"></i> Editar Postulante
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="updatePostulanteForm" autocomplete="off">
                    <div class="modal-body modal-premium-body scrollable">
                        <!-- Información Personal -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="form-section-title"><i class="fas fa-user"></i> Información Personal</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_dni" class="form-label-bold">DNI <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_dni" name="dni" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_nombres" class="form-label-bold">Nombres <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_nombres" name="nombres" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_apellido_paterno" class="form-label-bold">Apellido Paterno <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_apellido_paterno" name="apellido_paterno" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_apellido_materno" class="form-label-bold">Apellido Materno</label>
                                <input type="text" class="form-control" id="edit_apellido_materno" name="apellido_materno">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_fecha_nacimiento" class="form-label-bold">Fecha de Nacimiento <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="edit_fecha_nacimiento" name="fecha_nacimiento" required max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_genero_id" class="form-label-bold">Género <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_genero_id" name="genero_id" required>
                                    <option value="">-- Selecciona --</option>
                                    <option value="1">Masculino</option>
                                    <option value="2">Femenino</option>
                                </select>
                            </div>
                        </div>

                        <!-- Información de Contacto -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="form-section-title"><i class="fas fa-address-book"></i> Información de Contacto</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label-bold">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_telefono" class="form-label-bold">Teléfono <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="edit_telefono" name="telefono" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_direccion" class="form-label-bold">Dirección</label>
                                <textarea class="form-control" id="edit_direccion" name="direccion" rows="2"></textarea>
                            </div>
                        </div>

                        <!-- Información Académica -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="form-section-title"><i class="fas fa-graduation-cap"></i> Información Académica</h6>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_programa_id" class="form-label-bold">Programa <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select class="form-control" id="edit_programa_id" name="programa_id" required disabled>
                                        <option value="">-- Selecciona --</option>
                                    </select>
                                    <button type="button" class="btn btn-outline-secondary btn-lapiz" title="Habilitar edición">
                                        <i class="fas fa-pencil-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_modalidad" class="form-label-bold">Modalidad <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select class="form-control" id="edit_modalidad" name="modalidad" required disabled>
                                        <option value="">-- Selecciona --</option>
                                    </select>
                                    <button type="button" class="btn btn-outline-secondary btn-lapiz" title="Habilitar edición">
                                        <i class="fas fa-pencil-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_proceso_admision" class="form-label-bold">Proceso de Admisión <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_proceso_admision" name="proceso_admision" required>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_ano_egreso" class="form-label-bold">Año de Egreso</label>
                                <input type="number" class="form-control" id="edit_ano_egreso" name="ano_egreso" min="1950" max="2030">
                            </div>
                        </div>

                        <!-- Ubicación -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="form-section-title"><i class="fas fa-map-marker-alt"></i> Ubicación</h6>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_dom_departamento" class="form-label-bold">Departamento</label>
                                <div class="input-group">
                                    <select class="form-control" id="edit_dom_departamento" name="dom_departamento" disabled>
                                        <option value="">-- Selecciona --</option>
                                    </select>
                                    <button type="button" class="btn btn-outline-secondary btn-lapiz" title="Habilitar edición">
                                        <i class="fas fa-pencil-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_dom_provincia" class="form-label-bold">Provincia</label>
                                <select class="form-control" id="edit_dom_provincia" name="dom_provincia" disabled>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_dom_distrito" class="form-label-bold">Distrito</label>
                                <select class="form-control" id="edit_dom_distrito" name="dom_distrito" disabled>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                        </div>

                        <!-- Información del Apoderado -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="form-section-title"><i class="fas fa-user-tie"></i> Información del Apoderado</h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_dni" class="form-label-bold">DNI del Apoderado</label>
                                <input type="text" class="form-control" id="apoderado_dni" name="apoderado_dni">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_nombres" class="form-label-bold">Nombres del Apoderado</label>
                                <input type="text" class="form-control" id="apoderado_nombres" name="apoderado_nombres">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_apellidos" class="form-label-bold">Apellidos del Apoderado</label>
                                <input type="text" class="form-control" id="apoderado_apellidos" name="apoderado_apellidos">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_telefono" class="form-label-bold">Teléfono del Apoderado</label>
                                <input type="tel" class="form-control" id="apoderado_telefono" name="apoderado_telefono">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_parentesco" class="form-label-bold">Parentesco</label>
                                <select class="form-control" id="apoderado_parentesco" name="apoderado_parentesco">
                                    <option value="">-- Selecciona --</option>
                                    <option value="Padre">Padre</option>
                                    <option value="Madre">Madre</option>
                                    <option value="Hermano">Hermano</option>
                                    <option value="Hermana">Hermana</option>
                                    <option value="Tío">Tío</option>
                                    <option value="Tía">Tía</option>
                                    <option value="Abuelo">Abuelo</option>
                                    <option value="Abuela">Abuela</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apoderado_direccion" class="form-label-bold">Dirección del Apoderado</label>
                                <textarea class="form-control" id="apoderado_direccion" name="apoderado_direccion" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer modal-premium-footer d-flex justify-content-end gap-3">
                        <button type="button" class="btn btn-outline-secondary btn-lg px-4" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-gradient-primary btn-lg px-4">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</main>

<!-- DATOS EMBEBIDOS (JSON) -->
<script id="ubigeosData" type="application/json"><?= json_encode($data['ubigeos'], JSON_UNESCAPED_UNICODE) ?></script>
<script>
    window.programasData = <?= json_encode($data['programas'], JSON_UNESCAPED_UNICODE) ?>;
    window.modalidadesData = <?= json_encode($data['modalidades'], JSON_UNESCAPED_UNICODE) ?>;
    window.procesosAdmisionData = <?= json_encode($data['procesos_admision'], JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/view_helpers.js"></script>
<script src="../js/change-status-modal.js"></script>
<script src="../js/ver_postulantesAJAX.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        window.postulantesManager = new PostulantesManager();
    });
</script>
<?php require_once '../templates/footer.php'; ?>
