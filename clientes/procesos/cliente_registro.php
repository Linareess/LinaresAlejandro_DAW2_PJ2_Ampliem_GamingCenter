<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// Alta de un cliente nuevo desde el portal. Si sale bien, entra directamente.
iniciarSesion();
$volver = '../registro.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$nombre = textoRecibido($_POST['nombre'] ?? '');
$apellido = textoRecibido($_POST['apellido'] ?? '');
$contacto = datosContactoValidos(textoRecibido($_POST['email'] ?? ''), textoRecibido($_POST['telefono'] ?? ''));
$contrasena = $_POST['password'] ?? '';
$repetida = $_POST['password_repetir'] ?? '';
if (!is_string($contrasena) || !is_string($repetida)) {
    redirigir($volver, 'datos_invalidos');
}

if (!textoValido($nombre, 50) || !textoValido($apellido, 80) || $contacto === null) {
    redirigir($volver, 'datos_invalidos');
}
// La contraseña tiene de 8 a 72 caracteres (password_hash ignora lo que pase de 72) y se escribe dos veces.
if (strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    redirigir($volver, 'contrasena_corta');
}
if ($contrasena !== $repetida) {
    redirigir($volver, 'contrasenas_distintas');
}

$conexion = obtenerConexion();
try {
    $conexion->beginTransaction();
    $insertar = $conexion->prepare(
        'INSERT INTO clientes (email, telefono, password, nombre, apellido)
         VALUES (:email, :telefono, :password, :nombre, :apellido)'
    );
    $insertar->execute([
        'email' => $contacto['email'],
        'telefono' => $contacto['telefono'],
        'password' => password_hash($contrasena, PASSWORD_DEFAULT),
        'nombre' => $nombre,
        'apellido' => $apellido,
    ]);
    $idCliente = $conexion->lastInsertId();
    $conexion->commit();
    iniciarSesionCliente(['id_cliente' => $idCliente, 'nombre' => $nombre]);
    redirigir('../index.php', 'bienvenida');
} catch (PDOException $error) {
    // 23000: ya existe una cuenta con ese correo o teléfono (son únicos en la base de datos).
    if ($error->getCode() === '23000') {
        cancelarYRedirigir($conexion, $volver, 'ya_registrado');
    }
    errorBaseDatos($conexion, $error, 'Error al registrar un cliente', $volver);
}
