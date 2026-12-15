<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// El cliente cambia sus datos personales (nombre, correo y teléfono).
$volver = '../perfil.php';
$conexion = exigirClientePost($volver);

$nombre = textoRecibido($_POST['nombre'] ?? '');
$apellido = textoRecibido($_POST['apellido'] ?? '');
$contacto = datosContactoValidos(textoRecibido($_POST['email'] ?? ''), textoRecibido($_POST['telefono'] ?? ''));
if (!textoValido($nombre, 50) || !textoValido($apellido, 80) || $contacto === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();
    $actualizar = $conexion->prepare(
        'UPDATE clientes SET nombre = :nombre, apellido = :apellido, email = :email, telefono = :telefono
         WHERE id_cliente = :id'
    );
    $actualizar->execute([
        'nombre' => $nombre,
        'apellido' => $apellido,
        'email' => $contacto['email'],
        'telefono' => $contacto['telefono'],
        'id' => idClienteSesion(),
    ]);
    $conexion->commit();
    $_SESSION['cliente']['nombre'] = $nombre;
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        cancelarYRedirigir($conexion, $volver, 'ya_registrado');
    }
    errorBaseDatos($conexion, $error, 'Error al guardar el perfil de un cliente', $volver);
}
