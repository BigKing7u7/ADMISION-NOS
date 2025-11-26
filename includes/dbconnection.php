<?php
// includes/dbconnection.php

// Verificar que las constantes estén definidas
if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
    // Si no están definidas, cargar config.php
    $configPath = __DIR__ . '/../config.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    } else {
        die('Error: No se puede encontrar el archivo de configuración.');
    }
}

// Verificar que las constantes estén definidas después de cargar config.php
if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
    die('Error: Las constantes de base de datos no están definidas después de cargar config.php.');
}

// Configuración de la conexión a la base de datos
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    // Establecemos la conexión PDO
    $dbh = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // Mostrar error detallado para debugging
    die('Error en la conexión a la base de datos: ' . $e->getMessage() . 
        ' (Código: ' . $e->getCode() . ')');
}
?>
