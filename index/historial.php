<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_zonas_del_local.php';
require_once __DIR__ . '/../consultas/obtener_salas_para_historial.php';
require_once __DIR__ . '/../consultas/obtener_modulos_para_historial.php';
require_once __DIR__ . '/../consultas/obtener_usuarios_para_historial.php';
require_once __DIR__ . '/../consultas/contar_registros_historial.php';
require_once __DIR__ . '/../consultas/obtener_registros_historial.php';

$conexion = exigirAcceso('historial');

// Filtros que llegan por la URL. Si uno no es válido lo ignoro (como si no se filtrara).
$origen = $_GET['origen'] ?? '';
if (!in_array($origen, ['directa', 'reserva'], true)) {
    $origen = '';
}
$estado = $_GET['estado'] ?? '';
if (!in_array($estado, ['en_curso', 'finalizada', 'pendiente', 'cancelada'], true)) {
    $estado = '';
}
$filtros = [
    'zona' => enteroPositivo($_GET['zona'] ?? null),
    'sala' => enteroPositivo($_GET['sala'] ?? null),
    'modulo' => enteroPositivo($_GET['modulo'] ?? null),
    'usuario' => enteroPositivo($_GET['usuario'] ?? null),
    'origen' => $origen,
    'estado' => $estado,
    'desde' => textoRecibido($_GET['desde'] ?? ''),
    'hasta' => textoRecibido($_GET['hasta'] ?? ''),
];
// Las fechas las compruebo aquí, en el servidor. Si están mal, explico el motivo
// y busco sin filtrar por fecha.
$errorFechas = '';
if (($filtros['desde'] !== '' && !fechaValida($filtros['desde'])) || ($filtros['hasta'] !== '' && !fechaValida($filtros['hasta']))) {
    $errorFechas = 'Alguna de las fechas no existe (por ejemplo, 31 de febrero). Se muestran sin filtrar por fecha.';
} elseif ($filtros['desde'] !== '' && $filtros['hasta'] !== '' && $filtros['desde'] > $filtros['hasta']) {
    $errorFechas = 'La fecha «Desde» es posterior a «Hasta». Se muestran sin filtrar por fecha.';
}
if ($errorFechas !== '') {
    $filtros['desde'] = '';
    $filtros['hasta'] = '';
}

$registrosPorPagina = 50;
$totalRegistros = contarRegistrosHistorial($conexion, $filtros);
$totalPaginas = max(1, (int) ceil($totalRegistros / $registrosPorPagina));
$pagina = enteroPositivo($_GET['pagina'] ?? null);
if ($pagina === null) {
    $pagina = 1;
}
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$registros = obtenerRegistrosHistorial($conexion, $filtros, $registrosPorPagina, ($pagina - 1) * $registrosPorPagina);

$zonas = obtenerZonasDelLocal($conexion);
$salas = obtenerSalasParaHistorial($conexion);
$modulos = obtenerModulosParaHistorial($conexion);
$usuarios = obtenerUsuariosParaHistorial($conexion);

// Los enlaces «Anterior / Siguiente» llevan los mismos filtros que la página actual.
$parametrosPagina = [];
foreach ($filtros as $clave => $valor) {
    if ($valor !== null && $valor !== '') {
        $parametrosPagina[$clave] = $valor;
    }
}
$textosEstado = ['en_curso' => 'Ahora', 'finalizada' => 'Terminada', 'pendiente' => 'Pendiente', 'cancelada' => 'Cancelada'];

$tituloPagina = 'Historial';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Historial</h1>
                <p class="texto-secundario">Todo lo que ha pasado en el local: grupos sin reserva y reservas. Elige los filtros y pulsa «Buscar».</p>
            </div>
        </header>

        <?php if ($errorFechas !== ''): ?>
            <p class="aviso aviso-error" role="alert"><?= e($errorFechas) ?></p>
        <?php endif; ?>

        <?php require __DIR__ . '/filtros/filtro_historial.php'; ?>

        <p class="texto-secundario"><?= $totalRegistros ?> resultado(s).</p>

        <?php if (!$registros): ?>
            <p class="bloque sin-resultados">No hay nada con esos filtros.</p>
        <?php else: ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-ancha">
                    <thead>
                        <tr>
                            <th scope="col">Tipo</th><th scope="col">Estado</th>
                            <th scope="col">Desde</th><th scope="col">Hasta</th>
                            <th scope="col">Zona</th><th scope="col">Sala</th><th scope="col">Módulo</th>
                            <th scope="col">Jugadores</th><th scope="col">Gamemaster</th><th scope="col">Cliente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registros as $registro): ?>
                            <tr>
                                <td><span class="insignia"><?= $registro['origen'] === 'reserva' ? 'Reserva' : 'Sin reserva' ?></span></td>
                                <td><span class="estado estado-<?= e($registro['estado']) ?>"><?= e($textosEstado[$registro['estado']]) ?></span></td>
                                <td><?= e(formatoFecha($registro['fecha_inicio'])) ?></td>
                                <td><?= $registro['fecha_fin'] === null ? 'Siguen jugando' : e(formatoFecha($registro['fecha_fin'])) ?></td>
                                <td><?= e($registro['zona']) ?></td>
                                <td><?= e($registro['sala']) ?></td>
                                <td><?= e($registro['modulo']) ?></td>
                                <td><?= (int) $registro['num_jugadores'] ?></td>
                                <td><?= $registro['usuario_nombre'] === null ? 'Online' : e($registro['usuario_nombre'] . ' ' . $registro['usuario_apellido']) ?></td>
                                <td><?= $registro['cliente_nombre'] === null ? '—' : e($registro['cliente_nombre'] . ' ' . $registro['cliente_apellido']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPaginas > 1): ?>
                <nav class="paginacion" aria-label="Paginación del historial">
                    <?php if ($pagina > 1): ?>
                        <a class="boton boton-secundario" href="?<?= e(http_build_query($parametrosPagina + ['pagina' => $pagina - 1])) ?>">Anterior</a>
                    <?php endif; ?>
                    <span class="texto-secundario">Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                    <?php if ($pagina < $totalPaginas): ?>
                        <a class="boton boton-secundario" href="?<?= e(http_build_query($parametrosPagina + ['pagina' => $pagina + 1])) ?>">Siguiente</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
