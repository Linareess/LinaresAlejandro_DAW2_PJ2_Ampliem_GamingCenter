<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_modulo_para_uso.php';
require_once __DIR__ . '/../consultas/buscar_cliente_por_contacto.php';
require_once __DIR__ . '/../consultas/grupo_jugando_en_conflicto.php';

$volver = '../index/reservas.php';
$conexion = exigirPeticionPost('reservas_gestionar', $volver);

// El formulario manda el día y la hora por separado; aquí los uno ('2026-12-20 18:15:00').
// unirFechaHora() devuelve null si el día no existe o la hora no es de 15 en 15 minutos.
$idModulo = enteroPositivo($_POST['id_modulo'] ?? null);
$numJugadores = enteroPositivo($_POST['num_jugadores'] ?? null);
$inicio = unirFechaHora(textoRecibido($_POST['fecha_inicio'] ?? ''), textoRecibido($_POST['hora_inicio'] ?? ''));
$fin = unirFechaHora(textoRecibido($_POST['fecha_fin'] ?? ''), textoRecibido($_POST['hora_fin'] ?? ''));

// 1) Datos completos y correctos.
if ($idModulo === null || $numJugadores === null || $inicio === null || $fin === null) {
    redirigir($volver, 'datos_invalidos');
}
// Cliente registrado (opcional): el gamemaster escribe su correo o su teléfono.
$idCliente = null;
$contactoCliente = textoRecibido($_POST['cliente'] ?? '');
if ($contactoCliente !== '') {
    $idCliente = buscarClientePorContacto($conexion, $contactoCliente);
    if ($idCliente === null) {
        redirigir($volver, 'cliente_no_encontrado');
    }
}
// 2) El final tiene que ser posterior al principio (sin duración máxima: el local abre 24 h).
//    Las dos fechas tienen el mismo formato, así que las comparo como texto.
if ($fin <= $inicio) {
    redirigir($volver, 'franja_invalida');
}

try {
    $conexion->beginTransaction();

    // 3) La reserva tiene que empezar en el futuro (uso la hora de MySQL).
    $esFutura = $conexion->prepare('SELECT :inicio > NOW()');
    $esFutura->execute(['inicio' => $inicio]);
    if ((int) $esFutura->fetchColumn() !== 1) {
        cancelarYRedirigir($conexion, $volver, 'reserva_pasada');
    }

    // 4) El módulo existe y está activo. Lo BLOQUEO hasta el commit: si dos personas reservan
    //    a la vez la misma hora, la segunda espera y después ya ve la reserva de la primera.
    $modulo = obtenerModuloParaUso($conexion, $idModulo);
    if ($modulo === null) {
        cancelarYRedirigir($conexion, $volver, 'modulo_no_disponible');
    }

    // 5) Los jugadores caben en los puestos que funcionan.
    if ($numJugadores > (int) $modulo['capacidad']) {
        cancelarYRedirigir($conexion, $volver, 'capacidad');
    }

    // 6) No se pisa con otra reserva: dos horarios se pisan si cada uno empieza antes de que acabe el otro.
    $solape = $conexion->prepare(
        'SELECT id_reserva FROM reservas
         WHERE id_modulo = :id_modulo AND cancelada_en IS NULL
           AND fecha_inicio < :fin AND fecha_fin > :inicio
         LIMIT 1'
    );
    $solape->execute(['id_modulo' => $idModulo, 'inicio' => $inicio, 'fin' => $fin]);
    if ($solape->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'reserva_solapada');
    }

    // 7) Si ahora hay un grupo jugando (sin hora de fin) y la reserva empieza enseguida, no se acepta.
    if (hayGrupoJugandoEnConflicto($conexion, $idModulo, $inicio)) {
        cancelarYRedirigir($conexion, $volver, 'reserva_con_grupo');
    }

    // Guardo también los nombres de ahora (sala, módulo, gamemaster) para que el historial no cambie si luego se renombran.
    $insertar = $conexion->prepare(
        'INSERT INTO reservas (
            id_modulo, id_usuario, id_cliente, num_jugadores, fecha_inicio, fecha_fin,
            nombre_usuario_snapshot, apellido_usuario_snapshot,
            id_zona_snapshot, id_sala_snapshot, nombre_zona_snapshot, nombre_sala_snapshot,
            codigo_modulo_snapshot, tipo_modulo_snapshot
         ) VALUES (
            :id_modulo, :id_usuario, :id_cliente, :num_jugadores, :inicio, :fin,
            :nombre, :apellido, :id_zona, :id_sala, :zona, :sala, :codigo, :tipo
         )'
    );
    $insertar->execute([
        'id_modulo' => $idModulo,
        'id_usuario' => idUsuarioSesion(),
        'id_cliente' => $idCliente,
        'num_jugadores' => $numJugadores,
        'inicio' => $inicio,
        'fin' => $fin,
        'nombre' => $_SESSION['usuario']['nombre'],
        'apellido' => $_SESSION['usuario']['apellido'],
        'id_zona' => (int) $modulo['id_zona'],
        'id_sala' => (int) $modulo['id_sala'],
        'zona' => $modulo['nombre_zona'],
        'sala' => $modulo['nombre_sala'],
        'codigo' => $modulo['codigo'],
        'tipo' => $modulo['tipo_modulo'],
    ]);

    $conexion->commit();
    redirigir($volver, 'reserva_creada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al crear una reserva', $volver);
}
