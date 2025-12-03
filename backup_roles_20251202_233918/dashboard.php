<?php  
// Incluir el archivo de conexión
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
        $nombre_completo = trim($usuario['nombres'] . ' ' . $usuario['apellidos']) ?: $username;
    }
} catch (Exception $e) {
    // Si hay error, usar datos de sesión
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

// Definir configuraciones específicas por rol
$roleConfig = [
    'admin' => [
        'title' => 'Dashboard Administrativo',
        'welcome_message' => 'Panel de control completo del sistema de admisión',
        'stats_cards' => [
            ['id' => 'total_postulantes', 'title' => 'Total Postulantes', 'icon' => 'fa-users', 'color' => '#22c55e'],
            ['id' => 'inscritos', 'title' => 'Inscritos', 'icon' => 'fa-user-check', 'color' => '#3b82f6'],
            ['id' => 'matriculados', 'title' => 'Matriculados', 'icon' => 'fa-user-graduate', 'color' => '#16a34a'],
            ['id' => 'observados', 'title' => 'En Observación', 'icon' => 'fa-exclamation-triangle', 'color' => '#f59e0b'],
            ['id' => 'total_programas', 'title' => 'Programas Activos', 'icon' => 'fa-graduation-cap', 'color' => '#8b5cf6'],
            ['id' => 'total_documentos', 'title' => 'Documentos', 'icon' => 'fa-file-alt', 'color' => '#06b6d4']
        ],
        'quick_actions' => [
            ['title' => 'Nueva Inscripción', 'icon' => 'fa-user-plus', 'url' => 'inscripcion.php', 'color' => '#22c55e'],
            ['title' => 'Ver Postulantes', 'icon' => 'fa-search', 'url' => 'ver_postulantes.php', 'color' => '#3b82f6'],
            ['title' => 'Gestionar Programas', 'icon' => 'fa-cogs', 'url' => '#', 'color' => '#8b5cf6'],
            ['title' => 'Reportes', 'icon' => 'fa-chart-bar', 'url' => '#', 'color' => '#f59e0b'],
            ['title' => 'Usuarios', 'icon' => 'fa-users-cog', 'url' => '#', 'color' => '#06b6d4'],
            ['title' => 'Auditoría', 'icon' => 'fa-shield-alt', 'url' => '#', 'color' => '#ef4444']
        ]
    ],
    'secretaria' => [
        'title' => 'Dashboard Secretaría',
        'welcome_message' => 'Gestión de inscripciones y postulantes',
        'stats_cards' => [
            ['id' => 'total_postulantes', 'title' => 'Total Postulantes', 'icon' => 'fa-users', 'color' => '#22c55e'],
            ['id' => 'inscritos', 'title' => 'Inscritos', 'icon' => 'fa-user-check', 'color' => '#3b82f6'],
            ['id' => 'matriculados', 'title' => 'Matriculados', 'icon' => 'fa-user-graduate', 'color' => '#16a34a'],
            ['id' => 'inscripciones_hoy', 'title' => 'Inscripciones Hoy', 'icon' => 'fa-calendar-day', 'color' => '#f59e0b'],
            ['id' => 'documentos_pendientes', 'title' => 'Documentos Pendientes', 'icon' => 'fa-clock', 'color' => '#ef4444'],
            ['id' => 'programas_activos', 'title' => 'Programas Activos', 'icon' => 'fa-graduation-cap', 'color' => '#8b5cf6']
        ],
        'quick_actions' => [
            ['title' => 'Nueva Inscripción', 'icon' => 'fa-user-plus', 'url' => 'inscripcion.php', 'color' => '#22c55e'],
            ['title' => 'Ver Postulantes', 'icon' => 'fa-search', 'url' => 'ver_postulantes.php', 'color' => '#3b82f6'],
            ['title' => 'Revisar Documentos', 'icon' => 'fa-file-check', 'url' => 'ver_postulantes.php?filter=documentos', 'color' => '#f59e0b'],
            ['title' => 'Generar Reporte', 'icon' => 'fa-chart-bar', 'url' => '#', 'color' => '#8b5cf6']
        ]
    ],
    'verificador' => [
        'title' => 'Dashboard Verificador',
        'welcome_message' => 'Validación y revisión de documentos',
        'stats_cards' => [
            ['id' => 'documentos_pendientes', 'title' => 'Documentos Pendientes', 'icon' => 'fa-clock', 'color' => '#ef4444'],
            ['id' => 'revisados_hoy', 'title' => 'Revisados Hoy', 'icon' => 'fa-calendar-check', 'color' => '#22c55e'],
            ['id' => 'documentos_aprobados', 'title' => 'Documentos Aprobados', 'icon' => 'fa-check-circle', 'color' => '#16a34a'],
            ['id' => 'documentos_rechazados', 'title' => 'Documentos Rechazados', 'icon' => 'fa-times-circle', 'color' => '#dc2626']
        ],
        'quick_actions' => [
            ['title' => 'Revisar Documentos', 'icon' => 'fa-file-check', 'url' => 'ver_postulantes.php?filter=documentos', 'color' => '#22c55e'],
            ['title' => 'Ver Postulantes', 'icon' => 'fa-search', 'url' => 'ver_postulantes.php', 'color' => '#3b82f6'],
            ['title' => 'Reporte de Validación', 'icon' => 'fa-chart-bar', 'url' => '#', 'color' => '#f59e0b']
        ]
    ],
    'postulante' => [
        'title' => 'Mi Dashboard',
        'welcome_message' => 'Seguimiento de tu proceso de admisión',
        'stats_cards' => [
            ['id' => 'inscripciones', 'title' => 'Mis Inscripciones', 'icon' => 'fa-file-alt', 'color' => '#22c55e'],
            ['id' => 'documentos_subidos', 'title' => 'Documentos Subidos', 'icon' => 'fa-upload', 'color' => '#3b82f6'],
            ['id' => 'documentos_aprobados', 'title' => 'Documentos Aprobados', 'icon' => 'fa-check-circle', 'color' => '#16a34a'],
            ['id' => 'documentos_pendientes', 'title' => 'Documentos Pendientes', 'icon' => 'fa-clock', 'color' => '#f59e0b']
        ],
        'quick_actions' => [
            ['title' => 'Mi Perfil', 'icon' => 'fa-user', 'url' => '#', 'color' => '#22c55e'],
            ['title' => 'Subir Documentos', 'icon' => 'fa-upload', 'url' => '#', 'color' => '#3b82f6'],
            ['title' => 'Ver Estado', 'icon' => 'fa-info-circle', 'url' => '#', 'color' => '#f59e0b']
        ]
    ]
];

// Obtener configuración del rol actual
$config = $roleConfig[$rol] ?? $roleConfig['admin'];

// --- INCLUDES MODERNOS ---
$activePage = 'dashboard';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content" id="mainContent">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <h1>¡Bienvenido, <?php echo htmlspecialchars(explode(' ', $nombre_completo)[0]); ?>!</h1>
                <p><?php echo $config['welcome_message']; ?> - <?php echo date('d/m/Y'); ?></p>
            </div>
            <div class="welcome-actions">
                <?php if ($rol != 'postulante'): ?>
                <button class="btn btn-primary" onclick="location.href='inscripcion.php'">
                    <i class="fas fa-plus"></i> Nueva Inscripción
                </button>
                <button class="btn btn-secondary" onclick="location.href='ver_postulantes.php'">
                    <i class="fas fa-users"></i> Ver Postulantes
                </button>
                <?php else: ?>
                <button class="btn btn-primary" onclick="location.href='#'">
                    <i class="fas fa-user"></i> Mi Perfil
                </button>
                <button class="btn btn-secondary" onclick="location.href='#'">
                    <i class="fas fa-upload"></i> Subir Documentos
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid" id="statsGrid">
            <!-- Las tarjetas se cargarán dinámicamente según el rol -->
        </div>

        <!-- Quick Actions & Recent Activity -->
        <div class="dashboard-grid">
            <!-- Quick Actions -->
            <div class="quick-actions-section">
                <h3><i class="fas fa-bolt"></i> Acciones Rápidas</h3>
                <div class="quick-actions-grid" id="quickActionsGrid">
                    <!-- Las acciones se cargarán dinámicamente según el rol -->
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity-section">
                <h3><i class="fas fa-clock"></i> Actividad Reciente</h3>
                <div class="activity-list" id="activityList">
                    <!-- La actividad se cargará dinámicamente -->
                </div>
            </div>
        </div>

        <!-- Audit Table (Solo para Admin) -->
        <?php if ($rol == 'admin'): ?>
        <section class="audit-section">
            <header class="audit-header">
                <div class="audit-title">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Registro de Auditoría</h3>
                </div>
                <div class="audit-controls">
                    <input type="text" class="search-box" placeholder="Buscar en auditoría..." id="searchInput" onkeyup="searchTable()">
                    <button class="btn btn-secondary" onclick="exportAuditData()">
                        <i class="fas fa-download"></i> Exportar
                    </button>
                </div>
            </header>
            <table class="audit-table" id="auditTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Evento</th>
                        <th>Usuario</th>
                        <th>Fecha y Hora</th>
                        <th>IP</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>465</td>
                        <td><span class="badge badge-logout">LOGOUT</span></td>
                        <td><?php echo htmlspecialchars($username); ?></td>
                        <td><?php echo date('d/m/Y H:i:s'); ?></td>
                        <td><?php echo $_SERVER['REMOTE_ADDR'] ?? 'N/A'; ?></td>
                        <td><button class="view-btn" data-id="465">👁️ Ver</button></td>
                    </tr>
                    <tr>
                        <td>464</td>
                        <td><span class="badge badge-login">LOGIN</span></td>
                        <td><?php echo htmlspecialchars($username); ?></td>
                        <td><?php echo date('d/m/Y H:i:s', strtotime('-5 minutes')); ?></td>
                        <td><?php echo $_SERVER['REMOTE_ADDR'] ?? 'N/A'; ?></td>
                        <td><button class="view-btn" data-id="464">👁️ Ver</button></td>
                    </tr>
                </tbody>
            </table>
        </section>
        <?php endif; ?>
    </main>

<script>
// Configuración del rol para el dashboard
window.roleConfig = <?php echo json_encode($config); ?>;
</script>

<?php require_once '../templates/footer.php'; ?>
