<?php

// Borro para siempre los módulos de un módulo, una sala o una zona, junto con su historial
// (ocupaciones y reservas). Los puestos NO se borran: la clave foránea de puestos_juego tiene
// ON DELETE SET NULL, así que vuelven solos al almacén.
// Se llama dentro de una transacción. La columna sale de esta lista fija, nunca del usuario.
function eliminarModulosDefinitivamente(PDO $conexion, string $ambito, int $id): void
{
    $columnas = ['modulo' => 'm.id_modulo', 'sala' => 'm.id_sala', 'zona' => 's.id_zona'];
    $columna = $columnas[$ambito];
    $union = "INNER JOIN modulos AS m ON m.id_modulo = t.id_modulo
              INNER JOIN salas AS s ON s.id_sala = m.id_sala
              WHERE {$columna} = :id";

    $conexion->prepare("DELETE t FROM ocupaciones AS t {$union}")->execute(['id' => $id]);
    $conexion->prepare("DELETE t FROM reservas AS t {$union}")->execute(['id' => $id]);
    $conexion->prepare(
        "DELETE m FROM modulos AS m INNER JOIN salas AS s ON s.id_sala = m.id_sala WHERE {$columna} = :id"
    )->execute(['id' => $id]);
}
