<?php

require_once __DIR__ . '/../../config/autorizacion.php';

$volver = '../panel_gamemaster.php';
$conexion = exigirAcceso('salas');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$idOcupacion = enteroPositivo($_POST['id_ocupacion'] ?? null);
if ($idOcupacion === null) {
    redirigir($volver, 'ocupacion_cerrada');
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare(
        'SELECT id_usuario FROM ocupaciones
         WHERE id_ocupacion = :id AND fecha_fin IS NULL
         FOR UPDATE'
    );
    $consulta->execute(['id' => $idOcupacion]);
    $ocupacion = $consulta->fetch();

    if (!$ocupacion) {
        cancelarYRedirigir($conexion, $volver, 'ocupacion_cerrada');
    }
    // Solo quien abrió la ocupación puede cerrarla.
    if ((int) $ocupacion['id_usuario'] !== idUsuarioSesion()) {
        cancelarYRedirigir($conexion, $volver, 'no_es_responsable');
    }

    // No borro nada: al poner la hora de salida cierro el registro y queda en el historial.
    $actualizar = $conexion->prepare('UPDATE ocupaciones SET fecha_fin = NOW() WHERE id_ocupacion = :id');
    $actualizar->execute(['id' => $idOcupacion]);

    $conexion->commit();
    redirigir($volver, 'liberacion_ok');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al liberar un módulo', $volver);
}
