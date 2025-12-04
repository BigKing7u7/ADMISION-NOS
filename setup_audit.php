<?php
require_once 'config.php';
require_once 'includes/dbconnection.php';

try {
    $sql = file_get_contents('create_access_history.sql');
    $dbh->exec($sql);
    echo "Tabla historial_accesos creada correctamente.";
} catch (PDOException $e) {
    echo "Error al crear tabla: " . $e->getMessage();
}
?>
