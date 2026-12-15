<?php

require_once __DIR__ . '/construir_condiciones_historial.php';

// Una página del historial unificado (ocupaciones directas + reservas).
function obtenerRegistrosHistorial(PDO $conexion, array $filtros, int $limite, int $desplazamiento): array
{
    $condiciones = construirCondicionesHistorial($filtros);

    $consulta = $conexion->prepare(
        'SELECT h.origen, h.id_registro, h.estado, h.num_jugadores, h.fecha_inicio, h.fecha_fin,
                h.zona, h.sala, h.modulo, h.tipo_modulo, h.usuario_nombre, h.usuario_apellido,
                c.nombre AS cliente_nombre, c.apellido AS cliente_apellido
         FROM ' . TABLA_HISTORIAL . ' AS h
         LEFT JOIN clientes AS c ON c.id_cliente = h.id_cliente'
        . $condiciones['where']
        . ' ORDER BY h.fecha_inicio DESC, h.id_registro DESC
            LIMIT :limite OFFSET :desplazamiento'
    );
    foreach ($condiciones['parametros'] as $nombre => $valor) {
        $consulta->bindValue(':' . $nombre, $valor);
    }
    // LIMIT/OFFSET deben ir como enteros.
    $consulta->bindValue(':limite', $limite, PDO::PARAM_INT);
    $consulta->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}
