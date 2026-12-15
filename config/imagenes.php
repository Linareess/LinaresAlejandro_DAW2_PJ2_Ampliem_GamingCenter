<?php

require_once __DIR__ . '/ajustes.php';

// ESTRUCTURA DE LAS IMÁGENES DE SALA
//   imagenes/salas/    -> las imágenes de fábrica (sala-1.webp ... sala-9.webp). Vienen con el proyecto y NO se borran nunca.
//   imagenes/subidas/  -> las que sube el administrador desde «Local». Nombre al azar; se borran al reemplazarlas.
//   imagenes/sala_defecto.svg -> la que se enseña si una sala no tiene imagen.
// En la tabla salas, el campo `imagen` guarda la RUTA dentro de imagenes/: 'salas/sala-1.webp' o 'subidas/3fa9....png'.
// Así una sala siempre apunta a UN archivo concreto, y dos salas nunca comparten archivo aunque se llamen igual al subirlas.
// (La subida y el cambio de imagen están en admin/procesos/guardar_sala.php.)

// Dirección de la imagen para usarla en <img src="...">. Si la sala no tiene, la imagen por defecto.
function urlImagenSala(?string $ruta): string
{
    if ($ruta === null || preg_match('#^(salas|subidas)/[A-Za-z0-9._-]+$#', $ruta) !== 1) {
        return '../imagenes/sala_defecto.svg';
    }

    return '../imagenes/' . $ruta;
}

// Borra la imagen de una sala del disco, pero SOLO si la subió el admin (carpeta subidas/).
// Las de fábrica no se tocan. basename() evita que un valor manipulado salga de la carpeta.
function borrarImagenSala(?string $ruta): void
{
    if ($ruta === null || strpos($ruta, 'subidas/') !== 0) {
        return;
    }
    $archivo = __DIR__ . '/../imagenes/subidas/' . basename($ruta);
    if (is_file($archivo)) {
        unlink($archivo);
    }
}
