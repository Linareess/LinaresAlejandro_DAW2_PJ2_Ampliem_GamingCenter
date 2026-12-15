<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_salas_activas.php';
require_once __DIR__ . '/../config/imagenes.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/agrupar_modulos_por_zona.php';
require_once __DIR__ . '/../consultas/obtener_puestos_por_modulo.php';
require_once __DIR__ . '/../consultas/obtener_opciones_modulos.php';

$conexion = exigirAcceso('salas');
$idUsuario = idUsuarioSesion();
$cambiosDistribucion = $_SESSION['distribucion_cambios'] ?? [];

// El panel siempre enseña el estado de AHORA. Para ver otro día está el calendario.
$momento = obtenerMomentoActual($conexion);

$salas = obtenerSalasActivas($conexion);
$local = agruparModulosPorZona($salas, obtenerModulosOperativos($conexion, $momento));
$puestosPorModulo = obtenerPuestosPorModulo($conexion);

// Opciones de los filtros.
$opcionesZona = [];
$opcionesSala = [];
$imagenesSala = [];
foreach ($salas as $sala) {
    $opcionesZona[$sala['id_zona']] = $sala['zona'];
    $opcionesSala[$sala['id_sala']] = $sala['nombre'];
    $imagenesSala[$sala['id_sala']] = $sala['imagen'];
}

$mensaje = mensajeResultado([
    'ocupacion_ok' => ['correcto', 'Módulo ocupado. Cuando el grupo se vaya, pulsa «Liberar».'],
    'liberacion_ok' => ['correcto', 'Módulo liberado. Ya está libre para el siguiente grupo.'],
    'reserva_terminada' => ['correcto', 'Reserva terminada. El módulo vuelve a estar libre.'],
    'capacidad' => ['error', 'No caben tantos jugadores en ese módulo. Pulsa «Añadir puesto» para ampliarlo.'],
    'modulo_ocupado' => ['error', 'Alguien acaba de ocupar ese módulo. Elige otro.'],
    'modulo_reservado' => ['error', 'Ese módulo tiene ahora una reserva. Elige otro.'],
    'reserva_inminente' => ['error', 'Ese módulo tiene una reserva que empieza en menos de ' . MINUTOS_BLOQUEO_RESERVA . ' minutos. Elige otro.'],
    'ocupacion_no_encontrada' => ['error', 'Ese módulo ya no está disponible.'],
    'cliente_no_encontrado' => ['error', 'No hay ningún cliente con ese correo o teléfono. Déjalo vacío si no tiene cuenta.'],
    'no_es_responsable' => ['error', 'Solo puede hacerlo el gamemaster que atiende a ese grupo.'],
    'ocupacion_cerrada' => ['error', 'Ese módulo ya estaba libre.'],
    'reserva_no_en_curso' => ['error', 'Esa reserva ya había terminado.'],
    'sin_cambios_sesion' => ['alerta', 'No hay cambios de distribución pendientes de deshacer.'],
] + MENSAJES_PUESTOS);

$textoEstado = ['libre' => 'Libre', 'ocupado' => 'Ocupado', 'reservado' => 'Reservado'];
$tituloPagina = 'Salas';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/../index/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Salas</h1>
                <p class="texto-secundario">Elige una sala, revisa la disponibilidad y ocupa un módulo. El estado se actualiza automáticamente.</p>
            </div>
            <div class="acciones-encabezado">
                <a class="boton boton-secundario" href="../index/calendario.php">Ver calendario</a>
                <a class="boton boton-principal" href="../index/reservas.php">Reservar para otro día</a>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>
        <?php if ($cambiosDistribucion !== []): ?>
            <form class="aviso aviso-alerta aviso-con-boton" action="procesos/deshacer_distribucion.php" method="post"
                  data-confirmacion="Se devolverán a sus módulos anteriores los puestos que has movido en esta sesión. ¿Continuar?"
                  data-boton="Sí, restaurar">
                <span>Has hecho <?= count($cambiosDistribucion) ?> movimiento(s) de distribución.</span>
                <button class="boton boton-secundario" type="submit">Volver a mi distribución inicial</button>
            </form>
        <?php endif; ?>
        <p id="aviso-actualizacion" class="aviso aviso-error" role="status" hidden></p>

        <ul class="leyenda" aria-label="Qué significa cada color">
            <li><span class="estado estado-libre">Libre</span> se puede ocupar</li>
            <li><span class="estado estado-ocupado">Ocupado</span> hay un grupo jugando</li>
            <li><span class="estado estado-reservado">Reservado</span> tiene una reserva en las próximas <?= HORAS_AVISO_RESERVA ?> h</li>
        </ul>

        <section class="resumen" aria-label="Resumen">
            <div class="dato-resumen"><span>Libres</span><strong data-total-estado="libre"><?= $local['total']['libre'] ?></strong></div>
            <div class="dato-resumen"><span>Ocupados</span><strong data-total-estado="ocupado"><?= $local['total']['ocupado'] ?></strong></div>
            <div class="dato-resumen"><span>Reservados</span><strong data-total-estado="reservado"><?= $local['total']['reservado'] ?></strong></div>
        </section>

        <?php
        $filtro = [
            'seccion' => 'modulos',
            'buscar' => null,
            'selects' => [
                'modulo' => ['etiqueta' => 'Módulo', 'opciones' => obtenerOpcionesModulos($conexion)],
                'estado' => ['etiqueta' => 'Estado', 'opciones' => $textoEstado],
                'zona' => ['etiqueta' => 'Zona', 'opciones' => $opcionesZona],
                'sala' => ['etiqueta' => 'Sala', 'opciones' => $opcionesSala],
            ],
        ];
        require __DIR__ . '/../index/filtros/filtro_seccion.php';
        ?>

        <div class="barra-zonas">
            <button class="boton boton-secundario" type="button" data-zona-paso="-1" aria-label="Zona anterior">‹</button>
            <nav class="pestanas-zonas" aria-label="Zonas del local">
                <?php foreach ($local['zonas'] as $idZona => $zona): ?>
                    <a href="#zona-<?= (int) $idZona ?>"><?= e($zona['nombre']) ?> <small data-live-zona="<?= (int) $idZona ?>"><?= (int) $zona['libre'] ?> libres</small></a>
                <?php endforeach; ?>
            </nav>
            <button class="boton boton-secundario" type="button" data-zona-paso="1" aria-label="Zona siguiente">›</button>
        </div>

        <div id="salas-panel" class="carrusel-zonas" tabindex="0" aria-label="Zonas del local: desplázate hacia los lados"
             data-endpoint-estado="estado_local.php">
        <?php $primeraSala = true; ?>
        <?php foreach ($local['zonas'] as $idZona => $zona): ?>
            <?php $primeraSala = true; ?>
            <section class="zona-distribucion" id="zona-<?= (int) $idZona ?>" data-filtro-grupo>
                <h2 class="titulo-zona">Zona <?= e($zona['nombre']) ?> <span><?= $zona['libre'] ?> libres de <?= $zona['modulos'] ?></span></h2>
                <div class="rejilla-salas">
                    <?php foreach ($zona['salas'] as $idSala => $sala): ?>
                        <details class="tarjeta-sala" id="sala-<?= (int) $idSala ?>" data-filtro-grupo <?= $primeraSala ? '' : '' ?>>
                            <?php $primeraSala = false; ?>
                            <summary class="cabecera-sala">
                                <span class="icono-sala" aria-hidden="true"><?= str_pad((string) $idSala, 2, '0', STR_PAD_LEFT) ?></span>
                                <div>
                                    <h3><?= e($sala['nombre']) ?></h3>
                                    <span class="texto-secundario" data-live-sala="<?= (int) $idSala ?>"><?= (int) $sala['libre'] ?> módulo(s) libre(s)</span>
                                </div>
                            </summary>

                            <img class="imagen-sala" src="<?= e(urlImagenSala($imagenesSala[$idSala] ?? null)) ?>" alt="Imagen de <?= e($sala['nombre']) ?>" loading="lazy">

                            <?php if (count($sala['lista']) === 0): ?>
                                <p class="texto-secundario">Esta sala todavía no tiene módulos.</p>
                            <?php endif; ?>

                            <div class="rejilla-modulos">
                                <?php foreach ($sala['lista'] as $modulo): ?>
                                    <?php
                                    $idModulo = (int) $modulo['id_modulo'];
                                    $puestos = (int) $modulo['capacidad'];
                                    $puestosDeSerie = (int) $modulo['capacidad_nominal'];
                                    $hayGrupo = $modulo['id_ocupacion'] !== null;
                                    $hayReserva = $modulo['id_reserva'] !== null;
// Con una reserva a punto de empezar ya no se puede ocupar sin reserva (lo comprueba también ocupar.php).
                                    $bloqueado = $modulo['proxima_reserva'] !== null
                                        && strtotime($modulo['proxima_reserva']) - strtotime($momento) <= MINUTOS_BLOQUEO_RESERVA * 60;
                                    $firmaModulo = $modulo['estado'] . ':' . ($modulo['id_ocupacion'] ?? '-') . ':' . ($modulo['id_reserva'] ?? '-');
                                    ?>
                                    <article class="tarjeta-modulo modulo-<?= e($modulo['estado']) ?>"
                                             data-live-module="<?= $idModulo ?>"
                                             data-live-signature="<?= e($firmaModulo) ?>"
                                             data-filtro-item="modulos"
                                             data-filtro-modulo="<?= $idModulo ?>"
                                             data-filtro-estado="<?= e($modulo['estado']) ?>"
                                             data-filtro-zona="<?= $idZona ?>"
                                             data-filtro-sala="<?= $idSala ?>">
                                        <div class="cabecera-modulo">
                                            <h4><?= e($modulo['codigo']) ?></h4>
                                            <span class="estado estado-<?= e($modulo['estado']) ?>" data-live-status><?= $textoEstado[$modulo['estado']] ?></span>
                                        </div>
                                        <p class="texto-secundario">
                                            <?= e($modulo['tipo_modulo']) ?> · <strong><?= $puestos ?></strong> puesto(s)
                                            <?php if ($puestos > $puestosDeSerie): ?><span class="insignia">+<?= $puestos - $puestosDeSerie ?> añadido(s)</span><?php endif; ?>
                                            <?php if ($puestos < $puestosDeSerie): ?><span class="insignia insignia-alerta">faltan <?= $puestosDeSerie - $puestos ?></span><?php endif; ?>
                                        </p>

                                        <div data-live-detail>
                                        <?php if ($hayGrupo): ?>
                                            <p><?= (int) $modulo['num_jugadores'] ?> jugador(es) desde las <?= e(formatoHora($modulo['fecha_inicio'])) ?></p>
                                            <p class="texto-secundario">
                                                Atiende: <?= e($modulo['responsable_nombre']) ?>
                                                <?php if ($modulo['ocupacion_cliente'] !== null): ?> · Cliente: <?= e($modulo['ocupacion_cliente']) ?><?php endif; ?>
                                            </p>
                                            <?php if ((int) $modulo['responsable_id'] === $idUsuario): ?>
                                                <form action="procesos/liberar.php" method="post" data-confirmacion="¿El grupo ya se ha ido? El módulo quedará libre." data-boton="Sí, liberar">
                                                    <input type="hidden" name="id_ocupacion" value="<?= (int) $modulo['id_ocupacion'] ?>">
                                                    <button class="boton boton-peligro boton-completo" type="submit">Liberar</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($hayReserva): ?>
                                            <?php
                                            // Una reserva online (hecha por el cliente) no tiene gamemaster: la atiende cualquiera.
                                            $reservaOnline = $modulo['reserva_usuario_id'] === null;
                                            ?>
                                            <p>
                                                <?php if ($reservaOnline): ?>
                                                    Reserva online de <?= e($modulo['reserva_cliente'] ?? 'un cliente') ?>:
                                                <?php else: ?>
                                                    Reserva de <?= e($modulo['reserva_nombre']) ?><?php if ($modulo['reserva_cliente'] !== null): ?> para <?= e($modulo['reserva_cliente']) ?><?php endif; ?>:
                                                <?php endif; ?>
                                                <?= (int) $modulo['reserva_jugadores'] ?> jugador(es) hasta las <?= e(formatoHora($modulo['reserva_fin'])) ?>
                                            </p>
                                            <?php if ($hayGrupo): ?>
                                                <p class="texto-alerta">⚠ La reserva ya ha empezado y el grupo anterior sigue aquí.</p>
                                            <?php endif; ?>
                                            <?php if (($reservaOnline || (int) $modulo['reserva_usuario_id'] === $idUsuario)): ?>
                                                <form action="../procesos/finalizar_reserva.php" method="post" data-confirmacion="¿El grupo de la reserva ya se ha ido? El módulo quedará libre." data-boton="Sí, terminar">
                                                    <input type="hidden" name="id_reserva" value="<?= (int) $modulo['id_reserva'] ?>">
                                                    <input type="hidden" name="volver" value="salas">
                                                    <button class="boton boton-peligro boton-completo" type="submit">Terminar reserva</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($modulo['proxima_reserva'] !== null): ?>
                                            <p class="texto-alerta">Reservado a las <?= e(formatoHora($modulo['proxima_reserva'])) ?> (<?= e(date('d/m', strtotime($modulo['proxima_reserva']))) ?>)</p>
                                        <?php endif; ?>
                                        </div>

                                            <?php if ($puestos === 0): ?>
                                                <p class="texto-alerta" data-live-sin-puestos>No tiene puestos que funcionen.</p>
                                            <?php else: ?>
                                                <form class="formulario-ocupacion" action="procesos/ocupar.php" method="post" novalidate
                                                      <?= $modulo['estado'] === 'ocupado' || $bloqueado ? 'hidden' : '' ?>
                                                      data-live-ocupacion data-boton="Sí, ocupar"
                                                      data-confirmacion-libre="¿El grupo ya está sentado en el módulo <?= e($modulo['codigo']) ?>?"
                                                      data-confirmacion="<?= $modulo['proxima_reserva'] !== null ? 'Ojo: este módulo está reservado a las ' . e(formatoHora($modulo['proxima_reserva'])) . '. ¿Lo ocupas igualmente?' : '¿El grupo ya está sentado en el módulo ' . e($modulo['codigo']) . '?' ?>">
                                                    <input type="hidden" name="id_modulo" value="<?= $idModulo ?>">
                                                    <div class="campo">
                                                        <label for="jugadores-<?= $idModulo ?>">¿Cuántos?</label>
                                                        <input id="jugadores-<?= $idModulo ?>" name="num_jugadores" type="number" min="1" max="<?= $puestos ?>" value="1" required>
                                                    </div>
                                                    <div class="campo">
                                                        <label for="cliente-<?= $idModulo ?>">Cliente (opcional)</label>
                                                        <input id="cliente-<?= $idModulo ?>" name="cliente" maxlength="120" placeholder="Correo o teléfono">
                                                    </div>
                                                    <button class="boton boton-principal" type="submit">Ocupar</button>
                                                </form>
                                                <p class="texto-secundario" data-live-no-disponible <?= $modulo['estado'] === 'ocupado' ? '' : 'hidden' ?>>Módulo ocupado; la disponibilidad se actualizará automáticamente.</p>
                                                <p class="texto-alerta" data-live-bloqueado <?= $bloqueado && $modulo['estado'] !== 'ocupado' ? '' : 'hidden' ?>>Reserva en menos de <?= MINUTOS_BLOQUEO_RESERVA ?> minutos: este módulo ya no se puede ocupar sin reserva.</p>
                                            <?php endif; ?>
                                            <?php if (isset($puestosPorModulo[$idModulo])): ?>
                                                <details class="averia-rapida">
                                                    <summary>Registrar avería</summary>
                                                    <?php
                                                    $averia = [
                                                        'puestos' => array_map(static function (array $p): array {
                                                            return ['id_puesto' => $p['id_puesto'], 'texto' => $p['codigo']];
                                                        }, $puestosPorModulo[$idModulo]),
                                                        'volver' => 'salas',
                                                        'sufijo' => '-m' . $idModulo,
                                                        'clase' => 'formulario-apilado',
                                                        'confirmacion' => 'Se retirará el puesto del módulo ' . $modulo['codigo'] . ' y se abrirá una incidencia. ¿Continuar?',
                                                    ];
                                                    require __DIR__ . '/../index/formulario_averia.php';
                                                    ?>
                                                </details>
                                            <?php endif; ?>
                                            <a class="enlace-accion" href="adaptar_modulo.php?modulo=<?= $idModulo ?>">Ajustar puestos</a>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
        </div>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
