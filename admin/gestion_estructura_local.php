<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../config/imagenes.php';
require_once __DIR__ . '/../consultas/obtener_zonas_del_local.php';
require_once __DIR__ . '/../consultas/obtener_salas_del_local.php';
require_once __DIR__ . '/../consultas/obtener_tipos_modulo_del_local.php';
require_once __DIR__ . '/../consultas/obtener_modulos_del_local.php';

// CRUD de los recursos del local. Solo administración.
$conexion = exigirAcceso('estructura');

$zonas = obtenerZonasDelLocal($conexion);
$salas = obtenerSalasDelLocal($conexion);
$tiposModulo = obtenerTiposModuloDelLocal($conexion);
$modulos = obtenerModulosDelLocal($conexion);

// Opciones de los filtros y de los desplegables.
$opcionesEstado = ['activo' => 'En uso', 'archivado' => 'Archivados'];
$opcionesZona = [];
foreach ($zonas as $zona) {
    $opcionesZona[$zona['id_zona']] = $zona['nombre'];
}
$opcionesSala = [];
foreach ($salas as $sala) {
    $opcionesSala[$sala['id_sala']] = $sala['zona'] . ' · ' . $sala['nombre'];
}
$opcionesTipo = [];
foreach ($tiposModulo as $tipo) {
    $opcionesTipo[$tipo['id_tipo_modulo']] = $tipo['nombre'];
}

$mensaje = mensajeResultado([
    'guardado' => ['correcto', 'Los cambios de la estructura del local se guardaron.'],
    'modulo_creado' => ['correcto', 'Módulo creado. Ahora no tiene puestos: pulsa «Puestos» en su fila para añadirle.'],
    'estado_actualizado' => ['correcto', 'El estado del elemento se actualizó.'],
    'zona_no_disponible' => ['error', 'La zona está archivada. Restáurala antes de asignarle una sala.'],
    'destino_no_disponible' => ['error', 'La sala, su zona o el tipo de módulo no está activo.'],
    'tiene_ocupaciones_abiertas' => ['error', 'No se puede cambiar ni archivar un recurso mientras tenga una ocupación abierta.'],
    'tiene_reservas' => ['error', 'No se puede cambiar ni archivar un recurso con reservas vigentes. Cancélalas antes.'],
    'recurso_no_archivado' => ['error', 'Solo se pueden eliminar definitivamente elementos archivados.'],
    'zona_eliminado' => ['correcto', 'La zona se eliminó definitivamente. Sus puestos volvieron al almacén.'],
    'sala_eliminado' => ['correcto', 'La sala se eliminó definitivamente. Sus puestos volvieron al almacén.'],
    'modulo_eliminado' => ['correcto', 'El módulo se eliminó definitivamente. Sus puestos volvieron al almacén.'],
    'imagen_invalida' => ['error', 'La imagen debe ser JPG, PNG o WEBP válida.'],
    'imagen_grande' => ['error', 'La imagen no puede superar los 2 MB.'],
]);

$tituloPagina = 'Gestión del local';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/../index/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <p class="etiqueta">CONFIGURACIÓN DEL GAMING CENTER</p>
                <h1>Gestión del local</h1>
                <p class="texto-secundario">Aquí se crean y se cambian las zonas, las salas (con su foto), los tipos de módulo y los módulos. Archivar oculta algo sin borrarlo.</p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <!-- Navegación interna: cada pestaña salta a su sección. -->
        <nav class="subnavegacion" aria-label="Secciones de la gestión del local">
            <a href="#zonas">Zonas <span><?= count($zonas) ?></span></a>
            <a href="#salas">Salas <span><?= count($salas) ?></span></a>
            <a href="#tipos">Tipos de módulo <span><?= count($tiposModulo) ?></span></a>
            <a href="#modulos">Módulos <span><?= count($modulos) ?></span></a>
        </nav>

        <!-- ===================== ZONAS ===================== -->
        <section class="bloque" id="zonas">
            <div class="titulo-seccion"><div><p class="etiqueta">DISTRIBUCIÓN</p><h2>Zonas</h2></div></div>
            <details class="bloque-plegable">
                <summary>+ Nueva zona</summary>
                <form class="formulario-creacion" action="procesos/guardar_zona.php" method="post" novalidate data-confirmacion="¿Crear esta zona?">
                    <div class="campo"><label for="nueva-zona">Nombre de zona</label><input id="nueva-zona" name="nombre" maxlength="50" required></div>
                    <button class="boton boton-principal" type="submit">Crear zona</button>
                </form>
            </details>
            <?php $filtro = ['seccion' => 'zonas', 'buscar' => 'Nombre de zona', 'selects' => ['estado' => ['etiqueta' => 'Estado', 'opciones' => $opcionesEstado]]];
            require __DIR__ . '/../index/filtros/filtro_seccion.php'; ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-gestion" data-paginar="10">
                    <thead><tr><th scope="col">Zona</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($zonas as $zona): ?>
                            <?php $id = (int) $zona['id_zona']; $activa = (int) $zona['activo'] === 1; ?>
                            <tr data-filtro-item="zonas" data-filtro-texto="<?= e($zona['nombre']) ?>" data-filtro-estado="<?= $activa ? 'activo' : 'archivado' ?>">
                                <td>
                                    <form id="editar-zona-<?= $id ?>" action="procesos/guardar_zona.php" method="post" novalidate data-lote="zonas" data-confirmacion="¿Guardar el nuevo nombre de la zona?">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <label class="solo-lectura" for="nombre-zona-<?= $id ?>">Nombre de la zona</label>
                                        <input id="nombre-zona-<?= $id ?>" name="nombre" value="<?= e($zona['nombre']) ?>" maxlength="50" required>
                                    </form>
                                </td>
                                <td><span class="estado estado-<?= $activa ? 'activo' : 'archivado' ?>"><?= $activa ? 'Activa' : 'Archivada' ?></span></td>
                                <td class="acciones-tabla">
                                    <button class="boton boton-secundario" form="editar-zona-<?= $id ?>" type="submit">Guardar</button>
                                    <form action="procesos/actualizar_estado_zona.php" method="post" data-confirmacion="<?= $activa ? '¿Archivar esta zona con sus salas y módulos?' : '¿Restaurar esta zona? Sus salas y módulos se restauran por separado.' ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="boton <?= $activa ? 'boton-peligro' : 'boton-secundario' ?>" type="submit"><?= $activa ? 'Archivar' : 'Restaurar' ?></button>
                                    </form>
                                    <?php if (!$activa): ?>
                                        <form action="procesos/eliminar_zona.php" method="post" data-confirmacion="Se borrará definitivamente la zona, sus salas, módulos y su historial. Los puestos vuelven al almacén. No se puede deshacer.">
                                            <input type="hidden" name="id" value="<?= $id ?>">
                                            <button class="boton boton-peligro" type="submit">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $lote = 'zonas'; require __DIR__ . '/../index/barra_lote.php'; ?>
        </section>

        <!-- ===================== SALAS ===================== -->
        <section class="bloque" id="salas">
            <div class="titulo-seccion"><div><p class="etiqueta">ESPACIOS</p><h2>Salas</h2></div></div>
            <details class="bloque-plegable">
                <summary>+ Nueva sala</summary>
                <form class="formulario-creacion" action="procesos/guardar_sala.php" method="post" enctype="multipart/form-data" novalidate data-confirmacion="¿Crear esta sala?">
                    <div class="campo"><label for="nueva-sala">Nombre de sala</label><input id="nueva-sala" name="nombre" maxlength="50" required></div>
                    <div class="campo">
                        <label for="zona-nueva-sala">Zona</label>
                        <select id="zona-nueva-sala" name="id_zona" required>
                            <option value="">Selecciona una zona activa</option>
                            <?php foreach ($zonas as $zona): ?>
                                <?php if ((int) $zona['activo'] === 1): ?>
                                    <option value="<?= (int) $zona['id_zona'] ?>"><?= e($zona['nombre']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="imagen-nueva-sala">Imagen (JPG, PNG o WEBP, máx. 2 MB)</label>
                        <input id="imagen-nueva-sala" name="imagen" type="file" accept="image/jpeg,image/png,image/webp" data-vista-previa="vista-nueva-sala">
                    </div>
                    <img id="vista-nueva-sala" class="vista-previa" alt="Vista previa de la imagen" hidden>
                    <button class="boton boton-principal" type="submit">Crear sala</button>
                </form>
            </details>
            <?php $filtro = ['seccion' => 'salas', 'buscar' => 'Nombre de sala', 'selects' => ['zona' => ['etiqueta' => 'Zona', 'opciones' => $opcionesZona], 'estado' => ['etiqueta' => 'Estado', 'opciones' => $opcionesEstado]]];
            require __DIR__ . '/../index/filtros/filtro_seccion.php'; ?>
            <div class="rejilla-gestion-salas" data-paginar="6">
                <?php foreach ($salas as $sala): ?>
                    <?php $id = (int) $sala['id_sala']; $activa = (int) $sala['activo'] === 1; ?>
                    <article class="tarjeta-gestion-sala <?= $activa ? '' : 'fila-inactiva' ?>" data-filtro-item="salas" data-filtro-texto="<?= e($sala['nombre'] . ' ' . $sala['zona']) ?>" data-filtro-zona="<?= (int) $sala['id_zona'] ?>" data-filtro-estado="<?= $activa ? 'activo' : 'archivado' ?>">
                        <img id="vista-sala-<?= $id ?>" class="imagen-sala" src="<?= e(urlImagenSala($sala['imagen'])) ?>" alt="Imagen de <?= e($sala['nombre']) ?>" loading="lazy">
                        <form action="procesos/guardar_sala.php" method="post" enctype="multipart/form-data" novalidate data-lote="salas" data-confirmacion="¿Guardar los cambios de <?= e($sala['nombre']) ?>?">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <div class="campo"><label for="nombre-sala-<?= $id ?>">Nombre</label><input id="nombre-sala-<?= $id ?>" name="nombre" value="<?= e($sala['nombre']) ?>" maxlength="50" required></div>
                            <div class="campo">
                                <label for="zona-sala-<?= $id ?>">Zona</label>
                                <select id="zona-sala-<?= $id ?>" name="id_zona" required>
                                    <?php foreach ($zonas as $zona): ?>
                                        <?php if ((int) $zona['activo'] === 1 || (int) $zona['id_zona'] === (int) $sala['id_zona']): ?>
                                            <option value="<?= (int) $zona['id_zona'] ?>" <?= (int) $zona['id_zona'] === (int) $sala['id_zona'] ? 'selected' : '' ?> <?= (int) $zona['activo'] === 0 ? 'disabled' : '' ?>><?= e($zona['nombre']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="campo">
                                <label for="imagen-sala-<?= $id ?>">Cambiar imagen</label>
                                <input id="imagen-sala-<?= $id ?>" name="imagen" type="file" accept="image/jpeg,image/png,image/webp" data-vista-previa="vista-sala-<?= $id ?>">
                            </div>
                            <p class="texto-secundario"><?= (int) $sala['modulos'] ?> módulo(s) · <span class="estado estado-<?= $activa ? 'activo' : 'archivado' ?>"><?= $activa ? 'Activa' : 'Archivada' ?></span></p>
                            <button class="boton boton-secundario" type="submit">Guardar</button>
                        </form>
                        <div class="acciones-tabla">
                            <form action="procesos/actualizar_estado_sala.php" method="post" data-confirmacion="<?= $activa ? '¿Archivar esta sala y sus módulos? El historial se conserva.' : '¿Restaurar esta sala? Sus módulos se restauran por separado.' ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button class="boton <?= $activa ? 'boton-peligro' : 'boton-secundario' ?>" type="submit"><?= $activa ? 'Archivar' : 'Restaurar' ?></button>
                            </form>
                            <?php if (!$activa): ?>
                                <form action="procesos/eliminar_sala.php" method="post" data-confirmacion="Se borrará definitivamente la sala, sus módulos, su imagen y su historial. Los puestos vuelven al almacén. No se puede deshacer.">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button class="boton boton-peligro" type="submit">Eliminar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php $lote = 'salas'; require __DIR__ . '/../index/barra_lote.php'; ?>
        </section>

        <!-- ===================== TIPOS DE MÓDULO ===================== -->
        <section class="bloque" id="tipos">
            <div class="titulo-seccion"><div><p class="etiqueta">CATÁLOGO</p><h2>Tipos de módulo</h2></div></div>
            <p class="texto-secundario">Los puestos del tipo son los que lleva el módulo normalmente. Cada módulo puede tener alguno más o alguno menos según los puestos que se le pongan.</p>
            <details class="bloque-plegable">
                <summary>+ Nuevo tipo</summary>
                <form class="formulario-creacion" action="procesos/guardar_tipo_modulo.php" method="post" novalidate data-confirmacion="¿Crear este tipo de módulo?">
                    <div class="campo"><label for="nuevo-tipo">Nombre del tipo</label><input id="nuevo-tipo" name="nombre" maxlength="40" required></div>
                    <div class="campo"><label for="capacidad-tipo">Puestos normales</label><input id="capacidad-tipo" name="capacidad" type="number" min="1" max="255" required></div>
                    <button class="boton boton-principal" type="submit">Crear tipo</button>
                </form>
            </details>
            <?php $filtro = ['seccion' => 'tipos', 'buscar' => 'Nombre del tipo', 'selects' => ['estado' => ['etiqueta' => 'Estado', 'opciones' => $opcionesEstado]]];
            require __DIR__ . '/../index/filtros/filtro_seccion.php'; ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-gestion" data-paginar="10">
                    <thead><tr><th scope="col">Tipo</th><th scope="col">Puestos normales</th><th scope="col">Módulos</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($tiposModulo as $tipo): ?>
                            <?php $id = (int) $tipo['id_tipo_modulo']; $activo = (int) $tipo['activo'] === 1; $formulario = 'editar-tipo-' . $id; ?>
                            <tr data-filtro-item="tipos" data-filtro-texto="<?= e($tipo['nombre']) ?>" data-filtro-estado="<?= $activo ? 'activo' : 'archivado' ?>">
                                <td>
                                    <form id="<?= $formulario ?>" action="procesos/guardar_tipo_modulo.php" method="post" novalidate data-lote="tipos" data-confirmacion="¿Guardar los cambios del tipo <?= e($tipo['nombre']) ?>?">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                    </form>
                                    <label class="solo-lectura" for="nombre-tipo-<?= $id ?>">Nombre del tipo</label>
                                    <input form="<?= $formulario ?>" id="nombre-tipo-<?= $id ?>" name="nombre" value="<?= e($tipo['nombre']) ?>" maxlength="40" required>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="capacidad-tipo-<?= $id ?>">Puestos normales</label>
                                    <input form="<?= $formulario ?>" id="capacidad-tipo-<?= $id ?>" name="capacidad" type="number" min="1" max="255" value="<?= (int) $tipo['capacidad'] ?>" required>
                                </td>
                                <td><?= (int) $tipo['modulos'] ?></td>
                                <td><span class="estado estado-<?= $activo ? 'activo' : 'archivado' ?>"><?= $activo ? 'Activo' : 'Archivado' ?></span></td>
                                <td class="acciones-tabla">
                                    <button class="boton boton-secundario" form="<?= $formulario ?>" type="submit">Guardar</button>
                                    <form action="procesos/actualizar_estado_tipo_modulo.php" method="post" data-confirmacion="<?= $activo ? '¿Archivar este tipo y retirar sus módulos de la operativa?' : '¿Restaurar este tipo? Sus módulos se restauran por separado.' ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="boton <?= $activo ? 'boton-peligro' : 'boton-secundario' ?>" type="submit"><?= $activo ? 'Archivar' : 'Restaurar' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $lote = 'tipos'; require __DIR__ . '/../index/barra_lote.php'; ?>
        </section>

        <!-- ===================== MÓDULOS ===================== -->
        <section class="bloque" id="modulos">
            <div class="titulo-seccion"><div><p class="etiqueta">PUESTOS AGRUPADOS</p><h2>Módulos</h2></div></div>
            <details class="bloque-plegable">
                <summary>+ Nuevo módulo</summary>
                <form class="formulario-creacion" action="procesos/guardar_modulo.php" method="post" novalidate data-confirmacion="¿Crear este módulo? Se crea sin puestos; después tendrás que añadirle." data-boton="Sí, crear">
                    <div class="campo"><label for="codigo-nuevo-modulo">Código</label><input id="codigo-nuevo-modulo" name="codigo" maxlength="10" pattern="[A-Za-z0-9][A-Za-z0-9._\-]*" required></div>
                    <div class="campo">
                        <label for="sala-nuevo-modulo">Sala</label>
                        <select id="sala-nuevo-modulo" name="id_sala" required>
                            <option value="">Selecciona una sala activa</option>
                            <?php foreach ($salas as $sala): ?>
                                <?php if ((int) $sala['activo'] === 1): ?>
                                    <option value="<?= (int) $sala['id_sala'] ?>"><?= e($sala['zona'] . ' · ' . $sala['nombre']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="tipo-nuevo-modulo">Tipo</label>
                        <select id="tipo-nuevo-modulo" name="id_tipo_modulo" required>
                            <option value="">Selecciona un tipo activo</option>
                            <?php foreach ($tiposModulo as $tipo): ?>
                                <?php if ((int) $tipo['activo'] === 1): ?>
                                    <option value="<?= (int) $tipo['id_tipo_modulo'] ?>"><?= e($tipo['nombre'] . ' · ' . $tipo['capacidad'] . ' puestos') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="boton boton-principal" type="submit">Crear módulo</button>
                </form>
            </details>
            <?php $filtro = ['seccion' => 'modulos', 'buscar' => 'Código, sala o tipo', 'selects' => ['sala' => ['etiqueta' => 'Sala', 'opciones' => $opcionesSala], 'tipo' => ['etiqueta' => 'Tipo', 'opciones' => $opcionesTipo], 'estado' => ['etiqueta' => 'Estado', 'opciones' => $opcionesEstado]]];
            require __DIR__ . '/../index/filtros/filtro_seccion.php'; ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-gestion" data-paginar="15">
                    <thead><tr><th scope="col">Código</th><th scope="col">Sala</th><th scope="col">Tipo</th><th scope="col">Puestos</th><th scope="col">Veces usado</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($modulos as $modulo): ?>
                            <?php $id = (int) $modulo['id_modulo']; $activo = (int) $modulo['activo'] === 1; $formulario = 'editar-modulo-' . $id; ?>
                            <tr data-filtro-item="modulos"
                                data-filtro-texto="<?= e($modulo['codigo'] . ' ' . $modulo['sala'] . ' ' . $modulo['zona'] . ' ' . $modulo['tipo_modulo']) ?>"
                                data-filtro-sala="<?= (int) $modulo['id_sala'] ?>"
                                data-filtro-tipo="<?= (int) $modulo['id_tipo_modulo'] ?>"
                                data-filtro-estado="<?= $activo ? 'activo' : 'archivado' ?>">
                                <td>
                                    <form id="<?= $formulario ?>" action="procesos/guardar_modulo.php" method="post" novalidate data-lote="modulos" data-confirmacion="¿Guardar los cambios del módulo <?= e($modulo['codigo']) ?>?">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                    </form>
                                    <label class="solo-lectura" for="codigo-modulo-<?= $id ?>">Código</label>
                                    <input form="<?= $formulario ?>" id="codigo-modulo-<?= $id ?>" name="codigo" value="<?= e($modulo['codigo']) ?>" maxlength="10" pattern="[A-Za-z0-9][A-Za-z0-9._\-]*" required>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="sala-modulo-<?= $id ?>">Sala</label>
                                    <select form="<?= $formulario ?>" id="sala-modulo-<?= $id ?>" name="id_sala">
                                        <?php foreach ($salas as $sala): ?>
                                            <?php if ((int) $sala['activo'] === 1 || (int) $sala['id_sala'] === (int) $modulo['id_sala']): ?>
                                                <option value="<?= (int) $sala['id_sala'] ?>" <?= (int) $sala['id_sala'] === (int) $modulo['id_sala'] ? 'selected' : '' ?>><?= e($sala['zona'] . ' · ' . $sala['nombre']) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="tipo-modulo-<?= $id ?>">Tipo</label>
                                    <select form="<?= $formulario ?>" id="tipo-modulo-<?= $id ?>" name="id_tipo_modulo">
                                        <?php foreach ($tiposModulo as $tipo): ?>
                                            <?php if ((int) $tipo['activo'] === 1 || (int) $tipo['id_tipo_modulo'] === (int) $modulo['id_tipo_modulo']): ?>
                                                <option value="<?= (int) $tipo['id_tipo_modulo'] ?>" <?= (int) $tipo['id_tipo_modulo'] === (int) $modulo['id_tipo_modulo'] ? 'selected' : '' ?>><?= e($tipo['nombre']) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <?= (int) $modulo['puestos'] ?> de <?= (int) $modulo['capacidad'] ?>
                                    <?php if ($activo): ?><a class="enlace-accion" href="../gamemasters/adaptar_modulo.php?modulo=<?= $id ?>">Añadir o quitar puestos</a><?php endif; ?>
                                </td>
                                <td><?= (int) $modulo['usos'] ?></td>
                                <td><span class="estado estado-<?= $activo ? 'activo' : 'archivado' ?>"><?= $activo ? 'Activo' : 'Archivado' ?></span></td>
                                <td class="acciones-tabla">
                                    <button class="boton boton-secundario" form="<?= $formulario ?>" type="submit">Guardar</button>
                                    <form action="procesos/actualizar_estado_modulo.php" method="post" data-confirmacion="<?= $activo ? '¿Archivar este módulo? El historial se conserva.' : '¿Restaurar este módulo?' ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <button class="boton <?= $activo ? 'boton-peligro' : 'boton-secundario' ?>" type="submit"><?= $activo ? 'Archivar' : 'Restaurar' ?></button>
                                    </form>
                                    <?php if (!$activo): ?>
                                        <form action="procesos/eliminar_modulo.php" method="post" data-confirmacion="Se borrará definitivamente el módulo y su historial. Sus puestos vuelven al almacén. No se puede deshacer.">
                                            <input type="hidden" name="id" value="<?= $id ?>">
                                            <button class="boton boton-peligro" type="submit">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $lote = 'modulos'; require __DIR__ . '/../index/barra_lote.php'; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
