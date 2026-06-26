<?php

$db_host = getenv('DB_HOST') ?: 'db';
$db_usuario = getenv('DB_USER') ?: 'torneo_user';
$db_password = getenv('DB_PASSWORD') ?: 'torneo_pass';
$db_nombre = getenv('DB_NAME') ?: 'torneo_futbol';

$conexion = new mysqli($db_host, $db_usuario, $db_password, $db_nombre);

if ($conexion->connect_error) {
    die('Error de conexion a la base de datos: ' . $conexion->connect_error);
}

$conexion->set_charset('utf8mb4');

?>