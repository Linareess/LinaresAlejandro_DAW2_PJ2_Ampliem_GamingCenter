<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

// Archivo o restauro una sala. Al archivarla también archivo sus módulos.
$volver = '../gestion_estructura_local.php#salas';
$conexion = exigirAcceso('estructura');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}
$id = enteroPositivo($_POST['id'] ?? null);
if ($id === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare('SELECT activo FROM salas WHERE id_sala = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    $sala = $consulta->fetch();
    if (!$sala) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }

    if ((int) $sala['activo'] === 0) {
        // Una sala solo se restaura si su zona sigue activa.
        $actualizar = $conexion->prepare(
            'UPDATE salas AS s INNER JOIN zonas AS z ON z.id_zona = s.id_zona
             SET s.activo = 1 WHERE s.id_sala = :id AND z.activo = 1'
        );
        $actualizar->execute(['id' => $id]);
        if ($actualizar->rowCount() !== 1) {
            cancelarYRedirigir($conexion, $volver, 'zona_no_disponible');
        }
    } else {
        $bloqueo = bloqueoPorActividad($conexion, 'sala', $id);
        if ($bloqueo !== null) {
            cancelarYRedirigir($conexion, $volver, $bloqueo);
        }
        $conexion->prepare('UPDATE salas SET activo = 0 WHERE id_sala = :id')->execute(['id' => $id]);
        $conexion->prepare('UPDATE modulos SET activo = 0 WHERE id_sala = :id')->execute(['id' => $id]);
    }

    $conexion->commit();
    redirigir($volver, 'estado_actualizado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cambiar el estado de una sala', $volver);
}
