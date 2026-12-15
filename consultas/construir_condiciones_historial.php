<?php

// El historial junta dos tablas con las mismas columnas: ocupaciones (grupos sin reserva) y reservas.
// UNION ALL pone las filas de una debajo de las de la otra. Lo uso como una tabla más: FROM (...) AS h
// El estado de una reserva no se guarda: se calcula comparando sus fechas con NOW().
const TABLA_HISTORIAL = "(
    SELECT 'directa' AS origen, o.id_ocupacion AS id_registro, o.id_modulo, o.id_usuario, o.id_cliente,
           o.num_jugadores, o.fecha_inicio, o.fecha_fin,
           o.id_zona_snapshot AS id_zona, o.id_sala_snapshot AS id_sala,
           o.nombre_zona_snapshot AS zona, o.nombre_sala_snapshot AS sala,
           o.codigo_modulo_snapshot AS modulo, o.tipo_modulo_snapshot AS tipo_modulo,
           o.nombre_usuario_snapshot AS usuario_nombre, o.apellido_usuario_snapshot AS usuario_apellido,
           IF(o.fecha_fin IS NULL, 'en_curso', 'finalizada') AS estado
    FROM ocupaciones AS o
    UNION ALL
    SELECT 'reserva', r.id_reserva, r.id_modulo, r.id_usuario, r.id_cliente,
           r.num_jugadores, r.fecha_inicio, r.fecha_fin,
           r.id_zona_snapshot, r.id_sala_snapshot,
           r.nombre_zona_snapshot, r.nombre_sala_snapshot,
           r.codigo_modulo_snapshot, r.tipo_modulo_snapshot,
           r.nombre_usuario_snapshot, r.apellido_usuario_snapshot,
           CASE
               WHEN r.cancelada_en IS NOT NULL THEN 'cancelada'
               WHEN r.fecha_inicio > NOW() THEN 'pendiente'
               WHEN r.fecha_fin > NOW() THEN 'en_curso'
               ELSE 'finalizada'
           END
    FROM reservas AS r
)";

// Construye el WHERE del historial a partir de los filtros recibidos.
// Cada filtro con valor añade una condición y todas se unen con AND (filtrado acumulativo).
// Se aplica sobre TABLA_HISTORIAL (alias h), que une ocupaciones directas y reservas.
// $filtros: zona, sala, modulo, usuario (int|null), origen, estado, desde, hasta (string, '' = sin filtro).
function construirCondicionesHistorial(array $filtros): array
{
    $condiciones = [];
    $parametros = [];

    // Filtros de igualdad: clave del filtro => columna de la vista.
    $columnas = [
        'zona' => 'h.id_zona',
        'sala' => 'h.id_sala',
        'modulo' => 'h.id_modulo',
        'usuario' => 'h.id_usuario',
        'origen' => 'h.origen',
        'estado' => 'h.estado',
    ];
    foreach ($columnas as $clave => $columna) {
        if (($filtros[$clave] ?? null) !== null && $filtros[$clave] !== '') {
            $condiciones[] = "{$columna} = :{$clave}";
            $parametros[$clave] = $filtros[$clave];
        }
    }

    if (($filtros['desde'] ?? '') !== '') {
        $condiciones[] = 'h.fecha_inicio >= :desde';
        $parametros['desde'] = $filtros['desde'] . ' 00:00:00';
    }
    if (($filtros['hasta'] ?? '') !== '') {
        $condiciones[] = 'h.fecha_inicio < DATE_ADD(:hasta, INTERVAL 1 DAY)';
        $parametros['hasta'] = $filtros['hasta'];
    }

    return [
        'where' => $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '',
        'parametros' => $parametros,
    ];
}
