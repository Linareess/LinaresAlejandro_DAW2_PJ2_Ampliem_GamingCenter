<?php
// Filtro reutilizable para cualquier lista (funciona en el navegador, sin recargar).
// Antes de incluirlo, la página prepara $filtro:
//   $filtro['seccion'] -> el mismo nombre que llevan los elementos en data-filtro-item
//   $filtro['buscar']  -> texto de ayuda del buscador (si vale null no se enseña el cuadro de texto)
//   $filtro['selects'] -> lista de desplegables: campo => ['etiqueta' => '...', 'opciones' => [valor => texto]]
// Un desplegable puede llevar 'por_defecto' => valor para que arranque con esa opción elegida.
// Cada desplegable compara su valor con el atributo data-filtro-<campo> de cada elemento.
/** @var array $filtro (lo define la página que incluye este fichero) */
$idFiltro = 'filtro-' . $filtro['seccion'];
?>
<div class="filtro-seccion" data-filtro-seccion="<?= e($filtro['seccion']) ?>">
    <?php if ($filtro['buscar'] !== null): ?>
        <div class="campo">
            <label for="<?= e($idFiltro) ?>-texto">Buscar</label>
            <input id="<?= e($idFiltro) ?>-texto" type="search" maxlength="60" placeholder="<?= e($filtro['buscar']) ?>" data-filtro-campo="texto">
        </div>
    <?php endif; ?>
    <?php foreach ($filtro['selects'] as $campo => $desplegable): ?>
        <div class="campo">
            <label for="<?= e($idFiltro . '-' . $campo) ?>"><?= e($desplegable['etiqueta']) ?></label>
            <select id="<?= e($idFiltro . '-' . $campo) ?>" data-filtro-campo="<?= e($campo) ?>">
                <option value="">Todos</option>
                <?php foreach ($desplegable['opciones'] as $valor => $texto): ?>
                    <option value="<?= e($valor) ?>" <?= isset($desplegable['por_defecto']) && (string) $desplegable['por_defecto'] === (string) $valor ? 'selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    <div class="filtro-pie">
        <span class="texto-secundario" data-filtro-conteo aria-live="polite"></span>
        <button class="boton boton-limpiar" type="button" data-limpiar-filtro>Quitar filtros</button>
    </div>
</div>
