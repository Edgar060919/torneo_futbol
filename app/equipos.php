<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

function subir_logo_equipo() {
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $carpeta_destino = __DIR__ . '/assets/img/equipos/';

    if (!is_dir($carpeta_destino)) {
        mkdir($carpeta_destino, 0777, true);
    }

    $nombre_original = $_FILES['logo']['name'];
    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));

    $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $extensiones_permitidas)) {
        return null;
    }

    $nombre_archivo = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $ruta_final = $carpeta_destino . $nombre_archivo;

    if (move_uploaded_file($_FILES['logo']['tmp_name'], $ruta_final)) {
        return $nombre_archivo;
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && es_admin()) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $entrenador = trim($_POST['entrenador'] ?? '');
        $logo = subir_logo_equipo();

        $stmt = $conexion->prepare("
            INSERT INTO equipo 
            (nombre, entrenador, logo, estado) 
            VALUES (?, ?, ?, 'ACTIVO')
        ");

        $stmt->bind_param('sss', $nombre, $entrenador, $logo);
        $stmt->execute();

        $id_equipo = $conexion->insert_id;

        $torneo_activo = $conexion->query("
            SELECT id_torneo 
            FROM torneo 
            WHERE estado = 'ACTIVO' 
            LIMIT 1
        ")->fetch_assoc();

        if ($torneo_activo) {
            $id_torneo = (int)$torneo_activo['id_torneo'];

            $stmt2 = $conexion->prepare("
                INSERT IGNORE INTO torneo_equipo 
                (id_torneo, id_equipo) 
                VALUES (?, ?)
            ");

            $stmt2->bind_param('ii', $id_torneo, $id_equipo);
            $stmt2->execute();
        }
    }

    if ($accion === 'eliminar') {
        $id_equipo = (int)$_POST['id_equipo'];

        $stmt = $conexion->prepare("
            UPDATE equipo 
            SET estado = 'INACTIVO' 
            WHERE id_equipo = ?
        ");

        $stmt->bind_param('i', $id_equipo);
        $stmt->execute();

        $stmt_jugadores = $conexion->prepare("
            UPDATE jugador 
            SET estado = 'INACTIVO' 
            WHERE id_equipo = ?
        ");

        $stmt_jugadores->bind_param('i', $id_equipo);
        $stmt_jugadores->execute();
    }

    header('Location: /equipos.php?ok=1');
    exit;
}

$equipos = $conexion->query("
    SELECT 
        e.*, 
        COUNT(j.id_jugador) AS total_jugadores
    FROM equipo e
    LEFT JOIN jugador j 
        ON e.id_equipo = j.id_equipo 
        AND j.estado = 'ACTIVO'
    WHERE e.estado = 'ACTIVO'
    GROUP BY e.id_equipo
    ORDER BY e.nombre
");

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Equipos registrados</h1>

<?php if (es_admin()): ?>
<section class="form-card">
    <h2>Agregar equipo</h2>

    <form method="POST" class="form-grid" enctype="multipart/form-data">
        <input type="hidden" name="accion" value="crear">

        <input name="nombre" required placeholder="Nombre del equipo">
        <input name="entrenador" placeholder="Entrenador">

        <div>
            <label>Logo del equipo</label>
            <input type="file" name="logo" accept="image/png, image/jpeg, image/jpg, image/webp">
        </div>

        <button class="btn" type="submit">Agregar equipo</button>
    </form>
</section>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Logo</th>
            <th>Equipo</th>
            <th>Entrenador</th>
            <th>Jugadores</th>
            <th>Estado</th>

            <?php if (es_admin()): ?>
                <th>Acción</th>
            <?php endif; ?>
        </tr>
    </thead>

    <tbody>
        <?php while ($equi = $equipos->fetch_assoc()): ?>
            <tr>
                <td><?= e($equi['id_equipo']) ?></td>

                <td>
                    <?php if (!empty($equi['logo'])): ?>
                        <img 
                            src="/assets/img/equipos/<?= e($equi['logo']) ?>" 
                            alt="Logo de <?= e($equi['nombre']) ?>" 
                            class="logo-equipo"
                        >
                    <?php else: ?>
                        <span class="sin-logo">Sin logo</span>
                    <?php endif; ?>
                </td>

                <td><?= e($equi['nombre']) ?></td>
                <td><?= e($equi['entrenador']) ?></td>
                <td><?= e($equi['total_jugadores']) ?></td>
                <td><span class="badge"><?= e($equi['estado']) ?></span></td>

                <?php if (es_admin()): ?>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_equipo" value="<?= e($equi['id_equipo']) ?>">
                            <button class="btn danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>