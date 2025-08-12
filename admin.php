<?php
// admin.php (corregido: usa columna "documento" en la tabla `citas`)
session_name('formulario3');
session_start();

// Sólo admin puede acceder
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require 'conexion.php'; // Asegúrate de tener este archivo con $conn = new mysqli(...);
$mensaje = "";

// ===== Registrar nueva cita =====
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['registrar'])) {
    $nombre = trim($_POST['nombre']);
    $documento = trim($_POST['documento']);
    $fecha = trim($_POST['fecha']);
    $especialidad = trim($_POST['especialidad']);
    $hora = trim($_POST['hora']);

    if ($nombre === "" || $documento === "" || $fecha === "" || $especialidad === "" || $hora === "") {
        $mensaje = "Por favor, complete todos los campos.";
    } else {
        // 1) ¿Documento ya registrado con otro nombre?
        $stmt = $conn->prepare("SELECT id FROM citas WHERE documento = ? AND nombre <> ?");
        $stmt->bind_param("ss", $documento, $nombre);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $mensaje = "Error: El documento $documento ya está registrado con otro nombre.";
        } else {
            // 2) ¿Horario ocupado para esa especialidad?
            $stmt = $conn->prepare("SELECT id FROM citas WHERE fecha = ? AND hora = ? AND especialidad = ?");
            $stmt->bind_param("sss", $fecha, $hora, $especialidad);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0) {
                $mensaje = "Error: Ya existe una cita en $especialidad a las $hora del $fecha.";
            } else {
                // Insertar
                $stmt = $conn->prepare("INSERT INTO citas (nombre, documento, fecha, especialidad, hora) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $nombre, $documento, $fecha, $especialidad, $hora);
                if ($stmt->execute()) {
                    $mensaje = "Registro realizado correctamente.";
                } else {
                    $mensaje = "Error al guardar el registro.";
                }
            }
        }
        $stmt->close();
    }
}

// ===== Borrar cita =====
if (isset($_GET['action']) && $_GET['action'] == "borrar" && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM citas WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensaje = "Cita borrada correctamente.";
    } else {
        $mensaje = "Error al borrar la cita.";
    }
    $stmt->close();
}

// ===== Editar cita =====
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar']) && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $nombre = trim($_POST['nombre']);
    $documento = trim($_POST['documento']);
    $fecha = trim($_POST['fecha']);
    $especialidad = trim($_POST['especialidad']);
    $hora = trim($_POST['hora']);

    if ($nombre === "" || $documento === "" || $fecha === "" || $especialidad === "" || $hora === "") {
        $mensaje = "Por favor, complete todos los campos.";
    } else {
        $stmt = $conn->prepare("UPDATE citas SET nombre = ?, documento = ?, fecha = ?, especialidad = ?, hora = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $nombre, $documento, $fecha, $especialidad, $hora, $id);
        if ($stmt->execute()) {
            $mensaje = "Cita editada correctamente.";
        } else {
            $mensaje = "Error al guardar los cambios.";
        }
        $stmt->close();
    }
}

$action = isset($_GET['action']) ? $_GET['action'] : "";
$id = isset($_GET['id']) ? (int) $_GET['id'] : -1;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sistema de Citas - Hospital</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
<header>
    <p>Panel de Administración - Hospital</p>
</header>

<div class="container">
    <nav class="sidebar">
        <a href="admin.php" class="<?= ($action == '') ? 'active' : '' ?>">Registrar Cita</a>
        <a href="admin.php?action=ver" class="<?= ($action == 'ver') ? 'active' : '' ?>">Ver Citas</a>
    </nav>

    <main>
        <?php if ($mensaje != ""): ?>
            <div class="mensaje"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

<?php if ($action == "ver"): ?>
    <?php
    // Búsqueda segura por documento y/o fecha usando prepared statement dinámico
    $buscar_documento = isset($_GET['documento']) ? trim($_GET['documento']) : '';
    $buscar_fecha = isset($_GET['fecha']) ? trim($_GET['fecha']) : '';

    $where = [];
    $params = [];
    $types = "";

    if ($buscar_documento !== "") { $where[] = "documento = ?"; $types .= "s"; $params[] = $buscar_documento; }
    if ($buscar_fecha !== "")   { $where[] = "fecha = ?";     $types .= "s"; $params[] = $buscar_fecha; }

    $sql = "SELECT * FROM citas";
    if (!empty($where)) $sql .= " WHERE " . implode(" AND ", $where);
    $sql .= " ORDER BY fecha DESC, hora DESC";

    if (empty($params)) {
        $res = $conn->query($sql);
    } else {
        $stmt = $conn->prepare($sql);
        // bind dinámico
        $bind_names = [];
        $bind_names[] = & $types;
        for ($i = 0; $i < count($params); $i++) {
            $bind_names[] = & $params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind_names);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
    }
    ?>

    <div class="tarjeta-total">
        Total de citas: <strong><?php echo $res ? $res->num_rows : 0; ?></strong>
    </div>

    <form method="get" action="admin.php">
        <input type="hidden" name="action" value="ver">
        <label>DNI / Documento:</label>
        <input type="text" name="documento" value="<?php echo htmlspecialchars($buscar_documento); ?>">
        <label>Fecha:</label>
        <input type="date" name="fecha" value="<?php echo htmlspecialchars($buscar_fecha); ?>">
        <button type="submit">Buscar</button>
        <?php if ($buscar_documento || $buscar_fecha): ?>
            <a href="admin.php?action=ver">Cancelar</a>
        <?php endif; ?>
    </form>
    <br>

    <?php if ($res && $res->num_rows > 0): ?>
        <table border="1" cellpadding="5">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre Completo</th>
                    <th>Documento</th>
                    <th>Fecha</th>
                    <th>Especialidad</th>
                    <th>Hora</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($cita = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($cita['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($cita['documento']); ?></td>
                        <td><?php echo htmlspecialchars($cita['fecha']); ?></td>
                        <td><?php echo htmlspecialchars($cita['especialidad']); ?></td>
                        <td><?php echo htmlspecialchars($cita['hora']); ?></td>
                        <td>
                            <a href="admin.php?action=editar&id=<?php echo $cita['id']; ?>">Editar</a> |
                            <a href="admin.php?action=borrar&id=<?php echo $cita['id']; ?>" onclick="return confirm('¿Está seguro de borrar esta cita?');">Borrar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No se encontraron citas con los criterios ingresados.</p>
    <?php endif; ?>

<?php elseif ($action == "editar" && $id >= 0): ?>
    <?php
    $stmt = $conn->prepare("SELECT * FROM citas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows == 0):
    ?>
        <p>Cita no encontrada. <a href="admin.php?action=ver">Volver a la lista</a></p>
    <?php else:
        $cita = $res->fetch_assoc();
    ?>
    <h2>Editar Cita</h2>
    <form action="admin.php?action=editar&id=<?php echo $id; ?>" method="post">
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>Nombre Completo:</label><br>
        <input type="text" name="nombre" value="<?php echo htmlspecialchars($cita['nombre']); ?>"><br><br>
        <label>DNI / Documento:</label><br>
        <input type="text" name="documento" value="<?php echo htmlspecialchars($cita['documento']); ?>"><br><br>
        <label>Fecha:</label><br>
        <input type="date" name="fecha" value="<?php echo htmlspecialchars($cita['fecha']); ?>"><br><br>
        <label>Especialidad:</label><br>
        <select name="especialidad">
            <?php
            $especialidades = array("Cardiología", "Neurología", "Pediatría", "Dermatología", "Oncología");
            foreach ($especialidades as $esp) {
                $sel = ($cita['especialidad'] == $esp) ? "selected" : "";
                echo "<option value=\"$esp\" $sel>$esp</option>";
            }
            ?>
        </select><br><br>
        <label>Hora:</label><br>
        <input type="time" name="hora" value="<?php echo htmlspecialchars($cita['hora']); ?>"><br><br>
        <input type="submit" name="editar" value="Guardar Cambios">
    </form>
    <p><a href="admin.php?action=ver">Volver a la lista de citas</a></p>
    <?php endif; ?>

<?php else: ?>
    <h2>Registrar Nueva Cita</h2>
    <form action="admin.php" method="post" class="reg">
        <label>Nombre Completo:</label><br>
        <input type="text" name="nombre" required><br><br>
        <label>DNI / Documento:</label><br>
        <input type="text" name="documento" required><br><br>
        <label>Fecha:</label><br>
        <input type="date" name="fecha" required><br><br>
        <label>Especialidad:</label><br>
        <select name="especialidad" required>
            <option value="">-- Seleccione --</option>
            <option value="Cardiología">Cardiología</option>
            <option value="Neurología">Neurología</option>
            <option value="Pediatría">Pediatría</option>
            <option value="Dermatología">Dermatología</option>
            <option value="Oncología">Oncología</option>
        </select><br><br>
        <label>Hora:</label><br>
        <input type="time" name="hora" required><br><br>
        <input type="submit" name="registrar" value="Registrar">
    </form>
<?php endif; ?>
</main>
</div>
</body>
</html>
