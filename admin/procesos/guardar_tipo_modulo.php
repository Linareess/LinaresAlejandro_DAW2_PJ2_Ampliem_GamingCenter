<?php

require_once __DIR__ . '/../../config/autorizacion.php';

$volver = '../gestion_estructura_local.php#tipos';
$conexion = exigirAcceso('estructura');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$nombre = textoRecibido($_POST['nombre'] ?? '');
$capacidad = filter_var($_POST['capacidad'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id < 0 || !textoValido($nombre, 40) || $capacidad === false || $capacidad < 1 || $capacidad > 255) {
    redirigir($volver, 'datos_invalidos');
}

// Las plazas del tipo son las NORMALES (de catálogo). Ya no crean ni borran puestos:
// los puestos son inventario real y el admin los coloca desde el almacén.
try {
    $conexion->beginTransaction();
    if ($id > 0) {
        $consulta = $conexion->prepare('UPDATE tipos_modulo SET nombre = :nombre, capacidad = :capacidad WHERE id_tipo_modulo = :id');
        $consulta->execute(['nombre' => $nombre, 'capacidad' => $capacidad, 'id' => $id]);
    } else {
        $consulta = $conexion->prepare('INSERT INTO tipos_modulo (nombre, capacidad) VALUES (:nombre, :capacidad)');
        $consulta->execute(['nombre' => $nombre, 'capacidad' => $capacidad]);
    }
    $conexion->commit();
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al guardar un tipo de módulo', $volver);
}
