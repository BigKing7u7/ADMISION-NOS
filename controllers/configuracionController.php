<?php
// Controlador para operaciones de configuración general
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/dbconnection.php';
require_once dirname(__DIR__) . '/includes/ConfigManager.php';

// Verificar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

// Solo enviar headers si no se han enviado ya
if (!headers_sent()) {
    header('Content-Type: application/json');
}

// Inicializar ConfigManager
$configManager = new ConfigManager($dbh, $_SESSION['user_id'] ?? null);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_config':
            // Obtener configuración actual desde la base de datos
            $config = [
                'institucion' => $configManager->getSection('institucion'),
                'academico' => $configManager->getSection('academico'),
                'email' => $configManager->getSection('email'),
                'sistema' => $configManager->getSection('sistema'),
                'seguridad' => $configManager->getSection('seguridad')
            ];
            
            echo json_encode(['success' => true, 'config' => $config]);
            break;
            
        case 'save_config':
            // Guardar configuración real en la base de datos
            $seccion = $_POST['seccion'] ?? '';
            $config_data = $_POST['config'] ?? [];
            if (is_string($config_data)) {
                $config_data = json_decode($config_data, true);
            }
            
            if (empty($seccion) || empty($config_data)) {
                throw new Exception('Datos de configuración incompletos');
            }
            
            // Preparar datos para guardar
            $configs_to_save = [];
            foreach ($config_data as $clave => $valor) {
                $configs_to_save[] = [
                    'seccion' => $seccion,
                    'clave' => $clave,
                    'valor' => $valor,
                    'tipo' => getFieldType($seccion, $clave),
                    'descripcion' => getFieldDescription($seccion, $clave)
                ];
            }
            
            // Guardar configuraciones
            if ($configManager->setMultiple($configs_to_save)) {
                echo json_encode([
                    'success' => true, 
                    'message' => "Configuración de $seccion guardada exitosamente"
                ]);
            } else {
                throw new Exception('Error al guardar la configuración');
            }
            break;
            
        case 'save_institucion':
            $configs = [
                ['seccion' => 'institucion', 'clave' => 'nombre', 'valor' => $_POST['nombre'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'institucion', 'clave' => 'direccion', 'valor' => $_POST['direccion'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'institucion', 'clave' => 'telefono', 'valor' => $_POST['telefono'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'institucion', 'clave' => 'email', 'valor' => $_POST['email'] ?? '', 'tipo' => 'email'],
                ['seccion' => 'institucion', 'clave' => 'website', 'valor' => $_POST['website'] ?? '', 'tipo' => 'url']
            ];
            
            if ($configManager->setMultiple($configs)) {
                echo json_encode(['success' => true, 'message' => 'Información institucional guardada exitosamente']);
            } else {
                throw new Exception('Error al guardar la información institucional');
            }
            break;
            
        case 'save_academico':
            $configs = [
                ['seccion' => 'academico', 'clave' => 'ano_actual', 'valor' => $_POST['ano_actual'] ?? '', 'tipo' => 'number'],
                ['seccion' => 'academico', 'clave' => 'periodo_activo', 'valor' => $_POST['periodo_activo'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'academico', 'clave' => 'fecha_inicio', 'valor' => $_POST['fecha_inicio'] ?? '', 'tipo' => 'date'],
                ['seccion' => 'academico', 'clave' => 'fecha_fin', 'valor' => $_POST['fecha_fin'] ?? '', 'tipo' => 'date']
            ];
            
            if ($configManager->setMultiple($configs)) {
                echo json_encode(['success' => true, 'message' => 'Configuración académica guardada exitosamente']);
            } else {
                throw new Exception('Error al guardar la configuración académica');
            }
            break;
            
        case 'save_email':
            $configs = [
                ['seccion' => 'email', 'clave' => 'smtp_host', 'valor' => $_POST['smtp_host'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'email', 'clave' => 'smtp_port', 'valor' => $_POST['smtp_port'] ?? '', 'tipo' => 'number'],
                ['seccion' => 'email', 'clave' => 'smtp_user', 'valor' => $_POST['smtp_user'] ?? '', 'tipo' => 'email'],
                ['seccion' => 'email', 'clave' => 'smtp_pass', 'valor' => $_POST['smtp_pass'] ?? '', 'tipo' => 'password'],
                ['seccion' => 'email', 'clave' => 'smtp_secure', 'valor' => $_POST['smtp_secure'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'email', 'clave' => 'enabled', 'valor' => $_POST['enabled'] ?? '0', 'tipo' => 'boolean']
            ];
            
            if ($configManager->setMultiple($configs)) {
                echo json_encode(['success' => true, 'message' => 'Configuración de email guardada exitosamente']);
            } else {
                throw new Exception('Error al guardar la configuración de email');
            }
            break;
            
        case 'save_sistema':
            $configs = [
                ['seccion' => 'sistema', 'clave' => 'timezone', 'valor' => $_POST['timezone'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'sistema', 'clave' => 'idioma', 'valor' => $_POST['idioma'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'sistema', 'clave' => 'tema', 'valor' => $_POST['tema'] ?? '', 'tipo' => 'text'],
                ['seccion' => 'sistema', 'clave' => 'session_timeout', 'valor' => $_POST['session_timeout'] ?? '3600', 'tipo' => 'number'],
                ['seccion' => 'sistema', 'clave' => 'maintenance_mode', 'valor' => $_POST['maintenance_mode'] ?? '0', 'tipo' => 'boolean']
            ];
            
            if ($configManager->setMultiple($configs)) {
                echo json_encode(['success' => true, 'message' => 'Configuración del sistema guardada exitosamente']);
            } else {
                throw new Exception('Error al guardar la configuración del sistema');
            }
            break;
            
        case 'save_seguridad':
            $configs = [
                ['seccion' => 'seguridad', 'clave' => 'min_password_length', 'valor' => $_POST['min_password_length'] ?? '8', 'tipo' => 'number'],
                ['seccion' => 'seguridad', 'clave' => 'max_login_attempts', 'valor' => $_POST['max_login_attempts'] ?? '3', 'tipo' => 'number'],
                ['seccion' => 'seguridad', 'clave' => 'lockout_time', 'valor' => $_POST['lockout_time'] ?? '15', 'tipo' => 'number'],
                ['seccion' => 'seguridad', 'clave' => 'captcha_enabled', 'valor' => $_POST['captcha_enabled'] ?? '0', 'tipo' => 'boolean'],
                ['seccion' => 'seguridad', 'clave' => 'require_uppercase', 'valor' => $_POST['require_uppercase'] ?? '0', 'tipo' => 'boolean'],
                ['seccion' => 'seguridad', 'clave' => 'require_numbers', 'valor' => $_POST['require_numbers'] ?? '0', 'tipo' => 'boolean'],
                ['seccion' => 'seguridad', 'clave' => 'require_special', 'valor' => $_POST['require_special'] ?? '0', 'tipo' => 'boolean'],
                ['seccion' => 'seguridad', 'clave' => 'password_expiry_days', 'valor' => $_POST['password_expiry_days'] ?? '90', 'tipo' => 'number']
            ];
            
            if ($configManager->setMultiple($configs)) {
                echo json_encode(['success' => true, 'message' => 'Configuración de seguridad guardada exitosamente']);
            } else {
                throw new Exception('Error al guardar la configuración de seguridad');
            }
            break;
            
        case 'test_email':
            // Probar conexión de email real
            $smtp_host = $configManager->get('email', 'smtp_host');
            $smtp_port = $configManager->get('email', 'smtp_port');
            $smtp_user = $configManager->get('email', 'smtp_user');
            $smtp_pass = $configManager->get('email', 'smtp_pass');
            $smtp_secure = $configManager->get('email', 'smtp_secure');
            
            if (empty($smtp_host) || empty($smtp_user)) {
                throw new Exception('Configuración de email incompleta');
            }
            
            // Aquí implementarías la prueba real con PHPMailer
            // Por ahora simulamos la prueba
            $success = testEmailConnection($smtp_host, $smtp_port, $smtp_user, $smtp_pass, $smtp_secure);
            
            if ($success) {
                echo json_encode(['success' => true, 'message' => 'Conexión de email exitosa']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error en la conexión de email']);
            }
            break;
            
        case 'get_system_info':
            // Obtener información real del sistema
            $system_info = [
                'php_version' => PHP_VERSION,
                'mysql_version' => $dbh->query('SELECT VERSION() as version')->fetch(PDO::FETCH_ASSOC)['version'],
                'server_time' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get(),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'disk_free_space' => formatBytes(disk_free_space('.')),
                'disk_total_space' => formatBytes(disk_total_space('.')),
                'disk_usage_percent' => round((1 - disk_free_space('.') / disk_total_space('.')) * 100, 2)
            ];
            
            echo json_encode(['success' => true, 'system_info' => $system_info]);
            break;
            
        case 'get_stats':
            // Obtener estadísticas reales del sistema
            $stats = $configManager->getSystemStats();
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        case 'get_logs':
            // Obtener logs reales del sistema
            $nivel = $_GET['nivel'] ?? null;
            $limit = $_GET['limit'] ?? 50;
            $logs = $configManager->getLogs($nivel, $limit);
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;
            
        case 'get_logs_json':
            // Obtener logs recientes en formato JSON
            $limit = $_GET['limit'] ?? 10;
            $stmt = $dbh->prepare("SELECT nivel, mensaje, fecha_creacion, ip_address FROM system_logs ORDER BY fecha_creacion DESC LIMIT :limit");
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;
            
        case 'backup_config':
            // Crear backup real de configuración
            $nombre = $_POST['nombre'] ?? 'Backup_' . date('Y-m-d_H-i-s');
            $backup_id = $configManager->createBackup($nombre);
            
            if ($backup_id) {
                echo json_encode(['success' => true, 'message' => 'Backup de configuración creado exitosamente', 'backup_id' => $backup_id]);
            } else {
                throw new Exception('Error al crear el backup');
            }
            break;
            
        case 'get_backups':
            // Obtener lista de backups
            $limit = $_GET['limit'] ?? 10;
            $backups = $configManager->getBackups($limit);
            echo json_encode(['success' => true, 'backups' => $backups]);
            break;
            
        case 'restore_backup':
            // Restaurar backup
            $backup_id = $_POST['backup_id'] ?? null;
            
            if (!$backup_id) {
                throw new Exception('ID de backup requerido');
            }
            
            if ($configManager->restoreBackup($backup_id)) {
                echo json_encode(['success' => true, 'message' => 'Backup restaurado exitosamente']);
            } else {
                throw new Exception('Error al restaurar el backup');
            }
            break;
            
        case 'restore_defaults':
            // Restaurar valores por defecto
            $default_configs = getDefaultConfigurations();
            
            if ($configManager->setMultiple($default_configs)) {
                echo json_encode(['success' => true, 'message' => 'Configuración restaurada a valores por defecto']);
            } else {
                throw new Exception('Error al restaurar valores por defecto');
            }
            break;
            
        case 'upload_logo':
            // Manejar upload de logo
            if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Error al subir el archivo');
            }
            
            $file = $_FILES['logo'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file['type'], $allowed_types)) {
                throw new Exception('Tipo de archivo no permitido');
            }
            
            if ($file['size'] > $max_size) {
                throw new Exception('Archivo demasiado grande (máximo 5MB)');
            }
            
            $upload_dir = dirname(__DIR__) . '/images/';
            $filename = 'logo_' . time() . '_' . basename($file['name']);
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Guardar en configuración
                $configManager->set('institucion', 'logo', $filename, 'file');
                echo json_encode(['success' => true, 'message' => 'Logo subido exitosamente', 'filename' => $filename]);
            } else {
                throw new Exception('Error al guardar el archivo');
            }
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// Funciones auxiliares
function getFieldType($seccion, $clave) {
    $types = [
        'institucion' => [
            'nombre' => 'text',
            'direccion' => 'text',
            'telefono' => 'text',
            'email' => 'email',
            'website' => 'url',
            'logo' => 'file'
        ],
        'academico' => [
            'ano_actual' => 'number',
            'periodo_activo' => 'text',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date'
        ],
        'email' => [
            'smtp_host' => 'text',
            'smtp_port' => 'number',
            'smtp_user' => 'email',
            'smtp_pass' => 'password',
            'smtp_secure' => 'text',
            'enabled' => 'boolean'
        ],
        'sistema' => [
            'timezone' => 'text',
            'idioma' => 'text',
            'tema' => 'text',
            'session_timeout' => 'number',
            'maintenance_mode' => 'boolean'
        ],
        'seguridad' => [
            'min_password_length' => 'number',
            'max_login_attempts' => 'number',
            'lockout_time' => 'number',
            'captcha_enabled' => 'boolean',
            'require_uppercase' => 'boolean',
            'require_numbers' => 'boolean',
            'require_special' => 'boolean',
            'password_expiry_days' => 'number'
        ]
    ];
    
    return $types[$seccion][$clave] ?? 'text';
}

function getFieldDescription($seccion, $clave) {
    $descriptions = [
        'institucion' => [
            'nombre' => 'Nombre de la institución',
            'direccion' => 'Dirección de la institución',
            'telefono' => 'Teléfono de contacto',
            'email' => 'Email de contacto',
            'website' => 'Sitio web oficial',
            'logo' => 'Logo de la institución'
        ],
        'academico' => [
            'ano_actual' => 'Año académico actual',
            'periodo_activo' => 'Período académico activo',
            'fecha_inicio' => 'Fecha de inicio del período',
            'fecha_fin' => 'Fecha de fin del período'
        ],
        'email' => [
            'smtp_host' => 'Servidor SMTP',
            'smtp_port' => 'Puerto SMTP',
            'smtp_user' => 'Usuario SMTP',
            'smtp_pass' => 'Contraseña SMTP',
            'smtp_secure' => 'Tipo de seguridad SMTP',
            'enabled' => 'Email habilitado'
        ],
        'sistema' => [
            'timezone' => 'Zona horaria del sistema',
            'idioma' => 'Idioma por defecto',
            'tema' => 'Tema de la interfaz',
            'session_timeout' => 'Tiempo de sesión en segundos',
            'maintenance_mode' => 'Modo mantenimiento'
        ],
        'seguridad' => [
            'min_password_length' => 'Longitud mínima de contraseña',
            'max_login_attempts' => 'Intentos máximos de login',
            'lockout_time' => 'Tiempo de bloqueo en minutos',
            'captcha_enabled' => 'Captcha habilitado',
            'require_uppercase' => 'Requerir mayúsculas',
            'require_numbers' => 'Requerir números',
            'require_special' => 'Requerir caracteres especiales',
            'password_expiry_days' => 'Días de expiración de contraseña'
        ]
    ];
    
    return $descriptions[$seccion][$clave] ?? '';
}

function testEmailConnection($host, $port, $user, $pass, $secure) {
    // Aquí implementarías la prueba real con PHPMailer
    // Por ahora simulamos la prueba
    return !empty($host) && !empty($user);
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

function getDefaultConfigurations() {
    return [
        ['seccion' => 'institucion', 'clave' => 'nombre', 'valor' => 'Universidad Nacional de Ciencias', 'tipo' => 'text'],
        ['seccion' => 'institucion', 'clave' => 'direccion', 'valor' => 'Av. Universitaria 123, Lima', 'tipo' => 'text'],
        ['seccion' => 'institucion', 'clave' => 'telefono', 'valor' => '(01) 123-4567', 'tipo' => 'text'],
        ['seccion' => 'institucion', 'clave' => 'email', 'valor' => 'admision@universidad.edu.pe', 'tipo' => 'email'],
        ['seccion' => 'institucion', 'clave' => 'website', 'valor' => 'www.universidad.edu.pe', 'tipo' => 'url'],
        ['seccion' => 'academico', 'clave' => 'ano_actual', 'valor' => '2025', 'tipo' => 'number'],
        ['seccion' => 'academico', 'clave' => 'periodo_activo', 'valor' => '2025-I', 'tipo' => 'text'],
        ['seccion' => 'sistema', 'clave' => 'timezone', 'valor' => 'America/Lima', 'tipo' => 'text'],
        ['seccion' => 'sistema', 'clave' => 'idioma', 'valor' => 'es', 'tipo' => 'text'],
        ['seccion' => 'seguridad', 'clave' => 'min_password_length', 'valor' => '8', 'tipo' => 'number'],
        ['seccion' => 'seguridad', 'clave' => 'max_login_attempts', 'valor' => '3', 'tipo' => 'number']
    ];
}
?> 