<?php

// La hora "oficial" es la del servidor MySQL: así PHP y las consultas
// comparan siempre contra el mismo reloj (evita líos de zona horaria).
function obtenerMomentoActual(PDO $conexion): string
{
    return (string) $conexion->query('SELECT NOW()')->fetchColumn();
}
