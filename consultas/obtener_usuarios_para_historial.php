<?php

// Personal que puede aparecer en el historial (los que ocupan o reservan módulos).
function obtenerUsuariosParaHistorial(PDO $conexion): array
{
    return $conexion->query(
        "SELECT u.id_usuario, u.nombre, u.apellido
         FROM usuarios AS u
         WHERE EXISTS (SELECT 1 FROM ocupaciones AS o WHERE o.id_usuario = u.id_usuario)
            OR EXISTS (SELECT 1 FROM reservas AS r WHERE r.id_usuario = u.id_usuario)
         ORDER BY u.nombre, u.apellido"
    )->fetchAll();
}
