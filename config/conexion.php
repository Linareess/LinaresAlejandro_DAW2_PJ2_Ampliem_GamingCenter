<?php

// Devuelve SIEMPRE la misma conexión PDO durante la petición (static): así cualquier página
// o proceso la pide sin abrir conexiones nuevas.
// Los datos se pueden cambiar con variables de entorno (DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME);
// si no existen, uso los valores de WAMP en local.
function obtenerConexion(): PDO
{
    static $conexion = null;
    if ($conexion instanceof PDO) {
        return $conexion;
    }

    $servidor = getenv('DB_HOST') ?: 'localhost';
    $puerto = getenv('DB_PORT') ?: '3306';
    $usuario = getenv('DB_USER') ?: 'root';
    $contrasena = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
    $baseDatos = getenv('DB_NAME') ?: 'gamingCenter';

    try {
        $conexion = new PDO(
            "mysql:host=$servidor;port=$puerto;dbname=$baseDatos;charset=utf8mb4",
            $usuario,
            $contrasena,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Sentencias preparadas de verdad: el valor del usuario nunca se mezcla con el SQL (evita la inyección SQL).
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        // Misma colación que la base de datos, para que PHP y las vistas comparen textos
        // sin el error «Illegal mix of collations».
        $conexion->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
    } catch (PDOException $e) {
        // El detalle técnico va al log del servidor; al usuario no se le enseña.
        error_log('Error de conexión a la base de datos: ' . $e->getMessage());
        http_response_code(500);
        exit('No se pudo conectar con la base de datos. Comprueba la configuración del servidor.');
    }

    return $conexion;
}
