<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$id_equipo_dueno = obtener_equipo_dueno($conexion);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (es_admin() || es_dueno())) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $id_equipo = es_admin() ? (int)$_POST['id_equipo'] : $id_equipo_dueno;
        $nombre = trim($_POST['nombre'] ?? '');
        $edad = (int)$_POST['edad'];
        $posicion = trim($_POST['posicion'] ?? '');
        $numero = (int)$_POST['numero_camiseta'];

        if ($id_equipo) {
            $stmt = $conexion->prepare("
                INSERT INTO jugador 
                (id_equipo, nombre, edad, posicion, numero_camiseta, estado) 
                VALUES (?, ?, ?, ?, ?, 'ACTIVO')
            ");

            $stmt->bind_param('isisi', $id_equipo, $nombre, $edad, $posicion, $numero);
            $stmt->execute();
        }
    }

    if ($accion === 'eliminar') {
        $id_jugador = (int)$_POST['id_jugador'];

        if (es_admin()) {
            $stmt = $conexion->prepare("
                UPDATE jugador 
                SET estado = 'INACTIVO' 
                WHERE id_jugador = ?
            ");

            $stmt->bind_param('i', $id_jugador);
        } else {
            $stmt = $conexion->prepare("
                UPDATE jugador 
                SET estado = 'INACTIVO' 
                WHERE id_jugador = ? 
                AND id_equipo = ?
            ");

            $stmt->bind_param('ii', $id_jugador, $id_equipo_dueno);
        }

        $stmt->execute();
    }

    header('Location: /jugadores.php?ok=1');
    exit;
}

$filtro_equipo = (int)($_GET['id_equipo'] ?? 0);
$filtro_posicion = trim($_GET['posicion'] ?? '');
$filtro_busqueda = trim($_GET['buscar'] ?? '');

if (es_dueno() && $id_equipo_dueno) {
    $filtro_equipo = $id_equipo_dueno;
}

$where = ["j.estado = 'ACTIVO'"];
$params = [];
$types = '';

if ($filtro_equipo > 0) {
    $where[] = 'j.id_equipo = ?';
    $params[] = $filtro_equipo;
    $types .= 'i';
}

if ($filtro_posicion !== '') {
    $where[] = 'j.posicion = ?';
    $params[] = $filtro_posicion;
    $types .= 's';
}

if ($filtro_busqueda !== '') {
    $where[] = 'j.nombre LIKE ?';
    $params[] = '%' . $filtro_busqueda . '%';
    $types .= 's';
}

$sql = "
    SELECT 
        j.*, 
        e.nombre AS equipo
    FROM jugador j
    INNER JOIN equipo e 
        ON j.id_equipo = e.id_equipo
    WHERE " . implode(' AND ', $where) . "
    ORDER BY e.nombre, j.nombre
";

$stmt = $conexion->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$jugadores = $stmt->get_result();

$equipos = $conexion->query("
    SELECT id_equipo, nombre 
    FROM equipo 
    WHERE estado = 'ACTIVO' 
    ORDER BY nombre
");

$equipos_form = $conexion->query("
    SELECT id_equipo, nombre 
    FROM equipo 
    WHERE estado = 'ACTIVO' 
    ORDER BY nombre
");

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1>Jugadores</h1>

<section class="form-card">
    <h2>Filtrar jugadores</h2>

    <form method="GET" class="form-grid">
        <?php if (!es_dueno()): ?>
            <select name="id_equipo">
                <option value="0">Todos los equipos</option>

                <?php while ($eq = $equipos->fetch_assoc()): ?>
                    <option value="<?= e($eq['id_equipo']) ?>" <?= $filtro_equipo == $eq['id_equipo'] ? 'selected' : '' ?>>
                        <?= e($eq['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        <?php endif; ?>

        <select name="posicion">
            <option value="">Todas las posiciones</option>

            <?php foreach (['Portero', 'Defensa', 'Mediocampista', 'Delantero'] as $pos): ?>
                <option value="<?= e($pos) ?>" <?= $filtro_posicion === $pos ? 'selected' : '' ?>>
                    <?= e($pos) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="buscar" placeholder="Buscar jugador" value="<?= e($filtro_busqueda) ?>">

        <button class="btn" type="submit">Filtrar</button>
        <a class="btn secondary" href="/jugadores.php">Limpiar</a>
    </form>
</section>

<?php if (es_admin() || es_dueno()): ?>
<section class="form-card">
    <h2>Agregar jugador</h2>

    <form method="POST" class="form-grid">
        <input type="hidden" name="accion" value="crear">

        <?php if (es_admin()): ?>
            <select name="id_equipo" required>
                <option value="">Selecciona equipo</option>

                <?php while ($eq = $equipos_form->fetch_assoc()): ?>
                    <option value="<?= e($eq['id_equipo']) ?>">
                        <?= e($eq['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        <?php endif; ?>

        <input name="nombre" required placeholder="Nombre del jugador">

        <input 
            type="number" 
            name="edad" 
            min="15" 
            max="60" 
            required 
            placeholder="Edad"
        >

        <select name="posicion" required>
            <option value="Portero">Portero</option>
            <option value="Defensa">Defensa</option>
            <option value="Mediocampista">Mediocampista</option>
            <option value="Delantero">Delantero</option>
        </select>

        <input 
            type="number" 
            name="numero_camiseta" 
            min="1" 
            max="99" 
            required 
            placeholder="Número"
        >

        <button class="btn" type="submit">Agregar jugador</button>
    </form>
</section>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Equipo</th>
            <th>Edad</th>
            <th>Posición</th>
            <th>Número</th>
            <th>Estado</th>

            <?php if (es_admin() || es_dueno()): ?>
                <th>Acción</th>
            <?php endif; ?>
        </tr>
    </thead>

    <tbody>
        <?php while ($j = $jugadores->fetch_assoc()): ?>
            <tr>
                <td><?= e($j['id_jugador']) ?></td>
                <td><?= e($j['nombre']) ?></td>
                <td><?= e($j['equipo']) ?></td>
                <td><?= e($j['edad']) ?></td>
                <td><?= e($j['posicion']) ?></td>
                <td><?= e($j['numero_camiseta']) ?></td>
                <td><span class="badge"><?= e($j['estado']) ?></span></td>

                <?php if (es_admin() || (es_dueno() && $id_equipo_dueno == $j['id_equipo'])): ?>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_jugador" value="<?= e($j['id_jugador']) ?>">
                            <button class="btn danger" type="submit">Eliminar</button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>