<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && es_admin()) {
    $nombre = trim($_POST['nombre'] ?? '');
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?: null;
    $estado = $_POST['estado'] ?? 'PROGRAMADO';

    $stmt = $conexion->prepare("
        INSERT INTO torneo 
        (nombre, fecha_inicio, fecha_fin, estado) 
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param('ssss', $nombre, $fecha_inicio, $fecha_fin, $estado);
    $stmt->execute();

    header('Location: /torneos.php?ok=1');
    exit;
}

$torneos = $conexion->query("
    SELECT * 
    FROM torneo 
    ORDER BY fecha_inicio DESC
");

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Torneos</h1>

<?php if (es_admin()): ?>
<section class="form-card">
    <h2>Agregar torneo</h2>

    <form method="POST" class="form-grid">
        <input name="nombre" required placeholder="Nombre del torneo">
        <input type="date" name="fecha_inicio" required>
        <input type="date" name="fecha_fin">

        <select name="estado">
            <option value="PROGRAMADO">PROGRAMADO</option>
            <option value="ACTIVO">ACTIVO</option>
            <option value="FINALIZADO">FINALIZADO</option>
        </select>

        <button class="btn" type="submit">Guardar torneo</button>
    </form>
</section>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Inicio</th>
            <th>Fin</th>
            <th>Estado</th>
        </tr>
    </thead>

    <tbody>
        <?php while ($t = $torneos->fetch_assoc()): ?>
            <tr>
                <td><?= e($t['id_torneo']) ?></td>
                <td><?= e($t['nombre']) ?></td>
                <td><?= e($t['fecha_inicio']) ?></td>
                <td><?= e($t['fecha_fin']) ?></td>
                <td><span class="badge"><?= e($t['estado']) ?></span></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>