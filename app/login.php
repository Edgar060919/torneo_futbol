<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $hash = hash('sha256', $contrasena);

    $stmt = $conexion->prepare("
        SELECT id_usuario, nombre, correo, rol 
        FROM usuario 
        WHERE correo = ? 
        AND contrasena_hash = ? 
        AND estado = 'ACTIVO' 
        LIMIT 1
    ");

    $stmt->bind_param('ss', $correo, $hash);
    $stmt->execute();

    $usuario_login = $stmt->get_result()->fetch_assoc();

    if ($usuario_login) {
        $_SESSION['usuario'] = $usuario_login;

        $id_usuario = (int)$usuario_login['id_usuario'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

        $log = $conexion->prepare("
            INSERT INTO inicio_sesion 
            (id_usuario, correo_intento, ip, resultado) 
            VALUES (?, ?, ?, 'EXITOSO')
        ");

        $log->bind_param('iss', $id_usuario, $correo, $ip);
        $log->execute();

        header('Location: /dashboard.php');
        exit;
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

        $log = $conexion->prepare("
            INSERT INTO inicio_sesion 
            (id_usuario, correo_intento, ip, resultado) 
            VALUES (NULL, ?, ?, 'FALLIDO')
        ");

        $log->bind_param('ss', $correo, $ip);
        $log->execute();

        $error = 'Correo o contraseña incorrectos.';
    }
}

?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="form-card login-card">
    <h1>Iniciar sesión</h1>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Correo</label>
        <input type="email" name="correo" required>

        <label>Contraseña</label>
        <input type="password" name="contrasena" required>

        <button class="btn" type="submit">Entrar</button>
    </form>

    <div class="demo">
        <h3>Usuarios de prueba</h3>
        <p><b>Administrador:</b> admin@liga.com / admin123</p>
        <p><b>Dueño:</b> dueno@halcones.com / dueno123</p>
        <p><b>Jugador:</b> jugador@halcones.com / jugador123</p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>