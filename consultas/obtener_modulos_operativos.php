<?php

require_once __DIR__ . '/../config/ajustes.php';

// Devuelvo todos los módulos activos con su estado en un momento concreto ($momento).
// - capacidad: puestos que FUNCIONAN ahora en el módulo (la capacidad real).
// - ocupación directa que cubre el momento (o.*)
// - reserva que cubre el momento (r.*): una reserva dentro de su horario cuenta como ocupación.
// - proxima_reserva: inicio de la siguiente reserva en las próximas HORAS_AVISO_RESERVA horas.
// Con ATTR_EMULATE_PREPARES = false no se puede repetir un parámetro con nombre,
// por eso paso el mismo momento como :m1, :m2, ...
function obtenerModulosOperativos(PDO $conexion, string $momento): array
{
    $consulta = $conexion->prepare(
        "SELECT s.id_sala, s.nombre AS sala, s.id_zona, z.nombre AS zona,
                m.id_modulo, m.codigo,
                tm.nombre AS tipo_modulo, tm.capacidad AS capacidad_nominal,
                (SELECT COUNT(*) FROM puestos_juego AS p
                 WHERE p.id_modulo = m.id_modulo AND p.estado = 'operativo') AS capacidad,
                o.id_ocupacion, o.num_jugadores, o.fecha_inicio, o.fecha_fin,
                o.id_usuario AS responsable_id,
                o.nombre_usuario_snapshot AS responsable_nombre,
                o.apellido_usuario_snapshot AS responsable_apellido,
                r.id_reserva, r.id_usuario AS reserva_usuario_id,
                r.num_jugadores AS reserva_jugadores,
                r.fecha_inicio AS reserva_inicio, r.fecha_fin AS reserva_fin,
                r.nombre_usuario_snapshot AS reserva_nombre,
                r.apellido_usuario_snapshot AS reserva_apellido,
                cr.nombre AS reserva_cliente,
                co.nombre AS ocupacion_cliente,
                (SELECT MIN(rp.fecha_inicio) FROM reservas AS rp
                 WHERE rp.id_modulo = m.id_modulo AND rp.cancelada_en IS NULL
                   AND rp.fecha_inicio > :m1
                   AND rp.fecha_inicio <= DATE_ADD(:m2, INTERVAL :horas HOUR)) AS proxima_reserva
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         LEFT JOIN ocupaciones AS o ON o.id_modulo = m.id_modulo
              AND o.fecha_inicio <= :m3 AND (o.fecha_fin IS NULL OR o.fecha_fin > :m4)
         LEFT JOIN reservas AS r ON r.id_modulo = m.id_modulo AND r.cancelada_en IS NULL
              AND r.fecha_inicio <= :m5 AND r.fecha_fin > :m6
         LEFT JOIN clientes AS cr ON cr.id_cliente = r.id_cliente
         LEFT JOIN clientes AS co ON co.id_cliente = o.id_cliente
         WHERE m.activo = 1
         ORDER BY s.id_zona, s.id_sala, m.codigo"
    );
    $consulta->execute([
        'm1' => $momento, 'm2' => $momento, 'm3' => $momento,
        'm4' => $momento, 'm5' => $momento, 'm6' => $momento,
        'horas' => HORAS_AVISO_RESERVA,
    ]);
    $modulos = $consulta->fetchAll();

    // El estado lo decido aquí, en un único sitio, para que todas las páginas digan lo mismo:
    //   ocupado   = hay un grupo jugando (ocupación directa) o una reserva dentro de su horario
    //   reservado = tiene una reserva que empieza en las próximas horas
    //   libre     = en cualquier otro caso
    foreach ($modulos as $i => $modulo) {
        if ($modulo['id_ocupacion'] !== null || $modulo['id_reserva'] !== null) {
            $modulos[$i]['estado'] = 'ocupado';
        } elseif ($modulo['proxima_reserva'] !== null) {
            $modulos[$i]['estado'] = 'reservado';
        } else {
            $modulos[$i]['estado'] = 'libre';
        }
    }

    return $modulos;
}
