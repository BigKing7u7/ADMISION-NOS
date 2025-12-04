<?php
// Controlador para estadísticas dinámicas del dashboard basadas en roles
// Asegurar que no haya espacios antes de esta línea

// Configurar manejo de errores para JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/dashboard_errors.log');

require_once '../config.php';
require_once '../includes/dbconnection.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

// Verificar que sea una petición POST o GET (para exportar)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener datos JSON (si es POST) o GET
$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
} else {
    $action = $_GET['action'] ?? '';
}

try {
    // Verificar que la conexión a la base de datos esté disponible
    if (!isset($dbh) || !$dbh) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Verificar que la sesión esté activa
    if (!isset($_SESSION['rol']) || !isset($_SESSION['user_id'])) {
        throw new Exception('Sesión no válida');
    }
    
    switch ($action) {
        case 'get_stats':
            getStatsByRole($dbh, $_SESSION['rol']);
            break;
        case 'get_activity':
            getRecentActivity($dbh, $_SESSION['rol']);
            break;
        case 'get_user_info':
            getUserInfo($dbh, $_SESSION['user_id']);
            break;
        case 'get_chart_data':
            getChartData($dbh, $_SESSION['rol']);
            break;
        case 'get_audit_logs':
            getAuditLogs($dbh);
            break;
        case 'export_audit_logs':
            exportAuditLogs($dbh);
            break;
        default:
            throw new Exception('Acción no válida: ' . $action);
    }
} catch (Exception $e) {
    error_log("Dashboard Stats Error: " . $e->getMessage() . " - Action: " . $action);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(500);
        echo json_encode([
            'error' => 'Error interno del servidor',
            'message' => $e->getMessage(),
            'action' => $action
        ]);
    } else {
        die("Error: " . $e->getMessage());
    }
} catch (PDOException $e) {
    error_log("Dashboard Stats PDO Error: " . $e->getMessage() . " - Action: " . $action);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(500);
        echo json_encode([
            'error' => 'Error de base de datos',
            'message' => $e->getMessage(),
            'action' => $action
        ]);
    } else {
        die("Error de base de datos: " . $e->getMessage());
    }
}

// Función para obtener estadísticas basadas en el rol del usuario
function getStatsByRole($dbh, $rol) {
    $stats = [];
    
    switch ($rol) {
        case 'admin':
            $stats = getAdminStats($dbh);
            break;
        case 'secretario':
            $stats = getSecretariaStats($dbh);
            break;
        case ' revisor':
            $stats = getVerificadorStats($dbh);
            break;
        case 'postulante':
            $stats = getPostulanteStats($dbh, $_SESSION['user_id']);
            break;
        default:
            $stats = getBasicStats($dbh);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

// Estadísticas para administrador
function getAdminStats($dbh) {
    try {
        // Estadísticas de postulantes
        $postulantes = ['total_postulantes' => 0, 'inscritos' => 0, 'matriculados' => 0, 'observados' => 0];
        try {
            $postulantesStmt = $dbh->query("SELECT 
                COUNT(*) as total_postulantes,
                SUM(CASE WHEN estado_inscripcion = 0 THEN 1 ELSE 0 END) as inscritos,
                SUM(CASE WHEN estado_inscripcion = 1 THEN 1 ELSE 0 END) as matriculados,
                SUM(CASE WHEN estado_inscripcion = 2 THEN 1 ELSE 0 END) as observados
            FROM postulante");
            $postulantes = $postulantesStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        // Estadísticas de programas
        $total_programas = 0;
        try {
            $programasStmt = $dbh->query("SELECT COUNT(*) as total_programas FROM programa");
            $total_programas = $programasStmt->fetchColumn();
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        // Estadísticas de documentos
        $documentos = ['total_documentos' => 0, 'pendientes' => 0, 'aprobados' => 0, 'rechazados' => 0];
        try {
            $docsStmt = $dbh->query("SELECT 
                COUNT(*) as total_documentos,
                SUM(CASE WHEN estado_documento = 0 THEN 1 ELSE 0 END) as pendientes,
                SUM(CASE WHEN estado_documento = 1 THEN 1 ELSE 0 END) as aprobados,
                SUM(CASE WHEN estado_documento = 2 THEN 1 ELSE 0 END) as rechazados
            FROM documento");
            $documentos = $docsStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        // Estadísticas de usuarios
        $usuarios = ['total_usuarios' => 0, 'admins' => 0, 'secretarias' => 0, 'verificadores' => 0];
        try {
            $usuariosStmt = $dbh->query("SELECT 
                COUNT(*) as total_usuarios,
                SUM(CASE WHEN rol = 'admin' THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN rol = 'secretario' THEN 1 ELSE 0 END) as secretarias,
                SUM(CASE WHEN rol = ' revisor' THEN 1 ELSE 0 END) as verificadores
            FROM usuarios WHERE estado = 1");
            $usuarios = $usuariosStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        return [
            'postulantes' => $postulantes,
            'programas' => $total_programas,
            'documentos' => $documentos,
            'usuarios' => $usuarios,
            'tendencias' => calculateTrends($dbh)
        ];
    } catch (Exception $e) {
        return [];
    }
}

// Estadísticas para secretaria
function getSecretariaStats($dbh) {
    try {
        $postulantes = ['total_postulantes' => 0, 'inscritos' => 0, 'matriculados' => 0, 'observados' => 0];
        try {
            $postulantesStmt = $dbh->query("SELECT 
                COUNT(*) as total_postulantes,
                SUM(CASE WHEN estado_inscripcion = 0 THEN 1 ELSE 0 END) as inscritos,
                SUM(CASE WHEN estado_inscripcion = 1 THEN 1 ELSE 0 END) as matriculados,
                SUM(CASE WHEN estado_inscripcion = 2 THEN 1 ELSE 0 END) as observados
            FROM postulante");
            $postulantes = $postulantesStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        $documentos_pendientes = 0;
        try {
            $docsPendientesStmt = $dbh->query("SELECT COUNT(*) as documentos_pendientes FROM documento WHERE estado_documento = 0");
            $documentos_pendientes = $docsPendientesStmt->fetchColumn();
        } catch (Exception $e) { error_log($e->getMessage()); }
        
        return [
            'postulantes' => $postulantes,
            'documentos_pendientes' => $documentos_pendientes,
            'tendencias' => calculateTrends($dbh)
        ];
    } catch (Exception $e) { return []; }
}

// Estadísticas para verificador
function getVerificadorStats($dbh) {
    try {
        $docsPendientesStmt = $dbh->query("SELECT COUNT(*) as documentos_pendientes FROM documento WHERE estado_documento = 0");
        $documentos_pendientes = $docsPendientesStmt->fetchColumn();
        
        $docsRevisadosHoyStmt = $dbh->query("SELECT COUNT(*) as revisados_hoy FROM documento WHERE estado_documento IN (1,2) AND DATE(fecha_revision) = CURDATE()");
        $revisados_hoy = $docsRevisadosHoyStmt->fetchColumn();
        
        return [
            'documentos_pendientes' => $documentos_pendientes,
            'revisados_hoy' => $revisados_hoy,
            'tendencias' => calculateDocumentTrends($dbh)
        ];
    } catch (Exception $e) { return []; }
}

// Estadísticas para postulante
function getPostulanteStats($dbh, $user_id) {
    try {
        $userStmt = $dbh->prepare("SELECT username FROM usuarios WHERE id_usuario = ?");
        $userStmt->execute([$user_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) return [];
        $dni = $user['username'];
        
        $inscripcionesStmt = $dbh->prepare("SELECT COUNT(*) FROM inscripcion WHERE dni = ?");
        $inscripcionesStmt->execute([$dni]);
        $inscripciones = $inscripcionesStmt->fetchColumn();
        
        $docsSubidosStmt = $dbh->prepare("SELECT COUNT(*) FROM documento WHERE dni = ?");
        $docsSubidosStmt->execute([$dni]);
        $documentos_subidos = $docsSubidosStmt->fetchColumn();
        
        return [
            'inscripciones' => $inscripciones,
            'documentos_subidos' => $documentos_subidos
        ];
    } catch (Exception $e) { return []; }
}

function getBasicStats($dbh) { return []; }

// Función para obtener actividad reciente
function getRecentActivity($dbh, $rol) {
    $activity = [];
    
    switch ($rol) {
        case 'admin':
            $activity = getAdminActivity($dbh);
            break;
        case 'secretario':
            $activity = getSecretariaActivity($dbh);
            break;
        case ' revisor':
            $activity = getVerificadorActivity($dbh);
            break;
        default:
            $activity = getBasicActivity($dbh);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $activity
    ]);
}

// Actividad para administrador (CORREGIDO: Ordenamiento)
function getAdminActivity($dbh) {
    try {
        $activities = [];
        
        // Últimas inscripciones
        try {
            $inscripcionesStmt = $dbh->query("
                SELECT 
                    i.dni,
                    CONCAT(p.nombres, ' ', p.apellidos) as nombre_completo,
                    i.fecha_inscripcion,
                    'Nueva inscripción' as descripcion
                FROM inscripcion i
                JOIN postulante p ON i.dni = p.dni
                ORDER BY i.fecha_inscripcion DESC
                LIMIT 5
            ");
            while ($row = $inscripcionesStmt->fetch(PDO::FETCH_ASSOC)) {
                $activities[] = [
                    'icon' => 'fa-user-plus',
                    'color' => '#22c55e',
                    'description' => $row['descripcion'] . ' - ' . $row['nombre_completo'],
                    'time' => formatTimeAgo($row['fecha_inscripcion']),
                    'timestamp' => strtotime($row['fecha_inscripcion']) // Para ordenar
                ];
            }
        } catch (Exception $e) {}
        
        // Últimos documentos subidos
        try {
            $documentosStmt = $dbh->query("
                SELECT 
                    d.dni,
                    CONCAT(p.nombres, ' ', p.apellidos) as nombre_completo,
                    d.fecha_subida,
                    d.tipo_documento
                FROM documento d
                JOIN postulante p ON d.dni = p.dni
                ORDER BY d.fecha_subida DESC
                LIMIT 5
            ");
            while ($row = $documentosStmt->fetch(PDO::FETCH_ASSOC)) {
                $activities[] = [
                    'icon' => 'fa-file-upload',
                    'color' => '#3b82f6',
                    'description' => 'Documento subido: ' . $row['tipo_documento'] . ' - ' . $row['nombre_completo'],
                    'time' => formatTimeAgo($row['fecha_subida']),
                    'timestamp' => strtotime($row['fecha_subida'])
                ];
            }
        } catch (Exception $e) {}

        // Últimos accesos (LOGIN/LOGOUT)
        try {
            $accesosStmt = $dbh->query("
                SELECT 
                    username,
                    evento,
                    fecha_hora
                FROM historial_accesos
                ORDER BY fecha_hora DESC
                LIMIT 5
            ");
            while ($row = $accesosStmt->fetch(PDO::FETCH_ASSOC)) {
                $color = $row['evento'] == 'LOGIN' ? '#10b981' : '#ef4444';
                $icon = $row['evento'] == 'LOGIN' ? 'fa-sign-in-alt' : 'fa-sign-out-alt';
                
                $activities[] = [
                    'icon' => $icon,
                    'color' => $color,
                    'description' => $row['evento'] . ' - ' . $row['username'],
                    'time' => formatTimeAgo($row['fecha_hora']),
                    'timestamp' => strtotime($row['fecha_hora'])
                ];
            }
        } catch (Exception $e) {}
        
        // Ordenar por timestamp real (CORREGIDO)
        usort($activities, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });
        
        return array_slice($activities, 0, 10);
        
    } catch (Exception $e) {
        return [];
    }
}

function getSecretariaActivity($dbh) { return []; }
function getVerificadorActivity($dbh) { return []; }
function getBasicActivity($dbh) { return []; }

// Función para obtener información del usuario
function getUserInfo($dbh, $user_id) {
    try {
        $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $nombre_completo = $user['nombre_completo'] ?: $user['username'];
            $nombres = explode(' ', $nombre_completo);
            $iniciales = strtoupper(substr($nombres[0], 0, 1));
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'id_usuario' => $user['id_usuario'],
                    'username' => $user['username'],
                    'nombre_completo' => $nombre_completo,
                    'rol' => $user['rol'],
                    'iniciales' => $iniciales
                ]
            ]);
        } else {
            throw new Exception('Usuario no encontrado');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getChartData($dbh, $rol) { echo json_encode(['success' => true, 'data' => []]); }

function calculateTrends($dbh) { return []; }
function calculateDocumentTrends($dbh) { return []; }

function formatTimeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Hace un momento';
    elseif ($diff < 3600) return "Hace " . floor($diff / 60) . " minutos";
    elseif ($diff < 86400) return "Hace " . floor($diff / 3600) . " horas";
    else return date('d/m/Y', $time);
}

// Función para obtener logs de auditoría (CORREGIDO: Agregado user_agent)
function getAuditLogs($dbh) {
    try {
        $logs = [];
        $stmt = $dbh->query("
            SELECT 
                id,
                evento,
                username,
                fecha_hora,
                ip_address,
                user_agent
            FROM historial_accesos
            ORDER BY fecha_hora DESC
            LIMIT 20
        ");
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $logs]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// Función para exportar logs (NUEVO)
function exportAuditLogs($dbh) {
    try {
        $filename = "auditoria_" . date('Y-m-d_H-i') . ".csv";
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // BOM para Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados
        fputcsv($output, ['ID', 'Evento', 'Usuario', 'Fecha y Hora', 'IP', 'Navegador']);
        
        $stmt = $dbh->query("SELECT id, evento, username, fecha_hora, ip_address, user_agent FROM historial_accesos ORDER BY fecha_hora DESC");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    } catch (Exception $e) {
        die("Error exportando: " . $e->getMessage());
    }
}
?>