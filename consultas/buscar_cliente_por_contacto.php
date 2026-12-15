<?php

// Busca un cliente registrado por su email o su teléfono (lo que escriba el gamemaster).
// Devuelve el id del cliente o null si no existe.
function buscarClientePorContacto(PDO $conexion, string $contacto): ?int
{
    if (strpos($contacto, '@') !== false) {
        $consulta = $conexion->prepare('SELECT id_cliente FROM clientes WHERE email = ?');
        $consulta->execute([strtolower($contacto)]);
    } else {
        // El teléfono se guarda sin espacios ni guiones.
        $consulta = $conexion->prepare('SELECT id_cliente FROM clientes WHERE telefono = ?');
        $consulta->execute([str_replace([' ', '-'], '', $contacto)]);
    }

    $idCliente = $consulta->fetchColumn();
    if ($idCliente === false) {
        return null;
    }

    return (int) $idCliente;
}
