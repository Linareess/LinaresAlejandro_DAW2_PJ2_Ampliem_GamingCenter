<?php

// Últimos movimientos del inventario para la tabla "Registro de movimientos".
function obtenerMovimientosRecientes(PDO $conexion, int $limite): array
{
    $consulta = $conexion->prepare(
        'SELECT mv.fecha, mv.tipo, p.codigo AS puesto,
                mo.codigo AS origen, md.codigo AS destino,
                u.nombre, u.apellido
         FROM movimientos_puesto AS mv
         INNER JOIN puestos_juego AS p ON p.id_puesto = mv.id_puesto
         LEFT JOIN modulos AS mo ON mo.id_modulo = mv.id_modulo_origen
         LEFT JOIN modulos AS md ON md.id_modulo = mv.id_modulo_destino
         LEFT JOIN usuarios AS u ON u.id_usuario = mv.id_usuario
         ORDER BY mv.fecha DESC, mv.id_movimiento DESC
         LIMIT :limite'
    );
    $consulta->bindValue(':limite', $limite, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}
