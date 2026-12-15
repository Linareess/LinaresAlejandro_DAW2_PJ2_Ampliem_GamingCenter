<?php

function contarUsuarios(PDO $conexion): int
{
    return (int) $conexion->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
}
