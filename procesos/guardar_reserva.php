<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Crea una reserva anticipada de un módulo para un día y una franja horaria.
// Está todo en este archivo, de arriba abajo, para poder explicarlo del tirón.

$volver = '../index/reservas.php';
$conexion = exigirAcceso('reservas_gestionar');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

// ---------- 1) Leo los datos del formulario ----------
$idModulo = enteroPositivo($_POST['id_modulo'] ?? null);
$numJugadores = enteroPositivo($_POST['num_jugadores'] ?? null);
$fechaInicio = textoRecibido($_POST['fecha_inicio'] ?? '');
$horaInicio = textoRecibido($_POST['hora_inicio'] ?? '');
$fechaFin = textoRecibido($_POST['fecha_fin'] ?? '');
$horaFin = textoRecibido($_POST['hora_fin'] ?? '');
$contactoCliente = textoRecibido($_POST['cliente'] ?? '');

if ($idModulo === null || $numJugadores === null) {
    redirigir($volver, 'datos_invalidos');
}

// ---------- 2) Compruebo que el día existe y que la hora es de 15 en 15 minutos ----------
// preg_match mira el formato y checkdate que el día exista de verdad (no vale el 31 de febrero).
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) !== 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) !== 1) {
    redirigir($volver, 'datos_invalidos');
}
if (!checkdate((int) substr($fechaInicio, 5, 2), (int) substr($fechaInicio, 8, 2), (int) substr($fechaInicio, 0, 4))) {
    redirigir($volver, 'datos_invalidos');
}
if (!checkdate((int) substr($fechaFin, 5, 2), (int) substr($fechaFin, 8, 2), (int) substr($fechaFin, 0, 4))) {
    redirigir($volver, 'datos_invalidos');
}
if (preg_match('/^([01]\d|2[0-3]):(00|15|30|45)$/', $horaInicio) !== 1 || preg_match('/^([01]\d|2[0-3]):(00|15|30|45)$/', $horaFin) !== 1) {
    redirigir($volver, 'datos_invalidos');
}

// Uno día y hora en el formato de MySQL: '2026-12-20 18:15:00'.
$inicio = $fechaInicio . ' ' . $horaInicio . ':00';
$fin = $fechaFin . ' ' . $horaFin . ':00';

// El final tiene que ser posterior al principio. Las dos fechas tienen el mismo formato, así que las comparo como texto.
if ($fin <= $inicio) {
    redirigir($volver, 'franja_invalida');
}

// ---------- 3) Cliente registrado (opcional): el gamemaster escribe su correo o su teléfono ----------
$idCliente = null;
if ($contactoCliente !== '') {
    if (strpos($contactoCliente, '@') !== false) {
        $buscarCliente = $conexion->prepare('SELECT id_cliente FROM clientes WHERE email = ?');
        $buscarCliente->execute([strtolower($contactoCliente)]);
    } else {
        $buscarCliente = $conexion->prepare('SELECT id_cliente FROM clientes WHERE telefono = ?');
        $buscarCliente->execute([str_replace([' ', '-'], '', $contactoCliente)]);
    }
    $idCliente = $buscarCliente->fetchColumn();
    if ($idCliente === false) {
        redirigir($volver, 'cliente_no_encontrado');
    }
    $idCliente = (int) $idCliente;
}

try {
    $conexion->beginTransaction();

    // ---------- 4) La reserva tiene que empezar en el futuro ----------
    // Comparo con NOW() de MySQL (la hora del servidor, no la del navegador, que se puede cambiar).
    // Con esto vale tanto un día anterior como hoy con una hora que ya ha pasado.
    $esFutura = $conexion->prepare('SELECT :inicio > NOW()');
    $esFutura->execute(['inicio' => $inicio]);
    if ((int) $esFutura->fetchColumn() !== 1) {
        $conexion->rollBack();
        redirigir($volver, 'reserva_pasada');
    }

    // ---------- 5) El módulo existe y está activo. Lo BLOQUEO hasta el commit ----------
    // FOR UPDATE: si dos personas reservan a la vez, la segunda espera y ya ve la reserva de la primera.
    // De paso cuento sus puestos que funcionan (capacidad real) y copio los nombres para el historial.
    $consultaModulo = $conexion->prepare(
        "SELECT m.id_modulo, m.codigo, s.id_sala, s.nombre AS nombre_sala,
                s.id_zona, z.nombre AS nombre_zona, tm.nombre AS tipo_modulo,
                (SELECT COUNT(*) FROM puestos_juego AS p
                 WHERE p.id_modulo = m.id_modulo AND p.estado = 'operativo') AS capacidad
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.id_modulo = :id_modulo AND m.activo = 1
         FOR UPDATE"
    );
    $consultaModulo->execute(['id_modulo' => $idModulo]);
    $modulo = $consultaModulo->fetch();
    if (!$modulo) {
        $conexion->rollBack();
        redirigir($volver, 'modulo_no_disponible');
    }

    // ---------- 6) Los jugadores caben en los puestos que funcionan ----------
    if ($numJugadores > (int) $modulo['capacidad']) {
        $conexion->rollBack();
        redirigir($volver, 'capacidad');
    }

    // ---------- 7) No se pisa con otra reserva (se comprueba TODA la franja) ----------
    // Dos horarios se pisan si cada uno empieza antes de que acabe el otro.
    // Ejemplo: existe 16:00-18:00 y pido 17:00-19:00 -> 16:00 < 19:00 y 18:00 > 17:00 -> se pisan.
    // Las canceladas no cuentan. Si una acaba a las 18:00 y otra empieza a las 18:00 no se pisan.
    $solape = $conexion->prepare(
        'SELECT id_reserva FROM reservas
         WHERE id_modulo = :id_modulo AND cancelada_en IS NULL
           AND fecha_inicio < :fin AND fecha_fin > :inicio
         LIMIT 1'
    );
    $solape->execute(['id_modulo' => $idModulo, 'inicio' => $inicio, 'fin' => $fin]);
    if ($solape->fetch()) {
        $conexion->rollBack();
        redirigir($volver, 'reserva_solapada');
    }

    // ---------- 8) Si ahora hay un grupo jugando y la reserva empieza enseguida, tampoco ----------
    // Una ocupación no tiene hora de fin: no sé cuándo se irá el grupo. Si la reserva empieza
    // dentro de los próximos MINUTOS_BLOQUEO_RESERVA minutos, no se la puedo prometer a otro.
    $grupoJugando = $conexion->prepare(
        'SELECT id_ocupacion FROM ocupaciones
         WHERE id_modulo = :id_modulo AND fecha_fin IS NULL
           AND :inicio < NOW() + INTERVAL ' . MINUTOS_BLOQUEO_RESERVA . ' MINUTE
         LIMIT 1'
    );
    $grupoJugando->execute(['id_modulo' => $idModulo, 'inicio' => $inicio]);
    if ($grupoJugando->fetch()) {
        $conexion->rollBack();
        redirigir($volver, 'reserva_con_grupo');
    }

    // ---------- 9) Guardo la reserva ----------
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
        'id_usuario' => $_SESSION['usuario']['id_usuario'],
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
