<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'auditoria_accesos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/auditoria-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title mb-2" style="font-size: 2.25rem; font-weight: 700;">
                        <i class="fas fa-sign-in-alt"></i>
                        Accesos al Sistema
                    </h1>
                    <p class="page-subtitle mb-0 opacity-90" style="font-size: 1.125rem;">Registro de inicios y cierres de sesión</p>
                </div>
                <div>
                    <button class="btn btn-light" onclick="exportarDatos()">
                        <i class="fas fa-download"></i>
                        Exportar
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #6366f1, #4f46e5); border-radius: 12px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="h4 mb-1" id="statHoy">0</div>
                                <small class="opacity-75">Accesos Hoy</small>
                            </div>
                            <i class="fas fa-calendar-day fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #3b82f6, #2563eb); border-radius: 12px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="h4 mb-1" id="statSemana">0</div>
                                <small class="opacity-75">Última Semana</small>
                            </div>
                            <i class="fas fa-calendar-week fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 12px;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="h4 mb-1" id="statMes">0</div>
                                <small class="opacity-75">Último Mes</small>
                            </div>
                            <i class="fas fa-calendar-alt fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header" style="background: #343a40; color: white; padding: 20px; border-radius: 16px 16px 0 0;">
                <h3 class="mb-0">
                    <i class="fas fa-table"></i>
                    Registro de Accesos
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="accesosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>N°</th>
                                <th>Usuario</th>
                                <th>Tipo</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Dirección IP</th>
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
$(document).ready(function() {
    $('#accesosTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/auditoriaController.php',
            type: 'POST',
            data: { action: 'accesos' },
            dataSrc: function(json) { 
                calculateStats(json.data);
                return json.data || []; 
            }
        },
        columns: [
            { data: null, render: function(data, type, row, meta) { return meta.row + 1; } },
            { 
                data: 'usuario',
                render: function(data) {
                    return `<strong>${data}</strong>`;
                }
            },
            {
                data: 'tipo',
                render: function(data) {
                    const color = data === 'Acceso' ? '#28a745' : '#6c757d';
                    const icon = data === 'Acceso' ? 'fa-sign-in-alt' : 'fa-sign-out-alt';
                    return `<span class="badge" style="background: ${color};"><i class="fas ${icon}"></i> ${data}</span>`;
                }
            },
            { data: 'fecha' },
            { data: 'hora' },
            {
                data: 'ip',
                render: function(data) {
                    return data ? `<code>${data}</code>` : '-';
                }
            }
        ],
        responsive: true,
        pageLength: 25,
        order: [[3, 'desc'], [4, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
});

function calculateStats(data) {
    if (!data) return;
    
    const hoy = new Date().toISOString().split('T')[0];
    const hoyCount = data.filter(d => d.fecha === hoy).length;
    
    const semanaAtras = new Date();
    semanaAtras.setDate(semanaAtras.getDate() - 7);
    const semanaCount = data.filter(d => new Date(d.fecha) >= semanaAtras).length;
    
    const mesAtras = new Date();
    mesAtras.setMonth(mesAtras.getMonth() - 1);
    const mesCount = data.filter(d => new Date(d.fecha) >= mesAtras).length;
    
    document.getElementById('statHoy').textContent = hoyCount;
    document.getElementById('statSemana').textContent = semanaCount;
    document.getElementById('statMes').textContent = mesCount;
}

function exportarDatos() {
    alert('Función de exportación en desarrollo');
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

<link rel="stylesheet" href="../css/auditoria-premium.css">
