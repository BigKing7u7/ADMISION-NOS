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

<!-- ====== ESTILOS ESPECÍFICOS DE ESTA PÁGINA ====== -->
<style>
/* ---------- Base de la página ---------- */
* { box-sizing: border-box; }
.main-content{flex:1;padding:24px;background:#f8fafc;overflow-x:hidden}
.content-wrapper{max-width:1400px;margin:0 auto}

/* ---------- Encabezado ---------- */
.page-header{
  background:linear-gradient(135deg,#10b981 0%,#059669 100%);
  color:#fff;padding:28px;border-radius:16px;margin-bottom:20px;
  box-shadow:0 10px 25px rgba(16,185,129,.18)
}
.page-title{font-size:2rem;font-weight:800;letter-spacing:-.02em;margin:0 0 6px}
.page-subtitle{opacity:.95;font-size:1.05rem;font-weight:400;margin:0}

/* ---------- Filtros ---------- */
.filters-section{
  background:#fff;padding:20px;border-radius:12px;margin-bottom:18px;
  border:1px solid #e5e7eb;box-shadow:0 4px 6px rgba(0,0,0,.05)
}
.filters-section .form-label{font-weight:600;color:#374151;margin-bottom:8px;font-size:.9rem}
.filters-section .form-select,
.filters-section .form-control{border:2px solid #e5e7eb;border-radius:10px;padding:10px 12px;font-size:.9rem}
.filters-section .form-select:focus,
.filters-section .form-control:focus{border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.12)}

/* ---------- Stats (arriba) ---------- */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.stats-card{background:#fff;padding:20px;border-radius:12px;border:1px solid #e5e7eb;box-shadow:0 4px 6px rgba(0,0,0,.05);position:relative}
.stats-card::before{content:'';position:absolute;inset:0 0 auto 0;height:3px;background:linear-gradient(90deg,#10b981,#059669)}
.stats-number{font-size:1.7rem;font-weight:800;color:#111827;margin-bottom:6px}
.stats-label{font-size:.85rem;color:#6b7280;font-weight:600}

/* ========== Vacantes por Programa (SIN cambios funcionales) ========== */
.programas-section{background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 4px 8px rgba(0,0,0,.05);overflow:hidden}
.programas-header{
  padding:16px 18px;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);
  border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;gap:12px
}
.programas-title{font-size:1.1rem;font-weight:800;color:#111827;display:flex;align-items:center;gap:10px}

.programas-table-container{position:relative;overflow:visible}
.programas-table{width:100%;border-collapse:collapse;table-layout:fixed}
.programas-table thead th:nth-child(1){width:30%}
.programas-table thead th:nth-child(2){width:14%}
.programas-table thead th:nth-child(3){width:12%}
.programas-table thead th:nth-child(4){width:12%}
.programas-table thead th:nth-child(5){width:7%}
.programas-table thead th:nth-child(6){width:10%}
.programas-table thead th:nth-child(7){width:15%}
.programas-table th{
  background:#f8fafc;padding:14px 12px;text-align:left;font-weight:800;font-size:.88rem;
  color:#1f2937;border-bottom:2px solid #e5e7eb
}
.programas-table td{
  padding:14px 12px;border-bottom:1px solid #f3f4f6;font-size:.9rem;vertical-align:middle
}
.programas-table td:nth-child(n+2), .programas-table th:nth-child(n+2){text-align:center}
.programas-table td:first-child, .programas-table th:first-child{position:sticky;left:0;background:#fff;z-index:1}
.programas-table td:first-child{font-weight:800;color:#111827;line-height:1.25;word-break:break-word;white-space:normal}
.programas-table td:first-child small{display:block;margin-top:6px;color:#059669;font-weight:600}
.chip{display:inline-block;min-width:64px;padding:6px 10px;border-radius:999px;font-size:.8rem;font-weight:800;line-height:1;text-align:center}
.chip--danger{background:#dc3545;color:#fff}
.chip--muted{background:#6b7280;color:#fff}
.chip--info{background:#2563eb;color:#fff}
.chip--outline{background:#eef2ff;color:#1d4ed8;border:1px solid #c7d2fe}
.programas-table td:last-child .chip{min-width:112px;padding:6px 10px;font-size:.8rem;white-space:nowrap}
.programas-table tr:hover{background:#f9fafb}

/* ========== Matriculados (tabla principal) ========== */
.matriculados-section{background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 4px 6px rgba(0,0,0,.05);overflow:hidden}
.matriculados-header{
  padding:16px 18px;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);
  border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;gap:12px
}
.matriculados-title{font-size:1.1rem;font-weight:800;color:#111827;display:flex;align-items:center;gap:8px}

/* --- Sticky 2 primeras columnas, sin “canalito” --- */
.matriculados-table-wrap{position:relative}
#matriculadosTable{
  width:100%;
  border-collapse:separate;        /* IMPORTANTE para sticky limpio */
  border-spacing:0;                /* sin espacios fantasmas */
  table-layout:fixed;              /* anchuras predecibles */
  --w-dni: 120px;                  /* ajusta si lo necesitas */
  --w-nombre: 280px;               /* ajusta si lo necesitas */
}
#matriculadosTable th,
#matriculadosTable td{
  padding:14px 12px;
  border-bottom:1px solid #eef2f5;
  font-size:.92rem;
  vertical-align:middle;
  background:#fff;                 /* Cubre lo que pasa por detrás */
  position:relative;               /* Para los ::after de la línea */
  white-space:nowrap;              /* Mantener en una línea */
  overflow:hidden;
  text-overflow:ellipsis;
}
#matriculadosTable thead th{
  background:#f8fafc;
  font-weight:800;
  color:#1f2937;
  top:0;
  position:sticky;                 /* header sticky vertical */
  z-index:8;
}

/* Anchuras fijas para col 1 y 2 (header + body) */
#matriculadosTable thead th:nth-child(1),
#matriculadosTable tbody td:nth-child(1){
  width:var(--w-dni);min-width:var(--w-dni);max-width:var(--w-dni);
}
#matriculadosTable thead th:nth-child(2),
#matriculadosTable tbody td:nth-child(2){
  width:var(--w-nombre);min-width:var(--w-nombre);max-width:var(--w-nombre);
}

/* Sticky horizontal – col 1 (DNI) */
#matriculadosTable thead th:nth-child(1),
#matriculadosTable tbody td:nth-child(1){
  position:sticky;left:0;z-index:10;background:#fff;
}
#matriculadosTable thead th:nth-child(1){ z-index:20 }   /* header por encima */

/* Borde derecho sólido sobrepuesto (sin “canalito”) */
#matriculadosTable thead th:nth-child(1)::after,
#matriculadosTable tbody td:nth-child(1)::after{
  content:'';position:absolute;top:-1px;bottom:-1px;right:-1px;width:1px;background:#e5e7eb;
}

/* Sticky horizontal – col 2 (Nombre Completo) */
#matriculadosTable thead th:nth-child(2),
#matriculadosTable tbody td:nth-child(2){
  position:sticky;left:var(--w-dni);z-index:11;background:#fff; /* por encima de col 1 */
}
#matriculadosTable thead th:nth-child(2){ z-index:21 }  /* header aún más arriba */
#matriculadosTable thead th:nth-child(2)::after,
#matriculadosTable tbody td:nth-child(2)::after{
  content:'';position:absolute;top:-1px;bottom:-1px;right:-1px;width:1px;background:#e5e7eb;
}

/* Alineaciones */
#matriculadosTable th:nth-child(n+3),
#matriculadosTable td:nth-child(n+3){ text-align:center }

/* Pills de estado */
.status{display:inline-block;padding:6px 12px;border-radius:999px;font-size:.78rem;font-weight:800;text-transform:uppercase}
.status.matriculado{background:linear-gradient(135deg,#10b981,#059669);color:#fff}
.status.observado{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff}
.status.inscrito{background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff}

/* Botones de header de la sección */
.main-content .btn{border-radius:10px}
.main-content .btn.btn-light{background:#fff;border:1px solid #e5e7eb}
.main-content .btn.btn-outline-primary{border:2px solid #3b82f6;color:#3b82f6}
.main-content .btn.btn-outline-primary:hover{background:#3b82f6;color:#fff}

/* Paginación */
.pagination{display:flex;justify-content:center;gap:6px;margin:18px 0 6px}
.page-link{border-radius:8px}

/* ---------- Responsive ---------- */
@media (max-width:1200px){
  .programas-table thead th:nth-child(1){width:32%}
  .programas-table thead th:nth-child(2){width:14%}
  .programas-table thead th:nth-child(3){width:12%}
  .programas-table thead th:nth-child(4){width:12%}
  .programas-table thead th:nth-child(5){width:6%}
  .programas-table thead th:nth-child(6){width:11%}
  .programas-table thead th:nth-child(7){width:13%}
  .programas-table td:last-child .chip{min-width:104px}
}
@media (max-width:992px){
  .stats-grid{grid-template-columns:repeat(2,1fr)}
  .page-title{font-size:1.7rem}
}
@media (max-width:768px){
  .main-content{padding:16px}
  /* Puedes reducir un poco las anchuras fijas en móvil */
  #matriculadosTable{ --w-dni: 108px; --w-nombre: 240px; }
}
</style>
<!-- ====== /ESTILOS ====== -->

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
            <option value="">Todos</option>
            <option value="1">Matriculado</option>
            <option value="2">Matriculado Observado</option>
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
      <div class="modal-header" style="background:linear-gradient(90deg,#22c55e 60%,#16a34a 100%);border-radius:18px 18px 0 0;">
        <h5 class="modal-title text-white fw-bold">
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
      <div class="modal-header" style="background:linear-gradient(90deg,#22c55e 60%,#16a34a 100%);border-radius:18px 18px 0 0;">
        <h5 class="modal-title text-white fw-bold">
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
      <div class="modal-header" style="background:linear-gradient(135deg,#10b981 0%,#059669 100%);border:none;padding:24px 28px;">
        <div class="d-flex align-items-center">
          <div class="me-3" style="width:48px;height:48px;border-radius:12px;background:rgba(255,255,255,.2);display:grid;place-items:center;backdrop-filter:blur(10px);">
            <i class="fas fa-columns text-white fs-5"></i>
          </div>
          <div>
            <h5 class="modal-title text-white fw-bold mb-0">Configurar Columnas</h5>
            <small class="text-white-50">Personaliza la vista de tu tabla de matriculados</small>
          </div>
        </div>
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
