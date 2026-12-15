<?php

// Últimas incidencias del almacén (abiertas y cerradas), de la más reciente a la más antigua.
function obtenerIncidenciasRecientes(PDO $conexion, int $limite): array
{
    $consulta = $conexion->prepare(
        'SELECT i.tipo, i.descripcion, i.abierta_en, i.cerrada_en, i.nota_cierre,
                p.codigo AS puesto, mo.codigo AS modulo,
                ua.nombre AS abre, uc.nombre AS cierra
         FROM incidencias_puesto AS i
         INNER JOIN puestos_juego AS p ON p.id_puesto = i.id_puesto
         LEFT JOIN modulos AS mo ON mo.id_modulo = i.id_modulo_origen
         LEFT JOIN usuarios AS ua ON ua.id_usuario = i.id_usuario_abre
         LEFT JOIN usuarios AS uc ON uc.id_usuario = i.id_usuario_cierra
         ORDER BY i.abierta_en DESC, i.id_incidencia DESC
         LIMIT :limite'
    );
    $consulta->bindValue(':limite', $limite, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}
