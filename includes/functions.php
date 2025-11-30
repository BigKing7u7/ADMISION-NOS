<?php
function limpiarEntrada($v) {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

function calcularEdad($fecha) {
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$d) return 0;
    $hoy = new DateTime('today');
    return $d->diff($hoy)->y;
}

/**
 * Obtiene la configuración institucional desde la base de datos
 * @return array
 */
function getInstitucionConfig(PDO $dbh) {
    $stmt = $dbh->prepare("SELECT clave, valor FROM configuracion WHERE seccion = 'institucion'");
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    return $result ?: [];
}

/**
 * Obtiene el estado de los documentos obligatorios de un postulante
 * @param string $dni DNI del postulante
 * @param PDO $dbh Conexión a la base de datos
 * @return array Array con 'todos_verificados', 'mensaje', 'documentos_detalle'
 */
function obtenerEstadoDocumentos($dni, $dbh) {
    $documentosObligatorios = defined('DOCUMENTOS_OBLIGATORIOS') 
        ? DOCUMENTOS_OBLIGATORIOS 
        : [1, 2, 3, 4, 5];
    
    try {
        // Obtener inscripcion_id del postulante
        $stmt = $dbh->prepare("
            SELECT i.id 
            FROM inscripcion i 
            JOIN postulante p ON i.postulante_id = p.id 
            WHERE p.dni = :dni 
            AND p.activo = 1 
            AND i.activo = 1
            ORDER BY i.id DESC 
            LIMIT 1
        ");
        $stmt->execute([':dni' => $dni]);
        $inscripcion_id = $stmt->fetchColumn();
        
        if (!$inscripcion_id) {
            return [
                'todos_verificados' => false,
                'mensaje' => 'No se encontró inscripción activa para este DNI',
                'documentos_detalle' => [],
                'inscripcion_id' => null
            ];
        }
        
        // Obtener estado de documentos obligatorios
        $placeholders = implode(',', array_fill(0, count($documentosObligatorios), '?'));
        $stmt = $dbh->prepare("
            SELECT 
                d.id as documento_id,
                d.nombre_doc,
                d.obligatorio,
                COALESCE(di.estado, 'No Subido') as estado,
                di.observaciones as comentario,
                di.archivo_path,
                CASE 
                    WHEN di.estado = 'Aprobado' THEN 'Verificado'
                    WHEN di.estado = 'Rechazado' THEN 'Rechazado'
                    WHEN di.estado = 'Observado' THEN 'Observado'
                    WHEN di.estado = 'Pendiente' THEN 'Pendiente'
                    ELSE 'No Subido'
                END as estado_texto,
                CASE 
                    WHEN di.estado = 'Aprobado' THEN 1
                    WHEN di.estado IN ('Rechazado', 'Observado') THEN 2
                    ELSE 0
                END as verificado
            FROM documento d
            LEFT JOIN documento_inscripcion di 
                ON d.id = di.documento_id 
                AND di.inscripcion_id = ?
                AND di.es_ultima_version = 1
            WHERE d.id IN ($placeholders)
            AND d.activo = 1
            ORDER BY d.orden
        ");
        
        $params = array_merge([$inscripcion_id], $documentosObligatorios);
        $stmt->execute($params);
        $documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Validar estado de documentos
        $todos_verificados = true;
        $pendientes = [];
        $rechazados = [];
        $observados = [];
        $no_subidos = [];
        
        foreach ($documentos as $doc) {
            if ($doc['verificado'] != 1) {
                $todos_verificados = false;
                
                if ($doc['estado'] === 'No Subido' || empty($doc['archivo_path'])) {
                    $no_subidos[] = $doc['nombre_doc'];
                } elseif ($doc['estado'] === 'Pendiente') {
                    $pendientes[] = $doc['nombre_doc'];
                } elseif ($doc['estado'] === 'Rechazado') {
                    $rechazados[] = $doc['nombre_doc'];
                } elseif ($doc['estado'] === 'Observado') {
                    $observados[] = $doc['nombre_doc'];
                }
            }
        }
        
        // Construir mensaje detallado
        $mensajes = [];
        if (!empty($no_subidos)) {
            $mensajes[] = 'Documentos no subidos: ' . implode(', ', $no_subidos);
        }
        if (!empty($pendientes)) {
            $mensajes[] = 'Documentos pendientes de revisión: ' . implode(', ', $pendientes);
        }
        if (!empty($rechazados)) {
            $mensajes[] = 'Documentos rechazados: ' . implode(', ', $rechazados);
        }
        if (!empty($observados)) {
            $mensajes[] = 'Documentos observados: ' . implode(', ', $observados);
        }
        
        $mensaje_final = $todos_verificados 
            ? 'Todos los documentos obligatorios están verificados y aprobados' 
            : implode('. ', $mensajes);
        
        return [
            'todos_verificados' => $todos_verificados,
            'mensaje' => $mensaje_final,
            'documentos_detalle' => $documentos,
            'inscripcion_id' => $inscripcion_id,
            'pendientes_count' => count($pendientes),
            'rechazados_count' => count($rechazados),
            'observados_count' => count($observados),
            'no_subidos_count' => count($no_subidos)
        ];
        
    } catch (PDOException $e) {
        error_log("Error en obtenerEstadoDocumentos: " . $e->getMessage());
        return [
            'todos_verificados' => false,
            'mensaje' => 'Error al verificar documentos: ' . $e->getMessage(),
            'documentos_detalle' => [],
            'error' => true
        ];
    }
}

/**
 * Valida que todos los documentos obligatorios hayan sido subidos
 * @param array $documentosSubidos Array de IDs de documentos que fueron subidos
 * @param array $documentosObligatorios Array de IDs de documentos obligatorios (default [1,2,3,4,5])
 * @return array Array con 'valido' (bool) y 'mensaje' (string)
 */
function validarDocumentosObligatorios($documentosSubidos, $documentosObligatorios = [1, 2, 3, 4, 5]) {
    $faltantes = [];
    
    foreach ($documentosObligatorios as $docId) {
        if (!in_array($docId, $documentosSubidos)) {
            $faltantes[] = $docId;
        }
    }
    
    if (empty($faltantes)) {
        return [
            'valido' => true,
            'mensaje' => 'Todos los documentos obligatorios han sido subidos',
            'documentos_faltantes' => []
        ];
    }
    
    return [
        'valido' => false,
        'mensaje' => 'Faltan documentos obligatorios (IDs: ' . implode(', ', $faltantes) . ')',
        'documentos_faltantes' => $faltantes
    ];
}
