<?php

require_once __DIR__ . '/construir_condiciones_historial.php';

// Partidas jugadas por un cliente: reservas ya empezadas y visitas sin reserva
// en las que el gamemaster le identificó. Sale de TABLA_HISTORIAL (el UNION de ocupaciones y reservas de construir_condiciones_historial.php).
// 'minutos' = tiempo jugado (si sigue jugando, hasta ahora).
function obtenerPartidasCliente(PDO $conexion, int $idCliente): array
{
    $consulta = $conexion->prepare(
        'SELECT h.origen, h.fecha_inicio, h.fecha_fin, h.sala, h.zona, h.modulo, h.tipo_modulo, h.num_jugadores,
                TIMESTAMPDIFF(MINUTE, h.fecha_inicio, LEAST(COALESCE(h.fecha_fin, NOW()), NOW())) AS minutos
         FROM ' . TABLA_HISTORIAL . " AS h
         WHERE h.id_cliente = :id_cliente AND h.estado IN ('en_curso', 'finalizada')
         ORDER BY h.fecha_inicio DESC
         LIMIT 100"
    );
    $consulta->execute(['id_cliente' => $idCliente]);

    return $consulta->fetchAll();
}

// Convierte minutos en un texto fácil de leer: "2 h 30 min".
function textoDuracion(int $minutos): string
{
    $horas = intdiv($minutos, 60);
    $resto = $minutos % 60;
    if ($horas === 0) {
        return $resto . ' min';
    }
    if ($resto === 0) {
        return $horas . ' h';
    }

    return $horas . ' h ' . $resto . ' min';
}
