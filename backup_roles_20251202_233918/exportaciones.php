<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';
if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }
$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretaria') { header('Location: ../auth/error.php'); exit; }
$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));
$activePage = 'exportaciones';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content" id="mainContent">
        <div class="content-wrapper">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-download"></i> Exportaciones</h1>
                <p class="page-subtitle">Descarga datos en Excel o PDF</p>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-file-export"></i> Exportar</h3></div>
                <div class="card-body d-flex gap-2 flex-wrap">
                    <a class="btn btn-primary" href="../controllers/exportController.php?action=postulantes_excel"><i class="fas fa-file-excel"></i> Postulantes (Excel)</a>
                    <a class="btn btn-primary" href="../controllers/exportController.php?action=postulantes_pdf"><i class="fas fa-file-pdf"></i> Postulantes (PDF)</a>
                </div>
            </div>
        </div>
    </main>

<?php include '../templates/footer.php'; ?> 


