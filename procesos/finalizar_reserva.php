<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Termino ANTES DE HORA una reserva que está en marcha (el grupo se ha ido): cierro su horario
// ahora y el módulo queda libre. Es como «liberar» una ocupación directa.
// Se puede pulsar desde Salas o desde Reservas; vuelvo a la misma página.
$volver = '../index/reservas.php';
if (($_POST['volver'] ?? '') === 'salas') {
    $volver = '../gamemasters/panel_gamemaster.php';
}
// Si se pulsa desde el calendario, vuelvo al mismo día que se estaba mirando.
if (($_POST['volver'] ?? '') === 'calendario') {
    $volver = '../index/calendario.php';
    $fechaVuelta = textoRecibido($_POST['fecha'] ?? '');
    if (fechaValida($fechaVuelta)) {
        $volver .= '?fecha=' . $fechaVuelta;
    }
}
$conexion = exigirAcceso('reservas_gestionar');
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
         WHERE id_reserva = :id AND cancelada_en IS NULL
           AND fecha_inicio <= NOW() AND fecha_fin > NOW()
         FOR UPDATE'
    );
    $consulta->execute(['id' => $id]);
    $reserva = $consulta->fetch();
    if (!$reserva) {
        cancelarYRedirigir($conexion, $volver, 'reserva_no_en_curso');
    }

    // La termina quien la hizo. Si la hizo el cliente online (sin gamemaster), cualquier gamemaster.
    if ($reserva['id_usuario'] !== null && (int) $reserva['id_usuario'] !== idUsuarioSesion()) {
        cancelarYRedirigir($conexion, $volver, 'no_es_responsable');
    }

    $conexion->prepare('UPDATE reservas SET fecha_fin = NOW() WHERE id_reserva = :id')->execute(['id' => $id]);

    $conexion->commit();
    redirigir($volver, 'reserva_terminada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al finalizar una reserva', $volver);
}
