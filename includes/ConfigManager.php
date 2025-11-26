<?php
/**
 * Clase para manejar la configuración del sistema
 */
class ConfigManager {
    private $dbh;
    private $cache = [];
    private $user_id;
    
    public function __construct($dbh, $user_id = null) {
        $this->dbh = $dbh;
        $this->user_id = $user_id;
    }
    
    /**
     * Obtener una configuración específica
     */
    public function get($seccion, $clave, $default = null) {
        $cache_key = $seccion . '.' . $clave;
        
        if (isset($this->cache[$cache_key])) {
            return $this->cache[$cache_key];
        }
        
        try {
            $stmt = $this->dbh->prepare("SELECT valor, tipo FROM configuracion WHERE seccion = ? AND clave = ?");
            $stmt->execute([$seccion, $clave]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $valor = $this->parseValue($result['valor'], $result['tipo']);
                $this->cache[$cache_key] = $valor;
                return $valor;
            }
            
            return $default;
        } catch (Exception $e) {
            error_log("Error al obtener configuración: " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Obtener todas las configuraciones de una sección
     */
    public function getSection($seccion) {
        try {
            $stmt = $this->dbh->prepare("SELECT clave, valor, tipo FROM configuracion WHERE seccion = ? ORDER BY clave");
            $stmt->execute([$seccion]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $config = [];
            foreach ($results as $row) {
                $config[$row['clave']] = $this->parseValue($row['valor'], $row['tipo']);
            }
            
            return $config;
        } catch (Exception $e) {
            error_log("Error al obtener sección de configuración: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Guardar una configuración
     */
    public function set($seccion, $clave, $valor, $tipo = 'text', $descripcion = '') {
        try {
            $stmt = $this->dbh->prepare("
                INSERT INTO configuracion (seccion, clave, valor, tipo, descripcion) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                valor = VALUES(valor), 
                tipo = VALUES(tipo), 
                descripcion = VALUES(descripcion),
                fecha_actualizacion = CURRENT_TIMESTAMP
            ");
            
            $stmt->execute([$seccion, $clave, $valor, $tipo, $descripcion]);
            
            // Limpiar cache
            $cache_key = $seccion . '.' . $clave;
            unset($this->cache[$cache_key]);
            
            // Log de la acción
            $this->log('SUCCESS', "Configuración actualizada: $seccion.$clave", $this->user_id);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al guardar configuración: " . $e->getMessage());
            $this->log('ERROR', "Error al guardar configuración: $seccion.$clave - " . $e->getMessage(), $this->user_id);
            return false;
        }
    }
    
    /**
     * Guardar múltiples configuraciones
     */
    public function setMultiple($configs) {
        $success = true;
        
        foreach ($configs as $config) {
            if (!isset($config['seccion']) || !isset($config['clave']) || !isset($config['valor'])) {
                continue;
            }
            
            $tipo = $config['tipo'] ?? 'text';
            $descripcion = $config['descripcion'] ?? '';
            
            if (!$this->set($config['seccion'], $config['clave'], $config['valor'], $tipo, $descripcion)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Eliminar una configuración
     */
    public function delete($seccion, $clave) {
        try {
            $stmt = $this->dbh->prepare("DELETE FROM configuracion WHERE seccion = ? AND clave = ?");
            $stmt->execute([$seccion, $clave]);
            
            // Limpiar cache
            $cache_key = $seccion . '.' . $clave;
            unset($this->cache[$cache_key]);
            
            // Log de la acción
            $this->log('INFO', "Configuración eliminada: $seccion.$clave", $this->user_id);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al eliminar configuración: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crear backup de configuración
     */
    public function createBackup($nombre = null) {
        try {
            if (!$nombre) {
                $nombre = 'Backup_' . date('Y-m-d_H-i-s');
            }
            
            $stmt = $this->dbh->query("SELECT seccion, clave, valor, tipo, descripcion FROM configuracion ORDER BY seccion, clave");
            $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $backup_data = [
                'timestamp' => date('Y-m-d H:i:s'),
                'configuraciones' => $configs
            ];
            
            $stmt = $this->dbh->prepare("INSERT INTO config_backups (nombre, datos, usuario_id) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, json_encode($backup_data), $this->user_id]);
            
            $this->log('SUCCESS', "Backup de configuración creado: $nombre", $this->user_id);
            
            return $this->dbh->lastInsertId();
        } catch (Exception $e) {
            error_log("Error al crear backup: " . $e->getMessage());
            $this->log('ERROR', "Error al crear backup: " . $e->getMessage(), $this->user_id);
            return false;
        }
    }
    
    /**
     * Restaurar backup
     */
    public function restoreBackup($backup_id) {
        try {
            $stmt = $this->dbh->prepare("SELECT datos FROM config_backups WHERE id = ?");
            $stmt->execute([$backup_id]);
            $backup = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$backup) {
                throw new Exception("Backup no encontrado");
            }
            
            $backup_data = json_decode($backup['datos'], true);
            
            if (!isset($backup_data['configuraciones'])) {
                throw new Exception("Datos de backup inválidos");
            }
            
            // Crear backup del estado actual antes de restaurar
            $this->createBackup('AutoBackup_antes_restore_' . date('Y-m-d_H-i-s'));
            
            // Restaurar configuraciones
            foreach ($backup_data['configuraciones'] as $config) {
                $this->set(
                    $config['seccion'],
                    $config['clave'],
                    $config['valor'],
                    $config['tipo'],
                    $config['descripcion']
                );
            }
            
            $this->log('SUCCESS', "Backup restaurado: ID $backup_id", $this->user_id);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al restaurar backup: " . $e->getMessage());
            $this->log('ERROR', "Error al restaurar backup: " . $e->getMessage(), $this->user_id);
            return false;
        }
    }
    
    /**
     * Obtener lista de backups
     */
    public function getBackups($limit = 10) {
        try {
            $stmt = $this->dbh->prepare("
                SELECT id, nombre, fecha_creacion, usuario_id 
                FROM config_backups 
                ORDER BY fecha_creacion DESC 
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener backups: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener logs del sistema
     */
    public function getLogs($nivel = null, $limit = 50) {
        try {
            $sql = "SELECT nivel, mensaje, fecha_creacion, usuario_id, ip_address 
                    FROM system_logs";
            $params = [];
            
            if ($nivel) {
                $sql .= " WHERE nivel = ?";
                $params[] = $nivel;
            }
            
            $sql .= " ORDER BY fecha_creacion DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->dbh->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener logs: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Crear log del sistema
     */
    public function log($nivel, $mensaje, $usuario_id = null) {
        try {
            $stmt = $this->dbh->prepare("
                INSERT INTO system_logs (nivel, mensaje, usuario_id, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $stmt->execute([$nivel, $mensaje, $usuario_id, $ip_address, $user_agent]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al crear log: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Parsear valor según el tipo
     */
    private function parseValue($valor, $tipo) {
        switch ($tipo) {
            case 'number':
                return is_numeric($valor) ? (float)$valor : 0;
            case 'boolean':
                return in_array(strtolower($valor), ['1', 'true', 'yes', 'on']) ? true : false;
            case 'json':
                return json_decode($valor, true) ?: [];
            case 'date':
                return $valor ? date('Y-m-d', strtotime($valor)) : null;
            case 'datetime':
                return $valor ? date('Y-m-d H:i:s', strtotime($valor)) : null;
            default:
                return $valor;
        }
    }
    
    /**
     * Obtener estadísticas del sistema
     */
    public function getSystemStats() {
        try {
            $stats = [];
            
            // Contar configuraciones por sección
            $stmt = $this->dbh->query("
                SELECT seccion, COUNT(*) as total 
                FROM configuracion 
                GROUP BY seccion
            ");
            $stats['configuraciones_por_seccion'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Contar logs por nivel
            $stmt = $this->dbh->query("
                SELECT nivel, COUNT(*) as total 
                FROM system_logs 
                GROUP BY nivel
            ");
            $stats['logs_por_nivel'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Contar backups
            $stmt = $this->dbh->query("SELECT COUNT(*) as total FROM config_backups");
            $stats['total_backups'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Logs recientes
            $stmt = $this->dbh->query("
                SELECT COUNT(*) as total 
                FROM system_logs 
                WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stats['logs_ultimas_24h'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Limpiar logs antiguos
     */
    public function cleanOldLogs($days = 30) {
        try {
            $stmt = $this->dbh->prepare("
                DELETE FROM system_logs 
                WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            $stmt->execute([$days]);
            
            $deleted = $stmt->rowCount();
            $this->log('INFO', "Logs antiguos eliminados: $deleted registros", $this->user_id);
            
            return $deleted;
        } catch (Exception $e) {
            error_log("Error al limpiar logs: " . $e->getMessage());
            return false;
        }
    }
}
?> 