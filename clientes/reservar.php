<?php

require_once __DIR__ . '/../config/sesion_cliente.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_salas_activas.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';

// El cliente reserva PUESTOS: elige cuántos, cuándo y (si quiere) de qué tipo.
// La sala y el módulo concretos los asigna el sistema (ver consultas/buscar_modulo_libre.php).
$conexion = exigirCliente();
$ahora = obtenerMomentoActual($conexion);
$hoy = substr($ahora, 0, 10);

// Para cada zona, el grupo más grande que cabe en uno de sus módulos.
$maximoPorZona = [];
$nombreZona = [];
foreach (obtenerModulosOperativos($conexion, $ahora) as $modulo) {
    $idZona = (int) $modulo['id_zona'];
    $puestos = (int) $modulo['capacidad'];
    $nombreZona[$idZona] = $modulo['zona'];
    if (!isset($maximoPorZona[$idZona]) || $puestos > $maximoPorZona[$idZona]) {
        $maximoPorZona[$idZona] = $puestos;
    }
}

// Si se llega desde «Disponibilidad» (?dia=…&hora=…&puestos=…&zona=…) el formulario ya trae esos datos.
// No me fío de la URL: el día no puede ser pasado, la hora tiene que ser de la lista y no haber pasado ya.
$diaPropuesto = textoRecibido($_GET['dia'] ?? '');
if (!fechaValida($diaPropuesto) || $diaPropuesto < $hoy) {
    $diaPropuesto = $hoy;
}
$horaPropuesta = textoRecibido($_GET['hora'] ?? '');
if (!in_array($horaPropuesta, horasDelDia(), true) || $diaPropuesto . ' ' . $horaPropuesta . ':00' <= $ahora) {
    $horaPropuesta = '';
}
$horaFinPropuesta = '';
if ($horaPropuesta !== '') {
    // Propongo una hora de duración; si pasa de medianoche, que la elija el cliente.
    $finCalculado = date('H:i', strtotime($horaPropuesta . ' +1 hour'));
    if ($finCalculado > $horaPropuesta) {
        $horaFinPropuesta = $finCalculado;
    }
}
$puestosPropuestos = enteroPositivo($_GET['puestos'] ?? null);
if ($puestosPropuestos === null || $puestosPropuestos > 20) {
    $puestosPropuestos = 1;
}
$zonaPropuesta = enteroPositivo($_GET['zona'] ?? null);

$mensaje = mensajeResultado([
    'franja_invalida' => ['error', 'La hora de fin tiene que ser posterior a la de inicio.'],
    'reserva_pasada' => ['error', 'Esa hora ya ha pasado. Elige una hora futura.'],
    'sin_hueco' => ['error', 'No queda ningún módulo libre con tantos puestos a esa hora. Prueba otra hora, otro tipo de puesto o menos puestos.'],
]);
$tituloPagina = 'Reservar';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Reservar</h1>
                <p class="texto-secundario">Abrimos las 24 horas. Elige la hora de 15 en 15 minutos; puedes quedarte el tiempo que quieras.</p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <section class="bloque">
            <form class="formulario-reserva" action="procesos/cliente_reservar.php" method="post" novalidate data-formulario-reserva
                  data-confirmacion="Buscaremos un módulo libre para tu grupo en esa sala. ¿Confirmas la reserva?" data-boton="Sí, reservar">
                <div class="paso">
                    <span class="numero-paso">1</span>
                    <div class="paso-contenido">
                        <h3>¿Cuántos puestos necesitáis?</h3>
                        <div class="campo">
                            <label class="solo-lectura" for="reserva-jugadores">Puestos</label>
                            <input id="reserva-jugadores" name="num_jugadores" type="number" min="1" max="20" value="<?= $puestosPropuestos ?>" required>
                        </div>
                        <p class="paso-ayuda texto-secundario">Un puesto es el sitio de un jugador: un PC, una consola o un simulador.</p>
                    </div>
                </div>

                <div class="paso">
                    <span class="numero-paso">2</span>
                    <div class="paso-contenido">
                        <h3>¿Cuándo empezáis?</h3>
                        <div class="paso-campos">
                            <div class="campo">
                                <label for="reserva-dia-inicio">Día</label>
                                <input id="reserva-dia-inicio" name="fecha_inicio" type="date" min="<?= e($hoy) ?>" value="<?= e($diaPropuesto) ?>" required>
                            </div>
                            <div class="campo">
                                <label for="reserva-hora-inicio">Hora</label>
                                <select id="reserva-hora-inicio" name="hora_inicio" required>
                                    <option value="">Elige</option>
                                    <?php foreach (horasDelDia() as $hora): ?>
                                        <option value="<?= $hora ?>" <?= $hora === $horaPropuesta ? 'selected' : '' ?>><?= $hora ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="paso">
                    <span class="numero-paso">3</span>
                    <div class="paso-contenido">
                        <h3>¿Hasta cuándo?</h3>
                        <div class="paso-campos">
                            <div class="campo">
                                <label for="reserva-dia-fin">Día</label>
                                <input id="reserva-dia-fin" name="fecha_fin" type="date" min="<?= e($hoy) ?>" value="<?= e($diaPropuesto) ?>" required>
                            </div>
                            <div class="campo">
                                <label for="reserva-hora-fin">Hora</label>
                                <select id="reserva-hora-fin" name="hora_fin" required>
                                    <option value="">Elige</option>
                                    <?php foreach (horasDelDia() as $hora): ?>
                                        <option value="<?= $hora ?>" <?= $hora === $horaFinPropuesta ? 'selected' : '' ?>><?= $hora ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <p class="paso-ayuda texto-secundario" data-duracion aria-live="polite"></p>
                    </div>
                </div>

                <div class="paso">
                    <span class="numero-paso">4</span>
                    <div class="paso-contenido">
                        <h3>¿Qué tipo de puesto?</h3>
                        <div class="campo">
                            <label class="solo-lectura" for="reserva-zona">Tipo</label>
                            <select id="reserva-zona" name="id_zona" data-segun-jugadores>
                                <option value="">Cualquiera</option>
                                <?php foreach ($maximoPorZona as $idZona => $maximo): ?>
                                    <?php if ($maximo > 0): ?>
                                        <option value="<?= (int) $idZona ?>" data-puestos="<?= $maximo ?>" <?= (int) $idZona === $zonaPropuesta ? 'selected' : '' ?>>
                                            <?= e($nombreZona[$idZona] . ' · hasta ' . $maximo . ' puestos juntos') ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="paso-ayuda texto-secundario">Los tipos donde no caben tantos puestos juntos aparecen en gris. Nosotros elegimos la sala y el módulo.</p>
                    </div>
                </div>

                <button class="boton boton-principal" type="submit">Reservar</button>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
