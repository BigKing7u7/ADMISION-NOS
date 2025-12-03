<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretaria') { header('Location: ../auth/error.php'); exit; }

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$activePage = 'reportes_inscripciones_programa';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title" style="font-size: 2.25rem; font-weight: 700; margin: 0;">
                        <i class="fas fa-chart-bar"></i>
                        Inscripciones por Programa
                    </h1>
                    <p class="page-subtitle" style="opacity: 0.9; margin-top: 8px; font-size: 1.125rem;">
                        Distribución de inscripciones por programa académico
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-light" onclick="exportarChart()">
                        <i class="fas fa-download"></i>
                        <span class="d-none d-sm-inline">Exportar</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="stats-grid mb-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px;">
            <div class="stats-card bg-primary text-white p-3 rounded-3 shadow-sm">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="h5 mb-0" id="totalInscripciones">0</div>
                        <small>Total Inscripciones</small>
                    </div>
                    <i class="fas fa-users fa-2x opacity-50"></i>
                </div>
            </div>
            <div class="stats-card bg-success text-white p-3 rounded-3 shadow-sm">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="h5 mb-0" id="totalProgramas">0</div>
                        <small>Programas con Inscripciones</small>
                    </div>
                    <i class="fas fa-graduation-cap fa-2x opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Gráfico Principal -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                    <i class="fas fa-chart-bar"></i>
                    Distribución por Programa
                </h3>
            </div>
            <div class="card-body p-4">
                <canvas id="chartPrograma" height="80"></canvas>
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white">
                <h3 class="card-title mb-0">
                    <i class="fas fa-table"></i>
                    Detalle de Programas
                </h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="detalleTable">
                        <thead>
                            <tr>
                                <th>Programa</th>
                                <th>Total Inscripciones</th>
                                <th>Porcentaje</th>
                                <th>Distribución</th>
                            </tr>
                        </thead>
                        <tbody id="detalleTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let chart;

async function loadData() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_programa'
        });
        const json = await res.json();
        
        if (!json.data || json.data.length === 0) {
            document.getElementById('chartPrograma').parentElement.innerHTML = 
                '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No hay datos disponibles</div>';
            return;
        }
        
        const labels = json.data.map(i => i.programa);
        const values = json.data.map(i => parseInt(i.total || 0));
        
        // Calcular totales
        const total = values.reduce((a, b) => a + b, 0);
        document.getElementById('totalInscripciones').textContent = total;
        document.getElementById('totalProgramas').textContent = labels.length;
        
        // Colores dinámicos
        const colors = generateColors(labels.length);
        
        // Crear gráfico
        const ctx = document.getElementById('chartPrograma').getContext('2d');
        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Inscripciones',
                    data: values,
                    backgroundColor: colors,
                    borderColor: colors.map(c => shadeColor(c, -20)),
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            afterLabel: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed.y / total) * 100).toFixed(1);
                                return 'Porcentaje: ' + percentage + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                }
            }
        });
        
        // Llenar tabla de detalle
        fillDetailTable(json.data, total);
        
    } catch (error) {
        console.error('Error:', error);
        document.getElementById('chartPrograma').parentElement.innerHTML = 
            '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Error al cargar datos</div>';
    }
}

function fillDetailTable(data, total) {
    const tbody = document.getElementById('detalleTableBody');
    tbody.innerHTML = '';
    
    data.forEach(item => {
        const percentage = ((item.total / total) * 100).toFixed(1);
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><strong>${item.programa}</strong></td>
            <td><span class="badge bg-primary">${item.total}</span></td>
            <td>${percentage}%</td>
            <td>
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar" role="progressbar" style="width: ${percentage}%;" aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="100">
                        ${percentage}%
                    </div>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function generateColors(count) {
    const colors = [];
    for (let i = 0; i < count; i++) {
        const hue = (i * 360 / count) % 360;
        colors.push(`hsl(${hue}, 65%, 55%)`);
    }
    return colors;
}

function shadeColor(color, percent) {
    const num = parseInt(color.replace("#", ""), 16);
    const amt = Math.round(2.55 * percent);
    const R = (num >> 16) + amt;
    const G = (num >> 8 & 0x00FF) + amt;
    const B = (num & 0x0000FF) + amt;
    return "#" + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
}

function exportarChart() {
    if (chart) {
        const url = chart.toBase64Image();
        const link = document.createElement('a');
        link.download = 'inscripciones-por-programa.png';
        link.href = url;
        link.click();
    }
}

// Cargar datos al iniciar
loadData();
</script>

<style>
.stats-card {
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-5px);
}

.card {
    border: none;
    border-radius: 12px;
}

.page-title {
    display: flex;
    align-items: center;
    gap: 12px;
}
</style>

<?php include '../templates/footer.php'; ?>
