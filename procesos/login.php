<?php

require_once __DIR__ . '/../config/autorizacion.php';

iniciarSesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirLogin();
}

$username = textoRecibido($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if (!is_string($password)) {
    $password = '';
}

// Guardo el usuario escrito para volver a ponerlo en el formulario si hay un error
// (la contraseña nunca se guarda).
$_SESSION['login_usuario'] = mb_substr($username, 0, 30, 'UTF-8');

// La validación la hago aquí, en el servidor: el formulario no valida nada en el navegador.
if ($username === '' || $password === '') {
    redirigirLogin('campos_vacios');
}
// Si es demasiado largo doy el mismo mensaje que con unas credenciales incorrectas, para no dar pistas.
if (strlen($username) > 50 || strlen($password) > 100) {
    redirigirLogin('credenciales');
}

$conexion = obtenerConexion();
$consulta = $conexion->prepare(
    'SELECT u.id_usuario, u.username, u.password, u.nombre, u.apellido, r.nombre AS rol
     FROM usuarios AS u
     INNER JOIN roles AS r ON r.id_rol = u.id_rol
     WHERE u.username = :username'
);
$consulta->execute(['username' => $username]);
$usuario = $consulta->fetch();

if (!$usuario || !password_verify($password, $usuario['password'])) {
    redirigirLogin('credenciales');
}

if (!isset(INICIO_POR_ROL[$usuario['rol']])) {
    redirigirLogin('rol');
}

// Nuevo id de sesión al autenticarse: evita que alguien reutilice uno anterior (fijación de sesión).
unset($_SESSION['login_usuario']);
session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id_usuario' => (int) $usuario['id_usuario'],
    'username' => $usuario['username'],
    'nombre' => $usuario['nombre'],
    'apellido' => $usuario['apellido'],
    'rol' => $usuario['rol'],
];

header('Location: ' . rutaAplicacion(paginaInicioRol($usuario['rol'])));
exit;
