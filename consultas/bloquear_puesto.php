<?php

// Bloquea la fila del puesto (FOR UPDATE) y devuelve dónde está y si funciona:
//   ['id_modulo' => int|null (null = almacén), 'estado' => 'operativo'|'averiado']
// Devuelve null si el puesto no existe. Hay que llamarla dentro de una transacción.
// El estado se calcula: averiado = tiene una incidencia abierta.
function bloquearPuesto(PDO $conexion, int $idPuesto): ?array
{
    $consulta = $conexion->prepare('SELECT id_modulo FROM puestos_juego WHERE id_puesto = :id FOR UPDATE');
    $consulta->execute(['id' => $idPuesto]);
    $puesto = $consulta->fetch();
    if (!$puesto) {
        return null;
    }

    $estado = $conexion->prepare('SELECT estado FROM puestos_juego WHERE id_puesto = :id');
    $estado->execute(['id' => $idPuesto]);
    $puesto['estado'] = $estado->fetchColumn();

    return $puesto;
}
