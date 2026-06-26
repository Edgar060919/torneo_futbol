<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function require_login() {
    if (!isset($_SESSION['usuario'])) {
        header('Location: /login.php');
        exit;
    }
}

function usuario_actual() {
    return $_SESSION['usuario'] ?? null;
}

function es_admin() {
    return isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'ADMIN';
}

function es_dueno() {
    return isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'DUENO';
}

function es_jugador() {
    return isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'JUGADOR';
}

function obtener_equipo_dueno($conexion) {
    if (!es_dueno()) {
        return null;
    }

    $id_usuario = (int)$_SESSION['usuario']['id_usuario'];

    $stmt = $conexion->prepare("
        SELECT id_equipo 
        FROM equipo_usuario 
        WHERE id_usuario = ? 
        LIMIT 1
    ");

    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();

    $resultado = $stmt->get_result()->fetch_assoc();

    return $resultado ? (int)$resultado['id_equipo'] : null;
}

?>