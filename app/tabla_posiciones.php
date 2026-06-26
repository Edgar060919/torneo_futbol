<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$torneos = $conexion->query("
    SELECT id_torneo, nombre 
    FROM torneo 
    ORDER BY fecha_inicio DESC
");

$id_torneo = (int)($_GET['id_torneo'] ?? 0);

if ($id_torneo === 0) {
    $torneo_actual = $conexion->query("
        SELECT id_torneo 
        FROM torneo 
        WHERE estado = 'ACTIVO' 
        LIMIT 1
    ")->fetch_assoc();

    if ($torneo_actual) {
        $id_torneo = (int)$torneo_actual['id_torneo'];
    }
}

$sql = "
    SELECT 
        e.nombre AS equipo,
        e.logo AS logo,
        COALESCE(s.partidos_jugados, 0) AS partidos_jugados,
        COALESCE(s.partidos_ganados, 0) AS partidos_ganados,
        COALESCE(s.partidos_empatados, 0) AS partidos_empatados,
        COALESCE(s.partidos_perdidos, 0) AS partidos_perdidos,
        COALESCE(s.goles_favor, 0) AS goles_favor,
        COALESCE(s.goles_contra, 0) AS goles_contra,
        COALESCE(s.diferencia_goles, 0) AS diferencia_goles,
        COALESCE(s.puntos, 0) AS puntos
    FROM torneo_equipo te
    INNER JOIN equipo e 
        ON te.id_equipo = e.id_equipo
    LEFT JOIN (
        SELECT 
            id_equipo,
            COUNT(*) AS partidos_jugados,
            SUM(CASE WHEN gf > gc THEN 1 ELSE 0 END) AS partidos_ganados,
            SUM(CASE WHEN gf = gc THEN 1 ELSE 0 END) AS partidos_empatados,
            SUM(CASE WHEN gf < gc THEN 1 ELSE 0 END) AS partidos_perdidos,
            SUM(gf) AS goles_favor,
            SUM(gc) AS goles_contra,
            SUM(gf - gc) AS diferencia_goles,
            SUM(
                CASE 
                    WHEN gf > gc THEN 3
                    WHEN gf = gc THEN 1
                    ELSE 0
                END
            ) AS puntos
        FROM (
            SELECT 
                id_equipo_local AS id_equipo,
                marcador_local AS gf,
                marcador_visitante AS gc
            FROM partido
            WHERE id_torneo = ? 
            AND estado = 'JUGADO'

            UNION ALL

            SELECT 
                id_equipo_visitante AS id_equipo,
                marcador_visitante AS gf,
                marcador_local AS gc
            FROM partido
            WHERE id_torneo = ? 
            AND estado = 'JUGADO'
        ) resultados
        GROUP BY id_equipo
    ) s 
        ON e.id_equipo = s.id_equipo
    WHERE te.id_torneo = ?
    AND te.estado = 'INSCRITO'
    ORDER BY puntos DESC, diferencia_goles DESC, goles_favor DESC, equipo ASC
";

$stmt = $conexion->prepare($sql);
$stmt->bind_param('iii', $id_torneo, $id_torneo, $id_torneo);
$stmt->execute();

$tabla = $stmt->get_result();

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Tabla de posiciones</h1>

<section class="form-card">
    <h2>Seleccionar torneo</h2>

    <form method="GET" class="form-grid">
        <select name="id_torneo">
            <?php while ($t = $torneos->fetch_assoc()): ?>
                <option value="<?= e($t['id_torneo']) ?>" <?= $id_torneo == $t['id_torneo'] ? 'selected' : '' ?>>
                    <?= e($t['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button class="btn" type="submit">Ver tabla</button>
    </form>
</section>

<table>
    <thead>
        <tr>
            <th>Posición</th>
            <th>Logo</th>
            <th>Equipo</th>
            <th>PJ</th>
            <th>PG</th>
            <th>PE</th>
            <th>PP</th>
            <th>GF</th>
            <th>GC</th>
            <th>DG</th>
            <th>PTS</th>
        </tr>
    </thead>

    <tbody>
        <?php $posicion = 1; ?>
        <?php while ($row = $tabla->fetch_assoc()): ?>
            <tr>
                <td><?= $posicion++ ?></td>

                <td>
                    <?php if (!empty($row['logo'])): ?>
                        <img 
                            src="/assets/img/equipos/<?= e($row['logo']) ?>" 
                            alt="Logo de <?= e($row['equipo']) ?>" 
                            class="logo-equipo"
                        >
                    <?php else: ?>
                        <span class="sin-logo">Sin logo</span>
                    <?php endif; ?>
                </td>

                <td><?= e($row['equipo']) ?></td>
                <td><?= e($row['partidos_jugados']) ?></td>
                <td><?= e($row['partidos_ganados']) ?></td>
                <td><?= e($row['partidos_empatados']) ?></td>
                <td><?= e($row['partidos_perdidos']) ?></td>
                <td><?= e($row['goles_favor']) ?></td>
                <td><?= e($row['goles_contra']) ?></td>
                <td><?= e($row['diferencia_goles']) ?></td>
                <td><b><?= e($row['puntos']) ?></b></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>