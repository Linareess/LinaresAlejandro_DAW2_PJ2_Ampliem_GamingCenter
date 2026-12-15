<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_salas_activas.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';
require_once __DIR__ . '/../consultas/agrupar_modulos_por_zona.php';
require_once __DIR__ . '/../consultas/contar_usuarios.php';

// Resumen del local para administración y gerencia (solo consulta).
$conexion = exigirAcceso('resumen');

$salas = obtenerSalasActivas($conexion);
$modulos = obtenerModulosOperativos($conexion, obtenerMomentoActual($conexion));
$local = agruparModulosPorZona($salas, $modulos);
$personalActivo = contarUsuarios($conexion);

// Módulos en uso ahora mismo (grupos jugando y reservas dentro de su horario).
$enUso = [];
foreach ($modulos as $modulo) {
    if ($modulo['estado'] === 'ocupado') {
        $enUso[] = $modulo;
    }
}

$opcionesZona = [];
foreach ($local['zonas'] as $idZona => $zona) {
    $opcionesZona[$idZona] = $zona['nombre'];
}

$tituloPagina = 'Resumen';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/../index/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Resumen del local</h1>
                <p class="texto-secundario">Cómo está el local ahora mismo.</p>
            </div>
            <?php if (puedeAcceder('estructura')): ?>
                <div class="acciones-encabezado">
                    <a class="boton boton-secundario" href="gestion_estructura_local.php">Gestionar el local</a>
                    <a class="boton boton-secundario" href="gestion_usuarios.php">Gestionar personal</a>
                </div>
            <?php endif; ?>
        </header>

        <section class="resumen" aria-label="Resumen">
            <div class="dato-resumen"><span>Libres</span><strong><?= $local['total']['libre'] ?></strong></div>
            <div class="dato-resumen"><span>Ocupados</span><strong><?= $local['total']['ocupado'] ?></strong></div>
            <div class="dato-resumen"><span>Reservados</span><strong><?= $local['total']['reservado'] ?></strong></div>
            <div class="dato-resumen"><span>Puestos que funcionan</span><strong><?= $local['total']['puestos'] ?></strong></div>
            <div class="dato-resumen"><span>Personal activo</span><strong><?= $personalActivo ?></strong></div>
        </section>

        <section class="bloque">
            <h2>Ahora mismo en uso (<?= count($enUso) ?>)</h2>
            <?php if (count($enUso) === 0): ?>
                <p class="sin-resultados">No hay ningún módulo en uso.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos" data-paginar="10">
                        <thead>
                            <tr><th scope="col">Sala · Módulo</th><th scope="col">Tipo</th><th scope="col">Jugadores</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Gamemaster</th><th scope="col">Cliente</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enUso as $modulo): ?>
                                <?php if ($modulo['id_ocupacion'] !== null): ?>
                                    <tr>
                                        <td><?= e($modulo['sala'] . ' · ' . $modulo['codigo']) ?></td>
                                        <td>Sin reserva</td>
                                        <td><?= (int) $modulo['num_jugadores'] ?></td>
                                        <td><?= e(formatoFecha($modulo['fecha_inicio'])) ?></td>
                                        <td>Hasta que se vayan</td>
                                        <td><?= e($modulo['responsable_nombre']) ?></td>
                                        <td><?= e($modulo['ocupacion_cliente'] ?? '—') ?></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td><?= e($modulo['sala'] . ' · ' . $modulo['codigo']) ?></td>
                                        <td>Reserva</td>
                                        <td><?= (int) $modulo['reserva_jugadores'] ?></td>
                                        <td><?= e(formatoFecha($modulo['reserva_inicio'])) ?></td>
                                        <td><?= e(formatoFecha($modulo['reserva_fin'])) ?></td>
                                        <td><?= $modulo['reserva_usuario_id'] === null ? 'Online' : e($modulo['reserva_nombre']) ?></td>
                                        <td><?= e($modulo['reserva_cliente'] ?? '—') ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="bloque">
            <h2>Salas</h2>
            <?php
            $filtro = [
                'seccion' => 'salas-resumen',
                'buscar' => 'Nombre de la sala',
                'selects' => [
                    'zona' => ['etiqueta' => 'Zona', 'opciones' => $opcionesZona],
                    'disponible' => ['etiqueta' => 'Disponibilidad', 'opciones' => ['si' => 'Con módulos libres', 'no' => 'Sin módulos libres']],
                ],
            ];
            require __DIR__ . '/../index/filtros/filtro_seccion.php';
            ?>
            <?php foreach ($local['zonas'] as $idZona => $zona): ?>
                <div class="zona-administracion" data-filtro-grupo>
                    <h3 class="titulo-zona">Zona <?= e($zona['nombre']) ?> <span><?= $zona['libre'] ?> libres de <?= $zona['modulos'] ?></span></h3>
                    <div class="tabla-desplazable">
                        <table class="tabla-datos" data-paginar="10">
                            <thead>
                                <tr><th scope="col">Sala</th><th scope="col">Módulos</th><th scope="col">Libres</th><th scope="col">Ocupados</th><th scope="col">Reservados</th><th scope="col">Puestos</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($zona['salas'] as $sala): ?>
                                    <tr data-filtro-item="salas-resumen"
                                        data-filtro-texto="<?= e($sala['nombre']) ?>"
                                        data-filtro-zona="<?= $idZona ?>"
                                        data-filtro-disponible="<?= $sala['libre'] > 0 ? 'si' : 'no' ?>">
                                        <td><?= e($sala['nombre']) ?></td>
                                        <td><?= $sala['modulos'] ?></td>
                                        <td><?= $sala['libre'] ?></td>
                                        <td><?= $sala['ocupado'] ?></td>
                                        <td><?= $sala['reservado'] ?></td>
                                        <td><?= $sala['puestos'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
