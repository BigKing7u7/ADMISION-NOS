<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

$activePage = 'reportes_centro';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- Estilos Estándar -->
<link rel="stylesheet" href="../css/reportes-standard.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header Standard (Tema Morado) -->
        <div class="page-header-standard theme-purple">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-chart-line"></i> 
                        Centro de Reportes
                    </h1>
                    <p class="page-subtitle">Análisis estadístico integral del sistema de admisión</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button class="btn-export" onclick="exportarReporteCompletoPDF()" title="Generar Reporte Completo PDF">
                        <i class="fas fa-file-pdf"></i>
                        <span class="d-none d-sm-inline">Reporte General PDF</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid-standard" id="statsSection">
            <div class="stats-card-standard">
                <div class="stats-number" id="statPostulantes">0</div>
                <div class="stats-label">Total Postulantes</div>
                <div class="stats-subtitle">Registrados en sistema</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="statInscripciones">0</div>
                <div class="stats-label">Inscripciones</div>
                <div class="stats-subtitle">Procesos activos</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="statMatriculados">0</div>
                <div class="stats-label">Matriculados</div>
                <div class="stats-subtitle">Alumnos oficiales</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="statProgramas">0</div>
                <div class="stats-label">Programas</div>
                <div class="stats-subtitle">Oferta académica</div>
            </div>
        </div>

        <!-- Gráficos Principales -->
        <div class="row g-4 mb-4">
            <!-- Estado de Inscripciones -->
            <div class="col-lg-6">
                <div class="card-standard theme-purple h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-tags"></i> Estado de Inscripciones
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('estado', 'Estado_Inscripciones')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartEstado"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Distribución por Género -->
            <div class="col-lg-6">
                <div class="card-standard theme-blue h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-venus-mars"></i> Distribución por Género
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('genero', 'Distribucion_Genero')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartGenero"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tipos de Exoneración -->
            <div class="col-lg-6">
                <div class="card-standard theme-orange h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-medal"></i> Tipos de Exoneración
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('exonerados', 'Tipos_Exoneracion')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartExonerados"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estado de Documentos -->
            <div class="col-lg-6">
                <div class="card-standard theme-green h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-file-alt"></i> Estado de Documentos
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('documentos', 'Estado_Documentos')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartDocumentos"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="row">
            <div class="col-12">
                <div class="card-standard">
                    <div class="card-header-standard">
                        <h3 class="card-title-standard">
                            <i class="fas fa-bolt text-warning"></i> Accesos Rápidos
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="reportes_listado_postulantes.php" class="text-decoration-none">
                                    <div class="p-3 border rounded hover-bg-light transition-all">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-primary bg-opacity-10 p-3 rounded text-primary">
                                                <i class="fas fa-file-alt fa-lg"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold">Listado de Postulantes</h6>
                                                <small class="text-muted">Padrón completo</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_programa.php" class="text-decoration-none">
                                    <div class="p-3 border rounded hover-bg-light transition-all">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-info bg-opacity-10 p-3 rounded text-info">
                                                <i class="fas fa-chart-bar fa-lg"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold">Por Programa</h6>
                                                <small class="text-muted">Análisis detallado</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_modalidad.php" class="text-decoration-none">
                                    <div class="p-3 border rounded hover-bg-light transition-all">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-success bg-opacity-10 p-3 rounded text-success">
                                                <i class="fas fa-chart-pie fa-lg"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold">Por Modalidad</h6>
                                                <small class="text-muted">Comparativas</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
let charts = {};

// Mapeo de estadísticas
const statsMapping = {
    statPostulantes: 'Postulantes',
    statInscripciones: 'Inscripciones',
    statMatriculados: 'Matriculados',
    statProgramas: 'Programas'
};

async function loadAllData() {
    Swal.fire({
        title: 'Cargando dashboard...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        await Promise.all([
            loadEstados(),
            loadGeneros(),
            loadExonerados(),
            loadDocumentos(),
            loadEstadisticas()
        ]);
        Swal.close();
    } catch (error) {
        console.error('Error general:', error);
        Swal.fire('Error', 'Hubo un problema cargando algunos datos', 'error');
    }
}

async function loadEstados() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_estado'
        });
        const json = await res.json();
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartEstado');
            charts.estado = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: json.data.map(d => d.estado),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: ['#8b5cf6', '#a78bfa', '#c4b5fd', '#ddd6fe'], // Purple shades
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
        }
    } catch (e) { console.error(e); }
}

async function loadGeneros() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_genero'
        });
        const json = await res.json();
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartGenero');
            charts.genero = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: json.data.map(d => d.genero),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: ['#ec4899', '#3b82f6'], // Pink & Blue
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
        }
    } catch (e) { console.error(e); }
}

async function loadExonerados() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=exonerados_por_tipo'
        });
        const json = await res.json();
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartExonerados');
            charts.exonerados = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: json.data.map(d => d.tipo_exoneracion),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: '#f97316', // Orange
                        borderRadius: 4
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { 
                        y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    } catch (e) { console.error(e); }
}

async function loadDocumentos() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=documentos_estado'
        });
        const json = await res.json();
        if (json.data && json.data.length > 0) {
            const colores = { 'Aprobado': '#22c55e', 'Rechazado': '#ef4444', 'Pendiente': '#eab308', 'Observado': '#f97316' };
            const ctx = document.getElementById('chartDocumentos');
            charts.documentos = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: json.data.map(d => d.estado),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: json.data.map(d => colores[d.estado] || '#6b7280'),
                        borderRadius: 4
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { 
                        y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    } catch (e) { console.error(e); }
}

async function loadEstadisticas() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=estadisticas_generales'
        });
        const json = await res.json();
        if (json.data) {
            Object.keys(statsMapping).forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    const key = statsMapping[id];
                    const value = json.data[key] || json.data[key.toLowerCase()] || 0;
                    animateValue(element, 0, value, 1000);
                }
            });
        }
    } catch (e) { console.error(e); }
}

function animateValue(obj, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        obj.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// --- EXPORTACIÓN ---

function exportChart(chartId, fileName) {
    if (charts[chartId]) {
        const url = charts[chartId].toBase64Image();
        const link = document.createElement('a');
        link.download = `${fileName}.png`;
        link.href = url;
        link.click();
    }
}

async function exportarReporteCompletoPDF() {
    Swal.fire({
        title: 'Generando PDF...',
        html: 'Procesando múltiples gráficos.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');
        const pageWidth = doc.internal.pageSize.width;
        let yOffset = 20;

        // Encabezado
        doc.setFontSize(20);
        doc.setTextColor(139, 92, 246); // Purple-500
        doc.text('CENTRO DE REPORTES', pageWidth / 2, yOffset, { align: 'center' });
        
        yOffset += 10;
        doc.setFontSize(10);
        doc.setTextColor(100);
        doc.text(`Generado: ${new Date().toLocaleString('es-ES')}`, pageWidth / 2, yOffset, { align: 'center' });
        yOffset += 15;

        // Stats
        const statsSection = document.getElementById('statsSection');
        if (statsSection) {
            const canvas = await html2canvas(statsSection, { scale: 2, backgroundColor: '#ffffff' });
            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 170;
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            doc.addImage(imgData, 'PNG', (pageWidth - imgWidth) / 2, yOffset, imgWidth, imgHeight);
            yOffset += imgHeight + 15;
        }

        // Gráficos (2 por fila en PDF)
        const chartKeys = ['estado', 'genero', 'exonerados', 'documentos'];
        const titles = ['Estado Inscripciones', 'Género', 'Exoneraciones', 'Documentos'];
        
        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Resumen Gráfico', 14, yOffset);
        yOffset += 10;

        let xPos = 14;
        const chartWidth = 85;
        const chartHeight = 60;

        for (let i = 0; i < chartKeys.length; i++) {
            if (charts[chartKeys[i]]) {
                // Nueva página si no cabe
                if (yOffset + chartHeight > 270) {
                    doc.addPage();
                    yOffset = 20;
                }

                const imgData = charts[chartKeys[i]].toBase64Image();
                doc.addImage(imgData, 'PNG', xPos, yOffset, chartWidth, chartHeight);
                
                doc.setFontSize(10);
                doc.text(titles[i], xPos + (chartWidth/2), yOffset + chartHeight + 5, { align: 'center' });

                // Alternar posición X
                if (xPos === 14) {
                    xPos = 110; // Mover a la derecha
                } else {
                    xPos = 14; // Volver a la izquierda
                    yOffset += chartHeight + 15; // Bajar línea
                }
            }
        }

        // Pie de página
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Página ${i} de ${pageCount} - Sistema de Admisión NOS`, pageWidth / 2, doc.internal.pageSize.height - 10, { align: 'center' });
        }

        doc.save(`Reporte_Centro_${new Date().toISOString().split('T')[0]}.pdf`);
        
        Swal.fire({
            icon: 'success',
            title: '¡Reporte Listo!',
            timer: 2000,
            showConfirmButton: false
        });

    } catch (error) {
        console.error('Error PDF:', error);
        Swal.fire('Error', 'No se pudo generar el PDF', 'error');
    }
}

document.addEventListener('DOMContentLoaded', loadAllData);
</script>

<style>
/* Estilos adicionales para los accesos rápidos en Dark Mode */
[data-theme="dark"] .hover-bg-light:hover {
    background-color: rgba(255, 255, 255, 0.05) !important;
}
[data-theme="dark"] .text-dark {
    color: var(--text) !important;
}
</style>

<?php include '../templates/footer.php'; ?>
