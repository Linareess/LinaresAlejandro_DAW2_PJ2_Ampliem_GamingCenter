<?php
// Barra para guardar de golpe todos los cambios hechos en una tabla de gestión.
// La página que la incluye pone antes $lote (zonas, salas, usuarios...) y el mismo nombre
// va en el data-lote de los formularios de edición de esa tabla. El JS (app.js) cuenta
// cuántas filas se han tocado y, al pulsar el botón, las envía todas una detrás de otra.
?>
<div class="barra-lote" data-barra-lote="<?= e($lote) ?>">
    <span class="texto-secundario" data-contador-lote>Sin cambios pendientes</span>
    <button class="boton boton-secundario" type="button" data-descartar-lote="<?= e($lote) ?>" disabled>Descartar</button>
    <button class="boton boton-principal" type="button" data-guardar-lote="<?= e($lote) ?>" disabled>Guardar todos los cambios</button>
</div>
