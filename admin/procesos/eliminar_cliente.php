<?php

require_once __DIR__ . '/../../config/autorizacion.php';

// El admin elimina un cliente, igual que cuando él mismo se da de baja en el portal:
// - Sus reservas que aún no han empezado se cancelan, para que esos módulos queden libres.
// - Las pasadas y las que estén en curso se conservan sin datos personales
//   (id_cliente es ON DELETE SET NULL, así que queda a NULL al borrar).
$volver = '../../index/clientes.php';
$conexion = exigirAcceso('clientes_gestionar');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$id = enteroPositivo($_POST['id'] ?? null);
if ($id === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare('SELECT id_cliente FROM clientes WHERE id_cliente = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    if (!$consulta->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }

    $cancelar = $conexion->prepare(
        'UPDATE reservas SET cancelada_en = NOW()
         WHERE id_cliente = :id AND cancelada_en IS NULL AND fecha_inicio > NOW()'
    );
    $cancelar->execute(['id' => $id]);

    $conexion->prepare('DELETE FROM clientes WHERE id_cliente = :id')->execute(['id' => $id]);

    $conexion->commit();
    redirigir($volver, 'cliente_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar un cliente', $volver);
}
