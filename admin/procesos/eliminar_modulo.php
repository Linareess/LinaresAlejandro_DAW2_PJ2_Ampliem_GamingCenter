<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/eliminar_modulos_definitivamente.php';

// Elimino para siempre un módulo archivado, con su historial.
// Sus puestos de juego NO se borran: vuelven al almacén (ON DELETE SET NULL).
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
    $elemento = $consulta->fetch();
    if (!$elemento) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }
    // Solo dejo eliminar lo que ya está archivado: así hay dos pasos y se evitan errores.
    if ((int) $elemento['activo'] !== 0) {
        cancelarYRedirigir($conexion, $volver, 'recurso_no_archivado');
    }


    eliminarModulosDefinitivamente($conexion, 'modulo', $id);

    $conexion->commit();
    redirigir($volver, 'modulo_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar definitivamente un módulo', $volver);
}
