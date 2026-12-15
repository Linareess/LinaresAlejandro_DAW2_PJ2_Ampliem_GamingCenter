<?php

require_once __DIR__ . '/../config/sesion_cliente.php';
require_once __DIR__ . '/../consultas/obtener_reservas_cliente.php';

// Todas las reservas del cliente: las que hizo él y las que le hizo el personal.
$conexion = exigirCliente();
$reservas = obtenerReservasCliente($conexion, idClienteSesion());

$textoEstado = ['pendiente' => 'Pendiente', 'en_curso' => 'Ahora', 'finalizada' => 'Terminada', 'cancelada' => 'Cancelada'];
$mensaje = mensajeResultado([
    'reserva_creada' => ['correcto', '¡Reserva hecha! Te esperamos. Si no puedes venir, cancélala desde aquí.'],
    'reserva_cancelada' => ['correcto', 'Reserva cancelada.'],
    'no_cancelable' => ['error', 'Esa reserva ya no se puede cancelar (ya ha empezado o estaba cancelada).'],
]);
$tituloPagina = 'Mis reservas';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Mis reservas</h1>
                <p class="texto-secundario">Las que has hecho tú y las que te ha hecho el personal en el mostrador.</p>
            </div>
            <a class="boton boton-principal" href="reservar.php">Nueva reserva</a>
        </header>

        <?php pintarAviso($mensaje); ?>

        <section class="bloque">
            <?php if (count($reservas) === 0): ?>
                <p class="sin-resultados">Todavía no tienes reservas. <a href="reservar.php">Haz la primera</a>.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-tarjetas" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Estado</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Sala · Módulo</th><th scope="col">Jugadores</th><th scope="col"><span class="solo-lectura">Acciones</span></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $reserva): ?>
                                <tr>
                                    <td data-titulo="Estado"><span class="estado estado-<?= e($reserva['estado']) ?>"><?= $textoEstado[$reserva['estado']] ?></span></td>
                                    <td data-titulo="Desde"><?= e(formatoFecha($reserva['fecha_inicio'])) ?></td>
                                    <td data-titulo="Hasta"><?= e(formatoFecha($reserva['fecha_fin'])) ?></td>
                                    <td data-titulo="Sala · Módulo"><?= e($reserva['sala'] . ' · ' . $reserva['modulo']) ?></td>
                                    <td data-titulo="Jugadores"><?= (int) $reserva['num_jugadores'] ?></td>
                                    <td class="acciones-tabla columna-acciones">
                                        <?php if ($reserva['estado'] === 'pendiente'): ?>
                                            <form action="procesos/cliente_cancelar_reserva.php" method="post" data-confirmacion="¿Seguro que quieres cancelar esta reserva?" data-boton="Sí, cancelar">
                                                <input type="hidden" name="id_reserva" value="<?= (int) $reserva['id_reserva'] ?>">
                                                <button class="boton boton-peligro" type="submit">Cancelar</button>
                                            </form>
                                        <?php endif; ?>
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
