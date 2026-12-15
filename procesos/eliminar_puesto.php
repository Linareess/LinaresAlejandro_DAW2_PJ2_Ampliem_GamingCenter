<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Doy de baja un puesto para siempre (por ejemplo, uno que no tiene arreglo).
// Solo si está en el almacén: uno que está en un módulo primero hay que llevarlo al almacén.
$volver = '../index/inventario_puestos.php';
$conexion = exigirAcceso('gestionar_almacen');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}
$id = enteroPositivo($_POST['id_puesto'] ?? null);
if ($id === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();
    // movimientos_puesto e incidencias_puesto tienen ON DELETE CASCADE: su historial se borra con el puesto.
    $borrar = $conexion->prepare('DELETE FROM puestos_juego WHERE id_puesto = :id AND id_modulo IS NULL');
    $borrar->execute(['id' => $id]);
    if ($borrar->rowCount() !== 1) {
        cancelarYRedirigir($conexion, $volver, 'puesto_no_en_almacen');
    }
    $conexion->commit();
    redirigir($volver, 'puesto_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar un puesto', $volver);
}
