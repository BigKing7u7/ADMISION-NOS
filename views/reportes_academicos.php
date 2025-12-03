<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

// Obtener datos para los reportes
try {
    // Totales
    $total_programas = $dbh->query("SELECT COUNT(*) FROM programa")->fetchColumn();
    $programas_activos = $dbh->query("SELECT COUNT(*) FROM programa WHERE activo = 1")->fetchColumn();
    $total_modalidades = $dbh->query("SELECT COUNT(*) FROM modalidad")->fetchColumn();
    $modalidades_activas = $dbh->query("SELECT COUNT(*) FROM modalidad WHERE activo = 1")->fetchColumn();
    $total_periodos = $dbh->query("SELECT COUNT(*) FROM proceso_admision")->fetchColumn();
    $periodos_activos = $dbh->query("SELECT COUNT(*) FROM proceso_admision WHERE estado = 1")->fetchColumn();
    $total_exonerados = $dbh->query("SELECT COUNT(*) FROM tipo_exoneracion")->fetchColumn();
    
    // Datos detallados con alias para mantener compatibilidad con la vista
    $programas = $dbh->query("SELECT nombre_programa as nombre, activo as estado FROM programa ORDER BY nombre_programa")->fetchAll(PDO::FETCH_ASSOC);
    $modalidades = $dbh->query("SELECT nombre, activo as estado FROM modalidad ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
    $programas = []; $modalidades = [];
    $total_programas = $programas_activos = $total_modalidades = $modalidades_activas = 0;
    $total_periodos = $periodos_activos = $total_exonerados = 0;
}

$activePage = 'reportes_academicos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- Estilos Estándar -->
<link rel="stylesheet" href="../css/reportes-standard.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header Standard -->
        <div class="page-header-standard theme-orange">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-graduation-cap"></i> 
                        Reportes Académicos
                    </h1>
                    <p class="page-subtitle">Análisis y estadísticas de datos académicos</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn-export" onclick="exportarReporteCompletoPDF()" title="Generar Reporte Completo PDF">
                        <i class="fas fa-file-pdf"></i>
                        <span class="d-none d-sm-inline">Reporte General PDF</span>
                    </button>
                    <button class="btn-export" onclick="exportarExcel()" title="Exportar Datos Excel">
                        <i class="fas fa-file-excel"></i>
                        <span class="d-none d-sm-inline">Exportar Excel</span>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Cards de Estadísticas -->
        <div class="stats-grid-standard" id="statsSection">
            <div class="stats-card-standard">
                <div class="stats-number"><?php echo $total_programas; ?></div>
                <div class="stats-label">Total Programas</div>
                <div class="stats-subtitle"><?php echo $programas_activos; ?> activos</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number"><?php echo $total_modalidades; ?></div>
                <div class="stats-label">Total Modalidades</div>
                <div class="stats-subtitle"><?php echo $modalidades_activas; ?> activas</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number"><?php echo $total_periodos; ?></div>
                <div class="stats-label">Total Períodos</div>
                <div class="stats-subtitle"><?php echo $periodos_activos; ?> activos</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number"><?php echo $total_exonerados; ?></div>
                <div class="stats-label">Tipos Exonerados</div>
                <div class="stats-subtitle">Disponibles</div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card-standard theme-orange">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-chart-pie"></i> Estado de Programas
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('programas', 'Estado_Programas')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="programasChart" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card-standard theme-blue">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-chart-bar"></i> Estado de Modalidades
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('modalidades', 'Estado_Modalidades')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="modalidadesChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tablas -->
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card-standard">
                    <div class="card-header-standard">
                        <h3 class="card-title-standard">
                            <i class="fas fa-list"></i> Lista de Programas
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="programasTable">
                                <thead>
                                    <tr>
                                        <th>Programa</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($programas as $p): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                                        <td>
                                            <?php if ($p['estado'] == 1): ?>
                                                <span class="badge bg-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card-standard">
                    <div class="card-header-standard">
                        <h3 class="card-title-standard">
                            <i class="fas fa-list"></i> Lista de Modalidades
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="modalidadesTable">
                                <thead>
                                    <tr>
                                        <th>Modalidad</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($modalidades as $m): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($m['nombre']); ?></td>
                                        <td>
                                            <?php if ($m['estado'] == 1): ?>
                                                <span class="badge bg-success">Activa</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactiva</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Chart.js necesario para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Almacén global de gráficos
let charts = {};

// Datos para gráficos
const programasData = {
    activos: <?php echo $programas_activos; ?>,
    inactivos: <?php echo $total_programas - $programas_activos; ?>
};
const modalidadesData = {
    activas: <?php echo $modalidades_activas; ?>,
    inactivas: <?php echo $total_modalidades - $modalidades_activas; ?>
};

// Inicializar Gráficos
document.addEventListener('DOMContentLoaded', function() {
    // Pie Chart Programas
    charts.programas = new Chart(document.getElementById('programasChart'), {
        type: 'pie',
        data: {
            labels: ['Activos', 'Inactivos'],
            datasets: [{
                data: [programasData.activos, programasData.inactivos],
                backgroundColor: ['#10b981', '#6b7280'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // Bar Chart Modalidades
    charts.modalidades = new Chart(document.getElementById('modalidadesChart'), {
        type: 'bar',
        data: {
            labels: ['Activas', 'Inactivas'],
            datasets: [{
                label: 'Modalidades',
                data: [modalidadesData.activas, modalidadesData.inactivas],
                backgroundColor: ['#3b82f6', '#6b7280'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    // Inicializar DataTables
    $('#programasTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 5,
        lengthMenu: [[5, 10, 25], [5, 10, 25]],
        dom: 'tp'
    });
    
    $('#modalidadesTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 5,
        lengthMenu: [[5, 10, 25], [5, 10, 25]],
        dom: 'tp'
    });
});

// Función para descargar gráfico individual
function exportChart(chartId, fileName) {
    if (charts[chartId]) {
        const url = charts[chartId].toBase64Image();
        const link = document.createElement('a');
        link.download = `${fileName}.png`;
        link.href = url;
        link.click();
    }
}

// Función para exportar Excel (Datos Tabulares)
function exportarExcel() {
    const data = <?php echo json_encode($programas); ?>;
    const exportData = data.map(p => ({
        'Programa': p.nombre,
        'Estado': p.estado == 1 ? 'Activo' : 'Inactivo'
    }));

    exportarExcelProfesional(exportData, {
        titulo: 'REPORTE DE PROGRAMAS ACADÉMICOS',
        subtitulo: 'Listado completo de programas y su estado',
        nombreArchivo: 'Reporte_Programas',
        colorTema: 'orange',
        columnas: [{ wch: 50 }, { wch: 15 }]
    });
}

// Función para generar Reporte General Completo PDF
async function exportarReporteCompletoPDF() {
    Swal.fire({
        title: 'Generando Reporte...',
        html: 'Por favor espera mientras se crea el PDF completo.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');
        const pageWidth = doc.internal.pageSize.width;
        let yOffset = 20;

        // --- PORTADA / ENCABEZADO ---
        doc.setFontSize(22);
        doc.setTextColor(249, 115, 22); // Orange main
        doc.text('REPORTE ACADÉMICO GENERAL', pageWidth / 2, yOffset, { align: 'center' });
        
        yOffset += 10;
        doc.setFontSize(10);
        doc.setTextColor(100);
        doc.text(`Generado: ${new Date().toLocaleString('es-ES')}`, pageWidth / 2, yOffset, { align: 'center' });
        
        yOffset += 15;

        // --- SECCIÓN DE ESTADÍSTICAS (Captura de pantalla) ---
        const statsSection = document.getElementById('statsSection');
        if (statsSection) {
            const canvas = await html2canvas(statsSection, { scale: 2, backgroundColor: '#ffffff' });
            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 170;
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            
            doc.addImage(imgData, 'PNG', (pageWidth - imgWidth) / 2, yOffset, imgWidth, imgHeight);
            yOffset += imgHeight + 15;
        }

        // --- GRÁFICOS ---
        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Análisis Gráfico', 14, yOffset);
        yOffset += 10;

        // Gráfico Programas
        if (charts.programas) {
            const imgData = charts.programas.toBase64Image();
            doc.addImage(imgData, 'PNG', 20, yOffset, 80, 60);
            doc.setFontSize(10);
            doc.text('Estado de Programas', 60, yOffset + 65, { align: 'center' });
        }

        // Gráfico Modalidades
        if (charts.modalidades) {
            const imgData = charts.modalidades.toBase64Image();
            doc.addImage(imgData, 'PNG', 110, yOffset, 80, 60);
            doc.text('Estado de Modalidades', 150, yOffset + 65, { align: 'center' });
        }

        yOffset += 80;

        // --- TABLAS DE DATOS ---
        // Nueva página para tablas si falta espacio
        if (yOffset > 200) {
            doc.addPage();
            yOffset = 20;
        }

        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Detalle de Programas', 14, yOffset);
        yOffset += 5;

        const programas = <?php echo json_encode($programas); ?>;
        const programasBody = programas.map(p => [p.nombre, p.estado == 1 ? 'Activo' : 'Inactivo']);

        doc.autoTable({
            head: [['Programa', 'Estado']],
            body: programasBody,
            startY: yOffset,
            theme: 'grid',
            headStyles: { fillColor: [249, 115, 22] }, // Orange
            margin: { left: 14, right: 14 }
        });

        yOffset = doc.lastAutoTable.finalY + 15;

        // Tabla Modalidades
        doc.text('Detalle de Modalidades', 14, yOffset);
        yOffset += 5;

        const modalidades = <?php echo json_encode($modalidades); ?>;
        const modalidadesBody = modalidades.map(m => [m.nombre, m.estado == 1 ? 'Activa' : 'Inactiva']);

        doc.autoTable({
            head: [['Modalidad', 'Estado']],
            body: modalidadesBody,
            startY: yOffset,
            theme: 'grid',
            headStyles: { fillColor: [59, 130, 246] }, // Blue
            margin: { left: 14, right: 14 }
        });

        // --- PIE DE PÁGINA ---
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Página ${i} de ${pageCount} - Sistema de Admisión NOS`, pageWidth / 2, doc.internal.pageSize.height - 10, { align: 'center' });
        }

        doc.save(`Reporte_Academico_General_${new Date().toISOString().split('T')[0]}.pdf`);

        Swal.fire({
            icon: 'success',
            title: '¡Reporte Generado!',
            text: 'El reporte completo se ha descargado correctamente.',
            timer: 3000,
            showConfirmButton: false
        });

    } catch (error) {
        console.error('Error generando reporte:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo generar el reporte PDF. Verifica la consola para más detalles.'
        });
    }
}
</script>

<?php include '../templates/footer.php'; ?>