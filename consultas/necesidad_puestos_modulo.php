<?php

// Puestos operativos asignados ahora mismo a un módulo (su capacidad real).
function contarPuestosOperativos(PDO $conexion, int $idModulo): int
{
    $consulta = $conexion->prepare(
        "SELECT COUNT(*) FROM puestos_juego WHERE id_modulo = :id AND estado = 'operativo'"
    );
    $consulta->execute(['id' => $idModulo]);

    return (int) $consulta->fetchColumn();
}

// Cuántos puestos NECESITA un módulo para no molestar a nadie: el máximo entre los jugadores de
// su ocupación abierta y los de sus reservas vigentes (en curso o futuras).
// Si al quitar un puesto quedan menos que esto, alguna partida se queda sin sitio.
function puestosNecesariosModulo(PDO $conexion, int $idModulo): int
{
    $consulta = $conexion->prepare(
        'SELECT GREATEST(
            COALESCE((SELECT MAX(num_jugadores) FROM ocupaciones
                      WHERE id_modulo = :id1 AND fecha_fin IS NULL), 0),
            COALESCE((SELECT MAX(num_jugadores) FROM reservas
                      WHERE id_modulo = :id2 AND cancelada_en IS NULL AND fecha_fin > NOW()), 0)
         )'
    );
    $consulta->execute(['id1' => $idModulo, 'id2' => $idModulo]);

    return (int) $consulta->fetchColumn();
}

// Bloqueo la fila del módulo para que nadie lo ocupe ni lo reserve mientras le quito un puesto.
function bloquearModulo(PDO $conexion, int $idModulo): void
{
    $conexion->prepare('SELECT id_modulo FROM modulos WHERE id_modulo = :id FOR UPDATE')
        ->execute(['id' => $idModulo]);
}
