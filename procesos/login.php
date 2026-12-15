<?php

require_once __DIR__ . '/../config/autorizacion.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index/login.php');
    exit;
}

$username = textoRecibido($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if (!is_string($password)) {
    $password = '';
}


$_SESSION['login_usuario'] = mb_substr($username, 0, 30, 'UTF-8');


if ($username === '' || $password === '') {
    header('Location: ../index/login.php?error=campos_vacios');
    exit;
}

if (strlen($username) > 50 || strlen($password) > 100) {
    header('Location: ../index/login.php?error=credenciales');
    exit;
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
    header('Location: ../index/login.php?error=credenciales');
    exit;
}

if (!isset(INICIO_POR_ROL[$usuario['rol']])) {
    header('Location: ../index/login.php?error=rol');
    exit;
}


unset($_SESSION['login_usuario']);
session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id_usuario' => (int) $usuario['id_usuario'],
    'username' => $usuario['username'],
    'nombre' => $usuario['nombre'],
    'apellido' => $usuario['apellido'],
    'rol' => $usuario['rol'],
];

// Cada rol tiene su página de inicio (tabla INICIO_POR_ROL en config/autorizacion.php).
header('Location: ../' . INICIO_POR_ROL[$usuario['rol']]);
exit;
