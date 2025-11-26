<?php
/**
 * Sistema de Logging para Acciones Críticas
 * 
 * Este archivo proporciona funcionalidad centralizada para registrar
 * acciones críticas en el sistema con fines de auditoría y trazabilidad.
 * 
 * @package PPP
 * @subpackage Logging
 * @version 1.0
 */

/**
 * Registrar acción crítica en el log
 * 
 * Esta función registra acciones importantes en la base de datos para
 * propósitos de auditoría, debugging y cumplimiento normativo.
 * 
 * @param PDO $dbh Conexión a base de datos
 * @param string $accion Nombre de la acción (Ej: CAMBIAR_ESTADO, ELIMINAR_POSTULANTE)
 * @param string $modulo Módulo del sistema (Ej: postulantes, documentos, usuarios)
 * @param string $descripcion Descripción legible de la acción realizada
 * @param array $opciones Opciones adicionales:
 *   - entidad_tipo: Tipo de entidad afectada (postulante, documento, usuario, etc)
 *   - entidad_id: Identificador de la entidad (DNI, ID, código, etc)
 *   - datos_anteriores: Array con datos antes del cambio
 *   - datos_nuevos: Array con datos después del cambio
 *   - resultado: 'EXITO' o 'ERROR' (por defecto 'EXITO')
 *   - mensaje_error: Mensaje de error si resultado es 'ERROR'
 * 
 * @return bool True si se registró correctamente, False si hubo error
 * 
 * @example
 * registrarLog($dbh, 'CAMBIAR_ESTADO', 'postulantes', 
 *     "Cambio de estado para DNI: 12345678",
 *     [
 *         'entidad_tipo' => 'postulante',
 *         'entidad_id' => '12345678',
 *         'datos_anteriores' => ['estado' => 1],
 *         'datos_nuevos' => ['estado' => 2]
 *     ]
 * );
 */
function registrarLog($dbh, $accion, $modulo, $descripcion, $opciones = []) {
    try {
        // Obtener información del usuario desde la sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $usuario_id = $_SESSION['user_id'] ?? null;
        $usuario_nombre = $_SESSION['username'] ?? 'Sistema';
        $usuario_rol = $_SESSION['rol'] ?? null;
        
        // Obtener IP del cliente
        $ip_address = null;
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip_address = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        }
        
        // Obtener User Agent
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Preparar datos opcionales
        $entidad_tipo = $opciones['entidad_tipo'] ?? null;
        $entidad_id = $opciones['entidad_id'] ?? null;
        
        // Convertir arrays a JSON
        $datos_anteriores = isset($opciones['datos_anteriores']) 
            ? json_encode($opciones['datos_anteriores'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) 
            : null;
        $datos_nuevos = isset($opciones['datos_nuevos']) 
            ? json_encode($opciones['datos_nuevos'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) 
            : null;
        
        $resultado = $opciones['resultado'] ?? 'EXITO';
        $mensaje_error = $opciones['mensaje_error'] ?? null;
        
        // Preparar SQL para insertar log
        $sql = "INSERT INTO logs_acciones (
            accion, modulo, descripcion,
            usuario_id, usuario_nombre, usuario_rol,
            entidad_tipo, entidad_id,
            datos_anteriores, datos_nuevos,
            ip_address, user_agent,
            resultado, mensaje_error
        ) VALUES (
            :accion, :modulo, :descripcion,
            :usuario_id, :usuario_nombre, :usuario_rol,
            :entidad_tipo, :entidad_id,
            :datos_anteriores, :datos_nuevos,
            :ip, :user_agent,
            :resultado, :mensaje_error
        )";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            ':accion' => $accion,
            ':modulo' => $modulo,
            ':descripcion' => $descripcion,
            ':usuario_id' => $usuario_id,
            ':usuario_nombre' => $usuario_nombre,
            ':usuario_rol' => $usuario_rol,
            ':entidad_tipo' => $entidad_tipo,
            ':entidad_id' => $entidad_id,
            ':datos_anteriores' => $datos_anteriores,
            ':datos_nuevos' => $datos_nuevos,
            ':ip' => $ip_address,
            ':user_agent' => $user_agent,
            ':resultado' => $resultado,
            ':mensaje_error' => $mensaje_error
        ]);
        
        return true;
        
    } catch (Exception $e) {
        // No fallar la operación principal si falla el logging
        // Solo registrar el error en el log de PHP
        error_log("Error registrando log de acción: " . $e->getMessage());
        error_log("Acción: $accion, Módulo: $modulo, Descripción: $descripcion");
        return false;
    }
}

/**
 * Registrar error en el log
 * 
 * Función auxiliar para registrar errores de forma rápida
 * 
 * @param PDO $dbh Conexión a base de datos
 * @param string $accion Nombre de la acción que falló
 * @param string $modulo Módulo del sistema
 * @param string $mensaje_error Mensaje de error
 * @param array $opciones Opciones adicionales (entidad_tipo, entidad_id, etc)
 * 
 * @return bool True si se registró correctamente
 */
function registrarLogError($dbh, $accion, $modulo, $mensaje_error, $opciones = []) {
    $opciones['resultado'] = 'ERROR';
    $opciones['mensaje_error'] = $mensaje_error;
    
    $descripcion = "Error en acción: $accion - $mensaje_error";
    
    return registrarLog($dbh, $accion, $modulo, $descripcion, $opciones);
}
