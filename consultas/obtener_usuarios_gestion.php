<?php

// Todo el personal con su rol y su actividad. Los filtros se aplican en la página (sin recargar).
function obtenerUsuariosGestion(PDO $conexion): array
{
    return $conexion->query(
        "SELECT u.id_usuario, u.username, u.nombre, u.apellido, u.id_rol, r.nombre AS rol,
                (SELECT COUNT(*) FROM ocupaciones AS o WHERE o.id_usuario = u.id_usuario) AS ocupaciones,
                (SELECT COUNT(*) FROM ocupaciones AS o WHERE o.id_usuario = u.id_usuario AND o.fecha_fin IS NULL) AS ocupaciones_abiertas,
                (SELECT COUNT(*) FROM reservas AS re
                 WHERE re.id_usuario = u.id_usuario AND re.cancelada_en IS NULL AND re.fecha_fin > NOW()) AS reservas_pendientes
         FROM usuarios AS u
         INNER JOIN roles AS r ON r.id_rol = u.id_rol
         ORDER BY r.nombre, u.username"
    )->fetchAll();
}
