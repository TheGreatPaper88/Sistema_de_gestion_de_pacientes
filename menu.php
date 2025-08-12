<?php
session_name('formulario3');
session_start();

// Verificar si es paciente
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'paciente') {
    header("Location: login.php");
    exit;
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

// Eliminar cita si se envió un ID
if (isset($_GET['eliminar'])) {
    $id = (int) $_GET['eliminar'];
    $stmt = $conn->prepare("DELETE FROM citas WHERE id = ? AND nombre = ?");
    $stmt->bind_param("is", $id, $_SESSION['nombre']);
    $stmt->execute();
    header("Location: menu.php#mis-citas");
    exit();
}

// Procesar el formulario de nueva cita
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre       = $_SESSION['nombre']; // Nombre desde sesión
    $email        = isset($_POST['email']) ? $_POST['email'] : '';
    $telefono     = isset($_POST['telefono']) ? $_POST['telefono'] : '';
    $especialidad = isset($_POST['especialidad']) ? $_POST['especialidad'] : '';
    $fecha        = isset($_POST['fecha']) ? $_POST['fecha'] : '';
    $hora         = isset($_POST['hora']) ? $_POST['hora'] : '';

    if ($nombre && $email && $telefono && $especialidad && $fecha && $hora) {
        $stmt = $conn->prepare("INSERT INTO citas (nombre, documento, fecha, especialidad, hora) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nombre, $telefono, $fecha, $especialidad, $hora);
        $stmt->execute();
        header("Location: menu.php#mis-citas");
        exit();
    }
}

// Obtener citas del paciente
$stmt = $conn->prepare("SELECT * FROM citas WHERE nombre = ? ORDER BY fecha ASC, hora ASC");
$stmt->bind_param("s", $_SESSION['nombre']);
$stmt->execute();
$result = $stmt->get_result();
$citas = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reservas Médicas</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="container">
        <nav class="menu">
            <ul>
                <li><a href="#" class="active">Inicio</a></li>
                <li><a href="#reservar">Reservar Cita</a></li>
                <li><a href="#mis-citas">Mis Citas</a></li>
                <li><a href="#contacto">Contacto</a></li>
            </ul>
        </nav>

        <header>
            <h1>Sistema de Reserva de Citas</h1>
            <p>Hospital Argentina</p>
        </header>

        <div class="carousel">
            <div class="carousel-track">
                <img src="imagenes/27.jpg" class="carousel-image">
                <img src="imagenes/th.jpg" class="carousel-image">
                <img src="imagenes/xd.jpg" class="carousel-image">
            </div>
        </div>

        <main>
            <section id="reservar" class="form-container">
                <h2>Reservar Nueva Cita</h2>
                <form method="POST" action="#reservar">
                    <div class="form-group">
                        <label for="nombre">Nombre completo:</label>
                        <input type="text" id="nombre" value="<?php echo htmlspecialchars($_SESSION['nombre']); ?>" disabled />
                    </div>
                    <div class="form-group">
                        <label for="email">Correo electrónico:</label>
                        <input type="email" id="email" name="email" required />
                    </div>
                    <div class="form-group">
                        <label for="telefono">Teléfono:</label>
                        <input type="tel" id="telefono" name="telefono" required />
                    </div>
                    <div class="form-group">
                        <label for="especialidad">Especialidad:</label>
                        <select id="especialidad" name="especialidad" required>
                            <option value="">Seleccione una especialidad</option>
                            <option value="Medicina General">Medicina General</option>
                            <option value="Pediatría">Pediatría</option>
                            <option value="Cardiología">Cardiología</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fecha">Fecha de la cita:</label>
                        <input type="date" id="fecha" name="fecha" required />
                    </div>
                    <div class="form-group">
                        <label for="hora">Hora de la cita:</label>
                        <input type="time" name="hora" id="hora" required>
                    </div>
                    <button type="submit" class="btn">Reservar Cita</button>
                </form>
            </section>

            <section id="mis-citas" class="info-container">
                <h2>Mis Citas Reservadas</h2>
                <?php if (empty($citas)): ?>
                    <p>No tienes citas reservadas.</p>
                <?php else: ?>
                    <div class="citas-scroll">
                        <?php foreach ($citas as $cita): ?>
                            <div class="cita">
                                <h3><?php echo htmlspecialchars($cita['especialidad']); ?></h3>
                                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cita['nombre']); ?></p>
                                <p><strong>Documento/Teléfono:</strong> <?php echo htmlspecialchars($cita['documento']); ?></p>
                                <p><strong>Fecha:</strong> <?php echo htmlspecialchars($cita['fecha']); ?></p>
                                <p><strong>Hora:</strong> <?php echo htmlspecialchars($cita['hora']); ?></p>
                                <a href="menu.php?eliminar=<?php echo $cita['id']; ?>#mis-citas" class="btn-cancelar">Eliminar Cita</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="contacto" class="info-container">
                <h2>Contacto</h2>
                <p><strong>Teléfono:</strong> 997110326</p>
                <p><strong>Dirección:</strong> Av. Alfonso Ugarte</p>
                <p><strong>Horario:</strong> Lunes a Viernes: 8:00 AM - 6:00 PM</p>
            </section>
        </main>

        <footer>
            <p>Hospital Argentina. Todos los derechos reservados.</p>
        </footer>
    </div>
</body>
</html>
