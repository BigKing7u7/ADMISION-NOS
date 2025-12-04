<?php
/**
 * RateLimiter.php - Sistema de limitación de intentos
 * Protege contra ataques de fuerza bruta en el login
 */

class RateLimiter {
    private $dbh;
    private $maxAttempts;
    private $timeWindow;
    private $tableName = 'login_attempts';
    
    /**
     * Constructor
     * @param PDO $dbh - Conexión a base de datos
     * @param int $maxAttempts - Número máximo de intentos permitidos
     * @param int $timeWindow - Ventana de tiempo en segundos (default: 900 = 15 minutos)
     */
    public function __construct($dbh, $maxAttempts = 5, $timeWindow = 900) {
        $this->dbh = $dbh;
        $this->maxAttempts = $maxAttempts;
        $this->timeWindow = $timeWindow;
    }
    
    /**
     * Verifica si el identificador ha excedido el límite de intentos
     * @param string $identifier - IP o username
     * @return bool - True si está permitido, False si está bloqueado
     */
    public function checkLimit($identifier) {
        $this->cleanOldAttempts();
        
        $stmt = $this->dbh->prepare("
            SELECT COUNT(*) as attempt_count 
            FROM {$this->tableName} 
            WHERE identifier = :identifier 
            AND attempt_time > DATE_SUB(NOW(), INTERVAL :timeWindow SECOND)
            AND success = 0
        ");
        
        $stmt->execute([
            ':identifier' => $identifier,
            ':timeWindow' => $this->timeWindow
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $attemptCount = (int)$result['attempt_count'];
        
        return $attemptCount < $this->maxAttempts;
    }
    
    /**
     * Registra un intento de login
     * @param string $identifier - IP o username
     * @param bool $success - Si el login fue exitoso
     */
    public function recordAttempt($identifier, $success = false) {
        $stmt = $this->dbh->prepare("
            INSERT INTO {$this->tableName} (identifier, attempt_time, success) 
            VALUES (:identifier, NOW(), :success)
        ");
        
        $stmt->execute([
            ':identifier' => $identifier,
            ':success' => $success ? 1 : 0
        ]);
        
        // Si fue exitoso, limpiar intentos fallidos anteriores
        if ($success) {
            $this->clearAttempts($identifier);
        }
    }
    
    /**
     * Obtiene el número de intentos restantes
     * @param string $identifier - IP o username
     * @return int - Intentos restantes
     */
    public function getRemainingAttempts($identifier) {
        $this->cleanOldAttempts();
        
        $stmt = $this->dbh->prepare("
            SELECT COUNT(*) as attempt_count 
            FROM {$this->tableName} 
            WHERE identifier = :identifier 
            AND attempt_time > DATE_SUB(NOW(), INTERVAL :timeWindow SECOND)
            AND success = 0
        ");
        
        $stmt->execute([
            ':identifier' => $identifier,
            ':timeWindow' => $this->timeWindow
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $attemptCount = (int)$result['attempt_count'];
        
        return max(0, $this->maxAttempts - $attemptCount);
    }
    
    /**
     * Obtiene el tiempo restante de bloqueo en segundos
     * @param string $identifier - IP o username
     * @return int - Segundos restantes de bloqueo (0 si no está bloqueado)
     */
    public function getBlockedTimeRemaining($identifier) {
        $stmt = $this->dbh->prepare("
            SELECT MAX(attempt_time) as last_attempt 
            FROM {$this->tableName} 
            WHERE identifier = :identifier 
            AND success = 0
        ");
        
        $stmt->execute([':identifier' => $identifier]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result['last_attempt']) {
            return 0;
        }
        
        $lastAttemptTime = strtotime($result['last_attempt']);
        $currentTime = time();
        $elapsedTime = $currentTime - $lastAttemptTime;
        
        return max(0, $this->timeWindow - $elapsedTime);
    }
    
    /**
     * Limpia intentos fallidos del identificador (usado después de login exitoso)
     * @param string $identifier - IP o username
     */
    private function clearAttempts($identifier) {
        $stmt = $this->dbh->prepare("
            DELETE FROM {$this->tableName} 
            WHERE identifier = :identifier 
            AND success = 0
        ");
        
        $stmt->execute([':identifier' => $identifier]);
    }
    
    /**
     * Limpia intentos antiguos (más allá de la ventana de tiempo)
     */
    private function cleanOldAttempts() {
        try {
            $stmt = $this->dbh->prepare("
                DELETE FROM {$this->tableName} 
                WHERE attempt_time < DATE_SUB(NOW(), INTERVAL :timeWindow SECOND)
            ");
            
            $stmt->execute([':timeWindow' => $this->timeWindow]);
        } catch (Exception $e) {
            // Silenciar errores de limpieza para no interrumpir el flujo
            error_log("Error limpiando intentos antiguos: " . $e->getMessage());
        }
    }
}
