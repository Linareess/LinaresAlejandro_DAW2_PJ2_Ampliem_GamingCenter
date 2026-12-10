<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/registrar_movimiento_puesto.php';

// Alta de un puesto nuevo (material recién comprado).
// Un puesto nuevo SIEMPRE entra en el almacén; después el admin lo coloca en un módulo.
$volver = '../index/inventario_puestos.php';
$conexion = exigirPeticionPost('gestionar_almacen', $volver);

$codigo = strtoupper(textoRecibido($_POST['codigo'] ?? ''));
if (preg_match('/^[A-Z0-9][A-Z0-9._-]{0,19}$/', $codigo) !== 1) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();
    $conexion->prepare('INSERT INTO puestos_juego (codigo) VALUES (:codigo)')->execute(['codigo' => $codigo]);
    registrarMovimientoPuesto($conexion, (int) $conexion->lastInsertId(), 'alta', null, null, idUsuarioSesion());
    $conexion->commit();
    redirigir($volver, 'puesto_creado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al dar de alta un puesto', $volver);
}
