<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'auditoria_dashboard';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Hero Header -->
        <div class="page-header-advanced" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; padding: 48px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(220, 38, 38, 0.4); position: relative; overflow: hidden;">
            <div class="position-absolute top-0 end-0 opacity-25" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%); transform: translate(30%, -30%);"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-wrapper" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
                            <i class="fas fa-shield-halved fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1" style="font-size: 2.5rem; font-weight: 800;">Centro de Auditoría</h1>
                            <p class="mb-0 opacity-90" style="font-size: 1.15rem;">Monitoreo y trazabilidad completa del sistema</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <div class="d-flex gap-2 justify-content-end">
                        <button class="btn btn-light btn-lg" onclick="exportarAuditoria()">
                            <i class="fas fa-file-download"></i>
                            Exportar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas Principales -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #dc2626, #b91c1c); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-database fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statTotal">0</div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Total Registros</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-calendar-day fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statHoy">0</div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Registros Hoy</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #6366f1, #4f46e5); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-calendar-week fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statSemana">0</div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Últimos 7 Días</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #059669, #047857); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-calendar-alt fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statMes">0</div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Último Mes</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header" style="background: linear-gradient(135deg, #dc2626, #b91c1c); color: white; padding: 20px; border: none;">
                        <h3 class="mb-0">
                            <i class="fas fa-table"></i>
                            Actividad por Tabla
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartTablas"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; padding: 20px; border: none;">
                        <h3 class="mb-0">
                            <i class="fas fa-user-cog"></i>
                            Actividad por Usuario
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="chartUsuarios"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-12">
                <div class="card-advanced shadow-lg" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header" style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; padding: 20px; border: none;">
                        <h3 class="mb-0">
                            <i class="fas fa-history"></i>
                            Timeline de Actividad
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover" id="timelineTable">
                                <thead>
                                    <tr>
                                        <th>Fecha/Hora</th>
                                        <th>Usuario</th>
                                        <th>Tabla</th>
                                        <th>Acción</th>
                                        <th>Campo</th>
                                        <th>Detalles</th>
                                    </tr>
                                </thead>
                                <tbody id="timelineBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="row g-4">
            <div class="col-12">
                <div class="card-advanced shadow-sm" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header bg-light" style="padding: 20px; border: none;">
                        <h4 class="mb-0">
                            <i class="fas fa-bolt text-danger"></i>
                            Accesos Rápidos
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="auditoria_cambios_registros.php" class="audit-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #dc2626, #b91c1c); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-history fa-2x"></i>
                                        <div>
                                            <strong style="display: block;">Cambios</strong>
                                            <small>En registros</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="auditoria_actividad_usuarios.php" class="audit-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-user-clock fa-2x"></i>
                                        <div>
                                            <strong style="display: block;">Actividad</strong>
                                            <small>De usuarios</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="auditoria_accesos.php" class="audit-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #6366f1, #4f46e5); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-sign-in-alt fa-2x"></i>
                                        <div>
                                            <strong style="display: block;">Accesos</strong>
                                            <small>Al sistema</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="auditoria_backup.php" class="audit-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #059669, #047857); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-database fa-2x"></i>
                                        <div>
                                            <strong style="display: block;">Backups</strong>
                                            <small>Resguardos</small>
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
    await Promise.all([
        loadEstadisticas(),
        loadPorTabla(),
        loadPorUsuario(),
        loadTimeline()
    ]);
}

async function loadEstadisticas() {
    try {
        const res = await fetch('../controllers/auditoriaController.php?action=estadisticas');
        const json = await res.json();
        
        if (json.data) {
            setTimeout(() => animateValue(document.getElementById('statTotal'), 0, json.data.total_registros || 0, 1500), 0);
            setTimeout(() => animateValue(document.getElementById('statHoy'), 0, json.data.registros_hoy || 0, 1500), 200);
            setTimeout(() => animateValue(document.getElementById('statSemana'), 0, json.data.registros_semana || 0, 1500), 400);
            setTimeout(() => animateValue(document.getElementById('statMes'), 0, json.data.registros_mes || 0, 1500), 600);
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

async function loadPorTabla() {
    try {
        const res = await fetch('../controllers/auditoriaController.php?action=por_tabla');
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartTablas');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: json.data.map(d => d.tabla),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: 'rgba(220, 38, 38, 0.8)',
                        borderColor: 'rgba(220, 38, 38, 1)',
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
        console.error('Error:', error);
    }
}

async function loadPorUsuario() {
    try {
        const res = await fetch('../controllers/auditoriaController.php?action=por_usuario');
        const json = await res.json();
        
        if (json.data && json.data.length > 0) {
            const ctx = document.getElementById('chartUsuarios');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: json.data.map(d => d.usuario),
                    datasets: [{
                        data: json.data.map(d => d.total),
                        backgroundColor: [
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(139, 92, 246, 0.8)',
                            'rgba(236, 72, 153, 0.8)',
                            'rgba(34, 197, 94, 0.8)'
                        ],
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: { 
                        legend: { position: 'bottom' }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

async function loadTimeline() {
    try {
        const res = await fetch('../controllers/auditoriaController.php?action=timeline');
        const json = await res.json();
        
        const tbody = document.getElementById('timelineBody');
        tbody.innerHTML = '';
        
        if (json.data && json.data.length > 0) {
            json.data.forEach(item => {
                const color = item.accion === 'DELETE' ? '#dc2626' : item.accion === 'UPDATE' ? '#f59e0b' : '#059669';
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><small>${item.fecha}</small></td>
                    <td><strong>${item.usuario}</strong></td>
                    <td><span class="badge bg-secondary">${item.tabla}</span></td>
                    <td><span class="badge" style="background: ${color};">${item.accion}</span></td>
                    <td><code>${item.campo}</code></td>
                    <td>
                        <button class="btn btn-sm btn-outline-info" onclick="verDetalle('${item.id}')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

function verDetalle(id) {
    alert('Ver detalle del registro: ' + id);
}

function exportarAuditoria() {
    alert('Función de exportación en desarrollo');
}

loadAllData();

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.audit-link-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.2)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
});
</script>

<style>
.stat-card {
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: scale(1.03);
}

.card-advanced:hover {
    transform: translateY(-5px);
}

@media (max-width: 768px) {
    .page-header-advanced h1 {
        font-size: 1.75rem !important;
    }
}
</style>

<?php include '../templates/footer.php'; ?>

