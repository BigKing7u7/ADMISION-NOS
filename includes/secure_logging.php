<?php
/**
 * secure_logging.php - Sistema de logging seguro
 * Maneja logs con rotación automática y protección
 */

/**
 * Registra un mensaje de log de forma segura
 * @param string $message - Mensaje a registrar
 * @param string $level - Nivel de log (INFO, WARNING, ERROR)
 */
function secureLog($message, $level = 'INFO') {
    $logDir = __DIR__ . '/../logs';
    
    // Crear directorio si no existe
    if (!is_dir($logDir)) {
        mkdir($logDir, 0750, true);
    }
    
    // Archivo de log por día
    $logFile = $logDir . '/login_' . date('Y-m-d') . '.log';
    
    // Preparar entrada de log
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN', 0, 100); // Limitar tamaño
    
    $entry = sprintf(
        "[%s] [%s] [IP: %s] [UA: %s] %s%s",
        $timestamp,
        $level,
        $ip,
        $userAgent,
        $message,
        PHP_EOL
    );
    
    // Escribir al log
    error_log($entry, 3, $logFile);
    
    // Rotar logs si el archivo supera 10MB
    if (file_exists($logFile) && filesize($logFile) > 10485760) {
        $archiveFile = $logFile . '.archive.' . time();
        rename($logFile, $archiveFile);
        
        // Opcional: eliminar archivos muy antiguos (más de 30 días)
        cleanOldLogs($logDir, 30);
    }
}

/**
 * Limpia logs antiguos
 * @param string $logDir - Directorio de logs
 * @param int $daysToKeep - Días de logs a mantener
 */
function cleanOldLogs($logDir, $daysToKeep = 30) {
    $files = glob($logDir . '/login_*.log.archive.*');
    $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);
    
    foreach ($files as $file) {
        if (filemtime($file) < $cutoffTime) {
            @unlink($file);
        }
    }
}
