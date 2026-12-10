<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/obtener_puestos_inventario.php';
require_once __DIR__ . '/../consultas/obtener_incidencias_recientes.php';
require_once __DIR__ . '/../consultas/obtener_movimientos_recientes.php';
require_once __DIR__ . '/../consultas/obtener_opciones_modulos.php';

// ALMACÉN INVENTARIADO.
// - Lo VE el gamemaster (solo consulta), mantenimiento y el admin.
// - Cualquiera de ellos puede registrar una avería de un puesto desde el formulario de arriba.
// - Mantenimiento marca las incidencias como reparadas.
// - SOLO el admin gestiona el almacén: dar de alta, dar de baja y colocar un puesto en un módulo.
$conexion = exigirAcceso('inventario');
$esAdmin = puedeAcceder('gestionar_almacen');
$puedeRegistrar = puedeAcceder('enviar_almacen');
$puedeReparar = puedeAcceder('resolver_incidencia');

$puestos = obtenerPuestosInventario($conexion);
$modulos = obtenerModulosOperativos($conexion, obtenerMomentoActual($conexion));
$incidencias = obtenerIncidenciasRecientes($conexion, 200);
$movimientos = obtenerMovimientosRecientes($conexion, 200);

// Avería rápida: el motivo depende del rol y, si llegan con ?puesto=, el puesto sale ya elegido.
$puestoElegido = enteroPositivo($_GET['puesto'] ?? null);

// Separamos los puestos del almacén de los que están en módulos, y los contamos.
$delAlmacen = [];
$enModulos = [];
$opcionesSala = [];
foreach ($puestos as $puesto) {
    if ($puesto['id_modulo'] === null) {
        $delAlmacen[] = $puesto;
    } else {
        $enModulos[] = $puesto;
        $opcionesSala[$puesto['id_sala']] = $puesto['sala'];
    }
}
$conIncidencia = 0;
foreach ($delAlmacen as $puesto) {
    if ($puesto['en_incidencia']) {
        $conIncidencia++;
    }
}

$textoMovimiento = [
    'alta' => 'Alta de puesto', 'asignacion' => 'Del almacén a un módulo', 'traslado' => 'Cambio de módulo',
    'retirada' => 'Al almacén (sobraba)', 'averia' => 'Al almacén (incidencia)', 'reparacion' => 'Incidencia cerrada',
];
$mensaje = mensajeResultado([
    'puesto_creado' => ['correcto', 'Puesto dado de alta. Está en el almacén; el administrador lo colocará en un módulo.'],
    'puesto_movido' => ['correcto', 'Puesto colocado en el módulo.'],
    'puesto_reparado' => ['correcto', 'Incidencia cerrada. El puesto está listo; el administrador puede colocarlo.'],
    'puesto_eliminado' => ['correcto', 'Puesto dado de baja.'],
    'puesto_no_en_almacen' => ['error', 'Para dar de baja un puesto, primero tiene que estar en el almacén.'],
    'sin_incidencia' => ['error', 'Ese puesto no tiene ninguna incidencia abierta.'],
    'duplicado' => ['error', 'Ya hay un puesto con ese código.'],
] + MENSAJES_PUESTOS);

$tituloPagina = 'Almacén';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Almacén y averías</h1>
                <p class="texto-secundario">
                    Registra aquí la avería de un puesto y consulta el almacén. Mantenimiento repara los equipos;
                    <strong>solo el administrador gestiona el almacén</strong> (altas, bajas y volver a colocar un puesto).
                </p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <?php if ($puedeRegistrar): ?>
            <section class="bloque" id="registrar">
                <h2>Registrar una avería</h2>
                <p class="texto-secundario">Elige el puesto (PC, consola o simulador) y qué le pasa. El puesto sale del módulo y queda en el almacén con su incidencia.</p>
                <?php
                $averia = [
                    'puestos' => array_map(static function (array $p): array {
                        return ['id_puesto' => $p['id_puesto'], 'texto' => $p['codigo'] . ' · módulo ' . $p['modulo'], 'grupo' => $p['sala']];
                    }, $enModulos),
                    'volver' => 'almacen',
                    'clase' => 'formulario-linea',
                    'confirmacion' => 'Se retirará el puesto de su módulo y se abrirá una incidencia. ¿Continuar?',
                    'elegido' => $puestoElegido ?? 0,
                ];
                require __DIR__ . '/formulario_averia.php';
                ?>
            </section>
        <?php endif; ?>

        <section class="resumen" aria-label="Resumen del almacén">
            <div class="dato-resumen"><span>En el almacén</span><strong><?= count($delAlmacen) ?></strong></div>
            <div class="dato-resumen"><span>Con incidencia</span><strong><?= $conIncidencia ?></strong></div>
            <div class="dato-resumen"><span>Listos para colocar</span><strong><?= count($delAlmacen) - $conIncidencia ?></strong></div>
            <div class="dato-resumen"><span>En módulos</span><strong><?= count($enModulos) ?></strong></div>
        </section>

        <section class="bloque">
            <h2>Puestos en el almacén</h2>
            <?php
            $filtro = [
                'seccion' => 'almacen',
                'buscar' => 'Código del puesto',
                'selects' => [
                    'situacion' => ['etiqueta' => 'Situación', 'opciones' => ['incidencia' => 'Con incidencia', 'listo' => 'Listos para colocar']],
                ],
            ];
            require __DIR__ . '/filtros/filtro_seccion.php';
            ?>
            <?php if (count($delAlmacen) === 0): ?>
                <p class="sin-resultados">El almacén está vacío.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-tarjetas" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Puesto</th><th scope="col">Situación</th><th scope="col">Detalle</th><th scope="col"><?= $esAdmin || $puedeReparar ? '<span class="solo-lectura">Acciones</span>' : 'Gestión' ?></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($delAlmacen as $puesto): ?>
                                <?php $idPuesto = (int) $puesto['id_puesto']; ?>
                                <tr data-filtro-item="almacen"
                                    data-filtro-texto="<?= e($puesto['codigo']) ?>"
                                    data-filtro-situacion="<?= $puesto['en_incidencia'] ? 'incidencia' : 'listo' ?>">
                                    <td data-titulo="Puesto"><strong><?= e($puesto['codigo']) ?></strong></td>
                                    <td data-titulo="Situación">
                                        <?php if ($puesto['en_incidencia']): ?>
                                            <span class="estado estado-averiado">Incidencia</span>
                                        <?php else: ?>
                                            <span class="estado estado-operativo">Listo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-titulo="Detalle">
                                        <?php if ($puesto['en_incidencia']): ?>
                                            <strong><?= e(MOTIVOS_ALMACEN[$puesto['incidencia_tipo']] ?? $puesto['incidencia_tipo']) ?></strong>
                                            <?php if ($puesto['incidencia_descripcion'] !== null): ?><br><?= e($puesto['incidencia_descripcion']) ?><?php endif; ?>
                                            <br><span class="texto-secundario">
                                                <?= $puesto['incidencia_modulo'] !== null ? 'Venía del módulo ' . e($puesto['incidencia_modulo']) . ' · ' : '' ?>
                                                <?= e($puesto['incidencia_por'] ?? 'Cuenta eliminada') ?> · <?= e(formatoFecha($puesto['incidencia_desde'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="texto-secundario">Sin ningún problema</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acciones-tabla columna-acciones">
                                        <?php if ($puesto['en_incidencia'] && $puedeReparar): ?>
                                            <form class="formulario-poner" action="../procesos/resolver_incidencia.php" method="post" novalidate data-validacion
                                                  data-confirmacion="¿Este puesto ya está arreglado? Se cerrará su incidencia." data-boton="Sí, está reparado">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <label class="solo-lectura" for="nota-<?= $idPuesto ?>">Nota de reparación</label>
                                                <input id="nota-<?= $idPuesto ?>" name="nota" maxlength="200" placeholder="Qué se ha hecho (opcional)">
                                                <button class="boton boton-principal" type="submit">Reparado</button>
                                            </form>
                                        <?php elseif (!$puesto['en_incidencia'] && $esAdmin): ?>
                                            <form class="formulario-poner" action="../procesos/mover_puesto.php" method="post" novalidate data-validacion
                                                  data-confirmacion="¿Sacar el puesto <?= e($puesto['codigo']) ?> del almacén y ponerlo en el módulo elegido?" data-boton="Sí, colocar">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <label class="solo-lectura" for="destino-<?= $idPuesto ?>">Módulo</label>
                                                <select id="destino-<?= $idPuesto ?>" name="id_modulo_destino" required>
                                                    <option value="">Colocar en…</option>
                                                    <?php foreach ($modulos as $modulo): ?>
                                                        <option value="<?= (int) $modulo['id_modulo'] ?>"><?= e($modulo['sala'] . ' · ' . $modulo['codigo']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="boton boton-principal" type="submit">Colocar</button>
                                            </form>
                                        <?php elseif (!$puesto['en_incidencia']): ?>
                                            <span class="texto-secundario">Lo coloca el administrador</span>
                                        <?php else: ?>
                                            <span class="texto-secundario">Pendiente de mantenimiento</span>
                                        <?php endif; ?>

                                        <?php if ($esAdmin): ?>
                                            <form action="../procesos/eliminar_puesto.php" method="post" data-confirmacion="¿Dar de baja este puesto para siempre? Úsalo solo si ya no tiene arreglo." data-boton="Sí, dar de baja">
                                                <input type="hidden" name="id_puesto" value="<?= $idPuesto ?>">
                                                <button class="boton boton-peligro" type="submit">Dar de baja</button>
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

        <?php if ($esAdmin): ?>
        <details class="bloque bloque-plegable">
            <summary>+ Dar de alta un puesto nuevo</summary>
            <form class="formulario-linea" action="../procesos/guardar_puesto.php" method="post" novalidate data-validacion
                  data-confirmacion="¿Dar de alta este puesto? Entrará en el almacén." data-boton="Sí, dar de alta">
                <div class="campo">
                    <label for="nuevo-puesto">Código (está en la etiqueta del equipo)</label>
                    <input id="nuevo-puesto" name="codigo" maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9._\-]*" required placeholder="Ej.: PC-30">
                </div>
                <button class="boton boton-principal" type="submit">Dar de alta</button>
            </form>
        </details>
        <?php endif; ?>

        <section class="bloque">
            <h2>Historial de incidencias</h2>
            <?php if (count($incidencias) === 0): ?>
                <p class="sin-resultados">Todavía no se ha apuntado ninguna incidencia.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos tabla-tarjetas" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Puesto</th><th scope="col">Problema</th><th scope="col">Apuntada</th><th scope="col">Solución</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($incidencias as $incidencia): ?>
                                <tr>
                                    <td data-titulo="Puesto"><strong><?= e($incidencia['puesto']) ?></strong></td>
                                    <td data-titulo="Problema">
                                        <?= e(MOTIVOS_ALMACEN[$incidencia['tipo']] ?? $incidencia['tipo']) ?>
                                        <?php if ($incidencia['descripcion'] !== null): ?><br><span class="texto-secundario"><?= e($incidencia['descripcion']) ?></span><?php endif; ?>
                                    </td>
                                    <td data-titulo="Apuntada">
                                        <?= e(formatoFecha($incidencia['abierta_en'])) ?><br>
                                        <span class="texto-secundario"><?= e($incidencia['abre'] ?? 'Cuenta eliminada') ?><?= $incidencia['modulo'] !== null ? ' · módulo ' . e($incidencia['modulo']) : '' ?></span>
                                    </td>
                                    <td data-titulo="Solución">
                                        <?php if ($incidencia['cerrada_en'] === null): ?>
                                            <span class="estado estado-averiado">Pendiente</span>
                                        <?php else: ?>
                                            <?= e(formatoFecha($incidencia['cerrada_en'])) ?><br>
                                            <span class="texto-secundario"><?= e($incidencia['cierra'] ?? 'Cuenta eliminada') ?><?= $incidencia['nota_cierre'] !== null ? ' · ' . e($incidencia['nota_cierre']) : '' ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="bloque">
            <h2>Puestos que están en módulos</h2>
            <p class="texto-secundario">Si un puesto falla, pulsa «Registrar avería» en su fila.</p>
            <?php
            $filtro = [
                'seccion' => 'enmodulos',
                'buscar' => 'Código del puesto',
                'selects' => [
                    'modulo' => ['etiqueta' => 'Módulo', 'opciones' => obtenerOpcionesModulos($conexion)],
                    'sala' => ['etiqueta' => 'Sala', 'opciones' => $opcionesSala],
                ],
            ];
            require __DIR__ . '/filtros/filtro_seccion.php';
            ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-tarjetas" data-paginar="15">
                    <thead><tr><th scope="col">Puesto</th><th scope="col">Sala · Módulo</th><th scope="col"><span class="solo-lectura">Acciones</span></th></tr></thead>
                    <tbody>
                        <?php foreach ($enModulos as $puesto): ?>
                            <tr data-filtro-item="enmodulos"
                                data-filtro-texto="<?= e($puesto['codigo']) ?>"
                                data-filtro-modulo="<?= (int) $puesto['id_modulo'] ?>"
                                data-filtro-sala="<?= (int) $puesto['id_sala'] ?>">
                                <td data-titulo="Puesto"><strong><?= e($puesto['codigo']) ?></strong></td>
                                <td data-titulo="Sala · Módulo"><?= e($puesto['sala'] . ' · ' . $puesto['modulo']) ?></td>
                                <td class="columna-acciones">
                                    <?php if ($puedeRegistrar): ?><a class="enlace-accion" href="?puesto=<?= (int) $puesto['id_puesto'] ?>#registrar">Registrar avería</a><?php endif; ?>
                                    <?php if (puedeAcceder('mover_puestos')): ?><a class="enlace-accion" href="../gamemasters/adaptar_modulo.php?modulo=<?= (int) $puesto['id_modulo'] ?>">Gestionar puestos</a><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <details class="bloque bloque-plegable">
            <summary>Ver los últimos movimientos de puestos</summary>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-tarjetas" data-paginar="15">
                    <thead><tr><th scope="col">Cuándo</th><th scope="col">Qué</th><th scope="col">Puesto</th><th scope="col">De</th><th scope="col">A</th><th scope="col">Quién</th></tr></thead>
                    <tbody>
                        <?php foreach ($movimientos as $movimiento): ?>
                            <tr>
                                <td data-titulo="Cuándo"><?= e(formatoFecha($movimiento['fecha'])) ?></td>
                                <td data-titulo="Qué"><?= e($textoMovimiento[$movimiento['tipo']]) ?></td>
                                <td data-titulo="Puesto"><?= e($movimiento['puesto']) ?></td>
                                <td data-titulo="De"><?= $movimiento['origen'] === null ? '—' : e($movimiento['origen']) ?></td>
                                <td data-titulo="A"><?= $movimiento['destino'] === null ? '—' : e($movimiento['destino']) ?></td>
                                <td data-titulo="Quién"><?= $movimiento['nombre'] === null ? 'Cuenta eliminada' : e($movimiento['nombre']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </main>
    <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
