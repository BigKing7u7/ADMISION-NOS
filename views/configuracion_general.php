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
if ($rol !== 'admin') {
    header('Location: ../auth/error.php');
    exit;
}

// Obtener datos del sistema
try {
    // Información del servidor
    $server_info = [
        'php_version' => PHP_VERSION,
        'mysql_version' => $dbh->query('SELECT VERSION() as version')->fetch(PDO::FETCH_ASSOC)['version'],
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get(),
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time')
    ];
    
    // Estadísticas del sistema
    $stats = [
        'total_usuarios' => $dbh->query("SELECT COUNT(*) FROM usuarios")->fetchColumn(),
        'total_programas' => $dbh->query("SELECT COUNT(*) FROM programa")->fetchColumn(),
        'total_modalidades' => $dbh->query("SELECT COUNT(*) FROM modalidad")->fetchColumn(),
        'total_periodos' => $dbh->query("SELECT COUNT(*) FROM proceso_admision")->fetchColumn()
    ];
    
    // Configuración vacía - será cargada por JavaScript
    $config = [];
    
} catch (PDOException $e) {
    $server_info = $stats = $config = [];
    error_log("Error al obtener datos del sistema: " . $e->getMessage());
}

$activePage = 'configuracion_general';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/configuracion-premium.css">


    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay" style="display: none;">
        <div class="loading-content">
            <div class="spinner-border text-light" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <div class="loading-message mt-3 text-light">Cargando...</div>
        </div>
    </div>

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header - Diseño Moderno Púrpura -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="flex-grow-1">
                        <h1 class="page-title">
                            <i class="fas fa-cogs"></i> 
                            Configuración General
                        </h1>
                        <p class="page-subtitle">Panel de administración del sistema</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button class="btn btn-light" id="backupBtn" title="Backup">
                            <i class="fas fa-download"></i>
                            <span class="btn-text d-none d-sm-inline">Backup</span>
                        </button>
                        <button class="btn btn-light" id="restoreBtn" title="Restaurar">
                            <i class="fas fa-undo"></i>
                            <span class="btn-text d-none d-sm-inline">Restaurar</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Dashboard de Estado del Sistema -->
            <div class="system-status-grid">
                <div class="status-card">
                    <div class="status-icon success">
                        <i class="fas fa-server"></i>
                    </div>
                    <div class="status-info">
                        <div class="status-title">Servidor</div>
                        <div class="status-value">Operativo</div>
                    </div>
                </div>
                <div class="status-card">
                    <div class="status-icon success">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="status-info">
                        <div class="status-title">Base de Datos</div>
                        <div class="status-value">Conectada</div>
                    </div>
                </div>
                <div class="status-card">
                    <div class="status-icon warning">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="status-info">
                        <div class="status-title">Email</div>
                        <div class="status-value">Configurar</div>
                    </div>
                </div>
                <div class="status-card">
                    <div class="status-icon success">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="status-info">
                        <div class="status-title">Seguridad</div>
                        <div class="status-value">Activa</div>
                    </div>
                </div>
            </div>

            <!-- Tabs de Configuración -->
            <div class="config-tabs">
                <ul class="nav nav-tabs" id="configTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="institucion-tab" data-bs-toggle="tab" data-bs-target="#institucion" type="button" role="tab">
                            <i class="fas fa-university"></i> Institución
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="academico-tab" data-bs-toggle="tab" data-bs-target="#academico" type="button" role="tab">
                            <i class="fas fa-graduation-cap"></i> Académico
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab">
                            <i class="fas fa-envelope"></i> Email
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sistema-tab" data-bs-toggle="tab" data-bs-target="#sistema" type="button" role="tab">
                            <i class="fas fa-cog"></i> Sistema
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="seguridad-tab" data-bs-toggle="tab" data-bs-target="#seguridad" type="button" role="tab">
                            <i class="fas fa-shield-alt"></i> Seguridad
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="monitoreo-tab" data-bs-toggle="tab" data-bs-target="#monitoreo" type="button" role="tab">
                            <i class="fas fa-chart-line"></i> Monitoreo
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="configTabsContent">
                    <!-- Tab Institución -->
                    <div class="tab-pane fade show active" id="institucion" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-university"></i> Información Institucional</h3>
                            <form id="institucionForm" class="config-form" data-seccion="institucion">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nombre">Nombre de la Institución *</label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="direccion">Dirección</label>
                                            <input type="text" class="form-control" id="direccion" name="direccion">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="telefono">Teléfono</label>
                                            <input type="tel" class="form-control" id="telefono" name="telefono">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" class="form-control" id="email" name="email">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="website">Sitio Web</label>
                                            <input type="url" class="form-control" id="website" name="website">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="logo">Logo de la Institución</label>
                                            <input type="file" class="form-control" id="logo" name="logo" accept="image/*" onchange="configuracion.previewLogo(this)">
                                            <small class="form-text text-muted">Formatos: JPG, PNG, GIF. Máximo 5MB.</small>
                                            <!-- BOTÓN PARA SUBIR LOGO -->
                                            <button type="button" class="btn btn-success mt-2" onclick="configuracion.uploadLogo()">
                                                <i class="fas fa-upload"></i> Subir Logo
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="logo-preview">
                                            <img id="logoPreview" src="../images/logo-mejor.jpg" alt="Logo Preview" style="max-width: 200px; max-height: 100px; display: none;">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Guardar Cambios
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Tab Académico -->
                    <div class="tab-pane fade" id="academico" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-graduation-cap"></i> Configuración Académica</h3>
                            <form id="academicoForm" class="config-form" data-seccion="academico">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Año Académico</label>
                                            <select class="form-control" name="ano_actual">
                                                <?php for($i = 2020; $i <= 2030; $i++): ?>
                                                <option value="<?php echo $i; ?>" <?php echo ($config['academico']['ano_actual'] ?? '') == $i ? 'selected' : ''; ?>>
                                                    <?php echo $i; ?>
                                                </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Período Activo</label>
                                            <select class="form-control" name="periodo_activo">
                                                <option value="2025-I" <?php echo ($config['academico']['periodo_activo'] ?? '') == '2025-I' ? 'selected' : ''; ?>>2025-I</option>
                                                <option value="2025-II" <?php echo ($config['academico']['periodo_activo'] ?? '') == '2025-II' ? 'selected' : ''; ?>>2025-II</option>
                                                <option value="2025-III" <?php echo ($config['academico']['periodo_activo'] ?? '') == '2025-III' ? 'selected' : ''; ?>>2025-III</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Fecha de Inicio</label>
                                            <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $config['academico']['fecha_inicio'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Fecha de Fin</label>
                                            <input type="date" class="form-control" name="fecha_fin" value="<?php echo $config['academico']['fecha_fin'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Configuración Académica
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Tab Email -->
                    <div class="tab-pane fade" id="email" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-envelope"></i> Configuración de Email</h3>
                            <form id="emailForm" class="config-form" data-seccion="email">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Servidor SMTP</label>
                                            <input type="text" class="form-control" name="smtp_host" value="<?php echo $config['email']['smtp_host'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Puerto</label>
                                            <input type="number" class="form-control" name="smtp_port" value="<?php echo $config['email']['smtp_port'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Usuario SMTP</label>
                                            <input type="email" class="form-control" name="smtp_user" value="<?php echo $config['email']['smtp_user'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Contraseña SMTP</label>
                                            <input type="password" class="form-control" name="smtp_pass" placeholder="••••••••">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Seguridad</label>
                                            <select class="form-control" name="smtp_secure">
                                                <option value="tls" <?php echo ($config['email']['smtp_secure'] ?? '') == 'tls' ? 'selected' : ''; ?>>TLS</option>
                                                <option value="ssl" <?php echo ($config['email']['smtp_secure'] ?? '') == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                                <option value="none" <?php echo ($config['email']['smtp_secure'] ?? '') == 'none' ? 'selected' : ''; ?>>Ninguna</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="button" class="btn btn-success w-100" id="testEmailBtn">
                                                <i class="fas fa-paper-plane"></i> Probar Conexión
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Configuración de Email
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Tab Sistema -->
                    <div class="tab-pane fade" id="sistema" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-cog"></i> Configuración del Sistema</h3>
                            <form id="sistemaForm" class="config-form" data-seccion="sistema">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Zona Horaria</label>
                                            <select class="form-control" name="timezone">
                                                <option value="America/Lima" <?php echo ($config['sistema']['timezone'] ?? '') == 'America/Lima' ? 'selected' : ''; ?>>Lima (GMT-5)</option>
                                                <option value="America/New_York" <?php echo ($config['sistema']['timezone'] ?? '') == 'America/New_York' ? 'selected' : ''; ?>>Nueva York (GMT-5)</option>
                                                <option value="Europe/Madrid" <?php echo ($config['sistema']['timezone'] ?? '') == 'Europe/Madrid' ? 'selected' : ''; ?>>Madrid (GMT+1)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Idioma</label>
                                            <select class="form-control" name="idioma">
                                                <option value="es" <?php echo ($config['sistema']['idioma'] ?? '') == 'es' ? 'selected' : ''; ?>>Español</option>
                                                <option value="en" <?php echo ($config['sistema']['idioma'] ?? '') == 'en' ? 'selected' : ''; ?>>English</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tema</label>
                                            <select class="form-control" name="tema">
                                                <option value="default" <?php echo ($config['sistema']['tema'] ?? '') == 'default' ? 'selected' : ''; ?>>Default</option>
                                                <option value="dark" <?php echo ($config['sistema']['tema'] ?? '') == 'dark' ? 'selected' : ''; ?>>Dark Mode</option>
                                                <option value="light" <?php echo ($config['sistema']['tema'] ?? '') == 'light' ? 'selected' : ''; ?>>Light Mode</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tiempo de Sesión (segundos)</label>
                                            <input type="number" class="form-control" name="session_timeout" value="<?php echo $config['sistema']['session_timeout'] ?? '3600'; ?>">
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Configuración del Sistema
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Tab Seguridad -->
                    <div class="tab-pane fade" id="seguridad" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-shield-alt"></i> Configuración de Seguridad</h3>
                            <form id="seguridadForm" class="config-form" data-seccion="seguridad">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Longitud Mínima de Contraseña</label>
                                            <input type="number" class="form-control" name="min_password_length" value="8" min="6" max="20">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Intentos Máximos de Login</label>
                                            <input type="number" class="form-control" name="max_login_attempts" value="3" min="1" max="10">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tiempo de Bloqueo (minutos)</label>
                                            <input type="number" class="form-control" name="lockout_time" value="15" min="5" max="60">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Captcha en Login</label>
                                            <select class="form-control" name="captcha_enabled">
                                                <option value="1">Habilitado</option>
                                                <option value="0">Deshabilitado</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="require_uppercase" id="requireUppercase">
                                        <label class="form-check-label" for="requireUppercase">
                                            Requerir mayúsculas en contraseña
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="require_numbers" id="requireNumbers">
                                        <label class="form-check-label" for="requireNumbers">
                                            Requerir números en contraseña
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="require_special" id="requireSpecial">
                                        <label class="form-check-label" for="requireSpecial">
                                            Requerir caracteres especiales
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Configuración de Seguridad
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Tab Monitoreo -->
                    <div class="tab-pane fade" id="monitoreo" role="tabpanel">
                        <div class="config-section">
                            <h3><i class="fas fa-chart-line"></i> Monitoreo del Sistema</h3>
                            
                            <!-- Información del Servidor -->
                            <div class="server-info-grid">
                                <div class="info-card">
                                    <div class="info-icon">
                                        <i class="fas fa-server"></i>
                                    </div>
                                    <div class="info-content">
                                        <h4>Información del Servidor</h4>
                                        <ul>
                                            <li><strong>PHP:</strong> <?php echo $server_info['php_version'] ?? 'N/A'; ?></li>
                                            <li><strong>MySQL:</strong> <?php echo $server_info['mysql_version'] ?? 'N/A'; ?></li>
                                            <li><strong>Hora del Servidor:</strong> <?php echo $server_info['server_time'] ?? 'N/A'; ?></li>
                                            <li><strong>Zona Horaria:</strong> <?php echo $server_info['timezone'] ?? 'N/A'; ?></li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="info-card">
                                    <div class="info-icon">
                                        <i class="fas fa-database"></i>
                                    </div>
                                    <div class="info-content">
                                        <h4>Estadísticas del Sistema</h4>
                                        <ul>
                                            <li><strong>Usuarios:</strong> <?php echo $stats['total_usuarios'] ?? 0; ?></li>
                                            <li><strong>Programas:</strong> <?php echo $stats['total_programas'] ?? 0; ?></li>
                                            <li><strong>Modalidades:</strong> <?php echo $stats['total_modalidades'] ?? 0; ?></li>
                                            <li><strong>Períodos:</strong> <?php echo $stats['total_periodos'] ?? 0; ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Gráfico de Actividad -->
                            <div class="activity-chart">
                                <h4>Actividad del Sistema (Últimas 24 horas)</h4>
                                <canvas id="activityChart" width="400" height="200"></canvas>
                            </div>

                            <!-- Logs del Sistema -->
                            <div class="system-logs">
                                <h4>Logs Recientes</h4>
                                <div class="logs-container" id="logsRecientes">
                                    <!-- Aquí se cargarán los logs dinámicamente -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>



        

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../js/configuracion_simple_final.js"></script>
<script>
// Gráfico de actividad del sistema
document.addEventListener('DOMContentLoaded', function() {
    const ctxActivity = document.getElementById('activityChart');
    if (ctxActivity) {
        new Chart(ctxActivity, {
            type: 'line',
            data: {
                labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00', '24:00'],
                datasets: [{
                    label: 'Usuarios Activos',
                    data: [5, 2, 8, 15, 12, 10, 6],
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 5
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
    }
    
    // NO cargar información del sistema aquí para evitar conflictos
    console.log('Gráfico de actividad inicializado');
});
</script>

<?php include '../templates/footer.php'; ?> 