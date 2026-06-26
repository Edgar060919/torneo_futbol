<?php
require_once __DIR__ . '/auth.php';
$usuario = usuario_actual();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>LigaPro - Torneo de Futbol</title>
    <link rel="stylesheet" href="/assets/css/estilos.css">
</head>
<body>

<header class="topbar">
    <div class="brand">LigaPro</div>

    <nav>
        <a href="/index.php">Inicio</a>

        <?php if ($usuario): ?>
            <a href="/dashboard.php">Panel</a>
            <a href="/torneos.php">Torneos</a>
            <a href="/equipos.php">Equipos</a>
            <a href="/jugadores.php">Jugadores</a>
            <a href="/partidos.php">Partidos</a>
            <a href="/tabla_posiciones.php">Tabla</a>
            <a href="/logout.php">Salir</a>
        <?php else: ?>
            <a href="/login.php">Iniciar sesion</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">

<?php if (isset($_GET['ok'])): ?>
    <div class="alert ok">Operacion realizada correctamente.</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert error">Ocurrio un error al realizar la operacion.</div>
<?php endif; ?>