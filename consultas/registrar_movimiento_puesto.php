<?php

// Deja constancia de cada cambio de un puesto (quién, cuándo, de dónde a dónde).
// Es una escritura, pero se guarda aquí porque la usan varios procesos del inventario.
function registrarMovimientoPuesto(
    PDO $conexion,
    int $idPuesto,
    string $tipo,
    ?int $idModuloOrigen,
    ?int $idModuloDestino,
    int $idUsuario
): void {
    $insertar = $conexion->prepare(
        'INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha)
         VALUES (:id_puesto, :tipo, :origen, :destino, :id_usuario, NOW())'
    );
    $insertar->execute([
        'id_puesto' => $idPuesto,
        'tipo' => $tipo,
        'origen' => $idModuloOrigen,
        'destino' => $idModuloDestino,
        'id_usuario' => $idUsuario,
    ]);
}
