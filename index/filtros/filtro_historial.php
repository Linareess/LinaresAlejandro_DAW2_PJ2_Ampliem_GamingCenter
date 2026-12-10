<?php
// Filtros del historial (GET). Todos se combinan entre sí (AND).
// Las variables vienen de historial.php:
/** @var array $zonas @var array $salas @var array $modulos @var array $usuarios @var array $filtros */
$opcionesOrigen = ['directa' => 'Sin reserva', 'reserva' => 'Reserva'];
$opcionesEstado = ['en_curso' => 'Ahora', 'finalizada' => 'Terminada', 'pendiente' => 'Pendiente', 'cancelada' => 'Cancelada'];
?>
<!-- novalidate y sin validación JS: las fechas las comprueba historial.php en el servidor. -->
<form class="bloque filtros" action="historial.php" method="get" novalidate data-filtros-historial>
    <div class="campo">
        <label for="filtro-zona-historial">Zona</label>
        <select id="filtro-zona-historial" name="zona">
            <option value="">Todas las zonas</option>
            <?php foreach ($zonas as $zona): ?>
                <option value="<?= (int) $zona['id_zona'] ?>" <?= $filtros['zona'] === (int) $zona['id_zona'] ? 'selected' : '' ?>><?= e($zona['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-sala">Sala</label>
        <select id="filtro-sala" name="sala">
            <option value="">Todas las salas</option>
            <?php foreach ($salas as $sala): ?>
                <option value="<?= (int) $sala['id_sala'] ?>" data-zona="<?= (int) $sala['id_zona'] ?>" <?= $filtros['sala'] === (int) $sala['id_sala'] ? 'selected' : '' ?>><?= e($sala['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-modulo">Módulo</label>
        <select id="filtro-modulo" name="modulo">
            <option value="">Todos los módulos</option>
            <?php foreach ($modulos as $modulo): ?>
                <option value="<?= (int) $modulo['id_modulo'] ?>" data-sala="<?= (int) $modulo['id_sala'] ?>" data-zona="<?= (int) $modulo['id_zona'] ?>" <?= $filtros['modulo'] === (int) $modulo['id_modulo'] ? 'selected' : '' ?>><?= e($modulo['sala'] . ' · ' . $modulo['codigo']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-usuario">Gamemaster</label>
        <select id="filtro-usuario" name="usuario">
            <option value="">Todos</option>
            <?php foreach ($usuarios as $usuario): ?>
                <option value="<?= (int) $usuario['id_usuario'] ?>" <?= $filtros['usuario'] === (int) $usuario['id_usuario'] ? 'selected' : '' ?>><?= e($usuario['nombre'] . ' ' . $usuario['apellido']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-origen">Tipo</label>
        <select id="filtro-origen" name="origen">
            <option value="">Todos</option>
            <?php foreach ($opcionesOrigen as $valor => $texto): ?>
                <option value="<?= $valor ?>" <?= $filtros['origen'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="filtro-estado-historial">Estado</label>
        <select id="filtro-estado-historial" name="estado">
            <option value="">Todos</option>
            <?php foreach ($opcionesEstado as $valor => $texto): ?>
                <option value="<?= $valor ?>" <?= $filtros['estado'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="fecha-desde">Desde</label>
        <input id="fecha-desde" name="desde" type="date" value="<?= e($filtros['desde']) ?>">
    </div>
    <div class="campo">
        <label for="fecha-hasta">Hasta</label>
        <input id="fecha-hasta" name="hasta" type="date" value="<?= e($filtros['hasta']) ?>">
    </div>
    <button class="boton boton-filtrar" type="submit">Buscar</button>
    <button class="boton boton-limpiar" type="button" data-limpiar-filtro>Quitar filtros</button>
</form>
