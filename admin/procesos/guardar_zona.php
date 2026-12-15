<?php

require_once __DIR__ . '/../../config/autorizacion.php';

$volver = '../gestion_estructura_local.php#zonas';
$conexion = exigirAcceso('estructura');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

// id = 0 -> crear; id > 0 -> editar.
$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$nombre = textoRecibido($_POST['nombre'] ?? '');
if ($id === false || $id < 0 || !textoValido($nombre, 50)) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();
    if ($id > 0) {
        $consulta = $conexion->prepare('UPDATE zonas SET nombre = :nombre WHERE id_zona = :id');
        $consulta->execute(['nombre' => $nombre, 'id' => $id]);
    } else {
        $consulta = $conexion->prepare('INSERT INTO zonas (nombre) VALUES (:nombre)');
        $consulta->execute(['nombre' => $nombre]);
    }
    $conexion->commit();
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al guardar una zona', $volver);
}
