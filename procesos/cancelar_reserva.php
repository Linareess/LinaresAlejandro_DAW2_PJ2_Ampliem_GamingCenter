<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Cancelo una reserva PENDIENTE (todavía no ha empezado).
// No la borro: queda en el historial como cancelada.
$volver = '../index/reservas.php';
// Si se pulsa desde el calendario, vuelvo al mismo día que se estaba mirando.
if (($_POST['volver'] ?? '') === 'calendario') {
    $volver = '../index/calendario.php';
    $fechaVuelta = textoRecibido($_POST['fecha'] ?? '');
    if (fechaValida($fechaVuelta)) {
        $volver .= '?fecha=' . $fechaVuelta;
    }
}
$conexion = exigirAcceso('reservas_cancelar');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}
$id = enteroPositivo($_POST['id_reserva'] ?? null);
if ($id === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare(
        'SELECT id_usuario FROM reservas
         WHERE id_reserva = :id AND cancelada_en IS NULL AND fecha_inicio > NOW()
         FOR UPDATE'
    );
    $consulta->execute(['id' => $id]);
    $reserva = $consulta->fetch();
    if (!$reserva) {
        cancelarYRedirigir($conexion, $volver, 'reserva_no_cancelable');
    }

    // El gamemaster cancela las suyas y las online (sin gamemaster); el admin puede cancelar cualquiera.
    $esSuya = (int) $reserva['id_usuario'] === idUsuarioSesion();
    $esOnline = $reserva['id_usuario'] === null;
    if (rolUsuarioSesion() !== 'admin' && !$esSuya && !$esOnline) {
        cancelarYRedirigir($conexion, $volver, 'no_es_responsable');
    }

    $conexion->prepare('UPDATE reservas SET cancelada_en = NOW() WHERE id_reserva = :id')->execute(['id' => $id]);

    $conexion->commit();
    redirigir($volver, 'reserva_cancelada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cancelar una reserva', $volver);
}
