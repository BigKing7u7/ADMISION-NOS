<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

// Obtener datos del usuario actual
$rol = $_SESSION['rol'];
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nombre_completo = $_SESSION['nombre'] ?? 'Usuario';

// Obtener datos adicionales del usuario desde la base de datos
try {
    $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE id_usuario = :user_id");
    $stmt->execute([':user_id' => $user_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($usuario) {
        $nombre_completo = $usuario['nombre_completo'] ?: $username;
    }
} catch (Exception $e) {
    $nombre_completo = $_SESSION['nombre'] ?? $username;
}

// Generar iniciales del usuario para el avatar
$iniciales = '';
if ($nombre_completo) {
    $nombres = explode(' ', $nombre_completo);
    $iniciales = strtoupper(substr($nombres[0], 0, 1));
    if (count($nombres) > 1) {
        $iniciales .= strtoupper(substr($nombres[1], 0, 1));
    }
} else {
    $iniciales = strtoupper(substr($username, 0, 2));
}

// Verificar permisos
if ($rol !== 'admin' && $rol !== 'secretaria') {
    header('Location: ../auth/error.php');
    exit;
}

// Obtener datos para los reportes
try {
    // Total de programas
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM programa");
    $total_programas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Programas activos
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM programa WHERE estado = 1");
    $programas_activos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total de modalidades
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM modalidad");
    $total_modalidades = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Modalidades activas
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM modalidad WHERE estado = 1");
    $modalidades_activas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total de períodos
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM proceso_admision");
    $total_periodos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Períodos activos
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM proceso_admision WHERE estado = 1");
    $periodos_activos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total de tipos de exonerados
    $stmt = $dbh->query("SELECT COUNT(*) as total FROM tipo_exoneracion");
    $total_exonerados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Datos para gráficos
    $stmt = $dbh->query("SELECT nombre, estado FROM programa ORDER BY nombre");
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $dbh->query("SELECT nombre, estado FROM modalidad ORDER BY nombre");
    $modalidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $dbh->query("SELECT nombre, estado FROM proceso_admision ORDER BY nombre");
    $periodos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $total_programas = $programas_activos = $total_modalidades = $modalidades_activas = 0;
    $total_periodos = $periodos_activos = $total_exonerados = 0;
    $programas = $modalidades = $periodos = [];
    error_log("Error al obtener datos académicos: " . $e->getMessage());
}

$activePage = 'reportes_academicos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header - Diseño Moderno Naranja -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="flex-grow-1">
                        <h1 class="page-title">
                            <i class="fas fa-graduation-cap"></i> 
                            Reportes Académicos
                        </h1>
                        <p class="page-subtitle">Análisis y estadísticas de datos académicos</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button class="btn btn-light" onclick="exportarPDF()" title="Exportar PDF">
                            <i class="fas fa-file-pdf"></i>
                            <span class="btn-text d-none d-sm-inline">PDF</span>
                        </button>
                        <button class="btn btn-light" onclick="exportarExcel()" title="Exportar Excel">
                            <i class="fas fa-file-excel"></i>
                            <span class="btn-text d-none d-sm-inline">Excel</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Cards de Estadísticas Académicas -->
            <div class="stats-grid">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_programas; ?></div>
                    <div class="stats-label">Total Programas</div>
                    <div class="stats-subtitle"><?php echo $programas_activos; ?> activos</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_modalidades; ?></div>
                    <div class="stats-label">Total Modalidades</div>
                    <div class="stats-subtitle"><?php echo $modalidades_activas; ?> activas</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_periodos; ?></div>
                    <div class="stats-label">Total Períodos</div>
                    <div class="stats-subtitle"><?php echo $periodos_activos; ?> activos</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $total_exonerados; ?></div>
                    <div class="stats-label">Tipos Exonerados</div>
                    <div class="stats-subtitle">Disponibles</div>
                </div>
            </div>

            <!-- Gráficos y Tablas -->
            <div class="row">
                <!-- Gráfico de Programas -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-pie"></i>
                                Estado de Programas
                            </h3>
                        </div>
                        <div class="card-body">
                            <canvas id="programasChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Modalidades -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-bar"></i>
                                Estado de Modalidades
                            </h3>
                        </div>
                        <div class="card-body">
                            <canvas id="modalidadesChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tablas Detalladas -->
            <div class="row">
                <!-- Tabla de Programas -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i>
                                Lista de Programas
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="table-container">
                                <table class="table table-hover" id="programasTable">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Programa</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($programas as $programa): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($programa['nombre']); ?></td>
                                            <td>
                                                <?php if ($programa['estado'] == 1): ?>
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

                <!-- Tabla de Modalidades -->
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i>
                                Lista de Modalidades
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="table-container">
                                <table class="table table-hover" id="modalidadesTable">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Modalidad</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($modalidades as $modalidad): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($modalidad['nombre']); ?></td>
                                            <td>
                                                <?php if ($modalidad['estado'] == 1): ?>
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

<style>
        /* Layout principal moderno */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            transition: margin-left 0.3s ease;
        }
        
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }
        
        /* Header moderno y elegante */
        .page-header {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            padding: 32px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 10px 25px rgba(249, 115, 22, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
        
        .page-title {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.025em;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-subtitle {
            opacity: 0.95;
            font-size: 1.125rem;
            font-weight: 400;
            position: relative;
            z-index: 1;
        }
        
        /* Botones modernos */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            padding: 12px 20px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-light {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.2);
            color: white;
            backdrop-filter: blur(10px);
        }
        
        .btn-light:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }
        
        /* Cards de estadísticas minimalistas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .stats-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
            line-height: 1;
        }
        
        .stats-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }
        
        .stats-subtitle {
            color: #f97316;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Card principal */
        .card {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            border: none;
            padding: 24px;
            position: relative;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain2" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain2)"/></svg>');
            opacity: 0.2;
        }
        
        .card-title {
            margin: 0;
            font-weight: 600;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        
        /* Tabla con scroll horizontal */
        .table-container {
            overflow-x: auto;
            position: relative;
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .table {
            margin: 0;
            width: 100%;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: none;
            font-weight: 600;
            color: #374151;
            padding: 16px;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .table tbody td {
            padding: 16px;
            vertical-align: middle;
            border-color: #f1f5f9;
            font-size: 0.875rem;
        }
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: scale(1.01);
        }
        
        /* Badges modernos */
        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        }
        
        .badge.bg-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .page-header {
                padding: 24px;
            }
            
            .page-title {
                font-size: 1.75rem;
            }
            
            .content-wrapper {
                padding: 16px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .stats-card {
                padding: 20px;
            }
            
            .stats-number {
                font-size: 1.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .table-container {
                font-size: 0.875rem;
            }
            
            .table-container th,
            .table-container td {
                padding: 8px 4px;
            }
        }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Datos para los gráficos
const programasData = {
    activos: <?php echo $programas_activos; ?>,
    inactivos: <?php echo $total_programas - $programas_activos; ?>
};

const modalidadesData = {
    activas: <?php echo $modalidades_activas; ?>,
    inactivas: <?php echo $total_modalidades - $modalidades_activas; ?>
};

// Gráfico de Programas (Pie Chart)
const ctxProgramas = document.getElementById('programasChart').getContext('2d');
new Chart(ctxProgramas, {
    type: 'pie',
    data: {
        labels: ['Activos', 'Inactivos'],
        datasets: [{
            data: [programasData.activos, programasData.inactivos],
            backgroundColor: [
                '#10b981',
                '#6b7280'
            ],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Gráfico de Modalidades (Bar Chart)
const ctxModalidades = document.getElementById('modalidadesChart').getContext('2d');
new Chart(ctxModalidades, {
    type: 'bar',
    data: {
        labels: ['Activas', 'Inactivas'],
        datasets: [{
            label: 'Modalidades',
            data: [modalidadesData.activas, modalidadesData.inactivas],
            backgroundColor: [
                '#3b82f6',
                '#6b7280'
            ],
            borderWidth: 0,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Funciones de exportación
function exportarPDF() {
    alert('Función de exportación a PDF en desarrollo');
}

function exportarExcel() {
    alert('Función de exportación a Excel en desarrollo');
}

// Inicializar DataTables
$(document).ready(function() {
    $('#programasTable').DataTable({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        pageLength: 5,
        lengthMenu: [[5, 10, 25], [5, 10, 25]]
    });
    
    $('#modalidadesTable').DataTable({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        pageLength: 5,
        lengthMenu: [[5, 10, 25], [5, 10, 25]]
    });
});
</script>

<?php include '../templates/footer.php'; ?> 