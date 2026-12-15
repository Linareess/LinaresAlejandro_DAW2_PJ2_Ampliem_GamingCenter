<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

// El cliente se da de baja: borro su cuenta y sus datos personales.
// - Cancelo sus reservas pendientes para que esos módulos queden libres.
// - Sus reservas y partidas pasadas las conservo (son estadísticas del local), pero sin
//   datos personales: id_cliente es ON DELETE SET NULL, así que queda a NULL al borrar.
$volver = '../perfil.php';
$conexion = exigirClientePost($volver);

$contrasena = $_POST['password_actual'] ?? '';
$consulta = $conexion->prepare('SELECT password FROM clientes WHERE id_cliente = ?');
$consulta->execute([idClienteSesion()]);
if (!is_string($contrasena) || !password_verify($contrasena, (string) $consulta->fetchColumn())) {
    redirigir($volver, 'contrasena_actual_mal');
}

try {
    $conexion->beginTransaction();
    $cancelar = $conexion->prepare(
        'UPDATE reservas SET cancelada_en = NOW()
         WHERE id_cliente = :id AND cancelada_en IS NULL AND fecha_inicio > NOW()'
    );
    $cancelar->execute(['id' => idClienteSesion()]);
    $borrar = $conexion->prepare('DELETE FROM clientes WHERE id_cliente = :id');
    $borrar->execute(['id' => idClienteSesion()]);
    $conexion->commit();

    cerrarSesionCliente();
    redirigir('../login.php', 'cuenta_borrada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error en la baja de un cliente', $volver);
}
