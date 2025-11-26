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

<!-- Cargar CSS específico para esta página -->
<link rel="stylesheet" href="<?= BASE_URL ?>css/ver_postulantes_specific.css">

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
        <div class="modal-content" style="border:none;border-radius:20px;box-shadow:0 25px 50px rgba(0,0,0,.15);overflow:hidden;">
            <div class="modal-header modal-info">
                <div class="d-flex align-items-center">
                    <div class="me-3" style="width:48px;height:48px;border-radius:12px;background:rgba(255,255,255,.2);display:grid;place-items:center;backdrop-filter:blur(10px);">
                        <i class="fas fa-columns fa-lg" style="color:#fff;"></i>
                    </div>
                    <h5 class="modal-title" style="color:#fff;font-weight:700;">Configurar Columnas</h5>
                </div>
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
    <div class="modal-content" style="border-radius: 18px; overflow: hidden; box-shadow: 0 8px 32px rgba(0,0,0,.1);">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fa-solid fa-folder-open me-2"></i>
          Documentos del Postulante
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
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
    <div class="modal-content" style="border-radius: 18px; overflow: hidden;">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fa-solid fa-exchange-alt me-2"></i>
          Cambiar Estado del Postulante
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
    <div class="modal-content" style="border-radius:18px;overflow:hidden;">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fa-solid fa-id-card me-2"></i>
          Ver Ficha de Inscripción
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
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
      <div class="modal-content" style="border-radius: 18px; overflow: hidden;">
        <div class="modal-header modal-info">
          <h5 class="modal-title">
            <i class="fa-solid fa-user-edit me-2"></i>
            Editar Postulante
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <form id="updatePostulanteForm" autocomplete="off">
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
              <input type="date" class="form-control" id="edit_fecha_nacimiento" name="fecha_nacimiento" required max="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d', strtotime('-80 years')); ?>">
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

