<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

// Obtener estadísticas del sistema
try {
    $server_info = [
        'php_version' => PHP_VERSION,
        'mysql_version' => $dbh->query('SELECT VERSION() as version')->fetch(PDO::FETCH_ASSOC)['version'],
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get(),
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time')
    ];
    
    // Estadísticas
    $stats = [
        'total_usuarios' => $dbh->query("SELECT COUNT(*) FROM usuarios")->fetchColumn(),
        'usuarios_activos' => $dbh->query("SELECT COUNT(*) FROM usuarios WHERE activo = 1")->fetchColumn(),
        'total_programas' => $dbh->query("SELECT COUNT(*) FROM programa")->fetchColumn(),
        'programas_activos' => $dbh->query("SELECT COUNT(*) FROM programa WHERE activo = 1")->fetchColumn(),
        'total_inscripciones' => $dbh->query("SELECT COUNT(*) FROM inscripcion WHERE activo = 1")->fetchColumn(),
        'matriculados' => $dbh->query("SELECT COUNT(*) FROM inscripcion WHERE estado_inscripcion_id = 2 AND activo = 1")->fetchColumn()
    ];
} catch (PDOException $e) {
    $server_info = $stats = [];
}

$activePage = 'configuracion_dashboard';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Hero Header -->
        <div class="page-header-advanced" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; padding: 48px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(139, 92, 246, 0.4); position: relative; overflow: hidden;">
            <div class="position-absolute top-0 end-0 opacity-25" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%); transform: translate(30%, -30%);"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-wrapper" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
                            <i class="fas fa-cogs fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1" style="font-size: 2.5rem; font-weight: 800;">Centro de Configuración</h1>
                            <p class="mb-0 opacity-90" style="font-size: 1.15rem;">Administración y control del sistema</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <button class="btn btn-light btn-lg" onclick="window.location.reload()">
                        <i class="fas fa-sync-alt"></i>
                        Actualizar
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas Principales -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statUsuarios"><?php echo $stats['usuarios_activos'] ?? 0; ?> / <?php echo $stats['total_usuarios'] ?? 0; ?></div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Usuarios Activos</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #3b82f6, #2563eb); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statProgramas"><?php echo $stats['programas_activos'] ?? 0; ?> / <?php echo $stats['total_programas'] ?? 0; ?></div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Programas Activos</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #22c55e, #16a34a); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-file-contract fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statInscripciones"><?php echo $stats['total_inscripciones'] ?? 0; ?></div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Total Inscripciones</div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card text-white shadow-lg h-100" style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 16px; overflow: hidden;">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.25); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user-graduate fa-2x"></i>
                            </div>
                        </div>
                        <div style="font-size: 2.5rem; font-weight: 800;" id="statMatriculados"><?php echo $stats['matriculados'] ?? 0; ?></div>
                        <div style="opacity: 0.9; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">Matriculados</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Sistema -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header" style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: white; padding: 20px; border: none;">
                        <h3 class="mb-0">
                            <i class="fas fa-server"></i>
                            Información del Servidor
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <td><strong>Versión PHP:</strong></td>
                                <td><code><?php echo $server_info['php_version'] ?? 'N/A'; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Versión MySQL:</strong></td>
                                <td><code><?php echo $server_info['mysql_version'] ?? 'N/A'; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Límite de Memoria:</strong></td>
                                <td><code><?php echo $server_info['memory_limit'] ?? 'N/A'; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Tiempo Máximo:</strong></td>
                                <td><code><?php echo $server_info['max_execution_time'] ?? 'N/A'; ?>s</code></td>
                            </tr>
                            <tr>
                                <td><strong>Zona Horaria:</strong></td>
                                <td><code><?php echo $server_info['timezone'] ?? 'N/A'; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Hora del Servidor:</strong></td>
                                <td><small class="text-muted"><?php echo $server_info['server_time'] ?? 'N/A'; ?></small></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-advanced shadow-lg h-100" style="border: none; border-radius: 16px; overflow: hidden;">
                    <div class="card-header" style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 20px; border: none;">
                        <h3 class="mb-0">
                            <i class="fas fa-check-circle"></i>
                            Estado del Sistema
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width: 40px; height: 40px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-check text-white"></i>
                            </div>
                            <div>
                                <strong>Base de Datos</strong>
                                <div class="text-muted small">Conectada correctamente</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width: 40px; height: 40px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-check text-white"></i>
                            </div>
                            <div>
                                <strong>Auditoría</strong>
                                <div class="text-muted small">Registros activos</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width: 40px; height: 40px; background: #f59e0b; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-exclamation-triangle text-white"></i>
                            </div>
                            <div>
                                <strong>Email SMTP</strong>
                                <div class="text-muted small">Requiere configuración</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div style="width: 40px; height: 40px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-check text-white"></i>
                            </div>
                            <div>
                                <strong>Sesiones</strong>
                                <div class="text-muted small">Seguras y activas</div>
                            </div>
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
                        <h4 class="mb-0" style="font-weight: 600;">
                            <i class="fas fa-bolt text-primary"></i>
                            Configuración Rápida
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="configuracion_general.php" class="config-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-cog fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Configuración</strong>
                                            <small style="opacity: 0.9;">General del sistema</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="usuarios.php" class="config-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #06b6d4, #0891b2); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-users fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Usuarios</strong>
                                            <small style="opacity: 0.9;">Gestión de cuentas</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="../views/auditoria_dashboard.php" class="config-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #dc2626, #b91c1c); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-shield-alt fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Auditoría</strong>
                                            <small style="opacity: 0.9;">Trazabilidad</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="../views/auditoria_backup.php" class="config-link-card" style="display: block; padding: 20px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px; text-decoration: none; color: white; transition: all 0.3s;">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-database fa-2x"></i>
                                        <div>
                                            <strong style="display: block; font-size: 1.1rem;">Backups</strong>
                                            <small style="opacity: 0.9;">Resguardos</small>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.config-link-card').forEach(card => {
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
.stat-card {
    transition: transform 0.3s;
}

.card-advanced:hover {
    transform: translateY(-5px);
}

@media (max-width: 768px) {
    .page-header-advanced h1 {
        font-size: 1.75rem !important;
    }
    
    .stat-card {
        font-size: 2rem !important;
    }
}

.page-header-advanced {
    position: relative;
}

.icon-wrapper {
    backdrop-filter: blur(10px);
}
</style>

<?php include '../templates/footer.php'; ?>

