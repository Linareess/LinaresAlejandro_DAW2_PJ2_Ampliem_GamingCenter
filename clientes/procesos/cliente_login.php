<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// Inicio de sesión del cliente. Es independiente del acceso del personal.
iniciarSesion();
$volver = '../login.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$email = strtolower(textoRecibido($_POST['email'] ?? ''));
$contrasena = $_POST['password'] ?? '';
if (!is_string($contrasena)) {
    $contrasena = '';
}

// Guardo el correo escrito para volver a ponerlo si hay un error (la contraseña nunca se guarda).
$_SESSION['login_email'] = mb_substr($email, 0, 120, 'UTF-8');

// La validación la hago aquí, en el servidor: el formulario no valida nada en el navegador.
if ($email === '' || $contrasena === '') {
    redirigir($volver, 'campos_vacios');
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    redirigir($volver, 'email_invalido');
}
if (strlen($email) > 120 || strlen($contrasena) > 100) {
    redirigir($volver, 'credenciales');
}

$conexion = obtenerConexion();
$consulta = $conexion->prepare('SELECT id_cliente, nombre, password FROM clientes WHERE email = ?');
$consulta->execute([$email]);
$cliente = $consulta->fetch();

// Mismo mensaje si el correo no existe o si la contraseña está mal, para no dar pistas.
if (!$cliente || !password_verify($contrasena, $cliente['password'])) {
    redirigir($volver, 'credenciales');
}

unset($_SESSION['login_email']);
iniciarSesionCliente($cliente);
redirigir('../index.php');
