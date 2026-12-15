<?php
// Cabecera común de las páginas del portal de clientes.
$paginaActual = basename($_SERVER['SCRIPT_NAME']);
$menuPortal = [
    'index.php' => 'Inicio',
    'disponibilidad.php' => 'Disponibilidad',
    'reservar.php' => 'Reservar',
    'reservas.php' => 'Mis reservas',
    'partidas.php' => 'Mis partidas',
    'perfil.php' => 'Mi perfil',
];
?>
<header class="barra-superior">
    <a class="marca" href="index.php" aria-label="Mario DAW World, inicio">
        <img class="marca-imagen" src="../logo/logo.png" alt="Mario DAW World">
    </a>
    <nav class="navegacion" aria-label="Menú del cliente">
        <?php foreach ($menuPortal as $archivo => $texto): ?>
            <a href="<?= $archivo ?>" <?= $paginaActual === $archivo ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
        <?php endforeach; ?>
        <span class="usuario-activo">Hola, <?= e($_SESSION['cliente']['nombre']) ?></span>
        <form action="procesos/cliente_logout.php" method="post">
            <button class="boton boton-secundario" type="submit">Salir</button>
        </form>
    </nav>
</header>
