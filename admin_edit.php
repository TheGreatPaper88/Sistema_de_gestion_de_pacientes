<?php
// admin_edit.php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit;
}
$id = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // procesar actualización
    $id = intval($_POST['id']);
    $nombre = trim($_POST['nombre']);
    $dni = trim($_POST['dni']);
    $fecha = trim($_POST['fecha']);
    $hora = trim($_POST['hora']);
    $especialidad = trim($_POST['especialidad']);

    if ($nombre === '' || $dni === '' || $fecha === '' || $hora === '' || $especialidad === '') {
        $error = "Completa todos los campos.";
    } else {
        // comprobar conflicto con otro id
        $chk = $mysqli->prepare("SELECT COUNT(*) FROM citas WHERE fecha = ? AND hora = ? AND especialidad = ? AND id != ?");
        $chk->bind_param("sssi", $fecha, $hora, $especialidad, $id);
        $chk->execute();
        $chk->bind_result($cnt);
        $chk->fetch();
        $chk->close();
        if ($cnt > 0) {
            $error = "Conflicto con otra cita en la misma fecha/hora/especialidad.";
        } else {
            $upd = $mysqli->prepare("UPDATE citas SET nombre=?, dni=?, fecha=?, hora=?, especialidad=? WHERE id=?");
            $upd->bind_param("sssssi", $nombre, $dni, $fecha, $hora, $especialidad, $id);
            $upd->execute();
            $upd->close();
            header("Location: admin.php");
            exit;
        }
    }
}

// obtener datos actuales
$stmt = $mysqli->prepare("SELECT id,nombre,dni,fecha,hora,especialidad FROM citas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($id,$nombre,$dni,$fecha,$hora,$especialidad);
if (!$stmt->fetch()) {
    $stmt->close();
    header("Location: admin.php");
    exit;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Editar cita</title>
</head>
<body>
<h1>Editar cita #<?php echo $id; ?></h1>
<?php if (isset($error)) echo "<p style='color:red;'>".htmlspecialchars($error)."</p>"; ?>
<form method="post" action="admin_edit.php?id=<?php echo $id; ?>">
  <input type="hidden" name="id" value="<?php echo $id; ?>">
  <input name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required><br>
  <input name="dni" value="<?php echo htmlspecialchars($dni); ?>" required><br>
  <input name="fecha" type="date" value="<?php echo htmlspecialchars($fecha); ?>" required><br>
  <input name="hora" type="time" value="<?php echo htmlspecialchars($hora); ?>" required><br>
  <input name="especialidad" value="<?php echo htmlspecialchars($especialidad); ?>" required><br>
  <button type="submit">Guardar</button>
</form>
<p><a href="admin.php">Volver</a></p>
</body>
</html>
