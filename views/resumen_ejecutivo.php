<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';
if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }
$rol = $_SESSION['rol'];
if ($rol !== 'admin' && $rol !== 'secretario') { header('Location: ../auth/error.php'); exit; }
$nombre_completo = $_SESSION['nombre'] ?? ($_SESSION['username'] ?? 'Usuario');
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 2));
$activePage = 'resumen_ejecutivo';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

    <main class="main-content" id="mainContent">
        <div class="content-wrapper">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-chart-area"></i> Resumen Ejecutivo</h1>
                <p class="page-subtitle">Indicadores clave y métricas generales</p>
            </div>

            <div class="stats-grid" id="statsGrid"></div>
        </div>
    </main>

<script>
// Reaprovecha dashboard.js -> generateStatCards usando stats del backend
document.addEventListener('DOMContentLoaded', async () => {
  try {
    const res = await fetch('../controllers/dashboard_stats.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'get_stats' }) });
    const data = await res.json();
    if (data.success) {
      window.roleConfig = window.roleConfig || { stats_cards:[
        {id:'total_postulantes', title:'Total Postulantes', icon:'fa-users', color:'#22c55e'},
        {id:'inscritos', title:'Inscritos', icon:'fa-user-check', color:'#3b82f6'},
        {id:'matriculados', title:'Matriculados', icon:'fa-user-graduate', color:'#16a34a'},
        {id:'observados', title:'En Observación', icon:'fa-exclamation-triangle', color:'#f59e0b'}
      ]};
      if (typeof generateStatCards === 'function') generateStatCards(data.data);
    }
  } catch(e) { console.error(e); }
});
</script>

<?php include '../templates/footer.php'; ?> 


