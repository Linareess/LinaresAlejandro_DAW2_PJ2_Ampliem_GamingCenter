<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/obtener_modulo_para_uso.php';
require_once __DIR__ . '/../../consultas/buscar_cliente_por_contacto.php';

$volver = '../panel_gamemaster.php';
$conexion = exigirAcceso('salas');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$idModulo = enteroPositivo($_POST['id_modulo'] ?? null);
$numJugadores = enteroPositivo($_POST['num_jugadores'] ?? null);
if ($idModulo === null || $numJugadores === null) {
    redirigir($volver, 'capacidad');
}

// Cliente registrado (opcional): así la partida aparece en su portal.
$idCliente = null;
$contactoCliente = textoRecibido($_POST['cliente'] ?? '');
if ($contactoCliente !== '') {
    $idCliente = buscarClientePorContacto($conexion, $contactoCliente);
    if ($idCliente === null) {
        redirigir($volver, 'cliente_no_encontrado');
    }
}

try {
    $conexion->beginTransaction();

    // Bloqueo el módulo: hasta el commit nadie más puede ocuparlo, reservarlo ni mover sus puestos.
    $modulo = obtenerModuloParaUso($conexion, $idModulo);
    if ($modulo === null) {
        cancelarYRedirigir($conexion, $volver, 'ocupacion_no_encontrada');
    }

    // La capacidad es la REAL: los puestos que funcionan ahora mismo en el módulo.
    if ($numJugadores > (int) $modulo['capacidad']) {
        cancelarYRedirigir($conexion, $volver, 'capacidad');
    }

    $ocupacionAbierta = $conexion->prepare(
        'SELECT id_ocupacion FROM ocupaciones WHERE id_modulo = :id_modulo AND fecha_fin IS NULL LIMIT 1'
    );
    $ocupacionAbierta->execute(['id_modulo' => $idModulo]);
    if ($ocupacionAbierta->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'modulo_ocupado');
    }

    // Si hay una reserva dentro de su horario ahora mismo, el módulo ya está «ocupado» por esa reserva.
    $reservaEnCurso = $conexion->prepare(
        'SELECT id_reserva FROM reservas
         WHERE id_modulo = :id_modulo AND cancelada_en IS NULL
           AND fecha_inicio <= NOW() AND fecha_fin > NOW()
         LIMIT 1'
    );
    $reservaEnCurso->execute(['id_modulo' => $idModulo]);
    if ($reservaEnCurso->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'modulo_reservado');
    }

    // Y si una reserva empieza enseguida, tampoco: no se puede ocupar un módulo del que no se sabe cuándo se irá el grupo.
    $reservaInminente = $conexion->prepare(
        'SELECT id_reserva FROM reservas
         WHERE id_modulo = :id_modulo AND cancelada_en IS NULL
           AND fecha_inicio > NOW() AND fecha_inicio <= NOW() + INTERVAL ' . MINUTOS_BLOQUEO_RESERVA . ' MINUTE
         LIMIT 1'
    );
    $reservaInminente->execute(['id_modulo' => $idModulo]);
    if ($reservaInminente->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'reserva_inminente');
    }

    $insertar = $conexion->prepare(
        'INSERT INTO ocupaciones (
            id_modulo, id_usuario, id_cliente, nombre_usuario_snapshot, apellido_usuario_snapshot,
            num_jugadores, fecha_inicio,
            id_zona_snapshot, id_sala_snapshot, nombre_zona_snapshot, nombre_sala_snapshot,
            codigo_modulo_snapshot, tipo_modulo_snapshot, capacidad_modulo_snapshot
         ) VALUES (
            :id_modulo, :id_usuario, :id_cliente, :nombre, :apellido,
            :num_jugadores, NOW(),
            :id_zona, :id_sala, :zona, :sala,
            :codigo, :tipo, :capacidad
         )'
    );
    $insertar->execute([
        'id_modulo' => $idModulo,
        'id_usuario' => idUsuarioSesion(),
        'id_cliente' => $idCliente,
        'nombre' => $_SESSION['usuario']['nombre'],
        'apellido' => $_SESSION['usuario']['apellido'],
        'num_jugadores' => $numJugadores,
        'id_zona' => (int) $modulo['id_zona'],
        'id_sala' => (int) $modulo['id_sala'],
        'zona' => $modulo['nombre_zona'],
        'sala' => $modulo['nombre_sala'],
        'codigo' => $modulo['codigo'],
        'tipo' => $modulo['tipo_modulo'],
        'capacidad' => (int) $modulo['capacidad'],
    ]);

    $conexion->commit();
    redirigir($volver, 'ocupacion_ok');
} catch (PDOException $error) {
    // 23000: la base de datos no deja dos ocupaciones abiertas en el mismo módulo
    // (alguien lo ha ocupado justo a la vez).
    if ($error->getCode() === '23000') {
        cancelarYRedirigir($conexion, $volver, 'modulo_ocupado');
    }
    errorBaseDatos($conexion, $error, 'Error al ocupar un módulo', $volver);
}
