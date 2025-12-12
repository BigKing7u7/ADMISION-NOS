<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Instituto de Educación Superior Tecnológico Público Nor Oriental de la Selva - Excelencia en formación tecnológica en San Martín.">
  <meta name="keywords" content="admisión, educación técnica, NOS, instituto, programas de estudio, computación, mecánica, san martín">
  <meta name="author" content="IESTP Nor Oriental de la Selva">
  <link rel="icon" type="image/png" href="images/logo-mejor.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <img src="images/logo-mejor.jpg" alt="Logo NOS" width="44" height="44" style="object-fit:contain; border-radius:50%; background:#fff; border:2px solid #22c55e; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
      <span class="d-flex flex-column lh-1 ms-2">
        <span class="fw-bold text-uppercase" style="font-size:1.25rem; letter-spacing:1.5px; color:#fff; text-shadow:0 2px 8px rgba(0,0,0,0.25);">ADMISIÓN</span>
        <span style="font-size:1.05rem; color:#fff; font-weight:700; letter-spacing:1px; opacity:0.92; text-shadow:0 2px 8px rgba(0,0,0,0.25),0 0 2px #22c55e;">NOR ORIENTAL DE LA SELVA</span>
      </span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContenido">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarContenido">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
        <li class="nav-item"><a class="nav-link" href="about.php">Información</a></li>
        <li class="nav-item"><a class="nav-link" href="views/inscripcion.php">Inscribirse</a></li>
        <li class="nav-item"><a class="nav-link" href="becas.php">Becas</a></li>
        <li class="nav-item"><a class="nav-link btn btn-light text-success fw-bold px-3 ms-2" style="border-radius:2rem; box-shadow:0 2px 8px rgba(34,197,94,0.08); transition:all 0.2s;" href="auth/login.php">Ingresar</a></li>
      </ul>
    </div>
  </div>
</nav>
