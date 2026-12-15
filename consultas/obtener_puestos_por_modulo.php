<?php

// Puestos que funcionan ahora en cada módulo, agrupados por id de módulo.
// Los usa el panel de salas para ofrecer «Registrar avería» en cada tarjeta sin cambiar de página.
function obtenerPuestosPorModulo(PDO $conexion): array
{
    $filas = $conexion->query(
        "SELECT id_puesto, codigo, id_modulo
         FROM puestos_juego
         WHERE id_modulo IS NOT NULL AND estado = 'operativo'
         ORDER BY id_modulo, codigo"
    )->fetchAll();

    $porModulo = [];
    foreach ($filas as $fila) {
        $porModulo[(int) $fila['id_modulo']][] = $fila;
    }

    return $porModulo;
}
