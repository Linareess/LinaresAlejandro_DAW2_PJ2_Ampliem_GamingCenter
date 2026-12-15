<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

// Archivo o restauro una zona entera.
$volver = '../gestion_estructura_local.php#zonas';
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

    $consulta = $conexion->prepare('SELECT activo FROM zonas WHERE id_zona = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    $zona = $consulta->fetch();
    if (!$zona) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }

    if ((int) $zona['activo'] === 0) {
        // Al restaurar una zona, sus salas y módulos se restauran uno a uno (así el admin elige qué vuelve).
        $conexion->prepare('UPDATE zonas SET activo = 1 WHERE id_zona = :id')->execute(['id' => $id]);
    } else {
        $bloqueo = bloqueoPorActividad($conexion, 'zona', $id);
        if ($bloqueo !== null) {
            cancelarYRedirigir($conexion, $volver, $bloqueo);
        }
        // Al archivar una zona lo hago en cascada: la zona, sus salas y sus módulos.
        $conexion->prepare('UPDATE zonas SET activo = 0 WHERE id_zona = :id')->execute(['id' => $id]);
        $conexion->prepare('UPDATE salas SET activo = 0 WHERE id_zona = :id')->execute(['id' => $id]);
        $conexion->prepare(
            'UPDATE modulos AS m INNER JOIN salas AS s ON s.id_sala = m.id_sala
             SET m.activo = 0 WHERE s.id_zona = :id'
        )->execute(['id' => $id]);
    }

    $conexion->commit();
    redirigir($volver, 'estado_actualizado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cambiar el estado de una zona', $volver);
}
