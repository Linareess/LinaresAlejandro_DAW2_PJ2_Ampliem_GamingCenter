<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/obtener_puestos_inventario.php';
require_once __DIR__ . '/../consultas/necesidad_puestos_modulo.php';

$conexion = exigirAcceso('mover_puestos');
$puedeSacar = puedeAcceder('sacar_almacen');
$esGamemaster = rolUsuarioSesion() === 'gamemaster';
// Se vuelve a donde se vino: el gamemaster al panel de salas y admin/mantenimiento al almacén.
$volverA = rutaAplicacion(puedeAcceder('salas') ? 'gamemasters/panel_gamemaster.php' : 'index/inventario_puestos.php');

$idModulo = enteroPositivo($_GET['modulo'] ?? null);
$modulo = null;
foreach (obtenerModulosOperativos($conexion, obtenerMomentoActual($conexion)) as $fila) {
    if ((int) $fila['id_modulo'] === $idModulo) {
        $modulo = $fila;
    }
}
if ($modulo === null) {
    redirigir($volverA);
}

$puestosInventario = [];
if ($puedeSacar) {
    // Quien puede sacar puestos del almacén (admin y gamemaster) consulta el inventario completo.
    $puestosInventario = obtenerPuestosInventario($conexion);
} else {
    // Gamemasters solo reciben puestos operativos que ya están asignados a un módulo.
    $puestosInventario = $conexion->query(
        "SELECT p.id_puesto, p.codigo, p.estado, p.id_modulo,
                m.codigo AS modulo, s.id_sala, s.nombre AS sala, z.nombre AS zona,
                (SELECT COUNT(*) FROM puestos_juego AS p2
                 WHERE p2.id_modulo = p.id_modulo AND p2.estado = 'operativo') AS operativos_modulo,
                GREATEST(
                    COALESCE((SELECT MAX(o.num_jugadores) FROM ocupaciones AS o
                              WHERE o.id_modulo = p.id_modulo AND o.fecha_fin IS NULL), 0),
                    COALESCE((SELECT MAX(r.num_jugadores) FROM reservas AS r
                              WHERE r.id_modulo = p.id_modulo AND r.cancelada_en IS NULL AND r.fecha_fin > NOW()), 0)
                ) AS necesarios_modulo
         FROM puestos_juego AS p
         INNER JOIN modulos AS m ON m.id_modulo = p.id_modulo
         INNER JOIN salas AS s ON s.id_sala = m.id_sala
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
         WHERE p.id_modulo IS NOT NULL AND p.estado = 'operativo'
           AND m.activo = 1 AND s.activo = 1 AND z.activo = 1 AND tm.activo = 1
         ORDER BY z.nombre, s.nombre, m.codigo, p.codigo"
    )->fetchAll();

    foreach ($puestosInventario as $i => $puesto) {
        $puestosInventario[$i]['se_puede_quitar'] =
            (int) $puesto['operativos_modulo'] - 1 >= (int) $puesto['necesarios_modulo'];
    }
}

$puestosDelModulo = [];
$deLaMismaSala = [];
$deOtrasSalas = [];
$delAlmacen = [];
$cambiosPorPuesto = [];
foreach ($_SESSION['distribucion_cambios'] ?? [] as $cambio) {
    if (is_array($cambio) && isset($cambio['id_puesto'])) {
        $cambiosPorPuesto[(int) $cambio['id_puesto']] = $cambio;
    }
}
$ofrecidosPorModulo = [];
foreach ($puestosInventario as $puesto) {
    if ($puesto['id_modulo'] === null) {
        if ($puedeSacar && $puesto['estado'] === 'operativo') {
            $delAlmacen[] = $puesto;
        }
        continue;
    }
    $idOtroModulo = (int) $puesto['id_modulo'];
    if ($idOtroModulo === $idModulo) {
        $puesto['cambio_sesion'] = $cambiosPorPuesto[(int) $puesto['id_puesto']] ?? null;
        $puestosDelModulo[] = $puesto;
        continue;
    }
    if (!$puesto['se_puede_quitar']) {
        continue;
    }
    $sobran = (int) $puesto['operativos_modulo'] - (int) $puesto['necesarios_modulo'];
    $yaOfrecidos = $ofrecidosPorModulo[$idOtroModulo] ?? 0;
    if ($yaOfrecidos >= $sobran) {
        continue;
    }
    $ofrecidosPorModulo[$idOtroModulo] = $yaOfrecidos + 1;
    if ((int) $puesto['id_sala'] === (int) $modulo['id_sala']) {
        $deLaMismaSala[] = $puesto;
    } else {
        $deOtrasSalas[] = $puesto;
    }
}
$paraTraer = array_merge($deLaMismaSala, $deOtrasSalas);

$mensaje = mensajeResultado([
    'puesto_movido' => ['correcto', 'Hecho. El módulo ahora tiene ' . (int) $modulo['capacidad'] . ' puesto(s).'],
    'sin_cambios' => ['error', 'Ese puesto ya estaba allí.'],
    'puesto_creado_modulo' => ['correcto', 'Puesto dado de alta y colocado en este módulo.'],
] + MENSAJES_PUESTOS);

$tituloPagina = 'Puestos del módulo';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/../index/header.php'; ?>

    <main class="contenedor contenedor-estrecho">
        <a class="enlace-volver" href="<?= e($volverA) ?>">← Volver</a>
        <header class="encabezado-pagina">
            <div>
                <h1>Módulo <?= e($modulo['codigo']) ?></h1>
                <p class="texto-secundario"><?= e($modulo['zona'] . ' · ' . $modulo['sala'] . ' · ' . $modulo['tipo_modulo']) ?></p>
            </div>
            <div class="cifra-grande">
                <strong><?= (int) $modulo['capacidad'] ?></strong>
                <span>puesto(s) ahora</span>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <?php if ($esGamemaster && $cambiosPorPuesto !== []): ?>
            <form class="aviso aviso-alerta aviso-con-boton" action="procesos/deshacer_distribucion.php" method="post"
                  data-confirmacion="Se devolverán a sus módulos anteriores los puestos que has movido en esta sesión. ¿Continuar?"
                  data-boton="Sí, restaurar">
                <span>Puedes deshacer los cambios hechos durante esta sesión.</span>
                <button class="boton boton-secundario" type="submit">Volver a mi distribución inicial</button>
            </form>
        <?php endif; ?>

        <section class="bloque">
            <h2>1. Traer un puesto de otro módulo</h2>
            <p class="texto-secundario">Solo aparecen los que sobran: a su módulo le seguirán quedando puestos para su grupo.</p>
            <?php if (count($paraTraer) === 0): ?>
                <p class="sin-resultados">Ningún otro módulo tiene un puesto de sobra ahora mismo.</p>
            <?php else: ?>
                <ul class="lista-puestos">
                    <?php foreach ($paraTraer as $puesto): ?>
                        <li>
                            <span>
                                <strong><?= e($puesto['codigo']) ?></strong>
                                <span class="texto-secundario">Sobra en <?= e($puesto['sala'] . ', módulo ' . $puesto['modulo']) ?></span>
                            </span>
                            <form action="../procesos/mover_puesto.php" method="post"
                                  data-confirmacion="¿Traer el puesto <?= e($puesto['codigo']) ?> al módulo <?= e($modulo['codigo']) ?>?" data-boton="Sí, traer">
                                <input type="hidden" name="id_puesto" value="<?= (int) $puesto['id_puesto'] ?>">
                                <input type="hidden" name="id_modulo_destino" value="<?= $idModulo ?>">
                                <input type="hidden" name="volver" value="adaptar">
                                <input type="hidden" name="modulo" value="<?= $idModulo ?>">
                                <button class="boton boton-principal" type="submit">Traer aquí</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($puedeSacar): ?>
                <h3 class="subtitulo">Puestos listos en el almacén</h3>
                <?php if (count($delAlmacen) === 0): ?>
                    <p class="sin-resultados">No hay ningún puesto listo en el almacén.</p>
                <?php else: ?>
                    <ul class="lista-puestos">
                        <?php foreach ($delAlmacen as $puesto): ?>
                            <li>
                                <span><strong><?= e($puesto['codigo']) ?></strong></span>
                                <form action="../procesos/mover_puesto.php" method="post"
                                      data-confirmacion="¿Colocar <?= e($puesto['codigo']) ?> en el módulo <?= e($modulo['codigo']) ?>?" data-boton="Sí, colocar">
                                    <input type="hidden" name="id_puesto" value="<?= (int) $puesto['id_puesto'] ?>">
                                    <input type="hidden" name="id_modulo_destino" value="<?= $idModulo ?>">
                                    <input type="hidden" name="volver" value="adaptar">
                                    <input type="hidden" name="modulo" value="<?= $idModulo ?>">
                                    <button class="boton boton-principal" type="submit">Colocar aquí</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="bloque">
            <h2>2. Puestos de este módulo</h2>
            <?php if (count($puestosDelModulo) === 0): ?>
                <p class="sin-resultados">Este módulo no tiene puestos todavía.</p>
            <?php else: ?>
                <ul class="lista-puestos">
                    <?php foreach ($puestosDelModulo as $puesto): ?>
                        <li>
                            <span>
                                <strong><?= e($puesto['codigo']) ?></strong>
                                <?php if ($puesto['cambio_sesion'] !== null && $esGamemaster): ?>
                                    <span class="insignia">Añadido en esta sesión</span>
                                <?php endif; ?>
                            </span>
                            <?php if ($esGamemaster && $puesto['cambio_sesion'] !== null && $puesto['se_puede_quitar']): ?>
                                <?php $idModuloAnterior = (int) $puesto['cambio_sesion']['id_modulo_origen']; ?>
                                <form action="../procesos/mover_puesto.php" method="post"
                                      data-confirmacion="¿Devolver <?= e($puesto['codigo']) ?> al módulo anterior?" data-boton="Sí, devolver">
                                    <input type="hidden" name="id_puesto" value="<?= (int) $puesto['id_puesto'] ?>">
                                    <input type="hidden" name="id_modulo_destino" value="<?= $idModuloAnterior ?>">
                                    <input type="hidden" name="volver" value="adaptar">
                                    <input type="hidden" name="modulo" value="<?= $idModulo ?>">
                                    <button class="boton boton-secundario" type="submit">Devolver al módulo anterior</button>
                                </form>
                            <?php elseif (!$puesto['se_puede_quitar']): ?>
                                <span class="texto-secundario">Necesario para una partida actual o reservada</span>
                            <?php endif; ?>
                            <?php if (puedeAcceder('enviar_almacen')): ?>
                                <a class="enlace-accion" href="<?= e(rutaAplicacion('index/inventario_puestos.php')) ?>?puesto=<?= (int) $puesto['id_puesto'] ?>#registrar">Registrar avería</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="texto-secundario">¿Algún puesto falla? Pulsa «Registrar avería» junto a él.</p>
            <?php endif; ?>
        </section>

        <?php if (puedeAcceder('gestionar_almacen')): ?>
            <section class="bloque">
                <h2>3. Dar de alta un puesto nuevo en este módulo</h2>
                <p class="texto-secundario">Para material recién comprado. El puesto entra directamente en el módulo <?= e($modulo['codigo']) ?> (no pasa por el almacén).</p>
                <form class="formulario-linea" action="../procesos/guardar_puesto.php" method="post" novalidate
                      data-confirmacion="¿Dar de alta este puesto en el módulo <?= e($modulo['codigo']) ?>?" data-boton="Sí, dar de alta">
                    <input type="hidden" name="id_modulo" value="<?= $idModulo ?>">
                    <div class="campo">
                        <label for="codigo-puesto-nuevo">Código (está en la etiqueta del equipo)</label>
                        <input id="codigo-puesto-nuevo" name="codigo" maxlength="20" placeholder="Ej.: PC-30">
                    </div>
                    <button class="boton boton-principal" type="submit">Dar de alta aquí</button>
                </form>
            </section>
        <?php endif; ?>

        <?php if (puedeAcceder('salas')): ?>
            <a class="boton boton-principal boton-completo" href="panel_gamemaster.php">Listo, volver a Salas para ocupar</a>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
