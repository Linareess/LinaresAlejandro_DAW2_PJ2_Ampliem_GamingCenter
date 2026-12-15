<?php

// Todos los puestos con el sitio donde están (módulo y sala, o almacén) y, si están en el almacén
// por un problema, los datos de su incidencia abierta.
// Para el módulo de cada puesto también calculo:
//   operativos_modulo = puestos que funcionan ahora en ese módulo
//   necesarios_modulo = puestos que necesita (jugadores de su partida o de su mayor reserva pendiente)
// Con eso sé si un puesto se puede quitar sin dejar a nadie sin sitio ('se_puede_quitar').
function obtenerPuestosInventario(PDO $conexion): array
{
    $puestos = $conexion->query(
        "SELECT p.id_puesto, p.codigo, p.estado, p.id_modulo,
                m.codigo AS modulo, s.id_sala, s.nombre AS sala, z.nombre AS zona,
                i.tipo AS incidencia_tipo, i.descripcion AS incidencia_descripcion,
                i.abierta_en AS incidencia_desde, ua.nombre AS incidencia_por,
                mo.codigo AS incidencia_modulo,
                (SELECT COUNT(*) FROM puestos_juego AS p2
                 WHERE p2.id_modulo = p.id_modulo AND p2.estado = 'operativo') AS operativos_modulo,
                GREATEST(
                    COALESCE((SELECT MAX(o.num_jugadores) FROM ocupaciones AS o
                              WHERE o.id_modulo = p.id_modulo AND o.fecha_fin IS NULL), 0),
                    COALESCE((SELECT MAX(r.num_jugadores) FROM reservas AS r
                              WHERE r.id_modulo = p.id_modulo AND r.cancelada_en IS NULL AND r.fecha_fin > NOW()), 0)
                ) AS necesarios_modulo
         FROM puestos_juego AS p
         LEFT JOIN modulos AS m ON m.id_modulo = p.id_modulo
         LEFT JOIN salas AS s ON s.id_sala = m.id_sala
         LEFT JOIN zonas AS z ON z.id_zona = s.id_zona
         LEFT JOIN incidencias_puesto AS i ON i.id_puesto = p.id_puesto AND i.cerrada_en IS NULL
         LEFT JOIN usuarios AS ua ON ua.id_usuario = i.id_usuario_abre
         LEFT JOIN modulos AS mo ON mo.id_modulo = i.id_modulo_origen
         ORDER BY p.id_modulo IS NOT NULL, z.nombre, s.nombre, m.codigo, p.codigo"
    )->fetchAll();

    foreach ($puestos as $i => $puesto) {
        $estaEnModulo = $puesto['id_modulo'] !== null;
        $funciona = $puesto['estado'] === 'operativo';
        $quedarian = (int) $puesto['operativos_modulo'] - 1;
        $puestos[$i]['se_puede_quitar'] = $estaEnModulo && $funciona && $quedarian >= (int) $puesto['necesarios_modulo'];
        // En el almacén: con incidencia abierta o listo para volver a colocarse.
        $puestos[$i]['en_incidencia'] = !$estaEnModulo && !$funciona;
    }

    return $puestos;
}
