<?php
/**
 * View Helpers - Funciones Reutilizables para Vistas
 * 
 * Este archivo contiene funciones comunes que se reutilizan en múltiples vistas
 * para evitar duplicación de código y mejorar la mantenibilidad.
 */

/**
 * Obtiene los datos completos del usuario actual desde la sesión y base de datos
 * 
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array asociativo con datos del usuario
 */
function getUserData($dbh) {
    $userData = [
        'rol' => $_SESSION['rol'] ?? null,
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? 'Usuario',
        'nombre_completo' => $_SESSION['nombre'] ?? 'Usuario',
        'iniciales' => ''
    ];
    
    // Obtener datos adicionales del usuario desde la base de datos
    if ($userData['user_id']) {
        try {
            $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE id_usuario = :user_id");
            $stmt->execute([':user_id' => $userData['user_id']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                $userData['nombre_completo'] = $usuario['nombre_completo'] ?: $userData['username'];
            }
        } catch (Exception $e) {
            error_log("Error al obtener datos de usuario: " . $e->getMessage());
        }
    }
    
    // Generar iniciales del usuario para el avatar
    if ($userData['nombre_completo']) {
        $nombres = explode(' ', $userData['nombre_completo']);
        $userData['iniciales'] = strtoupper(substr($nombres[0], 0, 1));
        if (count($nombres) > 1) {
            $userData['iniciales'] .= strtoupper(substr($nombres[1], 0, 1));
        }
    } else {
        $userData['iniciales'] = strtoupper(substr($userData['username'], 0, 2));
    }
    
    return $userData;
}

/**
 * Obtiene todos los programas académicos ordenados por nombre
 * 
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array de programas
 */
function getProgramas($dbh) {
    try {
        $stmt = $dbh->query("SELECT * FROM programa ORDER BY nombre_programa");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener programas: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene todas las modalidades de admisión ordenadas por nombre
 * 
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array de modalidades
 */
function getModalidades($dbh) {
    try {
        $stmt = $dbh->query("SELECT * FROM modalidad ORDER BY nombre");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener modalidades: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene todos los ubigeos (departamentos, provincias, distritos)
 * 
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array de ubigeos
 */
function getUbigeos($dbh) {
    try {
        $stmt = $dbh->query("SELECT * FROM ubigeo ORDER BY departamento, provincia, distrito");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener ubigeos: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene estadísticas de inscripciones por modalidad
 * 
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array asociativo [modalidad_id => total_inscripciones]
 */
function getModalidadStats($dbh) {
    $stats = [];
    try {
        $stmt = $dbh->query("
            SELECT modalidad_id, COUNT(*) as total 
            FROM inscripcion 
            GROUP BY modalidad_id
        ");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($results as $row) {
            $stats[$row['modalidad_id']] = $row['total'];
        }
    } catch (PDOException $e) {
        error_log("Error al obtener estadísticas de modalidades: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Verifica si el usuario tiene el rol especificado, redirige si no
 * 
 * @param string|array $allowedRoles Rol o array de roles permitidos
 * @param string $redirectTo URL a redirigir si no tiene permiso (por defecto error.php)
 */
function requireRole($allowedRoles, $redirectTo = '../auth/error.php') {
    $userRole = $_SESSION['rol'] ?? null;
    
    if (is_array($allowedRoles)) {
        if (!in_array($userRole, $allowedRoles)) {
            header("Location: $redirectTo");
            exit;
        }
    } else {
        if ($userRole !== $allowedRoles) {
            header("Location: $redirectTo");
            exit;
        }
    }
}
