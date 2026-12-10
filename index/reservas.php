<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/obtener_reservas.php';
require_once __DIR__ . '/../consultas/obtener_opciones_modulos.php';

$conexion = exigirAcceso('reservas');
$idUsuario = idUsuarioSesion();
$puedeReservar = puedeAcceder('reservas_gestionar');
$esAdmin = rolUsuarioSesion() === 'admin';
$ahora = obtenerMomentoActual($conexion);
$hoy = substr($ahora, 0, 10);

// Si se llega desde el calendario (?dia=2026-12-20) el formulario ya trae ese día elegido.
$diaPropuesto = textoRecibido($_GET['dia'] ?? '');
if (!fechaValida($diaPropuesto) || $diaPropuesto < $hoy) {
    $diaPropuesto = $hoy;
}

// Si se llega pulsando un hueco del calendario también vienen ?modulo=12&hora=18:30.
// No me fío de lo que viene en la URL: la hora tiene que ser de la lista y no haber pasado ya.
$horaPropuesta = textoRecibido($_GET['hora'] ?? '');
if (!in_array($horaPropuesta, horasDelDia(), true) || $diaPropuesto . ' ' . $horaPropuesta . ':00' <= $ahora) {
    $horaPropuesta = '';
}
$horaFinPropuesta = '';
if ($horaPropuesta !== '') {
    // Propongo una hora de duración; si pasa de medianoche, que la elija la persona.
    $finCalculado = date('H:i', strtotime($horaPropuesta . ' +1 hour'));
    if ($finCalculado > $horaPropuesta) {
        $horaFinPropuesta = $finCalculado;
    }
}
$moduloPropuesto = enteroPositivo($_GET['modulo'] ?? null);

// Si se llega desde Clientes (?cliente=5) solo salen las reservas de ese cliente.
$idClienteFiltro = enteroPositivo($_GET['cliente'] ?? null);
$clienteFiltro = null;
if ($idClienteFiltro !== null) {
    $consultaCliente = $conexion->prepare('SELECT nombre, apellido FROM clientes WHERE id_cliente = ?');
    $consultaCliente->execute([$idClienteFiltro]);
    $clienteFiltro = $consultaCliente->fetch();
    if (!$clienteFiltro) {
        $idClienteFiltro = null;
    }
}

$reservas = obtenerReservas($conexion, $idClienteFiltro);

// Módulos para el desplegable, agrupados por sala.
$modulosPorSala = [];
if ($puedeReservar) {
    foreach (obtenerModulosOperativos($conexion, $ahora) as $modulo) {
        if ((int) $modulo['capacidad'] > 0) {
            $modulosPorSala[$modulo['sala'] . ' (' . $modulo['zona'] . ')'][] = $modulo;
        }
    }
}

// Opciones del filtro de sala.
$opcionesSala = [];
foreach ($reservas as $reserva) {
    $opcionesSala[$reserva['id_sala']] = $reserva['sala'];
}

$textoEstado = ['pendiente' => 'Pendiente', 'en_curso' => 'Ahora', 'finalizada' => 'Terminada', 'cancelada' => 'Cancelada'];
$estadosFiltro = ['pendiente' => 'Pendiente', 'en_curso' => 'Ahora'];
$mensaje = mensajeResultado([
    'reserva_creada' => ['correcto', 'Reserva hecha. Durante su horario, el módulo aparecerá como ocupado.'],
    'reserva_cancelada' => ['correcto', 'Reserva cancelada.'],
    'reserva_terminada' => ['correcto', 'Reserva terminada. El módulo vuelve a estar libre.'],
    'franja_invalida' => ['error', 'La hora de fin tiene que ser posterior a la de inicio.'],
    'reserva_pasada' => ['error', 'Esa hora ya ha pasado. Elige una hora futura.'],
    'reserva_con_grupo' => ['error', 'Ese módulo tiene ahora un grupo jugando y la reserva empieza en menos de ' . MINUTOS_BLOQUEO_RESERVA . ' minutos. Elige otro módulo o una hora más tarde.'],
    'reserva_solapada' => ['error', 'Ese módulo ya está reservado en ese horario. Elige otro módulo u otra hora.'],
    'capacidad' => ['error', 'No caben tantos jugadores en ese módulo. Elige uno más grande.'],
    'modulo_no_disponible' => ['error', 'Ese módulo no está disponible.'],
    'reserva_no_cancelable' => ['error', 'Solo se pueden cancelar reservas que aún no han empezado.'],
    'reserva_no_en_curso' => ['error', 'Esa reserva ya había terminado.'],
    'no_es_responsable' => ['error', 'Solo puede hacerlo el gamemaster que hizo la reserva.'],
    'cliente_no_encontrado' => ['error', 'No hay ningún cliente con ese correo o teléfono. Déjalo vacío si no tiene cuenta.'],
]);

$tituloPagina = 'Reservas';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Reservas</h1>
                <p class="texto-secundario">El local abre las 24 horas. Las horas van de 15 en 15 minutos y una reserva puede durar lo que haga falta.</p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <?php if ($puedeReservar): ?>
            <section class="bloque">
                <h2>Nueva reserva</h2>
                <form class="formulario-reserva" action="../procesos/guardar_reserva.php" method="post" novalidate data-validacion data-formulario-reserva
                      data-confirmacion="Se comprobará que el módulo esté libre en ese horario. ¿Hacer la reserva?" data-boton="Sí, reservar">
                    <div class="paso">
                        <span class="numero-paso">1</span>
                        <div class="paso-contenido">
                            <h3>¿Cuántos jugadores?</h3>
                            <div class="paso-campos">
                                <div class="campo">
                                    <label for="reserva-jugadores">Jugadores</label>
                                    <input id="reserva-jugadores" name="num_jugadores" type="number" min="1" max="20" value="1" required>
                                </div>
                                <div class="campo">
                                    <label for="reserva-cliente">Cliente (opcional)</label>
                                    <input id="reserva-cliente" name="cliente" maxlength="120" placeholder="Correo o teléfono">
                                </div>
                            </div>
                            <p class="paso-ayuda texto-secundario">Si el cliente tiene cuenta, la reserva aparecerá en su portal.</p>
                        </div>
                    </div>

                    <div class="paso">
                        <span class="numero-paso">2</span>
                        <div class="paso-contenido">
                            <h3>¿Cuándo empieza?</h3>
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
                            <h3>¿Cuándo acaba?</h3>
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
                            <h3>¿Qué módulo?</h3>
                            <div class="campo">
                                <label class="solo-lectura" for="reserva-modulo">Módulo</label>
                                <select id="reserva-modulo" name="id_modulo" required data-segun-jugadores>
                                    <option value="">Elige un módulo</option>
                                    <?php foreach ($modulosPorSala as $sala => $modulosSala): ?>
                                        <optgroup label="<?= e($sala) ?>">
                                            <?php foreach ($modulosSala as $modulo): ?>
                                                <option value="<?= (int) $modulo['id_modulo'] ?>" data-puestos="<?= (int) $modulo['capacidad'] ?>" <?= (int) $modulo['id_modulo'] === $moduloPropuesto ? 'selected' : '' ?>>
                                                    <?= e($modulo['codigo'] . ' · hasta ' . $modulo['capacidad'] . ' jugadores') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <p class="paso-ayuda texto-secundario">Los módulos donde no caben aparecen en gris.</p>
                        </div>
                    </div>

                    <button class="boton boton-principal" type="submit">Reservar</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="bloque">
            <h2>Próximas reservas</h2>
            <p class="texto-secundario">Las que están en marcha y las que aún no han empezado, la más cercana primero. Para ver un día concreto, usa el <a href="calendario.php">calendario</a>; las ya pasadas están en el <a href="historial.php?origen=reserva">historial</a>.</p>
            <?php if ($clienteFiltro): ?>
                <p class="aviso aviso-alerta" role="status">
                    Reservas vigentes de <strong><?= e($clienteFiltro['nombre'] . ' ' . $clienteFiltro['apellido']) ?></strong>.
                    <a href="reservas.php">Ver todas</a> · <a href="clientes.php">Volver a Clientes</a>
                </p>
            <?php endif; ?>
            <?php
            $selectsFiltro = [
                'estado' => ['etiqueta' => 'Estado', 'opciones' => $estadosFiltro],
                'modulo' => ['etiqueta' => 'Módulo', 'opciones' => obtenerOpcionesModulos($conexion)],
                'sala' => ['etiqueta' => 'Sala', 'opciones' => $opcionesSala],
            ];
            if ($puedeReservar) {
                $selectsFiltro['responsable'] = ['etiqueta' => 'De quién', 'opciones' => ['mia' => 'Solo las mías']];
            }
            $filtro = ['seccion' => 'reservas', 'buscar' => 'Cliente o gamemaster', 'selects' => $selectsFiltro];
            require __DIR__ . '/filtros/filtro_seccion.php';
            ?>

            <?php if (count($reservas) === 0): ?>
                <p class="sin-resultados">No hay reservas próximas.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-tarjetas" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Estado</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Sala · Módulo</th><th scope="col">Jugadores</th><th scope="col">Cliente</th><th scope="col">Hecha por</th><th scope="col"><span class="solo-lectura">Acciones</span></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $reserva): ?>
                                <?php
                                $esMia = (int) $reserva['id_usuario'] === $idUsuario;
                                // Reserva online: la hizo el cliente, sin gamemaster. La puede atender cualquiera.
                                $esOnline = $reserva['id_usuario'] === null;
                                $cliente = '—';
                                if ($reserva['cliente_nombre'] !== null) {
                                    $cliente = $reserva['cliente_nombre'] . ' ' . $reserva['cliente_apellido'];
                                }
                                ?>
                                <tr data-filtro-item="reservas"
                                    data-filtro-texto="<?= e($reserva['usuario_nombre'] . ' ' . $cliente) ?>"
                                    data-filtro-modulo="<?= (int) $reserva['id_modulo'] ?>"
                                    data-filtro-estado="<?= e($reserva['estado']) ?>"
                                    data-filtro-sala="<?= (int) $reserva['id_sala'] ?>"
                                    data-filtro-responsable="<?= $esMia ? 'mia' : 'otra' ?>">
                                    <td data-titulo="Estado"><span class="estado estado-<?= e($reserva['estado']) ?>"><?= $textoEstado[$reserva['estado']] ?></span></td>
                                    <td data-titulo="Desde"><?= e(formatoFecha($reserva['fecha_inicio'])) ?></td>
                                    <td data-titulo="Hasta"><?= e(formatoFecha($reserva['fecha_fin'])) ?></td>
                                    <td data-titulo="Sala · Módulo"><?= e($reserva['sala'] . ' · ' . $reserva['modulo']) ?></td>
                                    <td data-titulo="Jugadores"><?= (int) $reserva['num_jugadores'] ?></td>
                                    <td data-titulo="Cliente"><?= e($cliente) ?></td>
                                    <td data-titulo="Hecha por"><?= $esOnline ? '<span class="insignia">Online</span>' : e($reserva['usuario_nombre']) ?></td>
                                    <td class="acciones-tabla columna-acciones">
                                        <?php if ($reserva['estado'] === 'pendiente' && ($esMia || $esOnline || $esAdmin)): ?>
                                            <form action="../procesos/cancelar_reserva.php" method="post" data-confirmacion="¿Cancelar esta reserva?" data-boton="Sí, cancelar">
                                                <input type="hidden" name="id_reserva" value="<?= (int) $reserva['id_reserva'] ?>">
                                                <button class="boton boton-peligro" type="submit">Cancelar</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($reserva['estado'] === 'en_curso' && ($esMia || $esOnline) && $puedeReservar): ?>
                                            <form action="../procesos/finalizar_reserva.php" method="post" data-confirmacion="¿El grupo ya se ha ido? El módulo quedará libre." data-boton="Sí, terminar">
                                                <input type="hidden" name="id_reserva" value="<?= (int) $reserva['id_reserva'] ?>">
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
    </main>
    <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
