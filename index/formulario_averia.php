<?php
// ÚNICO formulario para registrar la avería de un puesto. Lo usan el almacén y las tarjetas del panel de salas,
// y siempre envía los datos a procesos/enviar_almacen.php.
// Antes de incluirlo, la página prepara $averia:
//   'puestos'      -> lista de puestos: ['id_puesto' => ..., 'texto' => 'PC-01 · módulo S1-T3', 'grupo' => 'Sala 1' (opcional)]
//   'volver'       -> a dónde se vuelve después: 'almacen' o 'salas'
//   'sufijo'       -> texto para que los id del formulario no se repitan si hay varios en la misma página
//   'clase'        -> 'formulario-linea' o 'formulario-apilado'
//   'confirmacion' -> texto de la ventana de confirmación
//   'elegido'      -> id del puesto que sale ya seleccionado (opcional)
/** @var array $averia (lo define la página que incluye este fichero) */
$motivosAveria = rolUsuarioSesion() === 'gamemaster' ? MOTIVOS_INCIDENCIA : MOTIVOS_ALMACEN;
$sufijo = $averia['sufijo'] ?? '';
$grupoActual = null;
?>
<form class="<?= e($averia['clase']) ?>" action="<?= e(rutaAplicacion('procesos/enviar_almacen.php')) ?>" method="post" novalidate data-validacion
      data-confirmacion="<?= e($averia['confirmacion']) ?>" data-boton="Sí, registrar avería">
    <input type="hidden" name="volver" value="<?= e($averia['volver']) ?>">
    <div class="campo">
        <label for="averia-puesto<?= e($sufijo) ?>">Puesto</label>
        <select id="averia-puesto<?= e($sufijo) ?>" name="id_puesto" required>
            <option value="">Elige un puesto</option>
            <?php foreach ($averia['puestos'] as $puesto): ?>
                <?php if (isset($puesto['grupo']) && $puesto['grupo'] !== $grupoActual): ?>
                    <?php if ($grupoActual !== null): ?></optgroup><?php endif; ?>
                    <optgroup label="<?= e($puesto['grupo']) ?>">
                    <?php $grupoActual = $puesto['grupo']; ?>
                <?php endif; ?>
                <option value="<?= (int) $puesto['id_puesto'] ?>" <?= (int) $puesto['id_puesto'] === ($averia['elegido'] ?? 0) ? 'selected' : '' ?>><?= e($puesto['texto']) ?></option>
            <?php endforeach; ?>
            <?php if ($grupoActual !== null): ?></optgroup><?php endif; ?>
        </select>
    </div>
    <div class="campo">
        <label for="averia-motivo<?= e($sufijo) ?>">Qué le pasa</label>
        <select id="averia-motivo<?= e($sufijo) ?>" name="motivo" required>
            <option value="">Elige el motivo</option>
            <?php foreach ($motivosAveria as $clave => $texto): ?>
                <option value="<?= e($clave) ?>"><?= e($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="averia-nota<?= e($sufijo) ?>">Nota (opcional)</label>
        <input id="averia-nota<?= e($sufijo) ?>" name="nota" maxlength="200" placeholder="Qué ocurre, para que mantenimiento lo sepa">
    </div>
    <button class="boton boton-principal" type="submit">Registrar avería</button>
</form>
