<?php

// Lista de módulos activos para los desplegables de los filtros: id => «S1-DUO1 · Sala 1».
// Así quien filtra elige el módulo de la lista de la base de datos en vez de escribir su código.
function obtenerOpcionesModulos(PDO $conexion): array
{
    $consulta = $conexion->query(
        'SELECT m.id_modulo, m.codigo, s.nombre AS sala
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         WHERE m.activo = 1
         ORDER BY z.id_zona, s.id_sala, m.codigo'
    );

    $opciones = [];
    foreach ($consulta->fetchAll() as $modulo) {
        $opciones[$modulo['id_modulo']] = $modulo['codigo'] . ' · ' . $modulo['sala'];
    }

    return $opciones;
}
