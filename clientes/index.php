<?php

require_once __DIR__ . '/../config/sesion_cliente.php';
require_once __DIR__ . '/../config/imagenes.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_salas_activas.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/agrupar_modulos_por_zona.php';
require_once __DIR__ . '/../consultas/obtener_reservas_cliente.php';
require_once __DIR__ . '/../consultas/obtener_partidas_cliente.php';

// Inicio del cliente: sus próximas reservas, sus números y los puestos libres ahora mismo.
$conexion = exigirCliente();
$idCliente = idClienteSesion();

// Próximas reservas (como mucho 3).
$proximas = [];
foreach (obtenerReservasCliente($conexion, $idCliente) as $reserva) {
    if (($reserva['estado'] === 'pendiente' || $reserva['estado'] === 'en_curso') && count($proximas) < 3) {
        $proximas[] = $reserva;
    }
}

// Partidas y tiempo jugado en total.
$partidas = obtenerPartidasCliente($conexion, $idCliente);
$minutosTotales = 0;
foreach ($partidas as $partida) {
    $minutosTotales += (int) $partida['minutos'];
}

// Disponibilidad en directo: solo números (nunca datos de otros clientes).
$local = agruparModulosPorZona(obtenerSalasActivas($conexion), obtenerModulosOperativos($conexion, obtenerMomentoActual($conexion)));

$mensaje = mensajeResultado([
    'bienvenida' => ['correcto', '¡Cuenta creada! Ya puedes hacer tu primera reserva.'],
]);
$tituloPagina = 'Mi inicio';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>¡Hola, <?= e($_SESSION['cliente']['nombre']) ?>!</h1>
                <p class="texto-secundario">¿Te apetece una partida? Reserva tu módulo en un momento.</p>
            </div>
            <a class="boton boton-principal" href="reservar.php">Reservar ahora</a>
        </header>

        <?php pintarAviso($mensaje); ?>

        <section class="resumen" aria-label="Tus números">
            <div class="dato-resumen"><span>Próximas reservas</span><strong><?= count($proximas) ?></strong></div>
            <div class="dato-resumen"><span>Partidas jugadas</span><strong><?= count($partidas) ?></strong></div>
            <div class="dato-resumen"><span>Tiempo jugado</span><strong><?= e(textoDuracion($minutosTotales)) ?></strong></div>
        </section>

        <section class="bloque">
            <h2>Tus próximas reservas</h2>
            <?php if (count($proximas) === 0): ?>
                <p class="sin-resultados">No tienes reservas pendientes. <a href="reservar.php">Haz una ahora</a>.</p>
            <?php else: ?>
                <div class="rejilla-reservas">
                    <?php foreach ($proximas as $reserva): ?>
                        <article class="tarjeta-reserva">
                            <span class="estado estado-<?= e($reserva['estado']) ?>"><?= $reserva['estado'] === 'en_curso' ? 'Ahora' : 'Pendiente' ?></span>
                            <strong><?= e(formatoFecha($reserva['fecha_inicio'])) ?></strong>
                            <span>hasta <?= e(formatoFecha($reserva['fecha_fin'])) ?></span>
                            <span class="texto-secundario"><?= e($reserva['sala'] . ' · módulo ' . $reserva['modulo'] . ' · ' . $reserva['num_jugadores'] . ' jugador(es)') ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
                <a class="enlace-accion" href="reservas.php">Ver todas mis reservas</a>
            <?php endif; ?>
        </section>

        <section class="bloque">
            <h2>Puestos libres ahora mismo</h2>
            <p class="texto-secundario">Un puesto es el sitio de un jugador. Se actualiza cada vez que entras en esta página.</p>
            <div class="rejilla-disponibilidad">
                <?php foreach ($local['zonas'] as $zona): ?>
                    <?php
                    // La foto de la zona es la de su primera sala.
                    $primeraSala = reset($zona['salas']);
                    ?>
                    <article class="tarjeta-sala tarjeta-disponibilidad">
                        <img class="imagen-sala" src="<?= e(urlImagenSala($primeraSala['imagen'] ?? null)) ?>" alt="<?= e($zona['nombre']) ?>" loading="lazy">
                        <h3><?= e($zona['nombre']) ?></h3>
                        <?php if ($zona['puestos_libres'] > 0): ?>
                            <p><span class="estado estado-libre"><?= $zona['puestos_libres'] ?> puestos libres de <?= $zona['puestos'] ?></span></p>
                        <?php else: ?>
                            <p><span class="estado estado-ocupado">Todo ocupado ahora mismo</span></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <a class="boton boton-principal" href="reservar.php">Reservar puestos</a>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
