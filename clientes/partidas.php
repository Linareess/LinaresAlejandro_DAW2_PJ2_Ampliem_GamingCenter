<?php

require_once __DIR__ . '/../config/sesion_cliente.php';
require_once __DIR__ . '/../consultas/obtener_partidas_cliente.php';

// Historial de partidas del cliente y tiempo jugado.
$conexion = exigirCliente();
$partidas = obtenerPartidasCliente($conexion, idClienteSesion());

$minutosTotales = 0;
$salasVisitadas = [];
foreach ($partidas as $partida) {
    $minutosTotales += (int) $partida['minutos'];
    $salasVisitadas[$partida['sala']] = true;
}
$tituloPagina = 'Mis partidas';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Mis partidas</h1>
                <p class="texto-secundario">Tus reservas jugadas y las visitas en las que diste tu correo o teléfono en el mostrador.</p>
            </div>
        </header>

        <section class="resumen" aria-label="Tus números">
            <div class="dato-resumen"><span>Partidas</span><strong><?= count($partidas) ?></strong></div>
            <div class="dato-resumen"><span>Tiempo jugado</span><strong><?= e(textoDuracion($minutosTotales)) ?></strong></div>
            <div class="dato-resumen"><span>Salas distintas</span><strong><?= count($salasVisitadas) ?></strong></div>
        </section>

        <section class="bloque">
            <?php if (count($partidas) === 0): ?>
                <p class="sin-resultados">Aún no has jugado con nosotros. ¡Te esperamos!</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-tarjetas" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Día</th><th scope="col">Sala · Módulo</th><th scope="col">Tipo</th><th scope="col">Jugadores</th><th scope="col">Tiempo</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($partidas as $partida): ?>
                                <tr>
                                    <td data-titulo="Día"><?= e(formatoFecha($partida['fecha_inicio'])) ?></td>
                                    <td data-titulo="Sala · Módulo"><?= e($partida['sala'] . ' · ' . $partida['modulo']) ?></td>
                                    <td data-titulo="Tipo"><?= e($partida['tipo_modulo']) ?></td>
                                    <td data-titulo="Jugadores"><?= (int) $partida['num_jugadores'] ?></td>
                                    <td data-titulo="Tiempo">
                                        <?= e(textoDuracion((int) $partida['minutos'])) ?>
                                        <?php if ($partida['fecha_fin'] === null): ?><span class="insignia">jugando ahora</span><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
