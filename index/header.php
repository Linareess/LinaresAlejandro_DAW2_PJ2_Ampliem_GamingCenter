<?php
// Cabecera común. El menú sale de MENU_PRINCIPAL y solo enseña lo que el rol puede usar.
$archivoActual = archivoMenuActual(basename($_SERVER['SCRIPT_NAME']));
?>
<header class="barra-superior">
    <a class="marca" href="<?= e(rutaAplicacion('index.php')) ?>" aria-label="Mario DAW World, inicio">
        <img class="marca-imagen" src="<?= e(rutaAplicacion('logo/logo.png')) ?>" alt="Mario DAW World">
    </a>
    <nav class="navegacion" aria-label="Menú principal">
        <?php foreach (MENU_PRINCIPAL as $enlace): ?>
            <?php if (puedeAcceder($enlace['seccion'])): ?>
                <a href="<?= e(rutaAplicacion($enlace['archivo'])) ?>" <?= $archivoActual === $enlace['archivo'] ? 'aria-current="page"' : '' ?>><?= e($enlace['texto']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        <span class="usuario-activo">
            <?= e($_SESSION['usuario']['nombre']) ?> · <?= e(nombreRol(rolUsuarioSesion())) ?>
        </span>
        <form action="<?= e(rutaAplicacion('procesos/logout.php')) ?>" method="post">
            <button class="boton boton-secundario" type="submit">Salir</button>
        </form>
    </nav>
</header>
