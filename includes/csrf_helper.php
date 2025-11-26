<?php
/**
 * Helper de Protección CSRF
 * 
 * Funciones para proteger formularios contra ataques CSRF
 * (Cross-Site Request Forgery)
 * 
 * @package PPP
 * @subpackage Security
 */

/**
 * Generar token CSRF
 * 
 * Crea un token único para el formulario actual
 * Debe llamarse AL INICIO de la sesión
 * 
 * @return string Token CSRF generado
 */
function csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Generar token si no existe
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Campo oculto con token CSRF
 * 
 * Genera el HTML del campo hidden para el formulario
 * 
 * @return string HTML del campo hidden
 * 
 * @example
 * <form method="POST">
 *     <?= csrf_field() ?>
 *     ...
 * </form>
 */
function csrf_field() {
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Verificar token CSRF
 * 
 * Valida que el token enviado coincida con el de la sesión
 * 
 * @param string $token Token a verificar (opcional, se obtiene de $_POST si no se pasa)
 * @return bool True si es válido, false si no
 * 
 * @example
 * if (!csrf_verify()) {
 *     die('CSRF attack detected!');
 * }
 */
function csrf_verify($token = null) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Obtener token de $_POST si no se pasó como parámetro
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
    }
    
    // Verificar que exista el token en sesión
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    // Comparación segura contra timing attacks
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verificar CSRF o morir
 * 
 * Valida el token CSRF y mata la ejecución si no es válido
 * Útil para proteger endpoints críticos
 * 
 * @param string $token Token a verificar (opcional)
 * @return void
 * 
 * @example
 * // Al inicio del controller
 * csrf_verify_or_die();
 */
function csrf_verify_or_die($token = null) {
    if (!csrf_verify($token)) {
        // Log del intento de ataque
        error_log('CSRF attack attempt detected from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        
        // Mensaje de error y detener ejecución
        http_response_code(403);
        die('Error de seguridad: Token CSRF inválido. Recarga la página e intenta nuevamente.');
    }
}

/**
 * Regenerar token CSRF
 * 
 * Crea un nuevo token (útil después de operaciones sensibles)
 * 
 * @return string Nuevo token generado
 */
function csrf_regenerate() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
