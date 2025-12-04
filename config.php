<?php
// config_optimizada.php – Configuración optimizada para la nueva base de datos
// Versión: 2.1 Optimizada + Seguridad
// Fecha: 2025-01-27

// =====================================================
// CARGA DE VARIABLES DE ENTORNO (.env)
// =====================================================

// Función simple para cargar archivo .env
function loadEnv($path) {
    if (!file_exists($path)) {
        die("ERROR: Archivo .env no encontrado en: $path<br>Por favor copia .env.example como .env y configúralo.");
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Ignorar comentarios y líneas vacías
        if (strpos(trim($line), '#') === 0 || empty(trim($line))) {
            continue;
        }
        
        // Parsear la línea KEY=VALUE
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        
        // Guardar SOLO en $_ENV (NO definir constantes aquí)
        $_ENV[$key] = $value;
    }
}

// Cargar variables de entorno
loadEnv(__DIR__ . '/.env');

// Base URL de la app (ajústalo si cambias la carpeta "PPP")
if (!defined('BASE_URL')) {
    define('BASE_URL', '/PPP/');
}

// =====================================================
// CONFIGURACIÓN DE BASE DE DATOS (desde .env)
// =====================================================

// Base de datos desde variables de entorno
if (!defined('DB_HOST')) define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', $_ENV['DB_NAME'] ?? 'admisionnos');
if (!defined('DB_USER')) define('DB_USER', $_ENV['DB_USER'] ?? 'root');
if (!defined('DB_PASS')) define('DB_PASS', $_ENV['DB_PASS'] ?? '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Configuración de conexión PDO optimizada
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// =====================================================
// CONFIGURACIÓN DE ARCHIVOS OPTIMIZADA
// =====================================================

// Directorios de archivos
define('UPLOADS_DIR', __DIR__ . '/uploads/');
define('FICHAS_DIR', __DIR__ . '/fichas/');
define('LOGS_DIR',    __DIR__ . '/logs/');
define('BACKUPS_DIR', __DIR__ . '/backups/');

// Documentos descargables (rutas relativas desde la raíz)
define('DOCS_DIR', __DIR__ . '/docs/');
define('DOC_BECAS_CUADRO', 'docs/becas/250818071627_cuadro-de-merito2025.pdf');

// Configuración de archivos mejorada
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB (aumentado)
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg', 
    'image/jpg', 
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// Documentos obligatorios según la nueva BD (IDs 1-5)
define('DOCUMENTOS_OBLIGATORIOS', [1, 2, 3, 4, 5]);

// =====================================================
// CONFIGURACIÓN DE CÓDIGOS Y SISTEMA
// =====================================================

// Configuración de códigos de inscripción
define('CODIGO_PREFIX', 'INS-');
define('CODIGO_YEAR', date('Y'));

// Configuración de auditoría
define('AUDIT_ENABLED', true);
define('AUDIT_RETENTION_DAYS', 365); // Retener auditoría por 1 año

// Configuración de logs
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR, CRITICAL
define('LOG_RETENTION_DAYS', 90); // Retener logs por 90 días

// =====================================================
// CONFIGURACIÓN DE SEGURIDAD
// =====================================================

// Configuración de sesiones (desde .env con fallback)
define('SESSION_TIMEOUT', $_ENV['SESSION_TIMEOUT'] ?? 3600); // 1 hora en segundos
define('MAX_LOGIN_ATTEMPTS', $_ENV['MAX_LOGIN_ATTEMPTS'] ?? 5);
define('LOCKOUT_DURATION', $_ENV['LOCKOUT_DURATION'] ?? 900); // 15 minutos en segundos

// Configuración de contraseñas
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_SPECIAL', true);

// =====================================================
// HEADERS DE SEGURIDAD HTTP
// =====================================================

// Configurar headers de seguridad (protección contra ataques)
if (!headers_sent()) {
    // Prevenir clickjacking
    header("X-Frame-Options: SAMEORIGIN");
    
    // Prevenir MIME type sniffing
    header("X-Content-Type-Options: nosniff");
    
    // Activar protección XSS del navegador
    header("X-XSS-Protection: 1; mode=block");
    
    // Control de referrer
    header("Referrer-Policy: strict-origin-when-cross-origin");
    
    // Content Security Policy (CSP) - ACTUALIZADO para permitir CDNs del proyecto
    header("Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdn.datatables.net https://cdnjs.cloudflare.com; " .
        "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
        "img-src 'self' data: https: blob:; " .
        "connect-src 'self' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net https://cdnjs.cloudflare.com;"
    );
}

// =====================================================
// CONFIGURACIÓN DE API EXTERNA
// =====================================================

// Token externo (API DNI) - Desde .env
define('API_TOKEN_DNI', $_ENV['API_TOKEN_DNI'] ?? '');

// Configuración de API
define('API_TIMEOUT', 30); // 30 segundos
define('API_RETRY_ATTEMPTS', 3);

// =====================================================
// CONFIGURACIÓN DE REPORTES Y EXPORTACIÓN
// =====================================================

// Configuración de exportación
define('EXPORT_MAX_RECORDS', 10000);
define('EXPORT_FORMATS', ['excel', 'pdf', 'csv']);

// Configuración de reportes
define('REPORT_CACHE_DURATION', 3600); // 1 hora en segundos

// =====================================================
// CONFIGURACIÓN DE NOTIFICACIONES
// =====================================================

// Configuración de email
define('EMAIL_ENABLED', true);
define('EMAIL_SMTP_HOST', 'localhost');
define('EMAIL_SMTP_PORT', 587);
define('EMAIL_SMTP_USERNAME', '');
define('EMAIL_SMTP_PASSWORD', '');
define('EMAIL_FROM_ADDRESS', 'noreply@universidad.edu.pe');
define('EMAIL_FROM_NAME', 'Sistema de Admisión');

// =====================================================
// CONFIGURACIÓN DE CACHE Y RENDIMIENTO
// =====================================================

// Configuración de cache
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 1800); // 30 minutos en segundos
define('CACHE_DIR', __DIR__ . '/cache/');

// Configuración de paginación
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// =====================================================
// CONFIGURACIÓN DE DESARROLLO
// =====================================================

// Modo debug
define('DEBUG_MODE', false);
define('SHOW_SQL_QUERIES', false);
define('LOG_SQL_QUERIES', true);

// Configuración de errores
define('ERROR_REPORTING', E_ALL);
define('DISPLAY_ERRORS', false);
define('LOG_ERRORS', true);

// =====================================================
// INICIALIZACIÓN DE DIRECTORIOS
// =====================================================

// Asegurarse de que existan los directorios
$directories = [
    UPLOADS_DIR,
    FICHAS_DIR,
    LOGS_DIR,
    BACKUPS_DIR,
    CACHE_DIR,
    UPLOADS_DIR . 'fotos',
    UPLOADS_DIR . 'documentos',
    UPLOADS_DIR . 'profiles',
    UPLOADS_DIR . 'temp'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// =====================================================
// CONFIGURACIÓN DE ZONA HORARIA
// =====================================================

// Configurar zona horaria
date_default_timezone_set('America/Lima');

// =====================================================
// SISTEMA DE LOGGING DE ACCIONES CRÍTICAS
// =====================================================

// Incluir sistema de logging para auditoría y trazabilidad
require_once __DIR__ . '/includes/logger.php';

// Incluir helper para auditoría automática vía triggers
require_once __DIR__ . '/includes/audit_helper.php';

// Incluir helper para protección CSRF
require_once __DIR__ . '/includes/csrf_helper.php';

// =====================================================
// CONSTANTES DE ESTADOS Y VALORES
// =====================================================

// Estados de inscripción
define('ESTADO_PENDIENTE', 1);
define('ESTADO_INSCRITO', 2);
define('ESTADO_OBSERVADO', 3);
define('ESTADO_MATRICULADO', 4);
define('ESTADO_RECHAZADO', 5);
define('ESTADO_CANCELADO', 6);

// Roles de usuario
define('ROL_ADMIN', 'admin');
define('ROL_SECRETARIO', 'secretario');
define('ROL_REVISOR', 'revisor');
define('ROL_CONSULTOR', 'consultor');

// Niveles de log
if (!defined('LOG_DEBUG')) {
    define('LOG_DEBUG', 'DEBUG');
}
if (!defined('LOG_INFO')) {
    define('LOG_INFO', 'INFO');
}
if (!defined('LOG_WARNING')) {
    define('LOG_WARNING', 'WARNING');
}
if (!defined('LOG_ERROR')) {
    define('LOG_ERROR', 'ERROR');
}
if (!defined('LOG_CRITICAL')) {
    define('LOG_CRITICAL', 'CRITICAL');
}

// =====================================================
// FUNCIONES DE UTILIDAD
// =====================================================

/**
 * Obtener configuración de la base de datos
 */
function getDatabaseConfig() {
    return [
        'host' => DB_HOST,
        'dbname' => DB_NAME,
        'username' => DB_USER,
        'password' => DB_PASS,
        'charset' => DB_CHARSET,
        'options' => DB_OPTIONS
    ];
}

/**
 * Verificar si el sistema está en modo mantenimiento
 */
function isMaintenanceMode() {
    // Esta función debería consultar la tabla configuracion
    // Por ahora retorna false
    return false;
}

/**
 * Obtener configuración del sistema
 */
function getSystemConfig($key = null) {
    // Esta función debería consultar la tabla configuracion
    // Por ahora retorna valores por defecto
    $config = [
        'nombre_universidad' => 'Universidad Nacional de San Martín',
        'version' => '2.0',
        'mantenimiento' => false
    ];
    
    return $key ? ($config[$key] ?? null) : $config;
}

/**
 * Log de errores personalizado
 */
function logError($message, $context = []) {
    if (LOG_ERRORS) {
        $logMessage = date('Y-m-d H:i:s') . " - ERROR: " . $message;
        if (!empty($context)) {
            $logMessage .= " - Context: " . json_encode($context);
        }
        error_log($logMessage, 3, LOGS_DIR . 'system_errors.log');
    }
}

/**
 * Log de información personalizado
 */
function logInfo($message, $context = []) {
    if (LOG_LEVEL === 'DEBUG' || LOG_LEVEL === 'INFO') {
        $logMessage = date('Y-m-d H:i:s') . " - INFO: " . $message;
        if (!empty($context)) {
            $logMessage .= " - Context: " . json_encode($context);
        }
        error_log($logMessage, 3, LOGS_DIR . 'system_info.log');
    }
}

// =====================================================
// CONFIGURACIÓN DE ERROR HANDLING
// =====================================================

// Configurar manejo de errores
if (LOG_ERRORS) {
    set_error_handler(function($severity, $message, $file, $line) {
        logError("PHP Error: $message in $file on line $line", [
            'severity' => $severity,
            'file' => $file,
            'line' => $line
        ]);
    });
}

// Configurar manejo de excepciones
set_exception_handler(function($exception) {
    logError("Uncaught Exception: " . $exception->getMessage(), [
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
    
    if (DEBUG_MODE) {
        echo "Error: " . $exception->getMessage();
    } else {
        echo "Ha ocurrido un error interno. Por favor, inténtelo más tarde.";
    }
});

// =====================================================
// CONFIGURACIÓN DE SESIÓN
// =====================================================

// Configurar sesiones
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// CONFIGURACIÓN DE MEMORIA Y TIEMPO
// =====================================================

// Configurar límites
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 300); // 5 minutos
ini_set('max_input_time', 60); // 1 minuto

// =====================================================
// VALIDACIÓN FINAL
// =====================================================

// Verificar que las constantes críticas estén definidas
$required_constants = [
    'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS',
    'UPLOADS_DIR', 'FICHAS_DIR', 'LOGS_DIR'
];

foreach ($required_constants as $constant) {
    if (!defined($constant)) {
        die("Error: La constante $constant no está definida.");
    }
}

// Verificar que los directorios existan
$required_directories = [UPLOADS_DIR, FICHAS_DIR, LOGS_DIR];
foreach ($required_directories as $dir) {
    if (!is_dir($dir)) {
        die("Error: El directorio $dir no existe y no se pudo crear.");
    }
}

// =====================================================
// MENSAJE DE INICIALIZACIÓN
// =====================================================

if (DEBUG_MODE) {
    logInfo("Sistema de configuración inicializado correctamente", [
        'version' => '2.0',
        'database' => DB_NAME,
        'debug_mode' => DEBUG_MODE
    ]);
}

?>
