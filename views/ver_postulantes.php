<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

// Cargar la conexión a la base de datos
if (!isset($dbh)) {
    require_once '../includes/dbconnection.php';
}

// Obtener datos del usuario actual
$rol = $_SESSION['rol'];
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nombre_completo = $_SESSION['nombre'] ?? 'Usuario';

// Obtener datos adicionales del usuario desde la base de datos
try {
    $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE id_usuario = :user_id");
    $stmt->execute([':user_id' => $user_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($usuario) {
        $nombre_completo = $usuario['nombre_completo'] ?: $username;
    }
} catch (Exception $e) {
    $nombre_completo = $_SESSION['nombre'] ?? $username;
}

// Generar iniciales del usuario para el avatar
$iniciales = '';
if ($nombre_completo) {
    $nombres = explode(' ', $nombre_completo);
    $iniciales = strtoupper(substr($nombres[0], 0, 1));
    if (count($nombres) > 1) {
        $iniciales .= strtoupper(substr($nombres[1], 0, 1));
    }
} else {
    $iniciales = strtoupper(substr($username, 0, 2));
}

// Obtener datos de ubigeos para los selects del modal de edición
try {
    $stmt = $dbh->query("SELECT id AS ubigeo_id, departamento, provincia, distrito FROM ubigeo ORDER BY departamento, provincia, distrito");
    $data['ubigeos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $data['ubigeos'] = [];
}
// Obtener datos de programas
try {
    $stmt = $dbh->query("SELECT id, nombre_programa as nombre FROM programa ORDER BY nombre_programa");
    $data['programas'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $data['programas'] = [];
}
// Obtener datos de modalidades
try {
    $stmt = $dbh->query("SELECT id, nombre FROM modalidad ORDER BY nombre");
    $data['modalidades'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $data['modalidades'] = [];
}
// Obtener procesos de admisión (solo activos)
try {
    $stmt = $dbh->query("SELECT id, nombre FROM proceso_admision WHERE estado = 1 ORDER BY fecha_inicio DESC, nombre DESC");
    $data['procesos_admision'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $data['procesos_admision'] = [];
}

$activePage = 'ver_postulantes';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Page Header - Diseño Moderno Azul -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="flex-grow-1">
                        <h1 class="page-title">
                            <i class="fas fa-users"></i> 
                            Gestión de Postulantes
                        </h1>
                        <p class="page-subtitle">Administra y visualiza todos los postulantes del sistema</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button class="btn btn-light" id="btnExportar" title="Exportar">
                            <i class="fas fa-download"></i>
                            <span class="btn-text d-none d-sm-inline">Exportar</span>
                        </button>
                        <button class="btn btn-light" id="btnConfigColumnas" title="Configurar columnas">
                            <i class="fas fa-columns"></i>
                            <span class="btn-text d-none d-sm-inline">Columnas</span>
                        </button>
                    <?php if ($rol != 'verificador'): ?>
                            <button class="btn btn-light" onclick="window.location.href='inscripcion.php'" title="Nuevo Postulante">
                                <i class="fas fa-plus"></i>
                                <span class="btn-text d-none d-sm-inline">Nuevo Postulante</span>
                    </button>
                    <?php endif; ?>
                </div>
                            </div>
                            </div>

            <!-- Filters Section - Diseño Moderno Azul -->
            <div class="filters-section">
                <!-- Buscar Postulante arriba -->
                <div class="row mb-3">
                    <div class="col-md-10">
                        <label class="form-label">
                            <i class="fas fa-search"></i> Buscar Postulante
                        </label>
                        <input type="text" class="form-control" id="searchInput" placeholder="DNI, nombre, email...">
                </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-outline-secondary w-100" id="limpiarFiltros" title="Limpiar todos los filtros">
                            <i class="fas fa-broom"></i> Limpiar
                        </button>
                    </div>
                </div>
                
                <!-- Filtros principales -->
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-filter"></i> Estado
                        </label>
                        <select class="form-select" id="filterEstado">
        <option value="">Todos</option>
        <option value="1">Inscrito</option>
        <option value="2">Matriculado</option>
        <option value="3">Observado</option>
                            </select>
                        </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-graduation-cap"></i> Programa
                        </label>
                        <select class="form-select" id="filterPrograma">
        <option value="">Todos</option>
        <?php foreach($data['programas'] as $prog): ?>
            <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i> Proceso
                        </label>
                        <select class="form-select" id="filterProceso">
        <option value="">Todos</option>
        <?php foreach($data['procesos_admision'] as $proc): ?>
            <option value="<?= $proc['id'] ?>"><?= htmlspecialchars($proc['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-user-tag"></i> Modalidad
                        </label>
                        <select class="form-select" id="filterModalidad">
                            <option value="">Todas</option>
                            <option value="1">Ordinarios</option>
                            <option value="2">Exonerados</option>
                        </select>
  </div>
                        </div>
                    </div>
            <!-- Totals Bar - Diseño Moderno Azul -->
            <div class="totals-section">
                <div class="totals-badges">
                    <span class="badge bg-primary" id="badgeTotalPostulantes">
                        <i class="fas fa-users"></i> Total: 0
                    </span>
                    <span class="badge bg-info" id="badgeTotalInscritos">
                        <i class="fas fa-user-check"></i> Inscritos: 0
                    </span>
                    <span class="badge bg-success" id="badgeTotalObservados">
                        <i class="fas fa-exclamation-triangle"></i> Observados: 0
                    </span>
                    <span class="badge bg-warning" id="badgeTotalVerificados">
                        <i class="fas fa-file-check"></i> Docs. Verificados: 0
                    </span>
                </div>
</div>
<style>
        /* Reset y estilos base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            min-height: 100vh;
            color: #1f2937;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            padding: 24px;
            background: #f8fafc;
            overflow-x: hidden;
        }
        
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Header Styles - Moderno y elegante AZUL */
        .page-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 32px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.2);
        }
        
        .page-title {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.025em;
        }
        
        .page-subtitle {
            opacity: 0.95;
            font-size: 1.125rem;
            font-weight: 400;
        }
        
        /* Filtros modernos */
        .filters-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
        }
        
        .filters-section .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.875rem;
        }
        
        .filters-section .form-select,
        .filters-section .form-control {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }
        
        .filters-section .form-select:focus,
        .filters-section .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        
        /* Estadísticas modernas */

        
        /* Totals Section */
        .totals-section {
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
        }
        
        /* Modal de pantalla completa SOLO para Ver Ficha de Inscripción */
        #viewPostulanteModal.modal.fade .modal-dialog.modal-fullscreen {
            transform: scale(0.95);
            transition: transform 0.3s ease-out;
            margin: 0 !important;
            max-width: none !important;
            width: 100vw !important;
            height: 100vh !important;
        }
        
        #viewPostulanteModal.modal.show .modal-dialog.modal-fullscreen {
            transform: scale(1);
        }
        
        #viewPostulanteModal .modal-backdrop.show {
            opacity: 0.8;
        }
        
        #viewPostulanteModal .modal-content {
            border: none !important;
            box-shadow: none !important;
            margin: 0 auto !important;
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            width: 100vw !important;
            height: 100vh !important;
        }
        
        #viewPostulanteModal .modal-header {
            border-bottom: none !important;
            height: 60px !important;
            min-height: 60px !important;
            padding: 12px 20px !important;
        }
        
        #viewPostulanteModal .modal-body {
            border: none !important;
            height: calc(100vh - 60px) !important;
            padding: 0 !important;
            overflow: hidden !important;
        }
        
        #viewPostulanteModal .modal-footer {
            border-top: none !important;
        }
        
        /* Animaciones del modal de pantalla completa SOLO para Ver Ficha */
        @keyframes modalFullscreenSlideIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        #viewPostulanteModal.modal.show .modal-content {
            animation: modalFullscreenSlideIn 0.3s ease-out;
        }
        
        /* Asegurar que el modal esté por encima de todo SOLO para Ver Ficha */
        #viewPostulanteModal.modal-fullscreen {
            z-index: 9999 !important;
        }
        
        #viewPostulanteModal.modal-fullscreen .modal-content {
            z-index: 10000 !important;
        }
        
        .totals-badges {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .totals-badges .badge {
            font-size: 0.875rem;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        /* Botones modernos */
        .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: 10px 16px;
            transition: all 0.2s ease;
            border: 2px solid transparent;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-color: #3b82f6;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            border-color: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-outline-secondary {
            border-color: #6b7280;
            color: #6b7280;
        }
        
        .btn-outline-secondary:hover {
            background: #6b7280;
            border-color: #6b7280;
            color: white;
        }
        
        /* Tabla moderna con color azul */
.table-container {
  border-radius: 18px;
  overflow: hidden;
            box-shadow: 0 4px 24px 0 rgba(59, 130, 246, 0.07);
            border: 1.5px solid #dbeafe;
  background: #fff;
}
        
.table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  background: #fff;
  font-size: 1.01rem;
}
        
.table thead th {
            background: #eff6ff !important;
            color: #3b82f6;
  font-weight: 700;
  font-size: 1.05rem;
  white-space: nowrap;
            border-bottom: 2.5px solid #dbeafe;
  border-top: none;
            border-right: 1.5px solid #dbeafe;
  border-left: none;
  text-align: left;
  position: relative;
  z-index: 2;
}
        
.table thead th:last-child {
  border-right: none;
}
        
.table tbody td {
  border-bottom: 1.5px solid #e5e7eb;
            border-right: 1.5px solid #f8fafc;
  background: #fff;
  vertical-align: middle;
  padding: 10px 12px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
        
.table tbody tr:last-child td {
  border-bottom: none;
}
        
.table th.sticky-col,
.table td.sticky-col {
  position: sticky;
  left: 0;
            background: #eff6ff !important;
  z-index: 10;
  min-width: 110px;
  max-width: 110px;
  width: 110px;
  box-shadow: 2px 0 8px -2px rgba(0,0,0,0.06);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
            border-right: 2px solid #dbeafe;
}
        
.table th.sticky-col-2,
.table td.sticky-col-2 {
  position: sticky;
  left: 110px;
            background: #eff6ff !important;
  z-index: 10;
  min-width: 240px;
  max-width: 240px;
  width: 240px;
  box-shadow: 2px 0 8px -2px rgba(0,0,0,0.06);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
            border-right: 2px solid #dbeafe;
}
        
.table thead th.sticky-col,
.table thead th.sticky-col-2 {
  z-index: 20;
}
        
.table thead th {
  top: 0;
  position: sticky;
}
        
.table tbody tr:hover td {
            background: #f0f9ff;
  transition: background 0.2s;
}
        
.table tbody tr {
  transition: background 0.2s;
}
        
.table td, .table th {
  padding: 10px 12px;
}
        
        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .main-content {
                padding: 16px;
            }
            
            .page-title {
                font-size: 1.75rem;
            }
            
            .d-flex.justify-content-between {
                flex-direction: column;
                gap: 1rem;
            }
            
            .d-flex.gap-2 {
                justify-content: center;
                width: 100%;
            }
            
            .btn-text {
                display: none !important;
            }
            
            .btn {
                min-width: 44px;
                height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .totals-badges {
                justify-content: center;
            }
            
            /* Corregir columnas fijas en móvil */
            .table th.sticky-col,
            .table td.sticky-col {
                position: relative !important;
                left: auto !important;
                min-width: auto !important;
                max-width: none !important;
                width: auto !important;
                box-shadow: none !important;
                border-right: 1px solid #e5e7eb !important;
  background: #fff !important;
            }
            
            .table th.sticky-col-2,
            .table td.sticky-col-2 {
                position: relative !important;
                left: auto !important;
                min-width: auto !important;
                max-width: none !important;
                width: auto !important;
                box-shadow: none !important;
                border-right: 1px solid #e5e7eb !important;
                background: #fff !important;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            .table {
                min-width: 600px;
            }
        }
        
        @media (max-width: 576px) {
            .page-header {
                padding: 16px;
                margin-bottom: 20px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            
            .filters-section {
                padding: 16px;
            }
            
            .filters-section .row > div {
                margin-bottom: 1rem;
            }
            
            /* Modal de columnas en móvil */
            .modal-dialog {
                margin: 1rem;
                max-width: calc(100% - 2rem);
            }
            
            .columns-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-footer .d-flex {
                flex-direction: column;
                gap: 1rem;
            }
            
            .modal-footer .btn-group {
                width: 100%;
            }
            
            .modal-footer .btn {
                flex: 1;
            }
        }
        
        /* Estilos específicos para el modal de columnas */
        .columns-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
        }
        
        .column-checkbox-item {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .column-checkbox-item:hover {
            border-color: #3b82f6;
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.15);
            transform: translateY(-2px);
        }
        
        .column-checkbox-item.always-visible {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-color: #3b82f6;
        }
        
        .column-checkbox-item.always-visible::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        
        .column-checkbox-item .form-check {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .column-checkbox-item .form-check-input {
            width: 20px;
            height: 20px;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            margin-right: 0;
            margin-left: 0;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .column-checkbox-item .form-check-input:checked {
            background-color: #3b82f6;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .column-checkbox-item .form-check-input:disabled {
            background-color: #f3f4f6;
            border-color: #d1d5db;
            opacity: 0.6;
        }
        
        .column-checkbox-item .form-check-label {
            font-weight: 500;
            color: #374151;
            font-size: 0.95rem;
            cursor: pointer;
            flex: 1;
            margin-left: 12px;
        }
        
        .column-checkbox-item .badge {
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .column-checkbox-item .badge.bg-secondary {
            background: linear-gradient(135deg, #6b7280, #4b5563) !important;
        }
        
        .column-checkbox-item .badge.bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
        }
        
        /* Animaciones del modal */
        .modal.fade .modal-dialog {
            transform: scale(0.8);
            transition: transform 0.3s ease-out;
        }
        
        .modal.show .modal-dialog {
            transform: scale(1);
        }
        
        /* Modal sin backdrop oscuro */
        .modal-backdrop {
            display: none !important;
        }
        
        /* Asegurar que el modal no bloquee la interacción */
        .modal {
            background: transparent !important;
        }
        
        .modal.show {
            background: transparent !important;
        }
        
        /* Mejorar la visibilidad del modal sin backdrop */
        .modal-content {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: none;
            border-radius: 18px;
        }
</style>
            <div class="table-container">
                <div id="alertContainer" style="display: none;" class="alert alert-warning">¡Alerta!</div>
                <div id="loadingSpinner" style="display: none;">Cargando...</div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr id="postulantesTableHead">
                                <!-- Los encabezados se llenarán dinámicamente por JS -->
                            </tr>
                        </thead>
                        <tbody id="postulantesTableBody">
                            <!-- Los datos se cargarán dinámicamente -->
                        </tbody>
                    </table>
                </div>
                <div id="paginationContainer" class="pagination">
                    <!-- La paginación se generará dinámicamente -->
                </div>
            </div>
    </div>
    <!-- MODALES COMPLETOS -->
    <!-- (Aquí van todos los modales originales: visualización, edición, cambio de estado, cropper, documentos, columnas, etc.) -->
    <!-- ESTILOS EMBEBIDOS -->
    <style>
    /* ... (todos los estilos embebidos originales para los modales, tablas, etc.) ... */
    </style>
    <!-- BLOQUES DE DATOS EMBEBIDOS -->
    <script id="ubigeosData" type="application/json"><?= json_encode($data['ubigeos'], JSON_UNESCAPED_UNICODE) ?></script>
    <script>
    window.programasData = <?= json_encode($data['programas'], JSON_UNESCAPED_UNICODE) ?>;
    window.modalidadesData = <?= json_encode($data['modalidades'], JSON_UNESCAPED_UNICODE) ?>;
    window.procesosAdmisionData = <?= json_encode($data['procesos_admision'], JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <!-- SCRIPTS JS PRINCIPALES -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/ver_postulantesAJAX.js"></script>
    <!-- SCRIPTS DE MODALES Y FUNCIONES ADICIONALES -->
    <!-- ... (todos los scripts embebidos originales para cropper, columnas, exportar, etc.) ... -->
<!-- Modal Configuración de Columnas - Diseño Moderno -->
<div class="modal fade" id="modalConfigColumnas" tabindex="-1" aria-labelledby="modalConfigColumnasLabel" aria-hidden="true" data-bs-backdrop="false" data-bs-keyboard="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="max-height: 90vh;">
            <div class="modal-header" style="background: linear-gradient(90deg, #3b82f6 60%, #1d4ed8 100%); border-radius: 18px 18px 0 0;">
                <h5 class="modal-title" style="color: #fff; font-weight: 700;">
                    <i class="fas fa-columns"></i> Configurar Columnas
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-right: 8px;">
                <div class="alert alert-info mb-3" role="alert">
                    <i class="fas fa-info-circle"></i>
                    <strong>Instrucciones:</strong> Selecciona las columnas que deseas mostrar en la tabla. 
                    Puedes cerrar este modal con la tecla <kbd>ESC</kbd> o haciendo clic en "Cancelar".
                </div>
        <form id="formConfigColumnas">
                    <div class="columns-grid">
                        <div class="column-checkbox-item always-visible">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="dni" checked disabled>
                                <label class="form-check-label">
                                    DNI
                                    <span class="badge bg-secondary">Obligatorio</span>
                                </label>
          </div>
          </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="nombre" checked>
                                <label class="form-check-label">Nombre Completo</label>
      </div>
    </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="email" checked>
                                <label class="form-check-label">Email</label>
  </div>
</div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="telefono" checked>
                                <label class="form-check-label">Teléfono</label>
      </div>
        </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="programa" checked>
                                <label class="form-check-label">Programa Principal</label>
      </div>
      </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="programas_opciones">
                                <label class="form-check-label">Programas Seleccionados</label>
    </div>
  </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="estado" checked>
                                <label class="form-check-label">Estado</label>
</div>
                        </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="fecha_inscripcion">
                                <label class="form-check-label">Fecha de Inscripción</label>
                            </div>
                        </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="modalidad">
                                <label class="form-check-label">Modalidad de Admisión</label>
                            </div>
                        </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="tipo_exoneracion">
                                <label class="form-check-label">Tipo de Exoneración</label>
      </div>
      </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="proceso_admision">
                                <label class="form-check-label">Proceso de Admisión</label>
    </div>
                        </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="ano_egreso">
                                <label class="form-check-label">Año de Egreso</label>
  </div>
</div>

                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="estado_documentos">
                                <label class="form-check-label">Estado de Documentos</label>
          </div>
          </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="cantidad_documentos">
                                <label class="form-check-label">Cantidad de Documentos</label>
        </div>
      </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="discapacidad">
                                <label class="form-check-label">Discapacidad</label>
              </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="medio_difusion">
                                <label class="form-check-label">Medio de Difusión</label>
              </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="direccion">
                                <label class="form-check-label">Dirección</label>
              </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="edad">
                                <label class="form-check-label">Edad</label>
              </div>
            </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="correo_verificado">
                                <label class="form-check-label">Correo Verificado</label>
          </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="estado_matricula">
                                <label class="form-check-label">Estado de Matrícula</label>
              </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="observaciones">
                                <label class="form-check-label">Observaciones</label>
            </div>
          </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="documentos" checked>
                                <label class="form-check-label">Documentos</label>
              </div>
              </div>
                        
                        <div class="column-checkbox-item">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="acciones" checked>
                                <label class="form-check-label">Acciones</label>
              </div>
            </div>
          </div>
                </form>
              </div>
            <div class="modal-footer">
                <div class="d-flex justify-content-between w-100">
                    <button type="button" class="btn btn-outline-secondary" onclick="restaurarColumnasPorDefecto()">
                        <i class="fas fa-undo"></i> Restaurar por defecto
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="cerrarModalColumnas()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-primary" onclick="aplicarConfiguracionColumnas()">
                            <i class="fas fa-check"></i> Aplicar
                        </button>
              </div>
              </div>
            </div>
          </div>
              </div>
              </div>
<!-- MODAL VER DOCUMENTOS - COMPLETAMENTE REDISEÑADO -->
<div class="modal fade" id="documentsModal" tabindex="-1" aria-labelledby="documentsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content documents-modal-content" style="border-radius: 18px; box-shadow: 0 8px 32px rgba(34,197,94,0.10); border: 1.5px solid #bbf7d0; background: #fff; max-width: 600px; margin: auto;">
      <!-- Cabecera -->
      <div class="documents-modal-header" style="display: flex; align-items: center; gap: 16px; padding: 24px 32px 12px 32px; border-bottom: 1.5px solid #e5e7eb; background: #f8fafc; border-radius: 18px 18px 0 0;">
        <div style="background: #22c55e; border-radius: 12px; width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;">
          <i class="fas fa-folder-open" style="color: #fff; font-size: 2rem;"></i>
              </div>
        <div style="flex:1;">
          <h2 id="documentsModalLabel" style="margin: 0; font-size: 1.18rem; font-weight: 800; color: #16a34a; letter-spacing: 0.5px;">Documentos del Postulante</h2>
          <div id="documentsModalSub" style="color: #64748b; font-size: 1.01rem; font-weight: 500; margin-top: 2px;"></div>
              </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" style="font-size: 1.7rem; background: none; border: none; color: #888; margin-left: auto;"></button>
              </div>
      <!-- Lista de documentos -->
      <div class="documents-list-container" style="padding: 24px 32px 0 32px; max-height: 60vh; overflow-y: auto;">
        <div id="documentsContent">
          <!-- Aquí se renderizan las tarjetas de documentos por JS -->
              </div>
            </div>
      <!-- Footer -->
      <div class="documents-modal-footer" style="border-top: 1.5px solid #e5e7eb; background: #f8fafc; border-radius: 0 0 18px 18px; padding: 16px 32px; position: sticky; bottom: 0; z-index: 10;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div style="font-size: 0.95rem; color: #64748b;">
            <i class="fas fa-info-circle"></i> <span id="documentsCount">0 documentos</span>
          </div>
          <button type="button" class="btn btn-success btn-lg" data-bs-dismiss="modal" style="min-width:120px;">
            <i class="fas fa-times"></i> Cerrar
          </button>
        </div>
        </div>
    </div>
  </div>
</div>

<style>
.documents-modal-content {
  max-width: 600px;
  margin: auto;
}
.documents-modal-header {
  border-radius: 18px 18px 0 0;
  border-bottom: 1.5px solid #e5e7eb;
  background: #f8fafc;
}
.documents-list-container {
  max-height: 60vh;
  overflow-y: auto;
  padding-bottom: 8px;
}
.document-card {
  display: flex;
  align-items: flex-start;
  gap: 18px;
  background: #f8fafc;
  border: 1.5px solid #e5e7eb;
  border-radius: 14px;
  margin-bottom: 18px;
  padding: 18px 20px;
  box-shadow: 0 2px 8px rgba(34,197,94,0.04);
  transition: box-shadow 0.2s, border-color 0.2s;
}
.document-card:hover {
  border-color: #22c55e;
  box-shadow: 0 4px 16px rgba(34,197,94,0.10);
}
.document-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  background: linear-gradient(135deg, #f0fdf4, #dcfce7);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  color: #22c55e;
  flex-shrink: 0;
}
.document-info {
  flex: 1;
  min-width: 0;
}
.document-title {
  font-weight: 700;
  color: #1e293b;
  font-size: 1.08rem;
  margin-bottom: 2px;
  word-break: break-word;
}
.document-date {
  font-size: 0.92rem;
  color: #94a3b8;
  margin-bottom: 4px;
}
.document-actions {
  display: flex;
  flex-direction: row;
  gap: 10px;
  align-items: center;
  margin-left: 12px;
}
.badge-estado-doc {
  padding: 6px 14px;
  font-size: 0.85rem;
  font-weight: 700;
  border-radius: 20px;
  margin-bottom: 6px;
  display: inline-block;
}
.badge-aprobado {
  background: #22c55e;
  color: #fff;
}
.badge-observado {
  background: #f59e0b;
  color: #fff;
}
.badge-pendiente {
  background: #6b7280;
  color: #fff;
}
.btn-doc-action {
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.97rem;
  padding: 7px 16px;
  border: none;
  transition: background 0.2s, color 0.2s;
  background: #e0f2fe;
  color: #2563eb;
  display: flex;
  align-items: center;
  gap: 6px;
}
.btn-doc-action:hover {
  background: #2563eb;
  color: #fff;
}

/* Estilos para botones con lápiz */
.btn-lapiz {
  transition: all 0.3s ease;
  border-color: #d1d5db;
  color: #6b7280;
}

.btn-lapiz:hover {
  background-color: #f3f4f6;
  border-color: #9ca3af;
  color: #374151;
}

.btn-lapiz.active {
  background-color: #22c55e;
  border-color: #22c55e;
  color: #fff;
}

.btn-lapiz.active:hover {
  background-color: #16a34a;
  border-color: #16a34a;
}

/* Estilos para campos editables */
.form-control.editable,
.form-select.editable {
  border-color: #22c55e;
  box-shadow: 0 0 0 0.2rem rgba(34, 197, 94, 0.25);
}

/* Scroll personalizado para el modal */
.modal-body::-webkit-scrollbar {
  width: 8px;
}

.modal-body::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 4px;
}

.modal-body::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}

.modal-body::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* Estilos específicos para el modal de edición */
#updatePostulanteModal .modal-dialog {
  max-width: 95vw !important;
  margin: 1.75rem auto !important;
  left: 0 !important;
  right: 0 !important;
  transform: none !important;
}

#updatePostulanteModal .modal-content {
  width: 100% !important;
  max-width: 1200px !important;
  margin: 0 auto !important;
}

/* Responsive para el modal de edición */
@media (max-width: 1200px) {
  #updatePostulanteModal .modal-dialog {
    max-width: 98vw !important;
    margin: 1rem auto !important;
  }
}

@media (max-width: 768px) {
  #updatePostulanteModal .modal-dialog {
    max-width: 100vw !important;
    margin: 0.5rem auto !important;
  }
  
  #updatePostulanteModal .modal-body {
    padding: 20px !important;
  }
}

@media (max-width: 600px) {
  .documents-modal-content {
    max-width: 98vw;
    padding: 0;
  }
  .documents-list-container {
    padding: 12px 6px 0 6px;
  }
  .document-card {
    flex-direction: column;
    align-items: stretch;
    padding: 14px 10px;
    gap: 10px;
  }
  .document-actions {
    margin-left: 0;
    margin-top: 8px;
    flex-direction: row;
    justify-content: flex-start;
  }
}
</style>

<script>
// Lógica para desbloquear campos clave con el lápiz
(function() {
  document.addEventListener('click', function(e) {
    if (e.target.closest('.btn-lapiz')) {
      var btn = e.target.closest('.btn-lapiz');
      var input = btn.parentElement.querySelector('input, select');
      if (input && (input.hasAttribute('readonly') || input.disabled)) {
        if (input.tagName === 'SELECT') {
          input.disabled = false;
        } else {
          input.removeAttribute('readonly');
        }
        input.classList.add('editable');
        input.focus();
      }
    }
  });
})();
</script>

<!-- MODAL CAMBIAR ESTADO -->
<div class="modal fade" id="changeStatusModal" tabindex="-1" aria-labelledby="changeStatusModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content" style="border-radius: 18px; max-height: 85vh;">
      <form id="changeStatusForm" autocomplete="off">
        <div class="modal-header" style="background: linear-gradient(90deg, #22c55e 60%, #16a34a 100%); border-radius: 18px 18px 0 0;">
          <h5 class="modal-title" id="changeStatusModalLabel" style="color: #fff; font-weight: 700;">
            <i class="fas fa-exchange-alt"></i> Cambiar Estado del Postulante
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" style="padding: 28px;">
          <!-- Información del estado actual y documentos -->
          <div id="estadoActualInfo" class="mb-3" style="display: none;">
            <!-- Se llenará dinámicamente con información de estado y documentos -->
          </div>
          
          <!-- Advertencia de validación -->
          <div class="alert alert-warning mb-3" style="font-size: 0.9rem;">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Importante:</strong> Al cambiar el estado, se validarán automáticamente los documentos del postulante.
          </div>
          
          <!-- Información sobre comportamiento de la tabla -->
          <div class="alert alert-info mb-3" style="font-size: 0.9rem;">
            <i class="fas fa-info-circle"></i>
            <strong>Comportamiento de la tabla:</strong><br>
            • <strong>Matriculados:</strong> Solo aparecen en "Ver Matriculados"<br>
            • <strong>Inscritos/Observados:</strong> Solo aparecen en "Ver Postulantes"<br>
            • <strong>No hay duplicación:</strong> Cada postulante aparece en una sola lista<br>
            • La tabla se actualizará automáticamente después del cambio
          </div>
          
          <!-- Información sobre validación de documentos -->
          <div class="alert alert-warning mb-3" style="font-size: 0.9rem;">
            <i class="fas fa-shield-alt"></i>
            <strong>Validación de documentos:</strong><br>
            • <strong>Matricular:</strong> Solo disponible si TODOS los documentos están verificados<br>
            • <strong>Observar:</strong> Siempre disponible para marcar documentos pendientes<br>
            • <strong>Inscribir:</strong> Disponible si todos los documentos están verificados
          </div>
          
          <div class="mb-3">
            <label for="estado" class="form-label" style="font-weight:600; color:#222;">
              Selecciona el nuevo estado:
            </label>
            <select class="form-control" id="estado" name="estado" required>
              <option value="">-- Selecciona un nuevo estado --</option>
              <option value="1">Inscrito</option>
              <option value="2">Matriculado</option>
              <option value="3">Observado</option>
            </select>
            <div class="form-text">
              <small>
                <strong>Reglas de validación:</strong><br>
                • <strong>Inscrito → Matriculado:</strong> Todos los documentos deben estar verificados<br>
                • <strong>Observado → Inscrito/Matriculado:</strong> Todos los documentos deben estar verificados<br>
                • <strong>Cualquier estado → Observado:</strong> Siempre permitido
              </small>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-radius: 0 0 18px 18px;">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">
            <i class="fas fa-save"></i> Guardar Estado
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL VER POSTULANTE - PANTALLA COMPLETA -->
<div class="modal fade" id="viewPostulanteModal" tabindex="-1" aria-labelledby="viewPostulanteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-fullscreen">
    <div class="modal-content" style="border: none; border-radius: 0; height: 100vh; width: 100vw; overflow: hidden; margin: 0 auto; top: 50%; left: 50%; transform: translate(-50%, -50%); position: fixed;">
      <div class="modal-header" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); border: none; padding: 12px 20px; position: relative; height: 60px; min-height: 60px;">
        <div class="d-flex align-items-center">
          <div class="modal-icon-wrapper me-3" style="width: 36px; height: 36px; background: rgba(255, 255, 255, 0.2); border-radius: 6px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
            <i class="fas fa-eye" style="font-size: 1rem; color: #fff;"></i>
          </div>
          <div>
            <h5 class="modal-title" id="viewPostulanteModalLabel" style="color: #fff; font-weight: 700; font-size: 1.1rem; margin: 0; letter-spacing: -0.025em;">
              Ver Ficha de Inscripción
            </h5>
            <p class="text-white-50 mb-0" style="font-size: 0.8rem; opacity: 0.9;">
              Visualiza el documento de inscripción del postulante
            </p>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar" style="opacity: 0.8; transition: opacity 0.2s; font-size: 0.9rem;"></button>
      </div>
      <div class="modal-body" style="padding: 0; height: calc(100vh - 60px); overflow: hidden; background: #f8fafc;">
        <div class="pdf-container" style="position: relative; width: 100%; height: 100%;">
          <iframe id="fichaPDFiframe" 
                  style="width: 100%; height: 100%; border: none; background: white;"
                  title="Ficha de Inscripción">
          </iframe>
          <div class="pdf-loading" id="pdfLoading" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 12px;">
            <div class="spinner-border text-success" role="status" style="width: 1.5rem; height: 1.5rem;">
              <span class="visually-hidden">Cargando...</span>
            </div>
            <span style="color: #374151; font-weight: 500;">Cargando documento...</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL EDITAR POSTULANTE -->
<div class="modal fade" id="updatePostulanteModal" tabindex="-1" aria-labelledby="updatePostulanteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 95vw; margin: 1.75rem auto;">
    <div class="modal-content" style="border-radius: 18px; max-height: 90vh; width: 100%;">
      <form id="updatePostulanteForm" autocomplete="off">
        <div class="modal-header" style="background: linear-gradient(90deg, #2563eb 60%, #1d4ed8 100%); border-radius: 18px 18px 0 0;">
          <h5 class="modal-title" id="updatePostulanteModalLabel" style="color: #fff; font-weight: 700;">
            <i class="fas fa-edit"></i> Editar Postulante
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" style="padding: 28px; max-height: 70vh; overflow-y: auto;">
          <!-- Información Personal -->
          <div class="row mb-4">
            <div class="col-12">
              <h6 class="section-title" style="color: #2563eb; font-weight: 700; margin-bottom: 16px; border-bottom: 2px solid #dbeafe; padding-bottom: 8px;">
                <i class="fas fa-user"></i> Información Personal
              </h6>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_dni" class="form-label">DNI <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="edit_dni" name="dni" readonly>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="edit_nombres" name="nombres" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_apellido_paterno" class="form-label">Apellido Paterno <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="edit_apellido_paterno" name="apellido_paterno" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_apellido_materno" class="form-label">Apellido Materno</label>
              <input type="text" class="form-control" id="edit_apellido_materno" name="apellido_materno">
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_fecha_nacimiento" class="form-label">Fecha de Nacimiento <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="edit_fecha_nacimiento" name="fecha_nacimiento" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_genero_id" class="form-label">Género <span class="text-danger">*</span></label>
              <select class="form-control" id="edit_genero_id" name="genero_id" required>
                <option value="">-- Selecciona --</option>
                <option value="1">Masculino</option>
                <option value="2">Femenino</option>
              </select>
            </div>
          </div>

          <!-- Información de Contacto -->
          <div class="row mb-4">
            <div class="col-12">
              <h6 class="section-title" style="color: #2563eb; font-weight: 700; margin-bottom: 16px; border-bottom: 2px solid #dbeafe; padding-bottom: 8px;">
                <i class="fas fa-address-book"></i> Información de Contacto
              </h6>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="edit_email" name="email" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_telefono" class="form-label">Teléfono <span class="text-danger">*</span></label>
              <input type="tel" class="form-control" id="edit_telefono" name="telefono" required>
            </div>
            <div class="col-12 mb-3">
              <label for="edit_direccion" class="form-label">Dirección</label>
              <textarea class="form-control" id="edit_direccion" name="direccion" rows="2"></textarea>
            </div>
          </div>

          <!-- Información Académica -->
          <div class="row mb-4">
            <div class="col-12">
              <h6 class="section-title" style="color: #2563eb; font-weight: 700; margin-bottom: 16px; border-bottom: 2px solid #dbeafe; padding-bottom: 8px;">
                <i class="fas fa-graduation-cap"></i> Información Académica
              </h6>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_programa_id" class="form-label">Programa <span class="text-danger">*</span></label>
              <div class="input-group">
                <select class="form-control" id="edit_programa_id" name="programa_id" required disabled>
                  <option value="">-- Selecciona --</option>
                </select>
                <button type="button" class="btn btn-outline-secondary btn-lapiz" id="btn-edit-programa" title="Habilitar edición de programa">
                  <i class="fas fa-pencil-alt"></i>
                </button>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_modalidad" class="form-label">Modalidad <span class="text-danger">*</span></label>
              <div class="input-group">
                <select class="form-control" id="edit_modalidad" name="modalidad" required disabled>
                  <option value="">-- Selecciona --</option>
                </select>
                <button type="button" class="btn btn-outline-secondary btn-lapiz" id="btn-edit-modalidad" title="Habilitar edición de modalidad">
                  <i class="fas fa-pencil-alt"></i>
                </button>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_proceso_admision" class="form-label">Proceso de Admisión <span class="text-danger">*</span></label>
              <select class="form-control" id="edit_proceso_admision" name="proceso_admision" required>
                <option value="">-- Selecciona --</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="edit_ano_egreso" class="form-label">Año de Egreso</label>
              <input type="number" class="form-control" id="edit_ano_egreso" name="ano_egreso" min="1950" max="2030">
            </div>
          </div>

          <!-- Ubicación -->
          <div class="row mb-4">
            <div class="col-12">
              <h6 class="section-title" style="color: #2563eb; font-weight: 700; margin-bottom: 16px; border-bottom: 2px solid #dbeafe; padding-bottom: 8px;">
                <i class="fas fa-map-marker-alt"></i> Ubicación
              </h6>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_dom_departamento" class="form-label">Departamento</label>
              <div class="input-group">
                <select class="form-control" id="edit_dom_departamento" name="dom_departamento" disabled>
                  <option value="">-- Selecciona --</option>
                </select>
                <button type="button" class="btn btn-outline-secondary btn-lapiz" id="btn-edit-ubicacion" title="Habilitar edición de ubicación">
                  <i class="fas fa-pencil-alt"></i>
                </button>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_dom_provincia" class="form-label">Provincia</label>
              <select class="form-control" id="edit_dom_provincia" name="dom_provincia" disabled>
                <option value="">-- Selecciona --</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label for="edit_dom_distrito" class="form-label">Distrito</label>
              <select class="form-control" id="edit_dom_distrito" name="dom_distrito" disabled>
                <option value="">-- Selecciona --</option>
              </select>
            </div>
          </div>

          <!-- Información del Apoderado -->
          <div class="row mb-4">
            <div class="col-12">
              <h6 class="section-title" style="color: #2563eb; font-weight: 700; margin-bottom: 16px; border-bottom: 2px solid #dbeafe; padding-bottom: 8px;">
                <i class="fas fa-user-tie"></i> Información del Apoderado
              </h6>
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_dni" class="form-label">DNI del Apoderado</label>
              <input type="text" class="form-control" id="apoderado_dni" name="apoderado_dni">
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_nombres" class="form-label">Nombres del Apoderado</label>
              <input type="text" class="form-control" id="apoderado_nombres" name="apoderado_nombres">
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_apellidos" class="form-label">Apellidos del Apoderado</label>
              <input type="text" class="form-control" id="apoderado_apellidos" name="apoderado_apellidos">
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_telefono" class="form-label">Teléfono del Apoderado</label>
              <input type="tel" class="form-control" id="apoderado_telefono" name="apoderado_telefono">
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_parentesco" class="form-label">Parentesco</label>
              <select class="form-control" id="apoderado_parentesco" name="apoderado_parentesco">
                <option value="">-- Selecciona --</option>
                <option value="Padre">Padre</option>
                <option value="Madre">Madre</option>
                <option value="Hermano">Hermano</option>
                <option value="Hermana">Hermana</option>
                <option value="Tío">Tío</option>
                <option value="Tía">Tía</option>
                <option value="Abuelo">Abuelo</option>
                <option value="Abuela">Abuela</option>
                <option value="Otro">Otro</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="apoderado_direccion" class="form-label">Dirección del Apoderado</label>
              <textarea class="form-control" id="apoderado_direccion" name="apoderado_direccion" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer d-flex justify-content-end align-items-center gap-3" style="border-radius: 0 0 18px 18px; background: #f8fafc; border-top: 1.5px solid #e5e7eb; box-shadow: 0 -2px 8px rgba(34,197,94,0.04); padding: 20px 32px;">
          <button type="button" class="btn btn-outline-secondary btn-lg px-4" data-bs-dismiss="modal" style="font-weight:600;">
            <i class="fas fa-times"></i> Cancelar
          </button>
          <button type="submit" class="btn btn-primary btn-lg px-4" style="font-weight:700; background: linear-gradient(90deg, #2563eb 60%, #1d4ed8 100%); border: none;">
            <i class="fas fa-save"></i> Guardar Cambios
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Datos para los selects
window.ubigeosData = <?= json_encode($data['ubigeos']) ?>;
window.programasData = <?= json_encode($data['programas']) ?>;
window.modalidadesData = <?= json_encode($data['modalidades']) ?>;
window.procesosAdmisionData = <?= json_encode($data['procesos_admision']) ?>;

// Inicializar PostulantesManager
let postulantesManager;
document.addEventListener('DOMContentLoaded', function() {
    postulantesManager = new PostulantesManager();
});
</script>

<?php require_once '../templates/footer.php'; ?>

