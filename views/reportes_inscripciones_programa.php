<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

$activePage = 'reportes_inscripciones_programa';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<!-- Estilos Estándar -->
<link rel="stylesheet" href="../css/reportes-standard.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Page Header Standard -->
        <div class="page-header-standard theme-blue">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title">
                        <i class="fas fa-chart-bar"></i> 
                        Inscripciones por Programa
                    </h1>
                    <p class="page-subtitle">Distribución y análisis de inscripciones por programa académico</p>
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
                <div class="stats-number" id="totalProgramas">0</div>
                <div class="stats-label">Programas Activos</div>
                <div class="stats-subtitle">Con inscripciones</div>
            </div>
            <div class="stats-card-standard">
                <div class="stats-number" id="promedioInscripciones">0</div>
                <div class="stats-label">Promedio</div>
                <div class="stats-subtitle">Inscripciones/Programa</div>
            </div>
        </div>

        <!-- Gráfico Principal -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card-standard theme-blue">
                    <div class="card-header-standard">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="card-title-standard mb-0">
                                <i class="fas fa-chart-pie"></i> Distribución Visual
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('programa', 'Distribucion_Programas')" title="Descargar Gráfico">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div style="height: 400px;">
                            <canvas id="chartPrograma"></canvas>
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
                            <i class="fas fa-list"></i> Detalle por Programa
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="detalleTable">
                                <thead>
                                    <tr>
                                        <th>Programa</th>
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
            body: 'action=inscripciones_por_programa'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (!json.data || json.data.length === 0) {
            Swal.fire('Info', 'No hay datos de inscripciones disponibles', 'info');
            return;
        }
        
        reportData = json.data; // Guardar para exportación
        processData(reportData);
        Swal.close();
        
    } catch (error) {
        console.error('Error:', error);
        Swal.fire('Error', 'No se pudieron cargar los datos', 'error');
    }
}

function processData(data) {
    const labels = data.map(i => i.programa);
    const values = data.map(i => parseInt(i.total || 0));
    const total = values.reduce((a, b) => a + b, 0);
    
    // Actualizar Stats
    animateValue(document.getElementById('totalInscripciones'), 0, total, 1000);
    animateValue(document.getElementById('totalProgramas'), 0, labels.length, 1000);
    
    const promedio = labels.length > 0 ? Math.round(total / labels.length) : 0;
    animateValue(document.getElementById('promedioInscripciones'), 0, promedio, 1000);

    // Configurar Gráfico
    const ctx = document.getElementById('chartPrograma').getContext('2d');
    charts.programa = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Inscripciones',
                data: values,
                backgroundColor: 'rgba(59, 130, 246, 0.8)', // Blue-500
                borderColor: 'rgba(37, 99, 235, 1)', // Blue-600
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        afterLabel: function(context) {
                            const val = context.parsed.y;
                            const percentage = ((val / total) * 100).toFixed(1);
                            return `Total: ${val} (${percentage}%)`;
                        }
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 45, minRotation: 45 } }
            }
        }
    });

    // Llenar Tabla
    const tbody = document.getElementById('detalleTableBody');
    tbody.innerHTML = '';
    
    data.forEach(item => {
        const val = parseInt(item.total);
        const percentage = ((val / total) * 100).toFixed(1);
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="fw-medium">${item.programa}</td>
            <td class="text-center"><span class="badge bg-primary rounded-pill">${val}</span></td>
            <td class="text-center text-muted small">${percentage}%</td>
            <td style="width: 40%;">
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: ${percentage}%" aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });

    // Inicializar DataTable si hay muchos registros
    if (data.length > 10) {
        $('#detalleTable').DataTable({
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
            pageLength: 10,
            dom: 'tp'
        });
    }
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
        'Programa Académico': item.programa,
        'Total Inscripciones': parseInt(item.total)
    }));

    exportarExcelProfesional(exportData, {
        titulo: 'REPORTE DE INSCRIPCIONES POR PROGRAMA',
        subtitulo: 'Distribución detallada de postulantes',
        nombreArchivo: 'Inscripciones_Programa',
        colorTema: 'blue',
        columnas: [{ wch: 60 }, { wch: 20 }]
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
        doc.setTextColor(37, 99, 235); // Blue-600
        doc.text('INSCRIPCIONES POR PROGRAMA', pageWidth / 2, yOffset, { align: 'center' });
        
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

        // Gráfico
        if (charts.programa) {
            doc.setFontSize(14);
            doc.setTextColor(50);
            doc.text('Distribución Gráfica', 14, yOffset);
            yOffset += 10;
            
            const imgData = charts.programa.toBase64Image();
            // Ajustar tamaño para que quepa bien (landscape aspect ratio)
            doc.addImage(imgData, 'PNG', 14, yOffset, 180, 90);
            yOffset += 100;
        }

        // Tabla
        if (yOffset > 220) { doc.addPage(); yOffset = 20; }
        
        doc.setFontSize(14);
        doc.setTextColor(50);
        doc.text('Detalle de Datos', 14, yOffset);
        yOffset += 10;

        const tableBody = reportData.map(item => [item.programa, item.total]);

        doc.autoTable({
            head: [['Programa Académico', 'Inscripciones']],
            body: tableBody,
            startY: yOffset,
            theme: 'grid',
            headStyles: { fillColor: [37, 99, 235] }, // Blue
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

        doc.save(`Inscripciones_Programa_${new Date().toISOString().split('T')[0]}.pdf`);
        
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
