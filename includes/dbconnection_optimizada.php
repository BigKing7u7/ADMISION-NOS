<?php
// includes/dbconnection_optimizada.php
// Conexión optimizada a la base de datos
// Versión: 2.0 Optimizada

// Verificar que las constantes estén definidas
if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
    // Si no están definidas, cargar config.php
    $configPath = __DIR__ . '/../config_optimizada.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    } else {
        // Fallback al config original
        $configPath = __DIR__ . '/../config.php';
        if (file_exists($configPath)) {
            require_once $configPath;
        } else {
            die('Error: No se puede encontrar el archivo de configuración.');
        }
    }
}

// Verificar que las constantes estén definidas después de cargar config
if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
    die('Error: Las constantes de base de datos no están definidas después de cargar config.');
}

// =====================================================
// CLASE DE CONEXIÓN OPTIMIZADA
// =====================================================

class DatabaseConnection {
    private static $instance = null;
    private $connection = null;
    private $config = [];
    
    private function __construct() {
        $this->config = [
            'host' => DB_HOST,
            'dbname' => DB_NAME,
            'username' => DB_USER,
            'password' => DB_PASS,
            'charset' => defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4',
            'options' => defined('DB_OPTIONS') ? DB_OPTIONS : [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ]
        ];
        
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect() {
        try {
            $dsn = "mysql:host={$this->config['host']};dbname={$this->config['dbname']};charset={$this->config['charset']}";
            
            $this->connection = new PDO(
                $dsn, 
                $this->config['username'], 
                $this->config['password'], 
                $this->config['options']
            );
            
            // Configuraciones adicionales para optimización
            $this->connection->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
            $this->connection->exec("SET SESSION time_zone = '+00:00'");
            
            if (defined('LOG_SQL_QUERIES') && LOG_SQL_QUERIES) {
                $this->logInfo("Conexión a base de datos establecida correctamente", [
                    'database' => $this->config['dbname'],
                    'host' => $this->config['host']
                ]);
            }
            
        } catch (PDOException $e) {
            $this->logError("Error en la conexión a la base de datos", [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'database' => $this->config['dbname'],
                'host' => $this->config['host']
            ]);
            
            die('Error en la conexión a la base de datos: ' . $e->getMessage());
        }
    }
    
    public function getConnection() {
        // Verificar si la conexión sigue activa
        if ($this->connection === null) {
            $this->connect();
        }
        
        return $this->connection;
    }
    
    public function beginTransaction() {
        return $this->getConnection()->beginTransaction();
    }
    
    public function commit() {
        return $this->getConnection()->commit();
    }
    
    public function rollback() {
        return $this->getConnection()->rollback();
    }
    
    public function inTransaction() {
        return $this->getConnection()->inTransaction();
    }
    
    // =====================================================
    // MÉTODOS DE CONSULTA OPTIMIZADOS
    // =====================================================
    
    /**
     * Ejecutar consulta preparada
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            
            if (defined('LOG_SQL_QUERIES') && LOG_SQL_QUERIES) {
                $this->logInfo("Consulta SQL ejecutada", [
                    'sql' => $sql,
                    'params' => $params,
                    'rows_affected' => $stmt->rowCount()
                ]);
            }
            
            return $stmt;
        } catch (PDOException $e) {
            $this->logError("Error en consulta SQL", [
                'sql' => $sql,
                'params' => $params,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Obtener un solo registro
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Obtener múltiples registros
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener un solo valor
     */
    public function fetchValue($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : null;
    }
    
    /**
     * Insertar registro y obtener ID
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $placeholders = ':' . implode(', :', $columns);
        
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES ({$placeholders})";
        
        $this->query($sql, $data);
        return $this->getConnection()->lastInsertId();
    }
    
    /**
     * Actualizar registros
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = :{$column}";
        }
        
        $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE {$where}";
        
        $params = array_merge($data, $whereParams);
        $stmt = $this->query($sql, $params);
        
        return $stmt->rowCount();
    }
    
    /**
     * Eliminar registros
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Contar registros
     */
    public function count($table, $where = '1=1', $params = []) {
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE {$where}";
        return (int) $this->fetchValue($sql, $params);
    }
    
    /**
     * Verificar si existe un registro
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    // =====================================================
    // MÉTODOS DE AUDITORÍA
    // =====================================================
    
    /**
     * Registrar auditoría
     */
    public function audit($table, $recordId, $action, $field, $oldValue = null, $newValue = null) {
        if (!defined('AUDIT_ENABLED') || !AUDIT_ENABLED) {
            return;
        }
        
        $data = [
            'tabla' => $table,
            'registro_id' => $recordId,
            'usuario' => $_SESSION['username'] ?? 'sistema',
            'accion' => $action,
            'campo' => $field,
            'valor_anterior' => $oldValue,
            'valor_nuevo' => $newValue,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        
        $this->insert('auditoria_general', $data);
    }
    
    /**
     * Registrar log del sistema
     */
    public function log($level, $message, $context = []) {
        $data = [
            'nivel' => $level,
            'mensaje' => $message,
            'contexto' => !empty($context) ? json_encode($context) : null,
            'usuario_id' => $_SESSION['user_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        
        $this->insert('system_logs', $data);
    }
    
    // =====================================================
    // MÉTODOS DE UTILIDAD
    // =====================================================
    
    /**
     * Obtener información de la base de datos
     */
    public function getDatabaseInfo() {
        $version = $this->fetchValue("SELECT VERSION()");
        $charset = $this->fetchValue("SELECT @@character_set_database");
        $collation = $this->fetchValue("SELECT @@collation_database");
        
        return [
            'version' => $version,
            'charset' => $charset,
            'collation' => $collation,
            'database' => $this->config['dbname']
        ];
    }
    
    /**
     * Verificar estado de la conexión
     */
    public function isConnected() {
        try {
            $this->getConnection()->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Cerrar conexión
     */
    public function close() {
        $this->connection = null;
    }
    
    // =====================================================
    // MÉTODOS DE LOGGING PRIVADOS
    // =====================================================
    
    private function logError($message, $context = []) {
        if (function_exists('logError')) {
            logError($message, $context);
        } else {
            error_log("DB Error: " . $message . " - " . json_encode($context));
        }
    }
    
    private function logInfo($message, $context = []) {
        if (function_exists('logInfo')) {
            logInfo($message, $context);
        }
    }
    
    // =====================================================
    // MÉTODOS MÁGICOS
    // =====================================================
    
    public function __destruct() {
        $this->close();
    }
    
    // Prevenir clonación
    private function __clone() {}
    
    // Prevenir deserialización
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// =====================================================
// INSTANCIA GLOBAL (COMPATIBILIDAD)
// =====================================================

// Crear instancia global para compatibilidad con código existente
$db = DatabaseConnection::getInstance();
$dbh = $db->getConnection();

// =====================================================
// FUNCIONES DE UTILIDAD GLOBALES
// =====================================================

/**
 * Función helper para obtener la instancia de la base de datos
 */
function getDB() {
    return DatabaseConnection::getInstance();
}

/**
 * Función helper para ejecutar consultas rápidas
 */
function dbQuery($sql, $params = []) {
    return getDB()->query($sql, $params);
}

/**
 * Función helper para obtener un registro
 */
function dbFetchOne($sql, $params = []) {
    return getDB()->fetchOne($sql, $params);
}

/**
 * Función helper para obtener múltiples registros
 */
function dbFetchAll($sql, $params = []) {
    return getDB()->fetchAll($sql, $params);
}

/**
 * Función helper para insertar
 */
function dbInsert($table, $data) {
    return getDB()->insert($table, $data);
}

/**
 * Función helper para actualizar
 */
function dbUpdate($table, $data, $where, $whereParams = []) {
    return getDB()->update($table, $data, $where, $whereParams);
}

/**
 * Función helper para eliminar
 */
function dbDelete($table, $where, $params = []) {
    return getDB()->delete($table, $where, $params);
}

// =====================================================
// VERIFICACIÓN FINAL
// =====================================================

// Verificar que la conexión se estableció correctamente
if (!$db->isConnected()) {
    die('Error: No se pudo establecer la conexión a la base de datos.');
}

// Log de inicialización
if (defined('LOG_SQL_QUERIES') && LOG_SQL_QUERIES) {
    $db->log('INFO', 'Sistema de base de datos inicializado', [
        'database' => DB_NAME,
        'version' => '2.0 Optimizada'
    ]);
}

?>
