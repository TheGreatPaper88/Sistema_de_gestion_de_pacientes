<?php
// create_users.php - ejecutar una vez para crear usuarios de ejemplo
require 'db.php';

$users = array(
    array('username' => 'admin', 'password' => '1234', 'rol' => 'admin', 'nombre' => 'Administrador'),
    array('username' => 'paciente', 'password' => '5678', 'rol' => 'paciente', 'nombre' => 'Paciente Usuario')
);

foreach ($users as $u) {
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $u['username']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $ins = $mysqli->prepare("INSERT INTO users (username, password, rol, nombre) VALUES (?,?,?,?)");
        $ins->bind_param("ssss", $u['username'], $u['password'], $u['rol'], $u['nombre']);
        $ins->execute();
        $ins->close();
        echo "Usuario {$u['username']} creado.\n";
    } else {
        echo "Usuario {$u['username']} ya existe.\n";
    }
    $stmt->close();
}

$mysqli->close();
?>
