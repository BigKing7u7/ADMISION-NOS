<?php
session_start();

// Verificar si ya hay una sesión activa. Si es así, redirigir al dashboard o a la página correspondiente.
if (isset($_SESSION['user_id'])) {
    header('Location: ../router.php');
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/dbconnection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Por favor ingrese ambos campos: usuario y contraseña.';
    } else {
        // Consulta a la base de datos para obtener el usuario
        $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE username = :username AND estado = 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);  // Regenerar el ID de la sesión para prevenir fijación de sesión
            
            // Almacenar datos del usuario en la sesión
            $_SESSION['user_id'] = $user['id_usuario'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['rol'] = $user['rol'];
            $_SESSION['nombre'] = $user['nombres'] . ' ' . $user['apellidos'];

            // REGISTRAR LOGIN EN HISTORIAL
            try {
                $logStmt = $dbh->prepare("INSERT INTO historial_accesos (usuario_id, username, evento, ip_address, user_agent) VALUES (?, ?, 'LOGIN', ?, ?)");
                $logStmt->execute([
                    $user['id_usuario'],
                    $user['username'],
                    $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
                    $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
                ]);
            } catch (Exception $e) {
                // Silenciar error de log para no bloquear login
                error_log("Error registrando login: " . $e->getMessage());
            }

            // Redirigir después de un login exitoso
             header('Location: ../router.php');
            exit;
        } else {
            // Mensaje genérico de error
            $error = 'Credenciales incorrectas. Intenta nuevamente.';
            // Registro del error para monitoreo
            error_log("Intento fallido de login para usuario: $username", 3, '../logs/login_errors.log');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión - Sistema de Admisión NOS</title>
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Acceso al sistema de admisión de la institución educativa NOS">
  <meta name="keywords" content="login, admisión, educación, NOS">
  <meta name="author" content="Sistema de Admisión NOS">
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../images/loguito.png">
  
  <!-- Preconnect para mejor rendimiento -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  
  <!-- Fuente Inter -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Estilos -->
  <link rel="stylesheet" href="../css/login.css">
  
  <!-- Meta tags para redes sociales -->
  <meta property="og:title" content="Iniciar Sesión - Sistema de Admisión NOS">
  <meta property="og:description" content="Acceso al sistema de admisión de la institución educativa NOS">
  <meta property="og:image" content="../images/loguito.png">
  <meta property="og:url" content="<?php echo $_SERVER['REQUEST_URI']; ?>">
</head>
<body class="align">
  <div class="grid">
    <div class="register">
      <!-- Logo con mejor estructura -->
      <div class="logo-container">
        <img src="../images/loguito.png" alt="Logo NOS - Sistema de Admisión" class="site__logo" title="Sistema de Admisión NOS">
      </div>
      
      <!-- Título mejorado -->
      <h1 class="login-title">Iniciar Sesión</h1>
      <p class="login-subtitle">Sistema de Admisión NOS</p>
      
      <!-- Formulario mejorado -->
      <form method="POST" class="form" id="loginForm" novalidate>
        <div class="form__field">
          <input 
            type="text" 
            name="username" 
            id="username"
            placeholder="Usuario" 
            required 
            autocomplete="username"
            aria-label="Nombre de usuario"
            minlength="3"
            maxlength="50"
          >
        </div>
        
        <div class="form__field">
          <input 
            type="password" 
            name="password" 
            id="password"
            placeholder="Contraseña" 
            required 
            autocomplete="current-password"
            aria-label="Contraseña"
            minlength="4"
            maxlength="100"
          >
        </div>
        
        <div class="form__field">
          <input 
            type="submit" 
            value="Ingresar al Sistema" 
            id="submitBtn"
            aria-label="Iniciar sesión"
          >
        </div>
        
        <!-- Mensajes de error mejorados -->
        <?php if ($error): ?>
          <div class="error-message" role="alert" aria-live="polite">
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>
        
        <!-- Contenedor para errores del lado cliente -->
        <div class="error" style="display: none;" role="alert" aria-live="polite"></div>
      </form>
      
      <!-- Enlaces de ayuda mejorados -->
      <div class="help-link">
        <p>¿Necesitas ayuda? <a href="#" onclick="showHelp()" aria-label="Obtener ayuda">Contáctanos</a></p>
        <p class="system-info">Sistema de Admisión v2.0</p>
      </div>
    </div>
  </div>
  
  <!-- Scripts -->
  <script src="../js/login.js"></script>
  
  <!-- Script adicional para funcionalidades específicas -->
  <script>
    function showHelp() {
      alert('Para obtener ayuda, contacte al administrador del sistema:\n\n📧 Email: admin@nos.edu.pe\n📞 Teléfono: (01) 123-4567\n🕒 Horario: Lunes a Viernes 8:00 AM - 6:00 PM');
    }
    
    // Mejorar accesibilidad con teclado
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' && e.target.type !== 'submit') {
        e.preventDefault();
        const form = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn && !submitBtn.disabled) {
          submitBtn.click();
        }
      }
    });
    
    // Auto-foco en el primer campo
    window.addEventListener('load', function() {
      const usernameField = document.getElementById('username');
      if (usernameField) {
        usernameField.focus();
      }
    });
  </script>
</body>
</html>