<?php

// Antes de archivar un recurso compruebo que ninguno de sus módulos esté en uso:
// ni ocupaciones abiertas ni reservas vigentes (pendientes o en curso).
// $ambito dice qué recurso se archiva; la columna sale de una lista fija (nunca del usuario),
// así que puedo ponerla en el SQL sin riesgo de inyección.
// Devuelve el código del bloqueo o null si se puede continuar.
function bloqueoPorActividad(PDO $conexion, string $ambito, int $id): ?string
{
    $columnas = [
        'modulo' => 'm.id_modulo',
        'sala' => 'm.id_sala',
        'zona' => 's.id_zona',
        'tipo_modulo' => 'm.id_tipo_modulo',
    ];
    $columna = $columnas[$ambito];

    $ocupacion = $conexion->prepare(
        "SELECT o.id_ocupacion
         FROM ocupaciones AS o
         INNER JOIN modulos AS m ON m.id_modulo = o.id_modulo
         INNER JOIN salas AS s ON s.id_sala = m.id_sala
         WHERE {$columna} = :id AND o.fecha_fin IS NULL
         LIMIT 1 FOR UPDATE"
    );
    $ocupacion->execute(['id' => $id]);
    if ($ocupacion->fetch()) {
        return 'tiene_ocupaciones_abiertas';
    }

    $reserva = $conexion->prepare(
        "SELECT r.id_reserva
         FROM reservas AS r
         INNER JOIN modulos AS m ON m.id_modulo = r.id_modulo
         INNER JOIN salas AS s ON s.id_sala = m.id_sala
         WHERE {$columna} = :id AND r.cancelada_en IS NULL AND r.fecha_fin > NOW()
         LIMIT 1 FOR UPDATE"
    );
    $reserva->execute(['id' => $id]);
    if ($reserva->fetch()) {
        return 'tiene_reservas';
    }

    return null;
}
