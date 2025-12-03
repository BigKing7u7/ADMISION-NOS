<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$activePage = 'reportes_centro';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/reportes-premium.css">

<main class="main-content">
    <div class="content-wrapper">
        <!-- Hero Header -->
        <div class="page-header-advanced">
            <div class="header-decoration"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-wrapper">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1">Centro de Reportes</h1>
                            <p class="mb-0 opacity-90">Análisis estadístico completo del sistema de admisión</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <div class="d-flex gap-2 justify-content-end">
                        <button class="btn btn-light btn-lg" onclick="exportarCompleto()">
                            <i class="fas fa-file-download"></i>
                            Exportar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas Principales con Animaciones -->
        <div class="stats-grid-advanced row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-1 text-white shadow-lg h-100">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                            <div class="trend-indicator">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" id="statPostulantes" data-count="0">0</div>
                        <div class="stat-label">Total Postulantes</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-2 text-white shadow-lg h-100">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper">
                                <i class="fas fa-file-contract fa-2x"></i>
                            </div>
                            <div class="trend-indicator">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" id="statInscripciones" data-count="0">0</div>
                        <div class="stat-label">Inscripciones Activas</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-3 text-white shadow-lg h-100">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper">
                                <i class="fas fa-user-graduate fa-2x"></i>
                            </div>
                            <div class="trend-indicator">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" id="statMatriculados" data-count="0">0</div>
                        <div class="stat-label">Matriculados</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-4 text-white shadow-lg h-100">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                            <div class="trend-indicator">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" id="statProgramas" data-count="0">0</div>
                        <div class="stat-label">Programas Activos</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos Principales -->
        <div class="row g-4 mb-4">
            <!-- Estado de Inscripciones -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100">
                    <div class="card-header-advanced header-estado">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">
                                <i class="fas fa-tags"></i>
                                Estado de Inscripciones
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('estado')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartEstado"></canvas>
                    </div>
                </div>
            </div>

            <!-- Distribución por Género -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100">
                    <div class="card-header-advanced header-genero">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">
                                <i class="fas fa-venus-mars"></i>
                                Distribución por Género
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('genero')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartGenero"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tipos de Exoneración -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100">
                    <div class="card-header-advanced header-exonerados">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">
                                <i class="fas fa-medal"></i>
                                Tipos de Exoneración
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('exonerados')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartExonerados"></canvas>
                    </div>
                </div>
            </div>

            <!-- Estado de Documentos -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100">
                    <div class="card-header-advanced header-documentos">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">
                                <i class="fas fa-file-alt"></i>
                                Estado de Documentos
                            </h3>
                            <button class="btn btn-sm btn-outline-dark" onclick="exportChart('documentos')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartDocumentos"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="row g-4">
            <div class="col-12">
                <div class="card-advanced shadow-sm">
                    <div class="card-header bg-light" style="padding: 20px; border: none;">
                        <h4 class="mb-0" style="font-weight: 600;">
                            <i class="fas fa-bolt text-warning"></i>
                            Accesos Rápidos a Reportes Detallados
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="reportes_listado_postulantes.php" class="report-link-card link-postulantes">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-file-alt fa-2x"></i>
                                        <div>
                                            <strong>Listado de Postulantes</strong>
                                            <small>Padrón completo</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_programa.php" class="report-link-card link-programa">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-chart-bar fa-2x"></i>
                                        <div>
                                            <strong>Por Programa</strong>
                                            <small>Análisis detallado</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_modalidad.php" class="report-link-card link-modalidad">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-chart-pie fa-2x"></i>
                                        <div>
                                            <strong>Por Modalidad</strong>
                                            <small>Comparativas</small>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
let charts = {};

// Mapeo de estadísticas
const statsMapping = {
    statPostulantes: 'Postulantes',
    statInscripciones: 'Inscripciones',
    statMatriculados: 'Matriculados',
    statProgramas: 'Programas'
};

// Función de error visual
function showError(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Error al cargar datos',
            text: message,
            toast: true,
            position: 'top-end',
            timer: 3000,
            showConfirmButton: false
        });
    } else {
        console.error('Error:', message);
    }
}

// Animación de números
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.textContent = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

async function loadAllData() {
    showLoadingSkeleton();
    await Promise.all([
        loadEstados(),
        loadGeneros(),
        loadExonerados(),
        loadDocumentos(),
        loadEstadisticas()
    ]);
    hideLoadingSkeleton();
}

function showLoadingSkeleton() {
    document.querySelectorAll('.stat-number-wrapper').forEach(el => {
        el.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    });
}

function hideLoadingSkeleton() {
    // Los números se animarán cuando se carguen
}

async function loadEstados() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=inscripciones_por_estado'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartEstado');
            charts.estado = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: json.data.map(d => d.estado),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: json.data.map(d => d.color || '#667eea'),
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: true,
                    plugins: { 
                        legend: { position: 'bottom', labels: { padding: 15, font: { size: 12 } } },
                        tooltip: { padding: 12 }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error loading estados:', error);
        showError('No se pudieron cargar los estados de inscripción');
    }
}

async function loadGeneros() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=inscripciones_por_genero'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartGenero');
            charts.genero = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: json.data.map(d => d.genero),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: [
                            'rgba(236, 72, 153, 0.9)',
                            'rgba(59, 130, 246, 0.9)'
                        ],
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: true,
                    plugins: { 
                        legend: { position: 'bottom', labels: { padding: 15, font: { size: 12 } } }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error loading generos:', error);
        showError('No se pudo cargar la distribución por género');
    }
}

async function loadExonerados() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=exonerados_por_tipo'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartExonerados');
            charts.exonerados = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: json.data.map(d => d.tipo_exoneracion),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: 'rgba(245, 158, 11, 0.9)',
                        borderColor: 'rgba(245, 158, 11, 1)',
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: { 
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }
    } catch (error) {
        console.error('Error loading exonerados:', error);
        showError('No se pudo cargar el reporte de exoneraciones');
    }
}

async function loadDocumentos() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=documentos_estado'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const colores = {
                'Aprobado': '#28a745',
                'Rechazado': '#dc3545',
                'Pendiente': '#ffc107',
                'Observado': '#fd7e14'
            };
            
            const ctx = document.getElementById('chartDocumentos');
            charts.documentos = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: json.data.map(d => d.estado),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: json.data.map(d => colores[d.estado] || '#6c757d'),
                        borderColor: json.data.map(d => colores[d.estado] || '#6c757d'),
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }
    } catch (error) {
        console.error('Error loading documentos:', error);
        showError('No se pudo cargar el estado de documentos');
    }
}

async function loadEstadisticas() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=estadisticas_generales'
        });
        
        if (!res.ok) throw new Error('Error en la respuesta del servidor');
        
        const json = await res.json();
        
        if (json.data) {
            // Animar números con mapeo explícito
            Object.keys(statsMapping).forEach((id, index) => {
                const element = document.getElementById(id);
                if (element) {
                    const key = statsMapping[id];
                    const value = json.data[key] || json.data[key.toLowerCase()] || 0;
                    setTimeout(() => {
                        animateValue(element, 0, value, 1500);
                    }, index * 200);
                }
            });
        }
    } catch (error) {
        console.error('Error loading estadisticas:', error);
        showError('No se pudieron cargar las estadísticas generales');
    }
}

function exportChart(type) {
    if (charts[type]) {
        const url = charts[type].toBase64Image();
        const link = document.createElement('a');
        link.download = `reporte-${type}.png`;
        link.href = url;
        link.click();
    }
}

async function exportarCompleto() {
    // Mostrar loading
    Swal.fire({
        title: 'Generando PDF...',
        html: 'Por favor espera mientras se genera el reporte completo',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    try {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        let yOffset = 20;
        
        // Título del reporte
        pdf.setFontSize(20);
        pdf.setTextColor(102, 126, 234);
        pdf.text('Centro de Reportes - Análisis Completo', 105, yOffset, { align: 'center' });
        
        yOffset += 10;
        pdf.setFontSize(10);
        pdf.setTextColor(100);
        pdf.text(`Generado: ${new Date().toLocaleString('es-ES')}`, 105, yOffset, { align: 'center' });
        
        yOffset += 15;
        
        // Capturar estadísticas como imágenes
        const statsSection = document.querySelector('.stats-grid-advanced');
        if (statsSection) {
            const canvas = await html2canvas(statsSection, {
                scale: 2,
                backgroundColor: '#ffffff'
            });
            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 170;
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            pdf.addImage(imgData, 'PNG', 20, yOffset, imgWidth, imgHeight);
            yOffset += imgHeight + 10;
        }
        
        // Agregar gráficas como imágenes
        const chartIds = ['chartEstado', 'chartGenero', 'chartExonerados', 'chartDocumentos'];
        const chartTitles = [
            'Estado de Inscripciones',
            'Distribución por Género',
            'Tipos de Exoneración',
            'Estado de Documentos'
        ];
        
        for (let i = 0; i < chartIds.length; i++) {
            const chartCanvas = document.getElementById(chartIds[i]);
            if (chartCanvas) {
                // Agregar nueva página si es necesario
                if (i > 0 && i % 2 === 0) {
                    pdf.addPage();
                    yOffset = 20;
                }
                
                // Título del gráfico
                pdf.setFontSize(12);
                pdf.setTextColor(50);
                pdf.text(chartTitles[i], 105, yOffset, { align: 'center' });
                yOffset += 10;
                
                // Imagen del gráfico
                const imgData = chartCanvas.toDataURL('image/png');
                const imgWidth = 80;
                const imgHeight = 60;
                const xPos = (i % 2 === 0) ? 20 : 110;
                pdf.addImage(imgData, 'PNG', xPos, yOffset, imgWidth, imgHeight);
                
                if (i % 2 === 1) {
                    yOffset += imgHeight + 20;
                }
            }
        }
        
        // Guardar PDF
        const fileName = `reporte-completo-${new Date().toISOString().split('T')[0]}.pdf`;
        pdf.save(fileName);
        
        // Cerrar loading y mostrar éxito
        Swal.fire({
            icon: 'success',
            title: '¡PDF Generado!',
            text: `El reporte se ha descargado como: ${fileName}`,
            timer: 3000,
            showConfirmButton: false
        });
        
    } catch (error) {
        console.error('Error generando PDF:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo generar el PDF. Por favor inténtalo nuevamente.',
            confirmButtonText: 'Entendido'
        });
    }
}

loadAllData();

// Efectos hover para tarjetas
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.report-link-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.2)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
    
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.03)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
</script>



<?php include '../templates/footer.php'; ?>
