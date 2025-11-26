<?php
session_start();

// Verificar si ya hay una sesión activa. Si es así, redirigir al dashboard o a la página correspondiente.
if (isset($_SESSION['user_id'])) {
    header('Location: ../router.php');
    exit;
}

require_once __DIR__ . '/../config_debug.php';
require_once __DIR__ . '/../includes/dbconnection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Por favor ingrese ambos campos: usuario y contraseña.';
    } else {
        try {
            // Consulta a la base de datos para obtener el usuario
            $stmt = $dbh->prepare("SELECT * FROM usuarios WHERE username = :username AND estado = 1");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0; border: 1px solid #ccc;'>";
                echo "<strong>DEBUG - Usuario encontrado:</strong><br>";
                echo "ID: " . $user['id_usuario'] . "<br>";
                echo "Username: " . $user['username'] . "<br>";
                echo "Rol: " . $user['rol'] . "<br>";
                echo "Estado: " . $user['estado'] . "<br>";
                echo "Password hash: " . substr($user['password'], 0, 20) . "...<br>";
                echo "</div>";
            }

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);  // Regenerar el ID de la sesión para prevenir fijación de sesión
                
                // Almacenar datos del usuario en la sesión
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['rol'] = $user['rol'];
                $_SESSION['nombre'] = $user['nombre_completo'];

                echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border: 1px solid #c3e6cb; color: #155724;'>";
                echo "✅ <strong>LOGIN EXITOSO</strong><br>";
                echo "Redirigiendo al dashboard...";
                echo "</div>";

                // Redirigir después de un login exitoso
                header('Location: ../router.php');
                exit;
            } else {
                // Mensaje genérico de error
                $error = 'Credenciales incorrectas. Intenta nuevamente.';
                // Registro del error para monitoreo
                error_log("Intento fallido de login para usuario: $username", 3, '../logs/login_errors.log');
            }
        } catch (Exception $e) {
            $error = 'Error de conexión a la base de datos: ' . $e->getMessage();
            error_log("Error en login: " . $e->getMessage(), 3, '../logs/login_errors.log');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión - Sistema de Admisión NOS (DEBUG)</title>
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="../images/loguito.png">
  
  <!-- Fuente Inter -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Estilos -->
  <link rel="stylesheet" href="../css/login.css">
  
  <style>
    .debug-info {
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 15px;
      margin: 20px 0;
      font-family: monospace;
      font-size: 12px;
    }
    .debug-info h3 {
      margin-top: 0;
      color: #495057;
    }
  </style>
</head>
<body class="align">
  <div class="grid">
    <div class="register">
      <!-- Logo -->
      <div class="logo-container">
        <img src="../images/loguito.png" alt="Logo NOS - Sistema de Admisión" class="site__logo" title="Sistema de Admisión NOS">
      </div>
      
      <!-- Título -->
      <h1 class="login-title">Iniciar Sesión (DEBUG)</h1>
      <p class="login-subtitle">Sistema de Admisión NOS</p>
      
      <!-- Información de debug -->
      <div class="debug-info">
        <h3>🔍 Información de Debug:</h3>
        <p><strong>Base de datos:</strong> <?php echo defined('DB_NAME') ? DB_NAME : 'NO DEFINIDA'; ?></p>
        <p><strong>Host:</strong> <?php echo defined('DB_HOST') ? DB_HOST : 'NO DEFINIDO'; ?></p>
        <p><strong>Usuario DB:</strong> <?php echo defined('DB_USER') ? DB_USER : 'NO DEFINIDO'; ?></p>
        <p><strong>Charset:</strong> <?php echo defined('DB_CHARSET') ? DB_CHARSET : 'NO DEFINIDO'; ?></p>
        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
        <p><strong>Estado de sesión:</strong> <?php echo session_status() === PHP_SESSION_ACTIVE ? 'Activa' : 'Inactiva'; ?></p>
      </div>
      
      <!-- Formulario -->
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
        
        <!-- Mensajes de error -->
        <?php if ($error): ?>
          <div class="error-message" role="alert" aria-live="polite" style="background: #f8d7da; color: #721c24; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0;">
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>
        
        <!-- Contenedor para errores del lado cliente -->
        <div class="error" style="display: none;" role="alert" aria-live="polite"></div>
      </form>
      
      <!-- Enlaces de ayuda -->
      <div class="help-link">
        <p><a href="../test_connection.php" target="_blank">🔍 Probar conexión a la base de datos</a></p>
        <p><a href="../auth/login.php">🔄 Usar login normal</a></p>
        <p class="system-info">Sistema de Admisión v2.0 (DEBUG)</p>
      </div>
    </div>
  </div>
  
  <!-- Scripts -->
  <script src="../js/login.js"></script>
  
  <!-- Script adicional para funcionalidades específicas -->
  <script>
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
