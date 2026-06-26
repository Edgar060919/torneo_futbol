<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$usuario_sesion = usuario_actual();

$totales = [];

foreach (['torneo', 'equipo', 'jugador', 'partido'] as $tabla) {
    $res = $conexion->query("SELECT COUNT(*) AS total FROM $tabla");
    $totales[$tabla] = $res->fetch_assoc()['total'];
}

$rol_visible = [
    'ADMIN' => 'Administrador',
    'DUENO' => 'Dueño',
    'JUGADOR' => 'Jugador'
];

$rol_usuario = $rol_visible[$usuario_sesion['rol']] ?? $usuario_sesion['rol'];

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Panel principal</h1>

<p>
    Bienvenido, <b><?= e($usuario_sesion['nombre']) ?></b>.
    Tu rol es: <b><?= e($rol_usuario) ?></b>.
</p>

<div class="grid">
    <article class="card stat">
        <span><?= e($totales['torneo']) ?></span>
        <p>Torneos</p>
    </article>

    <article class="card stat">
        <span><?= e($totales['equipo']) ?></span>
        <p>Equipos</p>
    </article>

    <article class="card stat">
        <span><?= e($totales['jugador']) ?></span>
        <p>Jugadores</p>
    </article>

    <article class="card stat">
        <span><?= e($totales['partido']) ?></span>
        <p>Partidos</p>
    </article>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>