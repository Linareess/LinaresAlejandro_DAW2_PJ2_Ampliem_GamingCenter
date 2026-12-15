<?php

require_once __DIR__ . '/utilidades.php';

function iniciarSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function usuarioTieneSesion(): bool
{
    return isset($_SESSION['usuario']['id_usuario'], $_SESSION['usuario']['rol']);
}

function idUsuarioSesion(): int
{
    if (!isset($_SESSION['usuario']['id_usuario'])) {
        return 0;
    }

    return (int) $_SESSION['usuario']['id_usuario'];
}

function rolUsuarioSesion(): string
{
    if (!isset($_SESSION['usuario']['rol'])) {
        return '';
    }

    return (string) $_SESSION['usuario']['rol'];
}

// rutaAplicacion() calcula la raíz de la aplicación aunque la llamada venga de una página
// o de un proceso, de cualquier carpeta (admin/, gamemasters/, index/, procesos/...).
function redirigirLogin(string $error = ''): void
{
    $ruta = rutaAplicacion('index/login.php');
    if ($error !== '') {
        $ruta .= '?error=' . $error;
    }
    header('Location: ' . $ruta);
    exit;
}

function cerrarSesion(): void
{
    $_SESSION = [];
    session_unset();
    session_destroy();
}

// La cuenta se ha eliminado mientras la persona tenía la sesión abierta.
function cerrarSesionPorCuentaBorrada(): void
{
    cerrarSesion();
    redirigirLogin('cuenta_borrada');
}
