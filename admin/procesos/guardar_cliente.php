<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// El admin crea o edita un cliente. Valido igual que el registro del portal.
$volver = '../../index/clientes.php';
$conexion = exigirAcceso('clientes_gestionar');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

// id = 0 -> crear; id > 0 -> editar.
$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$nombre = textoRecibido($_POST['nombre'] ?? '');
$apellido = textoRecibido($_POST['apellido'] ?? '');
$contacto = datosContactoValidos(textoRecibido($_POST['email'] ?? ''), textoRecibido($_POST['telefono'] ?? ''));
$contrasena = $_POST['password'] ?? '';
if (!is_string($contrasena)) {
    $contrasena = '';
}

// Contraseña: obligatoria al crear; al editar, si la dejo vacía no se cambia. De 8 a 72 caracteres.
if ($contrasena === '') {
    $contrasenaValida = $id > 0;
} else {
    $contrasenaValida = strlen($contrasena) >= 8 && strlen($contrasena) <= 72;
}

if (
    $id === false || $id < 0 || $contacto === null
    || !textoValido($nombre, 50) || !textoValido($apellido, 80)
    || !$contrasenaValida
) {
    redirigir($volver, 'datos_invalidos');
}

$datos = [
    'nombre' => $nombre,
    'apellido' => $apellido,
    'email' => $contacto['email'],
    'telefono' => $contacto['telefono'],
];

try {
    $conexion->beginTransaction();

    if ($id > 0) {
        $existe = $conexion->prepare('SELECT id_cliente FROM clientes WHERE id_cliente = :id FOR UPDATE');
        $existe->execute(['id' => $id]);
        if (!$existe->fetch()) {
            cancelarYRedirigir($conexion, $volver, 'no_encontrado');
        }

        $sql = 'UPDATE clientes SET nombre = :nombre, apellido = :apellido, email = :email, telefono = :telefono';
        if ($contrasena !== '') {
            $sql .= ', password = :password';
            $datos['password'] = password_hash($contrasena, PASSWORD_DEFAULT);
        }
        $datos['id'] = $id;
        $conexion->prepare($sql . ' WHERE id_cliente = :id')->execute($datos);
    } else {
        $datos['password'] = password_hash($contrasena, PASSWORD_DEFAULT);
        $conexion->prepare(
            'INSERT INTO clientes (email, telefono, password, nombre, apellido)
             VALUES (:email, :telefono, :password, :nombre, :apellido)'
        )->execute($datos);
    }

    $conexion->commit();
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    // 23000: el correo o el teléfono ya lo tiene otro cliente (son únicos en la base de datos).
    if ($error->getCode() === '23000') {
        cancelarYRedirigir($conexion, $volver, 'ya_registrado');
    }
    errorBaseDatos($conexion, $error, 'Error al guardar un cliente', $volver);
}
