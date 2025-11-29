<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'auditoria_actividad';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/auditoria-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title mb-2" style="font-size: 2.25rem; font-weight: 700;">
                        <i class="fas fa-user-clock"></i>
                        Actividad de Usuarios
                    </h1>
                    <p class="page-subtitle mb-0 opacity-90" style="font-size: 1.125rem;">Eventos recientes del sistema (últimos 7 días)</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="exportarDatos()">
                        <i class="fas fa-download"></i>
                        Exportar
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card shadow-sm mb-4" style="border: none; border-radius: 16px;">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Buscar</label>
                        <input type="text" class="form-control form-control-sm" id="buscarInput" placeholder="Usuario, acción, detalle...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Acción</label>
                        <select class="form-select form-select-sm" id="filtroAccion">
                            <option value="">Todas</option>
                            <option value="INSERT">INSERT</option>
                            <option value="UPDATE">UPDATE</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header" style="background: #343a40; color: white; padding: 20px; border-radius: 16px 16px 0 0;">
                <h3 class="mb-0">
                    <i class="fas fa-stream"></i>
                    Actividad Reciente
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="actividadTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Detalle</th>
                                <th>Fecha/Hora</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
let table;

$(document).ready(function() {
    $('#actividadTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/auditoriaController.php',
            type: 'POST',
            data: { action: 'actividad' },
            dataSrc: function(json) { 
                return json.data || []; 
            }
        },
        columns: [
            { 
                data: 'usuario',
                render: function(data) {
                    return `<strong>${data}</strong>`;
                }
            },
            {
                data: 'accion',
                render: function(data) {
                    const colors = {
                        'INSERT': '#28a745',
                        'UPDATE': '#ffc107',
                        'DELETE': '#dc3545'
                    };
                    const color = colors[data] || '#6c757d';
                    return `<span class="badge" style="background: ${color};">${data}</span>`;
                }
            },
            {
                data: 'detalle',
                render: function(data) {
                    return `<small>${data}</small>`;
                }
            },
            { 
                data: 'fecha',
                render: function(data) {
                    return `<small>${data}</small>`;
                }
            },
            {
                data: 'ip',
                render: function(data) {
                    return data ? `<code>${data}</code>` : '-';
<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'auditoria_actividad';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/auditoria-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title mb-2" style="font-size: 2.25rem; font-weight: 700;">
                        <i class="fas fa-user-clock"></i>
                        Actividad de Usuarios
                    </h1>
                    <p class="page-subtitle mb-0 opacity-90" style="font-size: 1.125rem;">Eventos recientes del sistema (últimos 7 días)</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="exportarDatos()">
                        <i class="fas fa-download"></i>
                        Exportar
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card shadow-sm mb-4" style="border: none; border-radius: 16px;">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Buscar</label>
                        <input type="text" class="form-control form-control-sm" id="buscarInput" placeholder="Usuario, acción, detalle...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Acción</label>
                        <select class="form-select form-select-sm" id="filtroAccion">
                            <option value="">Todas</option>
                            <option value="INSERT">INSERT</option>
                            <option value="UPDATE">UPDATE</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header" style="background: #343a40; color: white; padding: 20px; border-radius: 16px 16px 0 0;">
                <h3 class="mb-0">
                    <i class="fas fa-stream"></i>
                    Actividad Reciente
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="actividadTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Detalle</th>
                                <th>Fecha/Hora</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
let table;

$(document).ready(function() {
    $('#actividadTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/auditoriaController.php',
            type: 'POST',
            data: { action: 'actividad' },
            dataSrc: function(json) { 
                return json.data || []; 
            }
        },
        columns: [
            { 
                data: 'usuario',
                render: function(data) {
                    return `<strong>${data}</strong>`;
                }
            },
            {
                data: 'accion',
                render: function(data) {
                    const colors = {
                        'INSERT': '#28a745',
                        'UPDATE': '#ffc107',
                        'DELETE': '#dc3545'
                    };
                    const color = colors[data] || '#6c757d';
                    return `<span class="badge" style="background: ${color};">${data}</span>`;
                }
            },
            {
                data: 'detalle',
                render: function(data) {
                    return `<small>${data}</small>`;
                }
            },
            { 
                data: 'fecha',
                render: function(data) {
                    return `<small>${data}</small>`;
                }
            },
            {
                data: 'ip',
                render: function(data) {
                    return data ? `<code>${data}</code>` : '-';
                }
            }
        ],
        responsive: true,
        pageLength: 50,
        order: [[3, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f><rtip'
    });
    
    table = $('#actividadTable').DataTable();
});

function aplicarFiltros() {
    const busqueda = $('#buscarInput').val();
    const accion = $('#filtroAccion').val();
    
    table.column(0).search(busqueda);
    table.column(1).search(accion);
    table.draw();
}

$('#buscarInput').on('keyup', function() {
    table.search(this.value).draw();
});

function exportarDatos() {
    ExportUtils.toExcel('actividadTable', 'actividad-usuarios');
}
</script>

<style>
.page-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.card {
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-2px);
}

.table th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.875rem;
}
</style>

<?php include '../templates/footer.php'; ?>
