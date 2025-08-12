<?php
session_name('formulario3');
session_start();

$mensaje = '';

// Mostrar mensaje de error si se pasa ?error=1
if (isset($_GET['error']) && $_GET['error'] == 1) {
    $mensaje = "Usuario o contraseña incorrectos.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Iniciar Sesión</title>
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body>
  <div class="login-container">
    <div class="login-box">
      <div class="avatar">
        <img src="img/doctor.png" alt="Avatar del doctor" />
      </div>
      <h2>Iniciar Sesión</h2>
      <?php if (!empty($mensaje)) : ?>
        <p class="error-msg"><?php echo htmlspecialchars($mensaje); ?></p>
      <?php endif; ?>
      <form method="POST" action="validar.php">
        <div class="input-group">
          <i class="fas fa-user"></i>
          <input type="text" name="usuario" placeholder="Usuario" required />
        </div>
        <div class="input-group">
          <i class="fas fa-lock"></i>
          <input type="password" name="contrasena" placeholder="Contraseña" required />
        </div>
        <div class="remember">
          <input type="checkbox" id="remember" />
          <label for="remember">Recordarme</label>
        </div>
        <button type="submit">Ingresar</button>
        <p class="forgot"><a href="#">¿Olvidaste tu contraseña?</a></p>
      </form>
    </div>
  </div>
</body>
</html>
