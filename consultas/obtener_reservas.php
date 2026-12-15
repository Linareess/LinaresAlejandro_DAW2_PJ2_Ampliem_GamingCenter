<?php

// Reservas que siguen vigentes: las que están en curso y las pendientes, la más cercana primero.
// Las ya terminadas o canceladas se consultan en el calendario y en el historial. Pongo un límite
// para que, aunque haya cientos de reservas futuras, la página no cargue todas de golpe.
// El estado se calcula comparando con NOW(), igual que en construir_condiciones_historial.php.
function obtenerReservas(PDO $conexion, ?int $idCliente = null): array
{
    // Si me dan un cliente, solo devuelvo sus reservas (así se llega desde la página de Clientes).
    $condicionCliente = '';
    if ($idCliente !== null) {
        $condicionCliente = ' AND r.id_cliente = :cliente';
    }

    $consulta = $conexion->prepare(
        "SELECT r.id_reserva, r.id_modulo, r.id_usuario, r.num_jugadores,
                r.fecha_inicio, r.fecha_fin, r.cancelada_en,
                r.codigo_modulo_snapshot AS modulo, r.nombre_sala_snapshot AS sala,
                r.id_sala_snapshot AS id_sala, r.nombre_zona_snapshot AS zona,
                r.nombre_usuario_snapshot AS usuario_nombre,
                r.apellido_usuario_snapshot AS usuario_apellido,
                c.nombre AS cliente_nombre, c.apellido AS cliente_apellido,
                CASE
                    WHEN r.cancelada_en IS NOT NULL THEN 'cancelada'
                    WHEN r.fecha_inicio > NOW() THEN 'pendiente'
                    WHEN r.fecha_fin > NOW() THEN 'en_curso'
                    ELSE 'finalizada'
                END AS estado
         FROM reservas AS r
         LEFT JOIN clientes AS c ON c.id_cliente = r.id_cliente
         WHERE r.cancelada_en IS NULL AND r.fecha_fin > NOW()" . $condicionCliente . "
         ORDER BY r.fecha_inicio
         LIMIT 200"
    );
    if ($idCliente !== null) {
        $consulta->execute(['cliente' => $idCliente]);
    } else {
        $consulta->execute();
    }

    return $consulta->fetchAll();
}
