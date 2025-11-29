<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'auditoria_cambios';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/auditoria-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Header -->
        <div class="page-header-advanced" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; padding: 48px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(220, 38, 38, 0.4); position: relative; overflow: hidden;">
            <div class="position-absolute top-0 end-0 opacity-25" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%); transform: translate(30%, -30%);"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-wrapper" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
                            <i class="fas fa-history fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1" style="font-size: 2.5rem; font-weight: 800;">Cambios en Registros</h1>
                            <p class="mb-0 opacity-90" style="font-size: 1.15rem;">Bitácora completa de modificaciones del sistema</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <button class="btn btn-light btn-lg" onclick="exportarExcel()">
                        <i class="fas fa-file-excel"></i>
                        Exportar
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card shadow-sm mb-4" style="border: none; border-radius: 16px;">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tabla</label>
                        <select class="form-select form-select-sm" id="filtroTabla">
                            <option value="">Todas</option>
                            <option value="inscripcion">Inscripción</option>
                            <option value="postulante">Postulante</option>
                            <option value="programa">Programa</option>
                            <option value="modalidad">Modalidad</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Usuario</label>
                        <input type="text" class="form-control form-control-sm" id="filtroUsuario" placeholder="Nombre de usuario">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Desde</label>
                        <input type="date" class="form-control form-control-sm" id="filtroFechaInicio">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Hasta</label>
                        <input type="date" class="form-control form-control-sm" id="filtroFechaFin">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header" style="background: #343a40; color: white; border-radius: 16px 16px 0 0; padding: 20px;">
                <h3 class="mb-0">
                    <i class="fas fa-table"></i>
                    Historial de Cambios
                </h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="cambiosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha/Hora</th>
                                <th>Usuario</th>
                                <th>Tabla</th>
                                <th>ID Registro</th>
                                <th>Acción</th>
                                <th>Campo</th>
                                <th>Valor Anterior</th>
                                <th>Valor Nuevo</th>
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
    cargarDatos();
});

function cargarDatos() {
    table = $('#cambiosTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/auditoriaController.php',
            type: 'POST',
            data: { action: 'cambios' },
            dataSrc: function(json) { return json.data || []; }
        },
        columns: [
            { data: 'fecha_hora' },
            { data: 'usuario' },
            { 
                data: 'tabla',
                render: function(data) {
                    return `<span class="badge bg-secondary">${data}</span>`;
                }
            },
            { data: 'registro_id' },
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
                data: 'campo',
                render: function(data) {
                    return `<code>${data}</code>`;
                }
            },
            {
                data: 'valor_anterior',
                render: function(data) {
                    return data ? `<span class="text-muted">${data.substring(0, 30)}${data.length > 30 ? '...' : ''}</span>` : '-';
                }
            },
            {
                data: 'valor_nuevo',
                render: function(data) {
                    return data ? `<span class="text-success fw-bold">${data.substring(0, 30)}${data.length > 30 ? '...' : ''}</span>` : '-';
                }
            },
            {
                data: 'ip_address',
                render: function(data) {
                    return data ? `<small>${data}</small>` : '-';
                }
            }
        ],
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
}

function aplicarFiltros() {
    const filtros = {
        action: 'cambios',
        tabla: $('#filtroTabla').val(),
        usuario: $('#filtroUsuario').val(),
        fecha_inicio: $('#filtroFechaInicio').val(),
        fecha_fin: $('#filtroFechaFin').val()
    };
    
    table.ajax.url('../controllers/auditoriaController.php').load(function() {
        table.ajax.data(filtros);
        table.ajax.reload();
    });
}

function exportarExcel() {
    alert('Función de exportación en desarrollo');
}
</script>

<style>
.page-header-advanced {
    position: relative;
}

.icon-wrapper {
    backdrop-filter: blur(10px);
}

.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.table th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.875rem;
    letter-spacing: 0.5px;
}

.table td {
    font-size: 0.875rem;
}

code {
    background: #f8f9fa;
    padding: 2px 6px;
    border-radius: 4px;
    color: #e83e8c;
}

@media (max-width: 768px) {
    .page-header-advanced h1 {
        font-size: 1.75rem !important;
    }
}
</style>

<?php include '../templates/footer.php'; ?>

<link rel="stylesheet" href="../css/auditoria-premium.css">
