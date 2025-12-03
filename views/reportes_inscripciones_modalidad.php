<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

$activePage = 'reportes_inscripciones_modalidad';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- Estilos Estándar -->
<link rel="stylesheet" href="../css/reportes-standard.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header Standard -->
        <div class="page-header-standard theme-green">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-chart-pie"></i> 
                        Inscripciones por Modalidad
                    </h1>
                    <p class="page-subtitle">Comparativa y distribución de inscripciones por modalidad</p>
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

        <!-- Stats Grid -->
        <div class="stats-grid-standard" id="statsSection">
            <div class="stats-card-standard">
                <div class="stats-number" id="totalInscripciones">0</div>
                <div class="stats-label">Total Inscripciones</div>
                <div class="stats-subtitle">Registros activos</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="totalModalidades">0</div>
                <div class="stats-label">Modalidades Activas</div>
                <div class="stats-subtitle">Con inscripciones</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="modalidadTop">--</div>
                <div class="stats-label">Modalidad Principal</div>
                <div class="stats-subtitle">Mayor afluencia</div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <!-- Gráfico Circular -->
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="card-standard theme-green h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-chart-pie"></i> Distribución Porcentual
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('pie', 'Distribucion_Modalidades')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartPie"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gráfico de Barras -->
            <div class="col-lg-6">
                <div class="card-standard theme-blue h-100">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-chart-bar"></i> Comparativa Absoluta
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('bar', 'Comparativa_Modalidades')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 300px;">
                            <canvas id="chartBar"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <div class="row">
            <div class="col-12">
                <div class="card-standard">
                    <div class="card-header-standard">
                        <h3 class="card-title-standard">
                            <i class="fas fa-list"></i> Detalle por Modalidad
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="detalleTable">
                                <thead>
                                    <tr>
                                        <th>Modalidad</th>
                                        <th class="text-center">Inscripciones</th>
                                        <th class="text-center">Porcentaje</th>
                                        <th>Barra de Distribución</th>
                                    </tr>
                                </thead>
                                <tbody id="detalleTableBody">
                                    <!-- Se llena vía JS -->
                                </tbody>
                            </table>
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
let reportData = []; // Para almacenar los datos cargados

async function loadData() {
    Swal.fire({
        title: 'Cargando datos...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_modalidad'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (!json.data || json.data.length === 0) {
            Swal.fire('Info', 'No hay datos de inscripciones disponibles', 'info');
            return;
        }
        
        reportData = json.data;
        processData(reportData);
        Swal.close();
        
    } catch (error) {
        console.error('Error:', error);
        Swal.fire('Error', 'No se pudieron cargar los datos', 'error');
    }
}

function processData(data) {
    // Ordenar por total descendente
    data.sort((a, b) => b.total - a.total);

    const labels = data.map(i => i.modalidad);
    const values = data.map(i => parseInt(i.total || 0));
    const total = values.reduce((a, b) => a + b, 0);
    
    // Actualizar Stats
    animateValue(document.getElementById('totalInscripciones'), 0, total, 1000);
    animateValue(document.getElementById('totalModalidades'), 0, labels.length, 1000);
    
    if (data.length > 0) {
        document.getElementById('modalidadTop').textContent = data[0].modalidad;
        // Ajustar tamaño de fuente si es muy largo
        if (data[0].modalidad.length > 15) {
            document.getElementById('modalidadTop').style.fontSize = '1.5rem';
        }
    }

    // Colores
    const colors = [
        '#22c55e', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899', 
        '#14b8a6', '#6366f1', '#ef4444', '#84cc16', '#06b6d4'
    ];
    const bgColors = colors.slice(0, labels.length);

    // Gráfico Pie
    const ctxPie = document.getElementById('chartPie').getContext('2d');
    charts.pie = new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: bgColors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const val = context.parsed;
                            const percentage = ((val / total) * 100).toFixed(1);
                            return `${context.label}: ${val} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Gráfico Barras
    const ctxBar = document.getElementById('chartBar').getContext('2d');
    charts.bar = new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Inscripciones',
                data: values,
                backgroundColor: bgColors,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 45, minRotation: 45 } }
            }
        }
    });

    // Llenar Tabla
    const tbody = document.getElementById('detalleTableBody');
    tbody.innerHTML = '';
    
    data.forEach((item, index) => {
        const val = parseInt(item.total);
        const percentage = ((val / total) * 100).toFixed(1);
        const color = colors[index % colors.length];
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="fw-medium">
                <span class="d-inline-block rounded-circle me-2" style="width: 10px; height: 10px; background-color: ${color};"></span>
                ${item.modalidad}
            </td>
            <td class="text-center"><span class="badge bg-light text-dark border">${val}</span></td>
            <td class="text-center text-muted small">${percentage}%</td>
            <td style="width: 40%;">
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar" role="progressbar" style="width: ${percentage}%" 
                         aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="100"
                         style="background-color: ${color} !important;"></div>
                </div>
            </td>
        `;
        // Hack para forzar el color del progress bar ya que bootstrap usa clases bg-*
        row.querySelector('.progress-bar').style.backgroundColor = color;
        tbody.appendChild(row);
    });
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

// --- FUNCIONES DE EXPORTACIÓN ---

function exportChart(chartId, fileName) {
    if (charts[chartId]) {
        const url = charts[chartId].toBase64Image();
        const link = document.createElement('a');
        link.download = `${fileName}.png`;
        link.href = url;
        link.click();
    }
}

function exportarExcel() {
    if (reportData.length === 0) return;
    
    const exportData = reportData.map(item => ({
        'Modalidad': item.modalidad,
        'Total Inscripciones': parseInt(item.total)
    }));

    exportarExcelProfesional(exportData, {
        titulo: 'REPORTE DE INSCRIPCIONES POR MODALIDAD',
        subtitulo: 'Comparativa detallada',
        nombreArchivo: 'Inscripciones_Modalidad',
        colorTema: 'green',
        columnas: [{ wch: 40 }, { wch: 20 }]
    });
}

async function exportarReporteCompletoPDF() {
    Swal.fire({
        title: 'Generando PDF...',
        html: 'Procesando gráficos y datos.',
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
        doc.setTextColor(22, 163, 74); // Green-600
        doc.text('INSCRIPCIONES POR MODALIDAD', pageWidth / 2, yOffset, { align: 'center' });
        
        yOffset += 10;
        doc.setFontSize(10);
        doc.setTextColor(100);
        doc.text(`Generado: ${new Date().toLocaleString('es-ES')}`, pageWidth / 2, yOffset, { align: 'center' });
        
        yOffset += 15;

        // Stats (Captura)
        const statsSection = document.getElementById('statsSection');
        if (statsSection) {
            const canvas = await html2canvas(statsSection, { scale: 2, backgroundColor: '#ffffff' });
            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 170;
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            
            doc.addImage(imgData, 'PNG', (pageWidth - imgWidth) / 2, yOffset, imgWidth, imgHeight);
            yOffset += imgHeight + 15;
        }

        // Gráficos
        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Análisis Gráfico', 14, yOffset);
        yOffset += 10;

        // Pie Chart
        if (charts.pie) {
            const imgData = charts.pie.toBase64Image();
            doc.addImage(imgData, 'PNG', 20, yOffset, 80, 60);
            doc.setFontSize(10);
            doc.text('Distribución', 60, yOffset + 65, { align: 'center' });
        }

        // Bar Chart
        if (charts.bar) {
            const imgData = charts.bar.toBase64Image();
            doc.addImage(imgData, 'PNG', 110, yOffset, 80, 60);
            doc.text('Comparativa', 150, yOffset + 65, { align: 'center' });
        }

        yOffset += 80;

        // Tabla
        if (yOffset > 220) { doc.addPage(); yOffset = 20; }
        
        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Detalle de Datos', 14, yOffset);
        yOffset += 10;

        const tableBody = reportData.map(item => [item.modalidad, item.total]);

        doc.autoTable({
            head: [['Modalidad', 'Inscripciones']],
            body: tableBody,
            startY: yOffset,
            theme: 'grid',
            headStyles: { fillColor: [22, 163, 74] }, // Green
            margin: { left: 14, right: 14 }
        });

        // Pie de página
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Página ${i} de ${pageCount} - Sistema de Admisión NOS`, pageWidth / 2, doc.internal.pageSize.height - 10, { align: 'center' });
        }

        doc.save(`Inscripciones_Modalidad_${new Date().toISOString().split('T')[0]}.pdf`);
        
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

// Iniciar carga
document.addEventListener('DOMContentLoaded', loadData);
</script>

<?php include '../templates/footer.php'; ?>
