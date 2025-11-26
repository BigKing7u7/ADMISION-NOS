<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';
if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }
$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretaria') { header('Location: ../auth/error.php'); exit; }
$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));
$activePage = 'estados_documentos';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content" id="mainContent">
        <div class="content-wrapper">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-file-alt"></i> Estados de Documentos</h1>
                <p class="page-subtitle">Seguimiento de validaciones</p>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Resumen</h3></div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table table-hover" id="docEstadosTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>Postulante</th>
                                    <th>Documento</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

<script>
$(function(){
  $('#docEstadosTable').DataTable({
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
    ajax: { url:'../controllers/documentosController.php', type:'POST', data:{ action:'estados' }, dataSrc: json => (json && json.data) ? json.data : [] },
    columns:[
      { data:'postulante' }, { data:'documento' }, { data:'estado' }, { data:'fecha' }
    ]
  });
});
</script>

<?php include '../templates/footer.php'; ?> 


