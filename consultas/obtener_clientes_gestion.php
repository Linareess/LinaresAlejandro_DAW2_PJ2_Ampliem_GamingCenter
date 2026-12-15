<?php

// Todos los clientes con cuántas reservas tienen. Los filtros se aplican en la página (sin recargar).
// La contraseña no se lee nunca: ni el personal ni la administración necesitan verla.
function obtenerClientesGestion(PDO $conexion): array
{
    return $conexion->query(
        "SELECT c.id_cliente, c.nombre, c.apellido, c.email, c.telefono, c.creado_en,
                (SELECT COUNT(*) FROM reservas AS r
                 WHERE r.id_cliente = c.id_cliente AND r.cancelada_en IS NULL AND r.fecha_fin > NOW()) AS reservas_vigentes,
                (SELECT COUNT(*) FROM reservas AS r WHERE r.id_cliente = c.id_cliente) AS reservas_total
         FROM clientes AS c
         ORDER BY c.apellido, c.nombre"
    )->fetchAll();
}
