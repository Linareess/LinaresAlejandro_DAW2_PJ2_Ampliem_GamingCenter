<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_eventos_calendario.php';

$conexion = exigirAcceso('reservas');
$puedeReservar = puedeAcceder('reservas_gestionar');
$ahora = obtenerMomentoActual($conexion);
$hoy = substr($ahora, 0, 10);

// Día que se está mirando. Si el que llega por la URL no es una fecha real, aviso y enseño hoy.
$dia = textoRecibido($_GET['fecha'] ?? '');
$fechaErronea = $dia !== '' && !fechaValida($dia);
if (!fechaValida($dia)) {
    $dia = $hoy;
}

$nombresMes = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$nombresDia = ['', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

// ---------- Mes que se enseña en la rejilla ----------
$primerDiaMes = substr($dia, 0, 8) . '01';
$mesAnterior = date('Y-m-d', strtotime($primerDiaMes . ' -1 month'));
$mesSiguiente = date('Y-m-d', strtotime($primerDiaMes . ' +1 month'));
$diasDelMes = (int) date('t', strtotime($primerDiaMes));
$huecosAntes = (int) date('N', strtotime($primerDiaMes)) - 1;   // 1 = lunes
$reservasPorDia = contarReservasPorDia($conexion, $primerDiaMes);
$mesActual = (int) substr($dia, 5, 2);
$tituloMes = $nombresMes[$mesActual] . ' ' . substr($dia, 0, 4);

// ---------- Día que se está mirando ----------
$diaAnterior = date('Y-m-d', strtotime($dia . ' -1 day'));
$diaSiguiente = date('Y-m-d', strtotime($dia . ' +1 day'));
$numeroDiaSemana = (int) date('N', strtotime($dia));
$tituloDia = $nombresDia[$numeroDiaSemana] . ' ' . (int) substr($dia, 8, 2) . ' de ' . $nombresMes[$mesActual] . ' de ' . substr($dia, 0, 4);

// Tramo horario que se enseña. «todo» es el día entero; los otros son un cuarto del día para
// ver con más detalle los días con muchas reservas (cada bloque se hace cuatro veces más ancho).
$tramos = [
    'todo' => ['texto' => 'Todo el día', 'desde' => 0, 'hasta' => 1440],
    'madrugada' => ['texto' => '00–06', 'desde' => 0, 'hasta' => 360],
    'manana' => ['texto' => '06–12', 'desde' => 360, 'hasta' => 720],
    'tarde' => ['texto' => '12–18', 'desde' => 720, 'hasta' => 1080],
    'noche' => ['texto' => '18–24', 'desde' => 1080, 'hasta' => 1440],
];
$tramo = textoRecibido($_GET['tramo'] ?? '');
if (!isset($tramos[$tramo])) {
    $tramo = 'todo';
}
$desdeVentana = $tramos[$tramo]['desde'];
$hastaVentana = $tramos[$tramo]['hasta'];
$horasVentana = ($hastaVentana - $desdeVentana) / 60;
// Para que las flechas y los enlaces conserven el tramo elegido.
$parteTramo = '';
if ($tramo !== 'todo') {
    $parteTramo = '&tramo=' . $tramo;
}

$modulos = obtenerModulosParaCalendario($conexion);
$modulosPorId = [];
foreach ($modulos as $modulo) {
    $modulosPorId[(int) $modulo['id_modulo']] = $modulo;
}

// Bloques de la línea del tiempo, ya con su posición y su carril (ver la función).
$eventos = obtenerEventosDelDia($conexion, $dia);
$lineaPorModulo = colocarEventosEnLineaDeTiempo($eventos, $dia, $ahora, $desdeVentana, $hastaVentana);

// Marca de «ahora» en la línea del tiempo (solo si miro hoy y la hora cae dentro del tramo).
$posicionAhora = null;
if ($dia === $hoy) {
    $minutoAhora = minutoDelDia($ahora, $dia);
    if ($minutoAhora >= $desdeVentana && $minutoAhora <= $hastaVentana) {
        $posicionAhora = ($minutoAhora - $desdeVentana) / ($hastaVentana - $desdeVentana) * 100;
    }
}

// Zonas y salas para el filtro, y módulos agrupados por zona para pintar las filas.
$opcionesZona = [];
$opcionesSala = [];
$opcionesModulo = [];
$modulosPorZona = [];
foreach ($modulos as $modulo) {
    $opcionesZona[$modulo['id_zona']] = $modulo['zona'];
    $opcionesSala[$modulo['id_sala']] = $modulo['sala'];
    $opcionesModulo[$modulo['id_modulo']] = $modulo['codigo'] . ' · ' . $modulo['sala'];
    $modulosPorZona[$modulo['id_zona']][] = $modulo;
}

$mensaje = mensajeResultado([
    'reserva_cancelada' => ['correcto', 'Reserva cancelada.'],
    'reserva_terminada' => ['correcto', 'Reserva terminada. El módulo vuelve a estar libre.'],
    'reserva_no_cancelable' => ['error', 'Solo se pueden cancelar reservas que aún no han empezado.'],
    'reserva_no_en_curso' => ['error', 'Esa reserva ya había terminado.'],
    'no_es_responsable' => ['error', 'Solo puede hacerlo el gamemaster que hizo la reserva.'],
    'datos_invalidos' => ['error', 'No se ha podido hacer esa acción.'],
]);

$textoEstado = ['pendiente' => 'Pendiente', 'en_curso' => 'Ahora', 'finalizada' => 'Terminada', 'cancelada' => 'Cancelada'];
$tituloPagina = 'Calendario';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Calendario</h1>
                <p class="texto-secundario">Elige un día para ver qué módulos están usados y a qué hora. Las reservas y los grupos que llegaron sin reserva se ven igual.</p>
            </div>
            <?php if ($puedeReservar && $dia >= $hoy): ?>
                <a class="boton boton-principal" href="reservas.php?dia=<?= e($dia) ?>">Reservar el <?= (int) substr($dia, 8, 2) ?> de <?= e($nombresMes[$mesActual]) ?></a>
            <?php endif; ?>
        </header>

        <?php pintarAviso($mensaje); ?>

        <?php if ($fechaErronea): ?>
            <p class="aviso aviso-error" role="alert">Esa fecha no es válida. Se muestra hoy.</p>
        <?php endif; ?>

        <div class="disposicion-calendario">
            <!-- ===== Mes ===== -->
            <section class="bloque calendario-mes" aria-label="Mes">
                <div class="calendario-mes-cabecera">
                    <a class="boton boton-secundario" href="?fecha=<?= e($mesAnterior . $parteTramo) ?>" aria-label="Mes anterior">‹</a>
                    <h2><?= e($tituloMes) ?></h2>
                    <a class="boton boton-secundario" href="?fecha=<?= e($mesSiguiente . $parteTramo) ?>" aria-label="Mes siguiente">›</a>
                </div>

                <div class="rejilla-mes" role="grid">
                    <?php foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $inicial): ?>
                        <span class="dia-semana" aria-hidden="true"><?= $inicial ?></span>
                    <?php endforeach; ?>

                    <?php for ($hueco = 0; $hueco < $huecosAntes; $hueco++): ?>
                        <span class="casilla-vacia"></span>
                    <?php endfor; ?>

                    <?php for ($numero = 1; $numero <= $diasDelMes; $numero++): ?>
                        <?php
                        $fechaCasilla = substr($primerDiaMes, 0, 8) . sprintf('%02d', $numero);
                        $cuantas = 0;
                        if (isset($reservasPorDia[$fechaCasilla])) {
                            $cuantas = $reservasPorDia[$fechaCasilla];
                        }
                        $clases = 'casilla-dia';
                        if ($fechaCasilla === $hoy) {
                            $clases .= ' es-hoy';
                        }
                        if ($fechaCasilla === $dia) {
                            $clases .= ' es-elegido';
                        }
                        if ($cuantas > 0) {
                            $clases .= ' con-reservas';
                        }
                        ?>
                        <a class="<?= $clases ?>" href="?fecha=<?= e($fechaCasilla . $parteTramo) ?>"
                           <?= $fechaCasilla === $dia ? 'aria-current="date"' : '' ?>
                           aria-label="<?= $numero ?> de <?= e($nombresMes[$mesActual]) ?>: <?= $cuantas ?> reserva(s)">
                            <span class="numero-dia"><?= $numero ?></span>
                            <?php if ($cuantas > 0): ?>
                                <span class="cuenta-dia"><?= $cuantas ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endfor; ?>
                </div>

                <form class="ir-a-fecha" action="calendario.php" method="get" novalidate>
                    <div class="campo">
                        <label for="fecha-ir">Ir a un día</label>
                        <input id="fecha-ir" name="fecha" type="date" value="<?= e($dia) ?>">
                    </div>
                    <button class="boton boton-secundario" type="submit">Ir</button>
                    <a class="boton boton-secundario" href="calendario.php">Hoy</a>
                </form>
                <p class="texto-secundario pie-mes">El número pequeño de cada día son las reservas que tiene.</p>
            </section>

            <!-- ===== Día ===== -->
            <section class="bloque calendario-dia" aria-label="Día">
                <div class="calendario-dia-cabecera">
                    <a class="boton boton-secundario" href="?fecha=<?= e($diaAnterior . $parteTramo) ?>" aria-label="Día anterior">‹</a>
                    <h2><?= e($tituloDia) ?><?= $dia === $hoy ? ' <span class="insignia">Hoy</span>' : '' ?></h2>
                    <a class="boton boton-secundario" href="?fecha=<?= e($diaSiguiente . $parteTramo) ?>" aria-label="Día siguiente">›</a>
                </div>

                <ul class="leyenda" aria-label="Qué significa cada color">
                    <li><span class="muestra-evento evento-pendiente"></span> Reserva pendiente</li>
                    <li><span class="muestra-evento evento-en_curso"></span> En uso ahora</li>
                    <li><span class="muestra-evento evento-finalizada"></span> Terminada</li>
                    <li><span class="muestra-evento evento-ocupacion"></span> Grupo sin reserva</li>
                    <li><span class="muestra-evento evento-ocupacion evento-abierto"></span> Sin hora de fin</li>
                    <li><span class="muestra-evento evento-cancelada"></span> Cancelada</li>
                </ul>

                <?php
                $filtro = [
                    'seccion' => 'calendario',
                    'buscar' => null,
                    'selects' => [
                        'modulo' => ['etiqueta' => 'Módulo', 'opciones' => $opcionesModulo],
                        'zona' => ['etiqueta' => 'Zona', 'opciones' => $opcionesZona],
                        'sala' => ['etiqueta' => 'Sala', 'opciones' => $opcionesSala],
                        'actividad' => ['etiqueta' => 'Módulos', 'opciones' => ['con' => 'Con actividad este día', 'sin' => 'Sin actividad'], 'por_defecto' => 'con'],
                    ],
                ];
                require __DIR__ . '/filtros/filtro_seccion.php';
                ?>

                <!-- Zoom: ver el día entero o solo un tramo de 6 horas, con los bloques más anchos. -->
                <nav class="tramos" aria-label="Tramo horario">
                    <?php foreach ($tramos as $clave => $datosTramo): ?>
                        <?php
                        $enlaceTramo = '?fecha=' . $dia;
                        if ($clave !== 'todo') {
                            $enlaceTramo .= '&tramo=' . $clave;
                        }
                        ?>
                        <a href="<?= e($enlaceTramo) ?>" <?= $clave === $tramo ? 'aria-current="true"' : '' ?>><?= e($datosTramo['texto']) ?></a>
                    <?php endforeach; ?>
                </nav>

                <!-- Línea del tiempo (en pantallas estrechas se esconde y queda la lista de abajo). -->
                <div class="linea-tiempo" style="--horas: <?= $horasVentana ?>">
                    <div class="escala-horas">
                        <span class="etiqueta-fila"></span>
                        <div class="pista-escala">
                            <?php
                            // Una etiqueta cada 2 horas si se ve el día entero; cada hora si se ve un tramo.
                            $pasoHoras = 2;
                            if ($horasVentana <= 6) {
                                $pasoHoras = 1;
                            }
                            ?>
                            <?php for ($hora = $desdeVentana / 60; $hora < $hastaVentana / 60; $hora += $pasoHoras): ?>
                                <span style="left: <?= ($hora * 60 - $desdeVentana) / ($hastaVentana - $desdeVentana) * 100 ?>%"><?= sprintf('%02d', $hora) ?></span>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php foreach ($modulosPorZona as $idZona => $modulosZona): ?>
                        <div class="grupo-zona" data-filtro-grupo>
                            <h3 class="titulo-grupo-zona"><?= e($opcionesZona[$idZona]) ?></h3>
                            <?php foreach ($modulosZona as $modulo): ?>
                                <?php $idModulo = (int) $modulo['id_modulo']; ?>
                                <div class="fila-tiempo" data-filtro-item="calendario"
                                     data-filtro-modulo="<?= $idModulo ?>"
                                     data-filtro-zona="<?= (int) $modulo['id_zona'] ?>"
                                     data-filtro-sala="<?= (int) $modulo['id_sala'] ?>"
                                     data-filtro-actividad="<?= isset($lineaPorModulo[$idModulo]) ? 'con' : 'sin' ?>">
                                    <span class="etiqueta-fila"><strong><?= e($modulo['codigo']) ?></strong> <small><?= e($modulo['sala']) ?></small></span>
                                    <?php
                                    $bloques = [];
                                    $carriles = 1;
                                    if (isset($lineaPorModulo[$idModulo])) {
                                        $bloques = $lineaPorModulo[$idModulo]['bloques'];
                                        $carriles = $lineaPorModulo[$idModulo]['carriles'];
                                    }
                                    ?>
                                    <?php
                                    // Pulsar un hueco libre de la pista abre «Reservas» con módulo, día y hora ya rellenos.
                                    $pistaReservable = $puedeReservar && $dia >= $hoy;
                                    ?>
                                    <div class="pista<?= $pistaReservable ? ' pista-reservable' : '' ?>" style="height: <?= $carriles * 1.9 ?>rem"
                                         <?php if ($pistaReservable): ?>
                                         data-reservar-en="reservas.php?dia=<?= e($dia) ?>&amp;modulo=<?= $idModulo ?>"
                                         data-desde="<?= $desdeVentana ?>" data-hasta="<?= $hastaVentana ?>"
                                         title="Pulsa un hueco libre para reservar a esa hora"
                                         <?php endif; ?>>
                                        <?php if ($posicionAhora !== null): ?>
                                            <i class="marca-ahora" style="left: <?= round($posicionAhora, 2) ?>%"></i>
                                        <?php endif; ?>
                                        <?php foreach ($bloques as $bloque): ?>
                                            <?php
                                            // Todo lo que enseña la ventana de detalle va en atributos data-* del bloque.
                                            $ev = $bloque['evento'];
                                            $detalleCliente = '—';
                                            if ($ev['cliente'] !== null && $ev['cliente'] !== '') {
                                                $detalleCliente = $ev['cliente'];
                                            }
                                            $detalleAtiende = 'Online (sin gamemaster)';
                                            if ($ev['gamemaster'] !== null) {
                                                $detalleAtiende = $ev['gamemaster'];
                                            }
                                            $detalleHorario = formatoHora($ev['fecha_inicio']) . ' – ' . formatoHora($ev['fecha_fin']);
                                            if ((int) $ev['abierta'] === 1) {
                                                $detalleHorario = 'Desde ' . formatoHora($ev['fecha_inicio']) . ' · sin hora de fin';
                                            }
                                            $accion = accionDelEvento($ev);
                                            ?>
                                            <button type="button" class="evento <?= e($bloque['clase']) ?>" title="<?= e($bloque['ayuda']) ?>"
                                                    style="left: <?= round($bloque['izquierda'], 2) ?>%; width: <?= round($bloque['ancho'], 2) ?>%; top: <?= $bloque['carril'] * 1.9 + 0.15 ?>rem"
                                                    data-detalle-evento
                                                    data-tipo="<?= $ev['origen'] === 'reserva' ? 'Reserva' : 'Grupo sin reserva' ?>"
                                                    data-estado="<?= e($textoEstado[$ev['estado']]) ?>"
                                                    data-modulo="<?= e($modulo['sala'] . ' · ' . $modulo['codigo']) ?>"
                                                    data-fecha="<?= e($dia) ?>"
                                                    data-horario="<?= e($detalleHorario) ?>"
                                                    data-jugadores="<?= (int) $ev['num_jugadores'] ?>"
                                                    data-cliente="<?= e($detalleCliente) ?>"
                                                    data-atiende="<?= e($detalleAtiende) ?>"
                                                    data-accion="<?= e($accion) ?>"
                                                    data-id-reserva="<?= (int) $ev['id'] ?>">
                                                <?= $bloque['jugadores'] ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Lista del día: la misma información en texto, ordenada por hora. -->
                <h3 class="subtitulo-calendario">Agenda de este día</h3>
                <?php if (count($eventos) === 0): ?>
                    <p class="sin-resultados">No hay reservas ni grupos este día.</p>
                <?php else: ?>
                    <div class="tabla-desplazable">
                        <table class="tabla-datos">
                            <thead>
                                <tr><th scope="col">Hora</th><th scope="col">Módulo</th><th scope="col">Jugadores</th><th scope="col">Cliente</th><th scope="col">Atiende</th><th scope="col">Tipo</th><th scope="col">Estado</th><th scope="col"><span class="solo-lectura">Acciones</span></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventos as $evento): ?>
                                    <?php
                                    $nombreModulo = 'Módulo archivado';
                                    if (isset($modulosPorId[(int) $evento['id_modulo']])) {
                                        $moduloEvento = $modulosPorId[(int) $evento['id_modulo']];
                                        $nombreModulo = $moduloEvento['sala'] . ' · ' . $moduloEvento['codigo'];
                                    }
                                    $cliente = '—';
                                    if ($evento['cliente'] !== null && $evento['cliente'] !== '') {
                                        $cliente = $evento['cliente'];
                                    }
                                    $atiende = 'Online';
                                    if ($evento['gamemaster'] !== null) {
                                        $atiende = $evento['gamemaster'];
                                    }
                                    $horario = formatoHora($evento['fecha_inicio']) . ' – ' . formatoHora($evento['fecha_fin']);
                                    if ((int) $evento['abierta'] === 1) {
                                        $horario = 'Desde ' . formatoHora($evento['fecha_inicio']) . ' · sin hora de fin';
                                    }
                                    $tipo = 'Reserva';
                                    if ($evento['origen'] === 'ocupacion') {
                                        $tipo = 'Sin reserva';
                                    }
                                    ?>
                                    <tr>
                                        <td><?= e($horario) ?></td>
                                        <td><?= e($nombreModulo) ?></td>
                                        <td><?= (int) $evento['num_jugadores'] ?></td>
                                        <td><?= e($cliente) ?></td>
                                        <td><?= e($atiende) ?></td>
                                        <td><?= e($tipo) ?></td>
                                        <td><span class="estado estado-<?= e($evento['estado']) ?>"><?= e($textoEstado[$evento['estado']]) ?></span></td>
                                        <td class="acciones-tabla">
                                            <?php $accion = accionDelEvento($evento); ?>
                                            <?php if ($accion === 'cancelar'): ?>
                                                <form action="../procesos/cancelar_reserva.php" method="post" data-confirmacion="¿Cancelar esta reserva?" data-boton="Sí, cancelar">
                                                    <input type="hidden" name="id_reserva" value="<?= (int) $evento['id'] ?>">
                                                    <input type="hidden" name="volver" value="calendario">
                                                    <input type="hidden" name="fecha" value="<?= e($dia) ?>">
                                                    <button class="boton boton-peligro" type="submit">Cancelar</button>
                                                </form>
                                            <?php elseif ($accion === 'terminar'): ?>
                                                <form action="../procesos/finalizar_reserva.php" method="post" data-confirmacion="¿El grupo ya se ha ido? El módulo quedará libre." data-boton="Sí, terminar">
                                                    <input type="hidden" name="id_reserva" value="<?= (int) $evento['id'] ?>">
                                                    <input type="hidden" name="volver" value="calendario">
                                                    <input type="hidden" name="fecha" value="<?= e($dia) ?>">
                                                    <button class="boton boton-secundario" type="submit">Terminar</button>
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
        </div>
    </main>
    <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
