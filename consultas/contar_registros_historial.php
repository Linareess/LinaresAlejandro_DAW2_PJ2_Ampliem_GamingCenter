<?php

require_once __DIR__ . '/construir_condiciones_historial.php';

function contarRegistrosHistorial(PDO $conexion, array $filtros): int
{
    $condiciones = construirCondicionesHistorial($filtros);
    $consulta = $conexion->prepare('SELECT COUNT(*) FROM ' . TABLA_HISTORIAL . ' AS h' . $condiciones['where']);
    $consulta->execute($condiciones['parametros']);

    return (int) $consulta->fetchColumn();
}
