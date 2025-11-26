<?php
// === /controllers/guardar_verificaciones.php ===
require_once __DIR__ . '/../auth/check_session.php';
require_once __DIR__ . '/../includes/check_roles.php';
require_once __DIR__ . '/../includes/dbconnection.php';

if (!in_array($_SESSION['rol'], ['admin', 'verificador'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verificados'])) {
    try {
        $dbh->beginTransaction();

        foreach ($_POST['verificados'] as $inscripcionId => $documentos) {
            foreach ($documentos as $documentoId => $info) {
                // Mapear valores numéricos a estados ENUM
                $valorNumerico = is_array($info) ? intval($info['verificado']) : intval($info);
                
                // Convertir a ENUM de la BD (Pendiente, Aprobado, Rechazado, Observado)
                $estadoEnum = match($valorNumerico) {
                    1 => 'Aprobado',
                    2 => 'Observado',
                    0 => 'Rechazado',
                    default => 'Pendiente'
                };
                
                $observaciones = is_array($info) && isset($info['comentario']) 
                    ? trim($info['comentario']) 
                    : '';

                // Si es observado y no hay comentario, autocompletar
                if ($estadoEnum === 'Observado' && $observaciones === '') {
                    // Obtener nombre del documento
                    $stmtDoc = $dbh->prepare("SELECT nombre_doc FROM documento WHERE id = :docid");
                    $stmtDoc->execute([':docid' => $documentoId]);
                    $nombreDoc = $stmtDoc->fetchColumn() ?: 'Documento';
                    $observaciones = "El archivo de '$nombreDoc' no es válido o está ilegible. Por favor, vuelva a subirlo correctamente.";
                }

                // Verificamos si ya existe el registro
                $stmt = $dbh->prepare("SELECT COUNT(*) FROM documento_inscripcion 
                                       WHERE inscripcion_id = :iid AND documento_id = :did");
                $stmt->execute([':iid' => $inscripcionId, ':did' => $documentoId]);

                if ($stmt->fetchColumn() > 0) {
                    // Actualizamos
                    $upd = $dbh->prepare("UPDATE documento_inscripcion 
                                          SET estado = :estado, 
                                              observaciones = :obs,
                                              fecha_revision = NOW(),
                                              usuario_revisor = :usuario
                                          WHERE inscripcion_id = :iid AND documento_id = :did");
                    $upd->execute([
                        ':estado' => $estadoEnum,
                        ':obs' => $observaciones,
                        ':usuario' => $_SESSION['username'] ?? 'Sistema',
                        ':iid' => $inscripcionId,
                        ':did' => $documentoId
                    ]);
                } else {
                    // Insertamos (si el documento no existía)
                    $ins = $dbh->prepare("INSERT INTO documento_inscripcion 
                        (inscripcion_id, documento_id, archivo_path, estado, observaciones, fecha_subida, es_ultima_version)
                        VALUES (:iid, :did, '', :estado, :obs, NOW(), 1)");
                    $ins->execute([
                        ':iid' => $inscripcionId,
                        ':did' => $documentoId,
                        ':estado' => $estadoEnum,
                        ':obs' => $observaciones
                    ]);
                }
            }
        }

        $dbh->commit();
        echo "<script>alert('Verificaciones actualizadas correctamente'); window.location.href = '../panel/verificar_documentos.php';</script>";

    } catch (Exception $e) {
        $dbh->rollBack();
        echo "<p class='alert alert-danger'>Error al guardar verificaciones: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='alert alert-warning'>No se recibió ninguna verificación para procesar.</p>";
}
