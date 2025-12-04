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
    'secretario' => [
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
    'revisor' => [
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
                <div class="activity-list" id="recentActivityList">
                    <!-- La actividad se cargará dinámicamente -->
                </div>
            </div>
        </div>

        <style>
        /* ==========================================
           DASHBOARD LAYOUT STYLES (Dark Mode Compatible)
           ========================================== */
        .welcome-section {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 32px;
            box-shadow: 0 10px 40px -10px rgba(16, 185, 129, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-content h1 {
            color: white;
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .welcome-content p {
            color: rgba(255, 255, 255, 0.9);
            margin: 0;
            font-size: 1.05rem;
        }

        .welcome-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .welcome-actions .btn {
            border-radius: 10px !important;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .quick-actions-section,
        .recent-activity-section {
            background: var(--card-bg);
            border: var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
        }

        .quick-actions-section h3,
        .recent-activity-section h3 {
            margin: 0 0 20px 0;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quick-actions-section h3 i,
        .recent-activity-section h3 i {
            color: var(--primary, #10b981);
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 16px;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .welcome-section {
                padding: 24px;
            }
            .welcome-content h1 {
                font-size: 1.5rem;
            }
        }
        </style>

        <style>
        /* ==========================================
           RECENT ACTIVITY STYLES (Dark Mode Compatible)
           ========================================== */
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px;
            background: var(--card-bg);
            border: var(--border);
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        .activity-item:hover {
            transform: translateX(4px);
            box-shadow: var(--shadow-sm);
        }

        .activity-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .activity-content {
            flex: 1;
            min-width: 0;
        }

        .activity-text {
            margin: 0 0 4px 0;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-main);
            line-height: 1.4;
        }

        .activity-time {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        .empty-state .icon-wrapper {
            width: 60px;
            height: 60px;
            margin: 0 auto 16px;
            background: rgba(var(--primary-rgb, 16, 185, 129), 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary, #10b981);
        }

        .empty-state p {
            margin: 8px 0 4px;
            font-weight: 600;
            color: var(--text-main);
        }

        .empty-state small {
            color: var(--text-muted);
        }
        </style>

        <style>
        /* ==========================================
           DASHBOARD STYLES & THEME MAPPING
           ========================================== */
        :root {
            /* Mapeo de variables locales a variables del sistema (design-system.css) */
            --card-bg: var(--surface-primary, #ffffff);
            --card-radius: var(--radius-xl, 16px);
            --card-shadow: var(--shadow-lg, 0 10px 15px -3px rgba(0,0,0,0.1));
            --border: 1px solid var(--border-primary, #e5e7eb);
            --text-main: var(--text-primary, #111827);
            --text-muted: var(--text-secondary, #6b7280);
            --bg-main: var(--surface-secondary, #f9fafb);
        }

        /* Corrección para Dark Mode explícito si es necesario */
        [data-theme="dark"] {
            --card-bg: var(--surface-primary, #1a202e);
            --text-main: var(--text-primary, #ffffff);
            --text-muted: var(--text-secondary, #9ca3af);
            --border: 1px solid var(--border-primary, rgba(255,255,255,0.1));
        }

        /* Quick Action Cards - Fix Underline & Styles */
        .quick-action-card {
            text-decoration: none !important; /* Fix visual glitch */
            color: inherit;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: var(--card-bg);
            border: var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease-out forwards;
            opacity: 0;
        }

        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow);
            text-decoration: none !important;
            border-color: var(--action-color, var(--primary));
        }

        .quick-action-card span {
            margin-top: 12px;
            font-weight: 600;
            color: var(--text-main);
            text-align: center;
            font-size: 0.95rem;
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 8px;
            transition: transform 0.3s ease;
        }

        .quick-action-card:hover .action-icon {
            transform: scale(1.1) rotate(5deg);
        }

        /* Audit Table Styles Improved */
        .audit-section {
            background: var(--card-bg);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            padding: 24px;
            border: var(--border);
            margin-top: 24px;
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .audit-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .audit-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .audit-title i {
            font-size: 1.5rem;
            color: var(--primary, #10b981);
            background: rgba(16, 185, 129, 0.1);
            padding: 10px;
            border-radius: 10px;
        }

        .audit-title h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .audit-controls {
            display: flex;
            gap: 10px;
        }

        .search-box {
            padding: 10px 16px;
            border: var(--border);
            background: var(--bg-main);
            color: var(--text-main);
            border-radius: 8px;
            font-size: 0.95rem;
            width: 250px;
            transition: all 0.3s ease;
        }

        .search-box:focus {
            border-color: var(--primary, #10b981);
            outline: none;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .audit-table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: var(--border);
        }

        .audit-table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        .audit-table th {
            background: var(--bg-main);
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: var(--border);
        }

        .audit-table td {
            padding: 16px;
            border-bottom: var(--border);
            color: var(--text-main);
            font-size: 0.95rem;
        }

        .audit-table tr:last-child td {
            border-bottom: none;
        }

        .audit-table tr:hover {
            background-color: var(--bg-main);
        }

        /* Badges */
        .badge-login {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .badge-login::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #16a34a;
            border-radius: 50%;
        }

        .badge-logout {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .badge-logout::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #dc2626;
            border-radius: 50%;
        }

        .view-btn {
            padding: 6px 12px;
            background: transparent;
            border: 1px solid var(--primary, #10b981);
            border-radius: 6px;
            color: var(--primary, #10b981);
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .view-btn:hover {
            background: var(--primary, #10b981);
            color: white;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Staggered animation delays for cards */
        .quick-action-card:nth-child(1) { animation-delay: 0.1s; }
        .quick-action-card:nth-child(2) { animation-delay: 0.2s; }
        .quick-action-card:nth-child(3) { animation-delay: 0.3s; }
        .quick-action-card:nth-child(4) { animation-delay: 0.4s; }
        .quick-action-card:nth-child(5) { animation-delay: 0.5s; }
        .quick-action-card:nth-child(6) { animation-delay: 0.6s; }
        </style>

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
                    <button class="btn btn-secondary" id="exportAuditBtn">
                        <i class="fas fa-download"></i> Exportar
                    </button>
                </div>
            </header>
            <div class="audit-table-container">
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
                        <!-- Se llena dinámicamente -->
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </main>

    
    <script>
        // Pasar configuración al script externo (ANTES de cargar dashboard.js)
        window.roleConfig = <?php echo json_encode($config); ?>;
        window.userRole = '<?php echo $rol; ?>';
    </script>

<?php require_once '../templates/footer.php'; ?>
