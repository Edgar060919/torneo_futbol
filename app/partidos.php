<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && es_admin()) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $id_torneo = (int)$_POST['id_torneo'];
        $local = (int)$_POST['id_equipo_local'];
        $visitante = (int)$_POST['id_equipo_visitante'];
        $fecha = $_POST['fecha'];
        $hora = $_POST['hora'];

        if ($local !== $visitante) {
            $stmt = $conexion->prepare("
                INSERT INTO partido 
                (id_torneo, id_equipo_local, id_equipo_visitante, fecha, hora) 
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param('iiiss', $id_torneo, $local, $visitante, $fecha, $hora);
            $stmt->execute();
        }
    }

    if ($accion === 'resultado') {
        $id_partido = (int)$_POST['id_partido'];
        $ml = (int)$_POST['marcador_local'];
        $mv = (int)$_POST['marcador_visitante'];

        $stmt = $conexion->prepare("
            UPDATE partido 
            SET marcador_local = ?, 
                marcador_visitante = ?, 
                estado = 'JUGADO' 
            WHERE id_partido = ?
        ");

        $stmt->bind_param('iii', $ml, $mv, $id_partido);
        $stmt->execute();
    }

    header('Location: /partidos.php?ok=1');
    exit;
}

$torneos = $conexion->query("
    SELECT id_torneo, nombre 
    FROM torneo 
    ORDER BY fecha_inicio DESC
");

$equipos = $conexion->query("
    SELECT id_equipo, nombre 
    FROM equipo 
    WHERE estado = 'ACTIVO' 
    ORDER BY nombre
");

$equipos2 = $conexion->query("
    SELECT id_equipo, nombre 
    FROM equipo 
    WHERE estado = 'ACTIVO' 
    ORDER BY nombre
");

$partidos = $conexion->query("
    SELECT 
        p.*, 
        t.nombre AS torneo, 
        el.nombre AS local, 
        ev.nombre AS visitante
    FROM partido p
    INNER JOIN torneo t 
        ON p.id_torneo = t.id_torneo
    INNER JOIN equipo el 
        ON p.id_equipo_local = el.id_equipo
    INNER JOIN equipo ev 
        ON p.id_equipo_visitante = ev.id_equipo
    ORDER BY p.fecha DESC, p.hora DESC
");

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Partidos</h1>

<?php if (es_admin()): ?>
<section class="form-card">
    <h2>Registrar partido</h2>

    <form method="POST" class="form-grid">
        <input type="hidden" name="accion" value="crear">

        <select name="id_torneo" required>
            <?php while ($t = $torneos->fetch_assoc()): ?>
                <option value="<?= e($t['id_torneo']) ?>">
                    <?= e($t['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="id_equipo_local" required>
            <?php while ($eq = $equipos->fetch_assoc()): ?>
                <option value="<?= e($eq['id_equipo']) ?>">
                    <?= e($eq['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="id_equipo_visitante" required>
            <?php while ($eq = $equipos2->fetch_assoc()): ?>
                <option value="<?= e($eq['id_equipo']) ?>">
                    <?= e($eq['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="date" name="fecha" required>
        <input type="time" name="hora" required>

        <button class="btn" type="submit">Crear partido</button>
    </form>
</section>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>Torneo</th>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Local</th>
            <th>Marcador</th>
            <th>Visitante</th>
            <th>Estado</th>

            <?php if (es_admin()): ?>
                <th>Capturar resultado</th>
            <?php endif; ?>
        </tr>
    </thead>

    <tbody>
        <?php while ($p = $partidos->fetch_assoc()): ?>
            <tr>
                <td><?= e($p['torneo']) ?></td>
                <td><?= e($p['fecha']) ?></td>
                <td><?= e($p['hora']) ?></td>
                <td><?= e($p['local']) ?></td>
                <td><?= e($p['marcador_local']) ?> - <?= e($p['marcador_visitante']) ?></td>
                <td><?= e($p['visitante']) ?></td>
                <td><span class="badge"><?= e($p['estado']) ?></span></td>

                <?php if (es_admin()): ?>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="accion" value="resultado">
                            <input type="hidden" name="id_partido" value="<?= e($p['id_partido']) ?>">

                            <input 
                                type="number" 
                                name="marcador_local" 
                                min="0" 
                                value="<?= e($p['marcador_local']) ?>" 
                                required
                            >

                            <input 
                                type="number" 
                                name="marcador_visitante" 
                                min="0" 
                                value="<?= e($p['marcador_visitante']) ?>" 
                                required
                            >

                            <button class="btn small" type="submit">Guardar</button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>