<?php
// Evitar error de múltiples session_start
if (!isset($_SESSION)) {
    session_name('formulario3');
    session_start();
}

// Conexión a la base de datos
$host = 'localhost';
$db   = 'hospital';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Validar campos enviados
if (isset($_POST['usuario']) && isset($_POST['contrasena'])) {
    $usuario = trim($_POST['usuario']);
    $contrasena = trim($_POST['contrasena']);

    $stmt = $conn->prepare("SELECT username, password, rol, nombre FROM usuarios WHERE username = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if ($contrasena === $row['password']) { // Manteniendo texto plano como en tu sistema
            $_SESSION['usuario'] = $row['username'];
            $_SESSION['rol'] = $row['rol'];
            $_SESSION['nombre'] = $row['nombre'];

            if ($row['rol'] === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: menu.php");
            }
            exit;
        }
    }

    echo "<p>Usuario o contraseña incorrectos</p>";
} else {
    echo "<p>Por favor complete todos los campos</p>";
}

$conn->close();
?>
