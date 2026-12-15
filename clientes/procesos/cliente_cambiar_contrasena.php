<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// Cambio de contraseña del cliente. Le pido la actual para comprobar que es él quien la cambia.
$volver = '../perfil.php';
$conexion = exigirClientePost($volver);

$actual = $_POST['password_actual'] ?? '';
$nueva = $_POST['password'] ?? '';
$repetida = $_POST['password_repetir'] ?? '';
if (!is_string($actual) || !is_string($nueva) || !is_string($repetida)) {
    redirigir($volver, 'datos_invalidos');
}
if (strlen($nueva) < 8 || strlen($nueva) > 72) {
    redirigir($volver, 'contrasena_corta');
}
if ($nueva !== $repetida) {
    redirigir($volver, 'contrasenas_distintas');
}

try {
    $conexion->beginTransaction();

    // FOR UPDATE: si cambian la contraseña desde dos pestañas a la vez, la segunda espera a la primera.
    $consulta = $conexion->prepare('SELECT password FROM clientes WHERE id_cliente = ? FOR UPDATE');
    $consulta->execute([idClienteSesion()]);
    if (!password_verify($actual, (string) $consulta->fetchColumn())) {
        cancelarYRedirigir($conexion, $volver, 'contrasena_actual_mal');
    }

    $actualizar = $conexion->prepare('UPDATE clientes SET password = :password WHERE id_cliente = :id');
    $actualizar->execute(['password' => password_hash($nueva, PASSWORD_DEFAULT), 'id' => idClienteSesion()]);

    $conexion->commit();
    redirigir($volver, 'contrasena_cambiada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cambiar la contraseña de un cliente', $volver);
}
