<?php

// Bloqueo (FOR UPDATE) un módulo activo y devuelvo lo necesario para ocuparlo o reservarlo:
// su capacidad real (puestos que funcionan) y los datos que se copian como snapshot.
// Se llama DENTRO de una transacción: mientras dure, nadie más puede ocupar ni reservar ese
// módulo ni mover sus puestos, así se evitan las dobles reservas.
// Lo usan ocupar.php y guardar_reserva.php.
function obtenerModuloParaUso(PDO $conexion, int $idModulo): ?array
{
    $consulta = $conexion->prepare(
        "SELECT m.id_modulo, m.codigo, m.id_sala, s.nombre AS nombre_sala,
                s.id_zona, z.nombre AS nombre_zona, tm.nombre AS tipo_modulo,
                (SELECT COUNT(*) FROM puestos_juego AS p
                 WHERE p.id_modulo = m.id_modulo AND p.estado = 'operativo') AS capacidad
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.id_modulo = :id_modulo AND m.activo = 1
         FOR UPDATE"
    );
    $consulta->execute(['id_modulo' => $idModulo]);
    $modulo = $consulta->fetch();
    if (!$modulo) {
        return null;
    }

    return $modulo;
}
