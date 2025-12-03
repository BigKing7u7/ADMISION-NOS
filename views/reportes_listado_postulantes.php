<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));

$activePage = 'reportes_listado_postulantes';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- Estilos Estándar -->
<link rel="stylesheet" href="../css/reportes-standard.css">
<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header Standard -->
        <div class="page-header-standard theme-orange">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-file-alt"></i>
                        Listado de Postulantes
                    </h1>
                    <p class="page-subtitle">Padrón completo de postulantes inscritos en el sistema</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-export" onclick="exportarExcel()" title="Exportar a Excel">
                        <i class="fas fa-file-excel"></i>
                        <span class="d-none d-sm-inline">Exportar Excel</span>
                    </button>
                    <button class="btn-export" onclick="window.print()" title="Imprimir">
                        <i class="fas fa-print"></i>
                        <span class="d-none d-sm-inline">Imprimir</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Buscar</label>
                        <input type="text" class="form-control form-control-sm" id="buscarInput" placeholder="DNI, nombre...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Estado</label>
                        <select class="form-select form-select-sm" id="filterEstado">
                            <option value="">Todos</option>
                            <option value="INSCRITO">Inscrito</option>
                            <option value="MATRICULADO">Matriculado</option>
                            <option value="OBSERVADO">Observado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Programa</label>
                        <select class="form-select form-select-sm" id="filterPrograma">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Acción</label>
                        <button class="btn btn-primary btn-sm w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-table"></i>
                    Postulantes
                </h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="postulantesTable">
                        <thead class="table-dark">
                            <tr>
                                <th>N°</th>
                                <th>DNI</th>
                                <th>Apellidos y Nombres</th>
                                <th>Programa</th>
                                <th>Modalidad</th>
                                <th>Estado</th>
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

<!-- Biblioteca SheetJS para exportar a Excel -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<!-- Utilidades de Exportación -->
<script src="../js/export-utils.js"></script>

<script>
let table;

$(document).ready(function() {
    // Cargar programas para filtro
    loadProgramas();
    
    // Inicializar DataTable
    table = $('#postulantesTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/reportesController.php',
            type: 'POST',
            data: { action: 'listado_postulantes' },
            dataSrc: function(json) { 
                return json.data || []; 
            }
        },
        columns: [
            { data: null, render: function(data, type, row, meta) { return meta.row + 1; } },
            { data: 'dni' },
            { data: 'nombre' },
            { data: 'programa' },
            { data: 'modalidad' },
            { 
                data: 'estado',
                render: function(data) {
                    let color = '#007bff';
                    if (data === 'MATRICULADO') color = '#28a745';
                    if (data === 'OBSERVADO') color = '#ffc107';
                    return `<span class="badge" style="background-color: ${color};">${data}</span>`;
                }
            }
        ],
        responsive: true,
        pageLength: 25,
        order: [[2, 'asc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
});

async function loadProgramas() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_programa'
        });
        const json = await res.json();
        const select = document.getElementById('filterPrograma');
        
        json.data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.programa;
            option.textContent = item.programa;
            select.appendChild(option);
        });
    } catch (error) {
        console.error('Error loading programas:', error);
    }
}

function aplicarFiltros() {
    const busqueda = $('#buscarInput').val();
    const estado = $('#filterEstado').val();
    const programa = $('#filterPrograma').val();
    
    // Aplicar filtros en DataTable
    table.column(2).search(busqueda); // Columna de nombre
    table.column(5).search(estado);   // Columna de estado
    table.column(3).search(programa); // Columna de programa
    table.draw();
}

function exportarExcel() {
    if (!table) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'La tabla no está inicializada' });
        return;
    }
    
    // Obtener datos filtrados
    const data = table.rows({ search: 'applied' }).data().toArray();
    
    if (data.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Sin datos', text: 'No hay datos para exportar' });
        return;
    }
    
    // Preparar datos para exportación
    const exportData = data.map((row, index) => ({
        'N°': index + 1,
        'DNI': row.dni || '',
        'Apellidos y Nombres': row.nombre || '',
        'Programa': row.programa || '',
        'Modalidad': row.modalidad || '',
        'Estado': row.estado || ''
    }));

    // Configuración de exportación
    const config = {
        titulo: 'LISTADO DE POSTULANTES - SISTEMA DE ADMISIÓN NOS',
        subtitulo: `Total de registros: ${data.length}`,
        nombreArchivo: 'Listado_Postulantes',
        colorTema: 'orange',
        columnas: [
            { wch: 6 },  // N°
            { wch: 12 }, // DNI
            { wch: 40 }, // Nombres
            { wch: 35 }, // Programa
            { wch: 25 }, // Modalidad
            { wch: 15 }  // Estado
        ]
    };

    // Llamar a función estándar
    exportarExcelProfesional(exportData, config);
}

$('#buscarInput').on('keyup', function() {
    table.search(this.value).draw();
});
</script>

<style>
.page-header {
    color: white;
    padding: 32px;
    border-radius: 16px;
    margin-bottom: 32px;
    box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3);
}

.page-title {
    font-size: 2.25rem;
    font-weight: 700;
    margin: 0;
}

.page-subtitle {
    opacity: 0.9;
    margin-top: 8px;
}

.btn-light {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.2);
    color: white;
    backdrop-filter: blur(10px);
}

.btn-light:hover {
    background: rgba(255, 255, 255, 0.25);
    color: white;
}

.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border-radius: 12px;
}

.card-header {
    background: #343a40;
    color: white;
    border-radius: 12px 12px 0 0;
    padding: 16px 24px;
}

.table th {
    white-space: nowrap;
}

@media print {
    .page-header, .card:first-child, .btn, .sidebar { display: none; }
    .main-content { margin: 0 !important; }
}
</style>

<?php include '../templates/footer.php'; ?>
