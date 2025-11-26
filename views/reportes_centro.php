<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretaria') { header('Location: ../auth/error.php'); exit; }

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$activePage = 'reportes_centro';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Hero Header -->
        <div class="page-header-advanced" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 48px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4); position: relative; overflow: hidden;">
            <div class="position-absolute top-0 end-0 opacity-25" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%); transform: translate(30%, -30%);"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-wrapper" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1" style="font-size: 2.5rem; font-weight: 800; letter-spacing: -0.5px;">Centro de Reportes</h1>
                            <p class="mb-0 opacity-90" style="font-size: 1.15rem;">Análisis estadístico completo del sistema de admisión</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <div class="d-flex gap-2 justify-content-end">
                        <button class="btn btn-light btn-lg" onclick="exportarCompleto()" style="backdrop-filter: blur(10px);">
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
                <div class="stat-card gradient-1 text-white shadow-lg h-100" style="border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper" style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                            <div class="trend-indicator" style="font-size: 0.875rem;">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" style="font-size: 2.5rem; font-weight: 800;" id="statPostulantes" data-count="0">0</div>
                        <div class="stat-label" style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Total Postulantes</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-2 text-white shadow-lg h-100" style="border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper" style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-file-contract fa-2x"></i>
                            </div>
                            <div class="trend-indicator" style="font-size: 0.875rem;">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" style="font-size: 2.5rem; font-weight: 800;" id="statInscripciones" data-count="0">0</div>
                        <div class="stat-label" style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Inscripciones Activas</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-3 text-white shadow-lg h-100" style="border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper" style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user-graduate fa-2x"></i>
                            </div>
                            <div class="trend-indicator" style="font-size: 0.875rem;">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" style="font-size: 2.5rem; font-weight: 800;" id="statMatriculados" data-count="0">0</div>
                        <div class="stat-label" style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Matriculados</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card gradient-4 text-white shadow-lg h-100" style="border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="stat-icon-wrapper" style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                            <div class="trend-indicator" style="font-size: 0.875rem;">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                        </div>
                        <div class="stat-number-wrapper" style="font-size: 2.5rem; font-weight: 800;" id="statProgramas" data-count="0">0</div>
                        <div class="stat-label" style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Programas Activos</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos Principales -->
        <div class="row g-4 mb-4">
            <!-- Estado de Inscripciones -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="card-header-advanced" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; padding: 20px; border: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0" style="font-weight: 600; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-tags"></i>
                                Estado de Inscripciones
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('estado')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartEstado" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Distribución por Género -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="card-header-advanced" style="background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%); color: white; padding: 20px; border: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0" style="font-weight: 600; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-venus-mars"></i>
                                Distribución por Género
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('genero')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartGenero" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tipos de Exoneración -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="card-header-advanced" style="background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); color: white; padding: 20px; border: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0" style="font-weight: 600; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-medal"></i>
                                Tipos de Exoneración
                            </h3>
                            <button class="btn btn-sm btn-light" onclick="exportChart('exonerados')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartExonerados" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Estado de Documentos -->
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden; transition: all 0.3s;">
                    <div class="card-header-advanced" style="background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); color: #333; padding: 20px; border: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0" style="font-weight: 600; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-file-alt"></i>
                                Estado de Documentos
                            </h3>
                            <button class="btn btn-sm btn-outline-dark" onclick="exportChart('documentos')">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartDocumentos" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="row g-4">
            <div class="col-12">
                <div class="card-advanced shadow-sm" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-light" style="padding: 20px; border: none;">
                        <h4 class="mb-0" style="font-weight: 600;">
                            <i class="fas fa-bolt text-warning"></i>
                            Accesos Rápidos a Reportes Detallados
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="reportes_listado_postulantes.php" class="report-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%); border-radius: 12px; text-decoration: none; color: #333; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-file-alt fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Listado de Postulantes</strong>
                                            <small style="opacity: 0.8;">Padrón completo</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_programa.php" class="report-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #a29bfe 0%, #6c5ce7 100%); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-chart-bar fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Por Programa</strong>
                                            <small style="opacity: 0.9;">Análisis detallado</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="reportes_inscripciones_modalidad.php" class="report-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #55efc4 0%, #00b894 100%); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-chart-pie fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Por Modalidad</strong>
                                            <small style="opacity: 0.9;">Comparativas</small>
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
    }
}

async function loadGeneros() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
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
    }
}

async function loadExonerados() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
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
    }
}

async function loadDocumentos() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            body: 'action=documentos_estado'
        });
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
    }
}

async function loadEstadisticas() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            body: 'action=estadisticas_generales'
        });
        const json = await res.json();
        
        if (json.data) {
            // Animar números
            ['statPostulantes', 'statInscripciones', 'statMatriculados', 'statProgramas'].forEach((id, index) => {
                const element = document.getElementById(id);
                const value = json.data[id.replace('stat', '')] || 0;
                setTimeout(() => {
                    animateValue(element, 0, value, 1500);
                }, index * 200);
            });
        }
    } catch (error) {
        console.error('Error loading estadisticas:', error);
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

function exportarCompleto() {
    alert('Función de exportación completa en desarrollo');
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

<style>
.gradient-1 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.gradient-2 {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.gradient-3 {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.gradient-4 {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.card-advanced:hover {
    transform: translateY(-5px);
}

@media (max-width: 768px) {
    .page-header-advanced h1 {
        font-size: 1.75rem !important;
    }
    
    .stat-number-wrapper {
        font-size: 2rem !important;
    }
}
</style>

<?php include '../templates/footer.php'; ?>
