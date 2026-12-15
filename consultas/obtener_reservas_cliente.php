<?php

// Reservas de un cliente (las que hizo él y las que le hizo un gamemaster).
// Primero las que están por llegar o en marcha, después las pasadas y canceladas.
function obtenerReservasCliente(PDO $conexion, int $idCliente): array
{
    $consulta = $conexion->prepare(
        "SELECT r.id_reserva, r.id_usuario, r.num_jugadores, r.fecha_inicio, r.fecha_fin,
                r.nombre_sala_snapshot AS sala, r.nombre_zona_snapshot AS zona,
                r.codigo_modulo_snapshot AS modulo,
                CASE
                    WHEN r.cancelada_en IS NOT NULL THEN 'cancelada'
                    WHEN r.fecha_inicio > NOW() THEN 'pendiente'
                    WHEN r.fecha_fin > NOW() THEN 'en_curso'
                    ELSE 'finalizada'
                END AS estado
         FROM reservas AS r
         WHERE r.id_cliente = :id_cliente
         ORDER BY (r.cancelada_en IS NULL AND r.fecha_fin > NOW()) DESC,
                  CASE WHEN r.fecha_fin > NOW() THEN r.fecha_inicio END ASC,
                  r.fecha_inicio DESC
         LIMIT 50"
    );
    $consulta->execute(['id_cliente' => $idCliente]);

    return $consulta->fetchAll();
}
