<?php

function obtenerRoles(PDO $conexion): array
{
    return $conexion->query('SELECT id_rol, nombre FROM roles ORDER BY id_rol')->fetchAll();
}
