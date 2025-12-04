<?php
// templates/header.php
if (!defined('BASE_URL')) { define('BASE_URL', '/PPP/'); }
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$title     = isset($title) && $title ? $title : 'Admisión - NOS';
$rol       = $_SESSION['rol'] ?? null;
$nombre    = $_SESSION['nombre'] ?? ($_SESSION['nombre_completo'] ?? ($_SESSION['username'] ?? 'Usuario'));
$iniciales = strtoupper(substr(preg_replace('/\s+/', ' ', trim($nombre)), 0, 2));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title><?= htmlspecialchars($title) ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logo-mejor.jpg">

  <!-- ========= ESTILOS GLOBALES PREMIUM - DEBE IR PRIMERO ========= -->
  <link rel="stylesheet" href="<?= BASE_URL ?>css/global-premium.css">

  <!-- ========= SISTEMA DE DISEÑO ========= -->
  <link rel="stylesheet" href="<?= BASE_URL ?>css/design-system.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/components.css">

  <!-- Bootstrap 5 (CSS) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- FontAwesome 6.4.0 (Iconos) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Bootstrap Icons + Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer"/>

  <!-- SweetAlert2 + DataTables (CSS) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

  <!-- Tus CSS (si los usas local) -->
  <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/dashboard.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/inscripcion.css">

  <!-- jQuery (único lugar) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <!-- Export Libraries (Excel + PDF) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

  <!-- Export Utilities -->
  <script src="<?= BASE_URL ?>js/export-utils.js"></script>

  <!-- Paleta + Topbar + Reset de fondo indeseado -->
  <style>
    /* ========= PALETA VIA VARIABLES (coherencia global) ========= */
    :root{
      --app-bg: #f5f7fb;
      --surface: #ffffff;
      --text: #1f2937;
      --muted: #6b7280;
      --brand: #10b981;
      --brand-2:#059669;
      --accent:#3b82f6;
      --border:#e5e7eb;
      --shadow: 0 10px 25px rgba(16,185,129,.12);
    }
    /* Tema oscuro */
    body[data-theme="dark"]{
      --app-bg:#0f172a;
      --surface:#111827;
      --text:#e5e7eb;
      --muted:#9ca3af;
      --brand:#10b981;
      --brand-2:#0ea37a;
      --accent:#60a5fa;
      --border:#1f2937;
      --shadow: 0 10px 25px rgba(0,0,0,.35);
    }

    /* Quita cualquier gradiente morado heredado */
    body{ background: var(--app-bg) !important; color: var(--text); }
    .bg-light{ background-color: var(--app-bg) !important; }

    /* ========= TOPBAR ========= */
    .app-topbar{
      position: sticky; top:0; z-index:1030;
      height:60px; background: var(--surface);
      border-bottom: 1px solid var(--border);
    }
    .app-topbar .brand{ gap:.6rem; }
    .app-topbar .brand-name{ font-weight:600; color: var(--text); }
    
    /* Botones de íconos (hamburguesa, tema, etc.) */
    .app-icon-btn{
      --size: 36px;
      width: var(--size); height: var(--size);
      display:inline-flex; align-items:center; justify-content:center;
      border:1px solid var(--border); background: var(--surface);
      border-radius:10px; transition: .15s;
      color: var(--muted); /* Color de íconos por defecto */
      cursor: pointer;
    }
    .app-icon-btn:hover{ 
      background:#f8fafc; 
      border-color:#dbe1ea;
      color: var(--brand); /* Verde al hover en modo claro */
    }
    
    /* DARK MODE: íconos más claros para mejor visibilidad */
    body[data-theme="dark"] .app-icon-btn{ 
      color: #e5e7eb; /* Casi blanco para máxima visibilidad */
    }
    body[data-theme="dark"] .app-icon-btn:hover{ 
      background:#0b1220; 
      color: var(--brand); /* Verde al hover en modo oscuro */
    }

    /* Avatar botón */
    .avatar-btn{
      display:flex; align-items:center; gap:.6rem; padding:.25rem .5rem;
      border:1px solid var(--border); background:var(--surface); border-radius:12px;
    }
    .avatar-circle{
      width:28px; height:28px; border-radius:50%;
      display:flex; align-items:center; justify-content:center;
      font-weight:700; color:#fff; background: linear-gradient(135deg,var(--brand),var(--brand-2));
    }
    .avatar-name{ font-weight:600; color:var(--text); }
    .avatar-role{ font-size:.78rem; color:var(--muted); }

    /* Page header (si usas bloques con gradiente) */
    .page-header{
      background: linear-gradient(135deg,var(--brand) 0%, var(--brand-2) 100%) !important;
      color:#fff !important; border-radius:16px; box-shadow: var(--shadow);
    }
  </style>
</head>

<body class="bg-light with-sidebar" data-theme="light">
  <!-- HEADER con hamburguesa + marca + acciones -->
  <header class="app-topbar d-flex align-items-center px-3">
    <div class="d-flex align-items-center gap-2">
      <button id="topbarHamburger" class="app-icon-btn" title="Contraer/expandir menú" aria-label="Toggle sidebar">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="d-flex align-items-center brand">
        <img src="<?= BASE_URL ?>images/logo-mejor.jpg" alt="Logo" width="28" height="28" class="rounded">
        <span class="brand-name d-none d-sm-inline">Admisión - NOS</span>
      </div>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2">
      <!-- Toggle tema -->
      <button id="themeToggle" class="app-icon-btn" title="Cambiar tema" aria-label="Cambiar tema">
        <i class="bi bi-brightness-high" id="themeIcon"></i>
      </button>

      <!-- Menú usuario -->
      <div class="dropdown">
        <button class="avatar-btn" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="avatar-circle"><?= htmlspecialchars($iniciales) ?></span>
          <div class="d-none d-md-flex flex-column text-start">
            <span class="avatar-name"><?= htmlspecialchars($nombre) ?></span>
            <span class="avatar-role"><?= $rol ? htmlspecialchars(ucfirst($rol)) : 'Invitado' ?></span>
          </div>
          <i class="fa-solid fa-chevron-down ms-1 small text-muted d-none d-md-inline"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li class="dropdown-header">
            <div class="fw-semibold"><?= htmlspecialchars($nombre) ?></div>
            <small class="text-muted"><?= $rol ? htmlspecialchars(ucfirst($rol)) : 'Invitado' ?></small>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= BASE_URL ?>views/usuarios.php"><i class="fa-solid fa-user me-2"></i>Mi perfil</a></li>
          <li><a class="dropdown-item" href="<?= BASE_URL ?>views/configuracion_general.php"><i class="fa-solid fa-sliders me-2"></i>Preferencias</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar sesión</a></li>
        </ul>
      </div>
    </div>
  </header>
