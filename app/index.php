<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="hero">
    <h1>Sistema Web para Gestión de Torneos de Fútbol</h1>

    <p>
        Plataforma para administrar torneos, equipos, jugadores, partidos,
        resultados y tabla de posiciones.
    </p>

    <?php if (!$usuario): ?>
        <a class="btn" href="/login.php">Entrar al sistema</a>
    <?php else: ?>
        <a class="btn" href="/dashboard.php">Ir al panel</a>
    <?php endif; ?>
</section>

<section class="grid">
    <article class="card">
        <h3>Administrador de la liga</h3>
        <p>
            Puede registrar torneos, equipos, jugadores, partidos y resultados.
        </p>
    </article>

    <article class="card">
        <h3>Dueño del equipo</h3>
        <p>
            Puede consultar su equipo y administrar los jugadores que le pertenecen.
        </p>
    </article>

    <article class="card">
        <h3>Jugador</h3>
        <p>
            Puede consultar información del torneo, partidos, equipos y tabla de posiciones.
        </p>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>