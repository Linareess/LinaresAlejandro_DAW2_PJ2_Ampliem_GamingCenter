<?php

// Sesión de los CLIENTES (portal). Va separada de la del personal:
//   - el personal se guarda en $_SESSION['usuario']
//   - el cliente se guarda en $_SESSION['cliente']
// Así un cliente nunca puede entrar en las páginas del personal (esas miran 'usuario').

require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/ajustes.php';
require_once __DIR__ . '/utilidades.php';
require_once __DIR__ . '/autorizacion.php';   // por el manejador de errores común

function clienteTieneSesion(): bool
{
    return isset($_SESSION['cliente']['id_cliente']);
}

function idClienteSesion(): int
{
    if (!isset($_SESSION['cliente']['id_cliente'])) {
        return 0;
    }

    return (int) $_SESSION['cliente']['id_cliente'];
}

// Guarda en la sesión los datos del cliente que acaba de entrar.
function iniciarSesionCliente(array $cliente): void
{
    // Nuevo identificador de sesión al entrar: evita que alguien reutilice uno anterior.
    session_regenerate_id(true);
    $_SESSION['cliente'] = [
        'id_cliente' => (int) $cliente['id_cliente'],
        'nombre' => $cliente['nombre'],
    ];
}

// Salgo del portal sin tocar una posible sesión del personal en el mismo navegador.
function cerrarSesionCliente(): void
{
    unset($_SESSION['cliente']);
    session_regenerate_id(true);
}

// Para las páginas y procesos del portal: exige que haya un cliente con sesión
// y que su cuenta siga existiendo. Devuelve la conexión a la base de datos.
function exigirCliente(): PDO
{
    iniciarSesion();
    if (!clienteTieneSesion()) {
        header('Location: ' . rutaAplicacion('clientes/login.php'));
        exit;
    }

    $conexion = obtenerConexion();
    $consulta = $conexion->prepare('SELECT nombre FROM clientes WHERE id_cliente = ?');
    $consulta->execute([idClienteSesion()]);
    $nombre = $consulta->fetchColumn();
    if ($nombre === false) {
        cerrarSesionCliente();
        header('Location: ' . rutaAplicacion('clientes/login.php'));
        exit;
    }
    $_SESSION['cliente']['nombre'] = $nombre;

    return $conexion;
}

// Igual que exigirCliente() pero solo acepta formularios enviados por POST.
function exigirClientePost(string $volver): PDO
{
    $conexion = exigirCliente();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirigir($volver);
    }

    return $conexion;
}

// Valida y limpia los datos de contacto de un cliente. Devuelve null si algo no es válido.
// El teléfono es opcional: se quitan espacios y guiones y deben quedar de 9 a 15 cifras (con + opcional).
function datosContactoValidos(string $email, string $telefono): ?array
{
    $email = strtolower($email);
    if (strlen($email) > 120 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }

    $telefono = str_replace([' ', '-'], '', $telefono);
    if ($telefono === '') {
        $telefono = null;
    } elseif (preg_match('/^\+?[0-9]{9,15}$/', $telefono) !== 1) {
        return null;
    }

    return ['email' => $email, 'telefono' => $telefono];
}
