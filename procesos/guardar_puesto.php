<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Alta de un puesto nuevo (material recién comprado). Solo el admin.
// Hay dos formas de darlo de alta:
//   - desde la página Almacén: entra en el almacén y luego se coloca en un módulo;
//   - desde «Ajustar puestos» de un módulo (viene id_modulo): entra directamente en ese módulo.
$idModulo = enteroPositivo($_POST['id_modulo'] ?? null);
$volver = '../index/inventario_puestos.php';
if ($idModulo !== null) {
    $volver = '../gamemasters/adaptar_modulo.php?modulo=' . $idModulo;
}

$conexion = exigirAcceso('gestionar_almacen');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

// El código es lo que lleva escrito la etiqueta del equipo: letras, números, punto, guion o guion bajo.
$codigo = strtoupper(textoRecibido($_POST['codigo'] ?? ''));
if (preg_match('/^[A-Z0-9][A-Z0-9._-]{0,19}$/', $codigo) !== 1) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    // Si lo doy de alta en un módulo, compruebo que existe y está activo (y lo bloqueo mientras lo relleno).
    if ($idModulo !== null) {
        $consultaModulo = $conexion->prepare('SELECT id_modulo FROM modulos WHERE id_modulo = :id AND activo = 1 FOR UPDATE');
        $consultaModulo->execute(['id' => $idModulo]);
        if (!$consultaModulo->fetch()) {
            $conexion->rollBack();
            redirigir($volver, 'modulo_no_disponible');
        }
    }

    // El código es UNIQUE: si ya existe, salta el error 23000 y se avisa de que está duplicado.
    $insertar = $conexion->prepare('INSERT INTO puestos_juego (codigo, id_modulo) VALUES (:codigo, :id_modulo)');
    $insertar->execute(['codigo' => $codigo, 'id_modulo' => $idModulo]);
    $idPuesto = (int) $conexion->lastInsertId();

    // Apunto el alta en el registro de movimientos (quién y cuándo).
    $movimiento = $conexion->prepare(
        'INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha)
         VALUES (:id_puesto, :tipo, NULL, :destino, :id_usuario, NOW())'
    );
    $movimiento->execute(['id_puesto' => $idPuesto, 'tipo' => 'alta', 'destino' => $idModulo, 'id_usuario' => idUsuarioSesion()]);

    $conexion->commit();

    if ($idModulo !== null) {
        redirigir($volver, 'puesto_creado_modulo');
    }
    redirigir($volver, 'puesto_creado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al dar de alta un puesto', $volver);
}
