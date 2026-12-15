<?php

// Salas visibles en la operativa (sala y zona activas), con su imagen.
function obtenerSalasActivas(PDO $conexion): array
{
    return $conexion->query(
        'SELECT s.id_sala, s.nombre, s.id_zona, s.imagen, z.nombre AS zona
         FROM salas AS s
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         WHERE s.activo = 1
         ORDER BY s.id_zona, s.id_sala'
    )->fetchAll();
}
