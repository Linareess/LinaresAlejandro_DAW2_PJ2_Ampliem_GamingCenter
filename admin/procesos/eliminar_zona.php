<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../config/imagenes.php';
require_once __DIR__ . '/../../consultas/eliminar_modulos_definitivamente.php';

// Elimino para siempre una zona archivada, con sus salas, módulos y su historial.
// Sus puestos de juego vuelven al almacén (no pierdo inventario).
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
    $elemento = $consulta->fetch();
    if (!$elemento) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }
    // Solo dejo eliminar lo que ya está archivado: así hay dos pasos y se evitan errores.
    if ((int) $elemento['activo'] !== 0) {
        cancelarYRedirigir($conexion, $volver, 'recurso_no_archivado');
    }

    // Guardo los nombres de las imágenes de sus salas para borrarlas del disco después del commit.
    $imagenes = $conexion->prepare('SELECT imagen FROM salas WHERE id_zona = :id');
    $imagenes->execute(['id' => $id]);
    $imagenesBorrar = $imagenes->fetchAll(PDO::FETCH_COLUMN);

    eliminarModulosDefinitivamente($conexion, 'zona', $id);
    $conexion->prepare('DELETE FROM salas WHERE id_zona = :id')->execute(['id' => $id]);
    $conexion->prepare('DELETE FROM zonas WHERE id_zona = :id')->execute(['id' => $id]);

    $conexion->commit();
    foreach ($imagenesBorrar as $imagen) {
        borrarImagenSala($imagen);
    }
    redirigir($volver, 'zona_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar definitivamente una zona', $volver);
}
