<?php
// menu_cancel.php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: menu.php");
    exit;
}

$id = intval($_GET['id']);

// obtener user_id de la cita
$stmt = $mysqli->prepare("SELECT user_id FROM citas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($c_user_id);
if (!$stmt->fetch()) {
    $stmt->close();
    header("Location: menu.php");
    exit;
}
$stmt->close();

$my_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$my_rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'paciente';

// solo puede borrar el propietario o admin
if ($my_rol === 'admin' || ($my_user_id !== 0 && $my_user_id === intval($c_user_id))) {
    $del = $mysqli->prepare("DELETE FROM citas WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();
    $del->close();
}

header("Location: menu.php");
exit;
?>
