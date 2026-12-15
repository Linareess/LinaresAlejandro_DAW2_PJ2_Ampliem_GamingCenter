<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

// Archivo o restauro un tipo de módulo. Al archivarlo, sus módulos salen de la operativa.
$volver = '../gestion_estructura_local.php#tipos';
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

    $consulta = $conexion->prepare('SELECT activo FROM tipos_modulo WHERE id_tipo_modulo = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    $tipo = $consulta->fetch();
    if (!$tipo) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }

    if ((int) $tipo['activo'] === 0) {
        $conexion->prepare('UPDATE tipos_modulo SET activo = 1 WHERE id_tipo_modulo = :id')->execute(['id' => $id]);
    } else {
        $bloqueo = bloqueoPorActividad($conexion, 'tipo_modulo', $id);
        if ($bloqueo !== null) {
            cancelarYRedirigir($conexion, $volver, $bloqueo);
        }
        $conexion->prepare('UPDATE tipos_modulo SET activo = 0 WHERE id_tipo_modulo = :id')->execute(['id' => $id]);
        $conexion->prepare('UPDATE modulos SET activo = 0 WHERE id_tipo_modulo = :id')->execute(['id' => $id]);
    }

    $conexion->commit();
    redirigir($volver, 'estado_actualizado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cambiar el estado de un tipo de módulo', $volver);
}
