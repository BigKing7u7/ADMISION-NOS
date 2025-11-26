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
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 32px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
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
        
        .btn-primary {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            border-color: #8b5cf6;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
            border-color: #7c3aed;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4);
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
        
        /* Status cards del sistema */
        .system-status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .status-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s ease;
        }
        
        .status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .status-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .status-icon.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .status-icon.warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .status-icon.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .status-info {
            flex: 1;
        }
        
        .status-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .status-value {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        /* Tabs de configuración */
        .config-tabs {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .nav-tabs {
            border: none;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 0 24px;
        }
        
        .nav-tabs .nav-link {
            border: none;
            border-radius: 0;
            padding: 16px 24px;
            color: #6b7280;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-tabs .nav-link:hover {
            color: #8b5cf6;
            background: rgba(139, 92, 246, 0.1);
        }
        
        .nav-tabs .nav-link.active {
            color: #8b5cf6;
            background: white;
            border-bottom: 3px solid #8b5cf6;
        }
        
        .tab-content {
            padding: 32px;
        }
        
        /* Secciones de configuración */
        .config-section h3 {
            color: #374151;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            display: block;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 12px 16px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }
        
        .form-control:focus {
            border-color: #8b5cf6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
            outline: none;
        }
        
        /* Logo upload */
        .logo-upload {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .logo-preview {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e5e7eb;
        }
        
        .logo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Información del servidor */
        .server-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .info-card {
            background: #f8fafc;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            display: flex;
            gap: 16px;
        }
        
        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
        }
        
        .info-content h4 {
            color: #374151;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        .info-content ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .info-content li {
            color: #6b7280;
            margin-bottom: 4px;
            font-size: 0.875rem;
        }
        
        /* Logs del sistema */
        .system-logs {
            margin-top: 32px;
        }
        
        .logs-container {
            background: #f8fafc;
            border-radius: 14px;
            padding: 24px 18px;
            max-height: 350px;
            overflow-y: auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .log-entry {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 14px;
            font-family: 'JetBrains Mono', 'Fira Mono', 'Consolas', monospace;
            font-size: 1rem;
            background: #fff;
            border-radius: 10px;
            padding: 12px 18px;
            border-left: 5px solid #e5e7eb;
            color: #222;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
            transition: background 0.2s;
        }
        
        .log-entry:last-child { margin-bottom: 0; }
        
        .log-time {
            color: #64748b;
            min-width: 70px;
            font-weight: 500;
        }
        
        .log-level {
            font-weight: 700;
            font-size: 0.95rem;
            padding: 2px 12px;
            border-radius: 6px;
            letter-spacing: 1px;
            margin-right: 8px;
            color: #fff;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        
        .log-level.log-info { background: #3b82f6; }
        
        .log-level.log-warning { background: #f59e0b; }
        
        .log-level.log-success { background: #10b981; }
        
        .log-level.log-error { background: #ef4444; }
        
        .log-message {
            color: #222;
            font-size: 1rem;
            flex: 1;
            word-break: break-word;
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
            
            .system-status-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .server-info-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            
            .nav-tabs {
                flex-wrap: wrap;
            }
            
            .nav-tabs .nav-link {
                flex: 1;
                min-width: 120px;
            }
        }
        
        @media (max-width: 576px) {
            .system-status-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .tab-content {
                padding: 20px;
            }
        }
        
        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-content {
            text-align: center;
        }
        
        /* Toast Notifications */
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            border-radius: 8px;
            padding: 16px 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            z-index: 10000;
            max-width: 400px;
        }
        
        .toast-notification.show {
            transform: translateX(0);
        }
        
        .toast-notification.success {
            border-left: 4px solid #10b981;
        }
        
        .toast-notification.error {
            border-left: 4px solid #ef4444;
        }
        
        .toast-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .toast-content i {
            font-size: 1.2rem;
        }
        
        .toast-notification.success .toast-content i {
            color: #10b981;
        }
        
        .toast-notification.error .toast-content i {
            color: #ef4444;
        }
        
        /* Log Styles */
        .log-entry {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 8px;
            border-left: 4px solid;
        }
        
        .log-entry.log-info {
            background: rgba(59, 130, 246, 0.1);
            border-left-color: #3b82f6;
        }
        
        .log-entry.log-warning {
            background: rgba(245, 158, 11, 0.1);
            border-left-color: #f59e0b;
        }
        
        .log-entry.log-success {
            background: rgba(16, 185, 129, 0.1);
            border-left-color: #10b981;
        }
        
        .log-entry.log-error {
            background: rgba(239, 68, 68, 0.1);
            border-left-color: #ef4444;
        }
        
        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }
        
        .log-level {
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
        }
        
        .log-time {
            font-size: 0.75rem;
            color: #6b7280;
        }
        
        .log-message {
            font-size: 0.875rem;
            color: #374151;
        }
        
        .log-ip {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 4px;
        }

        /* Gráfico de actividad */
        .activity-chart {
            height: 160px;
            max-width: 100%;
            overflow: hidden;
            margin-bottom: 32px;
            background: #f8fafc;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 18px 8px 8px 8px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .activity-chart h4 {
            margin-bottom: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            color: #4b5563;
        }
        .activity-chart canvas {
            margin-top: 0;
            width: 100% !important;
            height: 100% !important;
            max-height: 120px !important;
            display: block;
        }
</style>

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