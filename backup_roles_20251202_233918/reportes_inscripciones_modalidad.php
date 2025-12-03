<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretaria') { header('Location: ../auth/error.php'); exit; }

$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$activePage = 'reportes_inscripciones_modalidad';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <div class="page-header" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); color: white; padding: 32px; border-radius: 16px; margin-bottom: 32px; box-shadow: 0 10px 25px rgba(34, 197, 94, 0.3);">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="flex-grow-1">
                    <h1 class="page-title" style="font-size: 2.25rem; font-weight: 700; margin: 0;">
                        <i class="fas fa-chart-pie"></i>
                        Inscripciones por Modalidad
                    </h1>
                    <p class="page-subtitle" style="opacity: 0.9; margin-top: 8px; font-size: 1.125rem;">
                        Comparativa de inscripciones por modalidad de admisión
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
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); color: white;">
                    <div class="card-body d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="h4 mb-1" id="totalInscripciones">0</div>
                            <small class="opacity-75">Total Inscripciones</small>
                        </div>
                        <i class="fas fa-users fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white;">
                    <div class="card-body d-flex align-items-center justify-content-between p-4">
                        <div>
                            <div class="h4 mb-1" id="totalModalidades">0</div>
                            <small class="opacity-75">Modalidades con Inscripciones</small>
                        </div>
                        <i class="fas fa-layer-group fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-success text-white">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-chart-pie"></i>
                            Distribución (Gráfico Circular)
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="chartPie" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-info text-white">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-chart-bar"></i>
                            Comparativa (Barras)
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="chartBar" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white">
                <h3 class="card-title mb-0">
                    <i class="fas fa-table"></i>
                    Detalle por Modalidad
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="detalleTable">
                        <thead>
                            <tr>
                                <th>Modalidad</th>
                                <th>Cantidad</th>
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
let chartPie, chartBar;

async function loadData() {
    try {
        const res = await fetch('../controllers/reportesController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=inscripciones_por_modalidad'
        });
        const json = await res.json();
        
        if (!json.data || json.data.length === 0) {
            document.getElementById('chartPie').parentElement.parentElement.innerHTML = 
                '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No hay datos disponibles</div>';
            return;
        }
        
        const labels = json.data.map(i => i.modalidad);
        const values = json.data.map(i => parseInt(i.total || 0));
        const total = values.reduce((a, b) => a + b, 0);
        
        document.getElementById('totalInscripciones').textContent = total;
        document.getElementById('totalModalidades').textContent = labels.length;
        
        // Colores para las modalidades
        const colors = [
            'rgba(34, 197, 94, 0.8)',   // Verde - Ordinario
            'rgba(59, 130, 246, 0.8)',  // Azul - Exonerado
            'rgba(245, 158, 11, 0.8)',  // Naranja
            'rgba(139, 92, 246, 0.8)',  // Púrpura
            'rgba(236, 72, 153, 0.8)'   // Rosa
        ];
        
        // Gráfico Pie
        const ctxPie = document.getElementById('chartPie').getContext('2d');
        chartPie = new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors.slice(0, labels.length),
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            afterLabel: function(context) {
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return 'Porcentaje: ' + percentage + '%';
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico Bar
        const ctxBar = document.getElementById('chartBar').getContext('2d');
        chartBar = new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Inscripciones',
                    data: values,
                    backgroundColor: colors.slice(0, labels.length),
                    borderColor: colors.slice(0, labels.length).map(c => c.replace('0.8', '1')),
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
        
        // Llenar tabla
        fillDetailTable(json.data, total);
        
    } catch (error) {
        console.error('Error:', error);
    }
}

function fillDetailTable(data, total) {
    const tbody = document.getElementById('detalleTableBody');
    tbody.innerHTML = '';
    
    // Ordenar por cantidad descendente
    data.sort((a, b) => b.total - a.total);
    
    data.forEach((item, index) => {
        const percentage = ((item.total / total) * 100).toFixed(1);
        const colors = ['success', 'primary', 'warning', 'info', 'danger'];
        const color = colors[index % colors.length];
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><strong>${item.modalidad}</strong></td>
            <td><span class="badge bg-${color}">${item.total}</span></td>
            <td>${percentage}%</td>
            <td>
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar bg-${color}" role="progressbar" style="width: ${percentage}%;">
                        ${percentage}%
                    </div>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function exportarChart() {
    if (chartPie) {
        const url = chartPie.toBase64Image();
        const link = document.createElement('a');
        link.download = 'inscripciones-por-modalidad.png';
        link.href = url;
        link.click();
    }
}

loadData();
</script>

<style>
.card {
    border-radius: 12px;
}

.page-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

@media (max-width: 768px) {
    .page-title { font-size: 1.5rem; }
}
</style>

<?php include '../templates/footer.php'; ?>
