<?php
/**
 * Helper para Sistema de Auditoría Automática
 * 
 * Este archivo proporciona funciones para trabajar con el sistema de auditoría
 * automática basado en triggers de MySQL.
 * 
 * @package PPP
 * @subpackage Audit
 * @version 1.0
 */

/**
 * Setear usuario actual para auditoría automática vía triggers
 * 
 * Esta función configura las variables de sesión MySQL (@audit_user, @audit_ip)
 * que los triggers utilizan para registrar quién hizo cada cambio.
 * 
 * IMPORTANTE: Llamar esta función AL INICIO de cualquier script que modifique datos
 * 
 * @param PDO $dbh Conexión a base de datos
 * @return bool True si se configuró correctamente
 * 
 * @example
 * // Al inicio de un controller
 * setAuditUser($dbh);
 * 
 * // Ahora cualquier UPDATE/DELETE activará triggers con usuario correcto
 * $stmt = $dbh->prepare("UPDATE inscripcion SET estado_inscripcion_id = ? WHERE id = ?");
 * $stmt->execute([2, 123]);
 * // ✅ El trigger registra automáticamente el cambio con el usuario actual
 */
function setAuditUser($dbh) {
    try {
        // Obtener información del usuario desde la sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $usuario = $_SESSION['username'] ?? 'sistema';
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        
        // También intentar obtener IP real si está detrás de proxy
        if (!$ip && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!$ip && !empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        
        // Setear variables de sesión MySQL para los triggers
        $dbh->exec("SET @audit_user = " . $dbh->quote($usuario));
        
        if ($ip) {
            $dbh->exec("SET @audit_ip = " . $dbh->quote($ip));
        }
        
        return true;
    } catch (Exception $e) {
        // No fallar la operación principal si falla el seteo de audit
        error_log("Error setting audit user: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener cambios de auditoría para una tabla específica
 * 
 * @param PDO $dbh Conexión a base de datos
 * @param string $tabla Nombre de la tabla
 * @param int $registro_id ID del registro
 * @param int $limit Número máximo de registros a devolver
 * @return array Array de cambios
 */
function getAuditHistory($dbh, $tabla, $registro_id, $limit = 50) {
    try {
        $stmt = $dbh->prepare("
            SELECT 
                usuario,
                accion,
                campo,
                valor_anterior,
                valor_nuevo,
                fecha_hora,
                ip_address
            FROM auditoria_general
            WHERE tabla = :tabla 
              AND registro_id = :registro_id
            ORDER BY fecha_hora DESC
            LIMIT :limit
        ");
        
        $stmt->bindValue(':tabla', $tabla);
        $stmt->bindValue(':registro_id', $registro_id);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error getting audit history: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener últimos cambios por usuario
 * 
 * @param PDO $dbh Conexión a base de datos
 * @param string $usuario Username del usuario
 * @param int $limit Número máximo de registros
 * @return array Array de cambios
 */
function getAuditByUser($dbh, $usuario, $limit = 100) {
    try {
        $stmt = $dbh->prepare("
            SELECT 
                tabla,
                registro_id,
                accion,
                campo,
                valor_anterior,
                valor_nuevo,
                fecha_hora,
                ip_address
            FROM auditoria_general
            WHERE usuario = :usuario
            ORDER BY fecha_hora DESC
            LIMIT :limit
        ");
        
        $stmt->bindValue(':usuario', $usuario);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error getting audit by user: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener estadísticas de auditoría
 * 
 * @param PDO $dbh Conexión a base de datos
 * @return array Estadísticas
 */
function getAuditStats($dbh) {
    try {
        $stats = [];
        
        // Total de registros
        $stmt = $dbh->query("SELECT COUNT(*) as total FROM auditoria_general");
        $stats['total'] = $stmt->fetchColumn();
        
        // Por tabla
        $stmt = $dbh->query("
            SELECT tabla, COUNT(*) as total 
            FROM auditoria_general 
            GROUP BY tabla 
            ORDER BY total DESC 
            LIMIT 10
        ");
        $stats['por_tabla'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Por usuario (último mes)
        $stmt = $dbh->query("
            SELECT usuario, COUNT(*) as total 
            FROM auditoria_general 
            WHERE fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY usuario 
            ORDER BY total DESC 
            LIMIT 10
        ");
        $stats['por_usuario'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    } catch (Exception $e) {
        error_log("Error getting audit stats: " . $e->getMessage());
        return ['total' => 0, 'por_tabla' => [], 'por_usuario' => []];
    }
}
