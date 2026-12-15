<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

// Archivo o restauro un módulo según el estado que tenga ahora.
// Archivar no borra nada: solo lo oculta del panel, por eso se puede deshacer.
$volver = '../gestion_estructura_local.php#modulos';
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

    $consulta = $conexion->prepare('SELECT activo FROM modulos WHERE id_modulo = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    $modulo = $consulta->fetch();
    if (!$modulo) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }

    if ((int) $modulo['activo'] === 0) {
        // Solo lo restauro si su sala, su zona y su tipo no están archivados;
        // si no, reaparecería un módulo dentro de algo que no se ve.
        $actualizar = $conexion->prepare(
            'UPDATE modulos AS m
             INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
             INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
             INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
             SET m.activo = 1 WHERE m.id_modulo = :id'
        );
        $actualizar->execute(['id' => $id]);
        if ($actualizar->rowCount() !== 1) {
            cancelarYRedirigir($conexion, $volver, 'destino_no_disponible');
        }
    } else {
        $bloqueo = bloqueoPorActividad($conexion, 'modulo', $id);
        if ($bloqueo !== null) {
            cancelarYRedirigir($conexion, $volver, $bloqueo);
        }
        $conexion->prepare('UPDATE modulos SET activo = 0 WHERE id_modulo = :id')->execute(['id' => $id]);
    }

    $conexion->commit();
    redirigir($volver, 'estado_actualizado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cambiar el estado de un módulo', $volver);
}
