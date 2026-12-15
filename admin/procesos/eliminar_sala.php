<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../config/imagenes.php';
require_once __DIR__ . '/../../consultas/eliminar_modulos_definitivamente.php';

// Elimino para siempre una sala archivada, con sus módulos y su historial.
// Sus puestos de juego vuelven al almacén (no pierdo inventario).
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

    $consulta = $conexion->prepare('SELECT activo, imagen FROM salas WHERE id_sala = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    $elemento = $consulta->fetch();
    if (!$elemento) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }
    // Solo dejo eliminar lo que ya está archivado: así hay dos pasos y se evitan errores.
    if ((int) $elemento['activo'] !== 0) {
        cancelarYRedirigir($conexion, $volver, 'recurso_no_archivado');
    }

    // Guardo el nombre de la imagen para borrar también el fichero del disco, pero después del commit.
    $imagen = $elemento['imagen'];

    eliminarModulosDefinitivamente($conexion, 'sala', $id);
    $conexion->prepare('DELETE FROM salas WHERE id_sala = :id')->execute(['id' => $id]);

    $conexion->commit();
    borrarImagenSala($imagen);
    redirigir($volver, 'sala_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar definitivamente una sala', $volver);
}
