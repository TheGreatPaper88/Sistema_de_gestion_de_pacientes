<?php
// db.php - ajusta si tu WampServer usa otra contraseña/usuario
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = ""; // pon la contraseña si la tienes
$DB_NAME = "hospital";

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("Error conexión MySQL: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8");
?>
