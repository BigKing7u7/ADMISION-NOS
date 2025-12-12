<?php
// templates/sidebar.php
if (!defined('BASE_URL')) { define('BASE_URL', '/PPP/'); }
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function starts_with($h,$n){return substr($h,0,strlen($n))===$n;}
function url_abs(string $path): string {
  if (preg_match('~^(https?:)?//~i', $path) || starts_with($path,'javascript:')) return $path;
  return rtrim(BASE_URL,'/').'/'.ltrim($path,'/');
}

$rol       = $_SESSION['rol'] ?? null;
$nombre    = $_SESSION['nombre'] ?? ($_SESSION['nombre_completo'] ?? ($_SESSION['username'] ?? 'Usuario'));
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre)), 0, 2));
$activePage = $activePage ?? '';

$menu = [
  'admin' => [
    ['label'=>'Dashboard','icon'=>'fa-solid fa-gauge','page'=>'dashboard','href'=>'views/dashboard.php'],
    ['label'=>'Admisión','icon'=>'fa-solid fa-graduation-cap','page'=>'admision','children'=>[
      ['label'=>'Inscripción','icon'=>'fa-solid fa-user-plus','page'=>'inscripcion','href'=>'views/inscripcion.php'],
      ['label'=>'Ver Postulantes','icon'=>'fa-solid fa-list','page'=>'ver_postulantes','href'=>'views/ver_postulantes.php'],
      ['label'=>'Ver Matriculados','icon'=>'fa-solid fa-user-graduate','page'=>'ver_matriculados','href'=>'views/ver_matriculados.php'],
    ]],
    ['label'=>'Gestión Académica','icon'=>'fa-solid fa-layer-group','page'=>'gestion','children'=>[
      ['label'=>'Programas','icon'=>'fa-solid fa-diagram-project','page'=>'gestion_programas','href'=>'views/gestion_programas.php'],
      ['label'=>'Periodos','icon'=>'fa-solid fa-calendar','page'=>'gestion_periodos','href'=>'views/gestion_periodos.php'],
      ['label'=>'Modalidades','icon'=>'fa-solid fa-clipboard','page'=>'configurar_modalidades','href'=>'views/configurar_modalidades.php'],
      ['label'=>'Tipos de Exoneración','icon'=>'fa-solid fa-medal','page'=>'gestion_exonerados','href'=>'views/gestion_exonerados.php'],
      ['label'=>'Estados de Inscripción','icon'=>'fa-solid fa-tags','page'=>'gestion_estados','href'=>'views/gestion_estados.php'],
      ['label'=>'Documentos','icon'=>'fa-solid fa-file-alt','page'=>'gestion_documentos','href'=>'views/gestion_documentos.php'],
      ['label'=>'Géneros','icon'=>'fa-solid fa-venus-mars','page'=>'gestion_generos','href'=>'views/gestion_generos.php'],
      ['label'=>'Vacantes','icon'=>'fa-solid fa-users-rectangle','page'=>'gestion_vacantes','href'=>'views/gestion_vacantes.php'],
    ]],
    ['label'=>'Reportes','icon'=>'fa-solid fa-file-lines','page'=>'reportes','children'=>[
      ['label'=>'Centro de Reportes','icon'=>'fa-solid fa-chart-line','page'=>'reportes_centro','href'=>'views/reportes_centro.php'],
      ['label'=>'Reportes Académicos','icon'=>'fa-solid fa-graduation-cap','page'=>'reportes_academicos','href'=>'views/reportes_academicos.php'],
      ['label'=>'Listado Postulantes','icon'=>'fa-solid fa-table','page'=>'reportes_listado','href'=>'views/reportes_listado_postulantes.php'],
      ['label'=>'Por Programa','icon'=>'fa-solid fa-chart-column','page'=>'rep_insc_prog','href'=>'views/reportes_inscripciones_programa.php'],
      ['label'=>'Por Modalidad','icon'=>'fa-solid fa-chart-pie','page'=>'rep_insc_mod','href'=>'views/reportes_inscripciones_modalidad.php'],
    ]],
    ['label'=>'Configuración','icon'=>'fa-solid fa-gear','page'=>'configuracion','children'=>[
      ['label'=>'Dashboard Configuración','icon'=>'fa-solid fa-gauge','page'=>'configuracion_dashboard','href'=>'views/configuracion_dashboard.php'],
      ['label'=>'Configuración General','icon'=>'fa-solid fa-sliders','page'=>'configuracion_general','href'=>'views/configuracion_general.php'],
      ['label'=>'Gestión de Usuarios','icon'=>'fa-solid fa-users-cog','page'=>'usuarios_gestion','href'=>'views/usuarios_gestion.php'],
    ]],
      ['label'=>'Auditoría','icon'=>'fa-solid fa-shield-halved','page'=>'auditoria','children'=>[
        ['label'=>'Dashboard Auditoría','icon'=>'fa-solid fa-chart-line','page'=>'auditoria_dashboard','href'=>'views/auditoria_dashboard.php'],
        ['label'=>'Cambios en Registros','icon'=>'fa-solid fa-history','page'=>'auditoria_cambios','href'=>'views/auditoria_cambios_registros.php'],
        ['label'=>'Actividad de Usuarios','icon'=>'fa-solid fa-user-clock','page'=>'auditoria_actividad','href'=>'views/auditoria_actividad_usuarios.php'],
        ['label'=>'Accesos','icon'=>'fa-solid fa-key','page'=>'auditoria_accesos','href'=>'views/auditoria_accesos.php'],
        ['label'=>'Respaldos','icon'=>'fa-solid fa-database','page'=>'auditoria_backup','href'=>'views/auditoria_backup.php'],
      ]],
    ['label'=>'Documentación','icon'=>'fa-solid fa-book','page'=>'documentacion','href'=>'views/documentacion.php'],
  ],
  'secretario' => [
    ['label'=>'Dashboard','icon'=>'fa-solid fa-gauge','page'=>'dashboard','href'=>'views/dashboard.php'],
    ['label'=>'Admisión','icon'=>'fa-solid fa-graduation-cap','page'=>'admision','children'=>[
      ['label'=>'Inscripción','icon'=>'fa-solid fa-user-plus','page'=>'inscripcion','href'=>'views/inscripcion.php'],
      ['label'=>'Ver Postulantes','icon'=>'fa-solid fa-list','page'=>'ver_postulantes','href'=>'views/ver_postulantes.php'],
      ['label'=>'Ver Matriculados','icon'=>'fa-solid fa-user-graduate','page'=>'ver_matriculados','href'=>'views/ver_matriculados.php'],
    ]],
    ['label'=>'Reportes','icon'=>'fa-solid fa-file-lines','page'=>'reportes','children'=>[
      ['label'=>'Listado Postulantes','icon'=>'fa-solid fa-table','page'=>'reportes','href'=>'views/reportes_listado_postulantes.php'],
    ]],
  ],
  'revisor' => [
    ['label'=>'Dashboard','icon'=>'fa-solid fa-gauge','page'=>'dashboard','href'=>'views/dashboard.php'],
    ['label'=>'Documentos','icon'=>'fa-solid fa-folder-open','page'=>'documentos','children'=>[
      ['label'=>'Validar Documentos','icon'=>'fa-solid fa-check-double','page'=>'doc_validar','href'=>'views/doc_validar.php'],
      ['label'=>'Estados Documentos','icon'=>'fa-solid fa-clipboard','page'=>'estados_documentos','href'=>'views/estados_documentos.php'],
    ]],
  ],
];
$items = $menu[$rol] ?? $menu['secretario'];

function has_active_child(array $children, string $activePage): bool {
  foreach ($children as $c) { if (!empty($c['page']) && $c['page']===$activePage) return true; }
  return false;
}
?>

<nav id="sidebar" class="sidebar">
  <!-- Botón Cerrar Profesional -->
  <button class="sidebar-close-btn" onclick="window.toggleSidebar()" title="Cerrar menú">
    <i class="fa-solid fa-xmark"></i>
  </button>

  <div class="sidebar-content">
    <ul class="nav flex-column p-3 pt-2">
      <?php foreach ($items as $idx => $it):
        $isParent  = !empty($it['children']) && is_array($it['children']);
        $isActive  = (!empty($it['page']) && $it['page'] === $activePage);
        $hasActive = $isParent ? has_active_child($it['children'], $activePage) : false;
        $icon      = $it['icon'] ?? 'fa-solid fa-angle-right';
        $label     = htmlspecialchars($it['label'] ?? 'Item');
        $href      = url_abs($it['href'] ?? '#');

        if ($isParent):
          $collapseId = 'submenu-' . $idx;
          $expanded   = $hasActive ? 'true' : 'false';
          $showClass  = $hasActive ? ' show' : '';
          $parentActiveClass = $hasActive ? ' active-parent' : '';
      ?>
        <li class="sidebar-group mb-1">
          <button class="sidebar-item w-100 text-start<?= $parentActiveClass ?>" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>" aria-expanded="<?= $expanded ?>">
            <i class="<?= $icon ?> me-2"></i>
            <span><?= $label ?></span>
            <i class="fa-solid fa-chevron-down ms-auto small chevron"></i>
          </button>
          <div id="<?= $collapseId ?>" class="collapse<?= $showClass ?>">
            <ul class="list-unstyled ps-4 py-1">
              <?php foreach ($it['children'] as $c):
                $cLabel = htmlspecialchars($c['label'] ?? 'Subitem');
                $cIcon  = $c['icon'] ?? 'fa-solid fa-angle-right';
                $cPage  = $c['page'] ?? '';
                $cHref  = url_abs($c['href'] ?? '#');
                $cActive = ($cPage && $cPage === $activePage) ? ' active' : '';
              ?>
                <li class="mb-1">
                  <a href="<?= $cHref ?>" class="sidebar-item<?= $cActive ?>">
                    <i class="<?= $cIcon ?> me-2"></i>
                    <span><?= $cLabel ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </li>
      <?php else: ?>
        <li class="mb-1">
          <a href="<?= $href ?>" class="sidebar-item<?= $isActive ? ' active' : '' ?>">
            <i class="<?= $icon ?> me-2"></i>
            <span><?= $label ?></span>
          </a>
        </li>
      <?php endif; endforeach; ?>
    </ul>

    <div class="mt-3 p-2">
      <a href="<?= url_abs('auth/logout.php') ?>" class="btn btn-outline-danger w-100">
        <i class="fa-solid fa-right-from-bracket me-1"></i> Salir
      </a>
    </div>
  </nav>
</nav>
