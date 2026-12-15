<?php

require_once __DIR__ . '/../../config/autorizacion.php';

// Elimino la cuenta de una persona del personal. Las cuentas no se deshabilitan: se eliminan.
// El historial NO se pierde: cada ocupación y cada reserva guarda el nombre del gamemaster
// y su id_usuario pasa a NULL (clave foránea ON DELETE SET NULL).
$volver = '../gestion_usuarios.php';
$conexion = exigirAcceso('usuarios');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$id = enteroPositivo($_POST['id'] ?? null);
if ($id === null) {
    redirigir($volver, 'datos_invalidos');
}

// Nadie puede eliminar su propia cuenta; así siempre queda algún admin.
if ($id === idUsuarioSesion()) {
    redirigir($volver, 'cuenta_propia');
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    if (!$consulta->fetch()) {
        $conexion->rollBack();
        redirigir($volver, 'no_encontrado');
    }

    // Si ahora mismo atiende a un grupo no lo elimino: nadie podría liberar ese módulo.
    $abiertas = $conexion->prepare(
        'SELECT id_ocupacion FROM ocupaciones WHERE id_usuario = :id AND fecha_fin IS NULL LIMIT 1 FOR UPDATE'
    );
    $abiertas->execute(['id' => $id]);
    if ($abiertas->fetch()) {
        $conexion->rollBack();
        redirigir($volver, 'ocupaciones_abiertas');
    }

    // Sus reservas pendientes se quedan sin responsable: las puede atender cualquier gamemaster.
    $conexion->prepare('DELETE FROM usuarios WHERE id_usuario = :id')->execute(['id' => $id]);

    $conexion->commit();
    redirigir($volver, 'usuario_eliminado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al eliminar un usuario', $volver);
}
