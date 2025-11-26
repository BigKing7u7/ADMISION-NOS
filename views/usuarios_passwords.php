<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';
if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }
$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }
$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));
$activePage = 'usuarios_passwords';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content" id="mainContent">
        <div class="content-wrapper">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-key"></i> Cambiar Contraseñas</h1>
                <p class="page-subtitle">Reseteo y actualización</p>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-key"></i> Contraseñas</h3></div>
                <div class="card-body">
                    <p>Próximamente: módulo de reseteo y cambio de contraseñas.</p>
                </div>
            </div>
        </div>
    </main>

<?php include '../templates/footer.php'; ?> 


