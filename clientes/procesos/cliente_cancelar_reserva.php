<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// El cliente cancela una reserva suya que todavía no ha empezado.
// No la borro: queda en el historial como cancelada.
$volver = '../reservas.php';
$conexion = exigirClientePost($volver);

$idReserva = enteroPositivo($_POST['id_reserva'] ?? null);
if ($idReserva === null) {
    redirigir($volver, 'datos_invalidos');
}

// En el propio UPDATE compruebo que la reserva es SUYA y que no ha empezado;
// si no se cumple, no cambia ninguna fila y aviso de que no se puede cancelar.
try {
    $conexion->beginTransaction();
    $cancelar = $conexion->prepare(
    'UPDATE reservas SET cancelada_en = NOW()
     WHERE id_reserva = :id AND id_cliente = :id_cliente
       AND cancelada_en IS NULL AND fecha_inicio > NOW()'
);
    $cancelar->execute(['id' => $idReserva, 'id_cliente' => idClienteSesion()]);

    if ($cancelar->rowCount() !== 1) {
        cancelarYRedirigir($conexion, $volver, 'no_cancelable');
    }
    $conexion->commit();
    redirigir($volver, 'reserva_cancelada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cancelar una reserva del cliente', $volver);
}
