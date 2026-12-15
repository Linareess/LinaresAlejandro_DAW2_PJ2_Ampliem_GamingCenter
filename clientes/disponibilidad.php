<?php

require_once __DIR__ . '/../config/sesion_cliente.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_disponibilidad_dia.php';

// El cliente mira, día por día, a qué horas hay sitio antes de reservar.
// Solo enseño «libre» o «completo»: nunca datos de otros clientes.
$conexion = exigirCliente();
$ahora = obtenerMomentoActual($conexion);
$hoy = substr($ahora, 0, 10);

$dia = textoRecibido($_GET['fecha'] ?? '');
if (!fechaValida($dia) || $dia < $hoy) {
    $dia = $hoy;
}
$puestos = enteroPositivo($_GET['puestos'] ?? null);
if ($puestos === null || $puestos > 20) {
    $puestos = 1;
}

$disponibilidad = obtenerDisponibilidadDia($conexion, $dia, $puestos, $ahora);

$nombresMes = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$nombresDia = ['', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
$tituloDia = $nombresDia[(int) date('N', strtotime($dia))] . ' ' . (int) substr($dia, 8, 2) . ' de ' . $nombresMes[(int) substr($dia, 5, 2)];
$diaAnterior = date('Y-m-d', strtotime($dia . ' -1 day'));
$diaSiguiente = date('Y-m-d', strtotime($dia . ' +1 day'));

$tituloPagina = 'Disponibilidad';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Disponibilidad</h1>
                <p class="texto-secundario">Mira a qué horas hay sitio para tu grupo. Pulsa una hora libre y te llevamos a reservar con ella ya elegida.</p>
            </div>
        </header>

        <section class="bloque">
            <form class="formulario-linea" method="get" action="disponibilidad.php">
                <div class="campo">
                    <label for="disp-fecha">Día</label>
                    <input id="disp-fecha" name="fecha" type="date" min="<?= e($hoy) ?>" value="<?= e($dia) ?>" required>
                </div>
                <div class="campo">
                    <label for="disp-puestos">Puestos juntos</label>
                    <input id="disp-puestos" name="puestos" type="number" min="1" max="20" value="<?= $puestos ?>" required>
                </div>
                <button class="boton boton-principal" type="submit">Ver</button>
            </form>

            <nav class="navegacion-dia" aria-label="Cambiar de día">
                <?php if ($dia > $hoy): ?>
                    <a class="boton boton-secundario" href="?fecha=<?= e($diaAnterior) ?>&amp;puestos=<?= $puestos ?>">← Día anterior</a>
                <?php endif; ?>
                <h2><?= e($tituloDia) ?></h2>
                <a class="boton boton-secundario" href="?fecha=<?= e($diaSiguiente) ?>&amp;puestos=<?= $puestos ?>">Día siguiente →</a>
            </nav>

            <?php if (count($disponibilidad) === 0): ?>
                <p class="sin-resultados">Ningún módulo tiene sitio para <?= $puestos ?> puestos juntos. Prueba con menos.</p>
            <?php endif; ?>

            <?php foreach ($disponibilidad as $idZona => $zona): ?>
                <h3 class="subtitulo-calendario"><?= e($zona['nombre']) ?></h3>
                <div class="rejilla-horas">
                    <?php foreach ($zona['horas'] as $hora => $estado): ?>
                        <?php $textoHora = sprintf('%02d:00', $hora); ?>
                        <?php if ($estado === 'libre'): ?>
                            <a class="celda-hora celda-libre"
                               href="reservar.php?dia=<?= e($dia) ?>&amp;hora=<?= $textoHora ?>&amp;puestos=<?= $puestos ?>&amp;zona=<?= (int) $idZona ?>"
                               title="Reservar a las <?= $textoHora ?>">
                                <strong><?= $textoHora ?></strong><span>Libre</span>
                            </a>
                        <?php else: ?>
                            <span class="celda-hora celda-<?= e($estado) ?>">
                                <strong><?= $textoHora ?></strong><span><?= $estado === 'completo' ? 'Completo' : 'Pasada' ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <p class="texto-secundario">Una hora aparece «libre» si algún módulo del tipo está libre durante toda esa hora. Puedes reservar para más de una hora seguida en la página de reserva.</p>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
