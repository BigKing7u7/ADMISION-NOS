<?php
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) {
  require_once '../includes/dbconnection.php';
}

$rol = $_SESSION['rol'] ?? null;
if (!$rol || !in_array($rol, ['admin', 'secretaria', 'verificador'])) {
  header('Location: ../auth/login.php');
  exit;
}

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['nombre_completo'] ?? ($_SESSION['username'] ?? 'Usuario'));
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));
$activePage = 'ver_matriculados';

require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- CSS Consolidado para Vistas de Datos -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/data-views.css">
<!-- CSS Premium para Ver Matriculados -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/ver_matriculados_premium.css">
<!-- CSS REAL para TABLA Vacantes -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/ver_matriculados_tabla.css">

<main class="main-content" id="mainContent">
  <div class="content-wrapper">

    <!-- Cabecera -->
    <div class="page-header">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="flex-grow-1">
          <h1 class="page-title">
            <i class="fas fa-user-graduate me-2"></i> Gestión de Matriculados
          </h1>
          <p class="page-subtitle">Administra y visualiza los estudiantes matriculados</p>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
          <button class="btn btn-light" onclick="exportarMatriculados()" title="Exportar">
            <i class="fas fa-download"></i>
            <span class="d-none d-sm-inline">Exportar</span>
          </button>
          <button class="btn btn-light" onclick="toggleColumnas()" title="Columnas">
            <i class="fas fa-columns"></i>
            <span class="d-none d-sm-inline">Columnas</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
      <div class="row g-3 align-items-end">
        <div class="col-lg-10">
          <label class="form-label"><i class="fas fa-search me-1"></i> Buscar Matriculado</label>
          <input type="text" class="form-control" id="busqueda" placeholder="DNI, nombre, email...">
        </div>
        <div class="col-lg-2">
          <button class="btn w-100 btn-outline-secondary" id="limpiarFiltros" title="Limpiar todos los filtros">
            <i class="fas fa-broom me-1"></i> Limpiar
          </button>
        </div>
      </div>
      <div class="row g-3 mt-1">
        <div class="col-md-3">
          <label class="form-label"><i class="fas fa-filter me-1"></i> Estado</label>
          <select class="form-select" id="filtroEstado">
            <option value="">Todos los Matriculados</option>
            <option value="2">Solo Matriculados</option>
            <option value="3">Solo Observados</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label"><i class="fas fa-graduation-cap me-1"></i> Programa</label>
          <select class="form-select" id="filtroPrograma"><option value="">Todos</option></select>
        </div>
        <div class="col-md-3">
          <label class="form-label"><i class="fas fa-calendar me-1"></i> Proceso</label>
          <select class="form-select" id="filtroProceso"><option value="">Todos</option></select>
        </div>
        <div class="col-md-3">
          <label class="form-label"><i class="fas fa-user-tag me-1"></i> Modalidad</label>
          <select class="form-select" id="filtroModalidad">
            <option value="">Todas</option>
            <option value="1">Ordinarios</option>
            <option value="2">Exonerados</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stats-card">
        <div class="stats-number" id="totalMatriculados">0</div>
        <div class="stats-label">Total Matriculados</div>
      </div>
      <div class="stats-card">
        <div class="stats-number" id="totalObservados">0</div>
        <div class="stats-label">Observados</div>
      </div>
      <div class="stats-card">
        <div class="stats-number" id="totalProgramas">0</div>
        <div class="stats-label">Programas</div>
      </div>
      <div class="stats-card">
        <div class="stats-number" id="totalVacantes">0</div>
        <div class="stats-label">Vacantes Disponibles</div>
      </div>
    </div>

    <!-- Vacantes por Programa -->
    <div class="programas-section">
      <div class="programas-header">
        <div class="programas-title">
          <i class="fas fa-chart-pie"></i>
          <span>Vacantes por Programa</span>
          <i class="fas fa-info-circle text-muted ms-1" data-bs-toggle="tooltip"
             title="Los cupos de exonerados no utilizados se transfieren automáticamente a ordinarios"></i>
        </div>
        <button class="btn btn-outline-primary btn-sm" onclick="refreshVacantes()" data-bs-toggle="tooltip" title="Actualizar vacantes">
          <i class="fas fa-rotate"></i>
        </button>
      </div>

      <div class="programas-table-container">
        <table class="programas-table" id="programasTable">
          <thead>
            <tr>
              <th>Programa</th>
              <th>Ordinarios</th>
              <th>Exonerados</th>
              <th>Observados</th>
              <th>Total</th>
              <th>Estado</th>
              <th>Vacantes</th>
            </tr>
          </thead>
          <tbody id="programasTableBody"><!-- JS --></tbody>
        </table>
      </div>
    </div>

    <!-- Matriculados -->
    <div class="matriculados-section mt-3">
      <div class="matriculados-header">
        <div class="matriculados-title"><i class="fas fa-user-graduate"></i> Matriculados</div>
        <div class="d-flex gap-2">
          <button class="btn btn-outline-primary btn-sm" onclick="exportarMatriculados()" title="Exportar">
            <i class="fas fa-download"></i><span class="d-none d-sm-inline ms-1">Exportar</span>
          </button>
          <button class="btn btn-outline-primary btn-sm" onclick="toggleColumnas()" title="Columnas">
            <i class="fas fa-columns"></i><span class="d-none d-sm-inline ms-1">Columnas</span>
          </button>
        </div>
      </div>

      <div class="matriculados-table-wrap">
        <div class="table-responsive">
          <table class="table align-middle mb-0" id="matriculadosTable">
            <thead>
              <tr>
                <th>DNI</th>
                <th>Nombre Completo</th>
                <th>Programa</th>
                <th>Modalidad</th>
                <th>Tipo Exoneración</th>
                <th>Estado</th>
                <th>Documentos</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody id="matriculadosTableBody"><!-- JS --></tbody>
          </table>
        </div>
      </div>

      <nav aria-label="Paginación" class="mt-3">
        <ul class="pagination" id="pagination"></ul>
      </nav>
    </div>

  </div>
</main>

<!-- ====== MODALES ====== -->
<!-- Ver Matriculado -->
<div class="modal fade" id="viewMatriculadoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-user-graduate me-2"></i> Detalles del Matriculado
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewMatriculadoModalBody"></div>
    </div>
  </div>
</div>

<!-- Documentos -->
<div class="modal fade" id="documentsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-folder-open me-2"></i> Documentos del Matriculado
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="documentsModalBody"></div>
    </div>
  </div>
</div>

<!-- Columnas -->
<div class="modal fade" id="columnasModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="border:none;border-radius:20px;box-shadow:0 25px 50px rgba(0,0,0,.15);overflow:hidden;">
      <div class="modal-header modal-info">
        <h5 class="modal-title">
          <i class="fas fa-columns me-2"></i>
          Configurar Columnas
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body" style="padding:28px;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);">
        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-eye me-2"></i>Columnas visibles</h6>
        <p class="text-muted mb-3">Las columnas marcadas como <b>Siempre visible</b> no se pueden ocultar por seguridad.</p>
        <div id="columnasCheckboxes" class="row g-3"><!-- generado por JS --></div>
      </div>

      <div class="modal-footer" style="background:#fff;border-top:1px solid #e5e7eb;padding:18px 24px;">
        <div class="d-flex justify-content-between align-items-center w-100">
          <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i> Los cambios se aplican inmediatamente
          </small>
          <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
              <i class="fas fa-times me-1"></i> Cancelar
            </button>
            <button type="button" class="btn btn-success" onclick="aplicarConfiguracionColumnas()" style="background:linear-gradient(135deg,#10b981 0%,#059669 100%);border:none;">
              <i class="fas fa-check me-1"></i> Aplicar cambios
            </button>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<?php include '../templates/footer.php'; ?>

<!-- JS propio -->
<script src="../js/ver_matriculadosAJAX.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Tooltips
  if (window.bootstrap && typeof bootstrap.Tooltip === 'function') {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
  }
  // Inicializar lógica de la página
  if (window.matriculadosManager && typeof matriculadosManager.init === 'function') {
    matriculadosManager.init();
    // Decorado opcional de chips una vez renderizado
    document.addEventListener('vacantes:render', () => {
      document.querySelectorAll('#programasTable td:nth-child(2) span,'+
                                '#programasTable td:nth-child(3) span,'+
                                '#programasTable td:nth-child(4) span').forEach(e=>e.classList.add('chip','chip--muted'));
      document.querySelectorAll('#programasTable td:nth-child(6) .badge,'+
                                '#programasTable td:nth-child(6) span').forEach(e=>e.classList.add('chip','chip--info'));
      document.querySelectorAll('#programasTable td:last-child .badge,'+
                                '#programasTable td:last-child span').forEach(e=>e.classList.add('chip','chip--danger'));
    });
  }
});
</script>
