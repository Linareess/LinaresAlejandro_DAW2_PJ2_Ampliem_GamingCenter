<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Pongo un puesto en un módulo. Hay dos casos:
//   - de otro módulo al módulo de destino (lo puede hacer el gamemaster, mantenimiento o el admin);
//   - del ALMACÉN a un módulo: el admin o un gamemaster, y solo si el puesto está reparado. Cualquiera
//     puede llevar un puesto al almacén (enviar_almacen.php); mantenimiento lo repara, no lo coloca.
// Regla clave: el módulo del que sale el puesto tiene que seguir teniendo sitio para su grupo
// y sus reservas pendientes. Así nunca molesto a otros jugadores.

// Vuelvo a la página desde la que se ha pulsado el botón.
$idModuloPagina = enteroPositivo($_POST['modulo'] ?? null);
$volver = '../index/inventario_puestos.php';
if (($_POST['volver'] ?? '') === 'adaptar' && $idModuloPagina !== null) {
    $volver = '../gamemasters/adaptar_modulo.php?modulo=' . $idModuloPagina;
}
$conexion = exigirAcceso('mover_puestos');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$idPuesto = enteroPositivo($_POST['id_puesto'] ?? null);
$idDestino = enteroPositivo($_POST['id_modulo_destino'] ?? null);
if ($idPuesto === null || $idDestino === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    // 1) Bloqueo el puesto (FOR UPDATE) y miro dónde está (id_modulo NULL = almacén) y si funciona.
    // estado es una columna de la tabla: 'operativo' o 'averiado' (averiado = tiene una incidencia abierta).
    $consultaPuesto = $conexion->prepare('SELECT id_modulo, estado FROM puestos_juego WHERE id_puesto = :id FOR UPDATE');
    $consultaPuesto->execute(['id' => $idPuesto]);
    $puesto = $consultaPuesto->fetch();
    if (!$puesto) {
        $conexion->rollBack();
        redirigir($volver, 'no_encontrado');
    }
    $estadoPuesto = $puesto['estado'];

    $idOrigen = null;
    if ($puesto['id_modulo'] !== null) {
        $idOrigen = (int) $puesto['id_modulo'];
    }

    // 2) Reglas sencillas
    if ($idOrigen === $idDestino) {
        $conexion->rollBack();
        redirigir($volver, 'sin_cambios');
    }
    // Sacar un puesto del almacén lo hace el admin o un gamemaster (permiso 'sacar_almacen').
    if ($idOrigen === null && !in_array(rolUsuarioSesion(), PERMISOS['sacar_almacen'], true)) {
        $conexion->rollBack();
        redirigir($volver, 'solo_admin');
    }
    // Un puesto con una incidencia abierta (averiado) no se puede colocar hasta que se repare.
    if ($estadoPuesto !== 'operativo') {
        $conexion->rollBack();
        redirigir($volver, 'puesto_averiado');
    }

    // 3) El módulo de destino tiene que existir y estar activo (también lo bloqueo).
    $consultaDestino = $conexion->prepare(
        'SELECT m.id_modulo
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.id_modulo = :id AND m.activo = 1
         FOR UPDATE'
    );
    $consultaDestino->execute(['id' => $idDestino]);
    if (!$consultaDestino->fetch()) {
        $conexion->rollBack();
        redirigir($volver, 'modulo_no_disponible');
    }

    // 4) Si el puesto sale de otro módulo, a ese módulo le tienen que quedar puestos para su grupo.
    if ($idOrigen !== null) {
        // Bloqueo el módulo de origen para que nadie lo ocupe ni lo reserve mientras le quito el puesto.
        $bloquearOrigen = $conexion->prepare('SELECT id_modulo FROM modulos WHERE id_modulo = :id FOR UPDATE');
        $bloquearOrigen->execute(['id' => $idOrigen]);

        // Puestos que funcionan ahora en ese módulo.
        $contar = $conexion->prepare("SELECT COUNT(*) FROM puestos_juego WHERE id_modulo = :id AND estado = 'operativo'");
        $contar->execute(['id' => $idOrigen]);
        $operativos = (int) $contar->fetchColumn();

        // Puestos que NECESITA: el máximo entre los jugadores de su ocupación abierta
        // y los de sus reservas vigentes (en curso o futuras).
        $necesita = $conexion->prepare(
            'SELECT GREATEST(
                COALESCE((SELECT MAX(num_jugadores) FROM ocupaciones
                          WHERE id_modulo = :id1 AND fecha_fin IS NULL), 0),
                COALESCE((SELECT MAX(num_jugadores) FROM reservas
                          WHERE id_modulo = :id2 AND cancelada_en IS NULL AND fecha_fin > NOW()), 0)
             )'
        );
        $necesita->execute(['id1' => $idOrigen, 'id2' => $idOrigen]);
        $necesarios = (int) $necesita->fetchColumn();

        // Si al quitar este puesto quedan menos de los necesarios, alguien se quedaría sin sitio.
        if ($operativos - 1 < $necesarios) {
            $conexion->rollBack();
            redirigir($volver, 'puesto_en_uso');
        }
    }

    // 5) Muevo el puesto: solo cambia su id_modulo. No se crea ni se borra nada.
    $actualizar = $conexion->prepare('UPDATE puestos_juego SET id_modulo = :destino WHERE id_puesto = :id');
    $actualizar->execute(['destino' => $idDestino, 'id' => $idPuesto]);

    // 6) Apunto quién lo ha movido, de dónde a dónde y cuándo.
    $tipo = 'traslado';
    if ($idOrigen === null) {
        $tipo = 'asignacion';
    }
    $movimiento = $conexion->prepare(
        'INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha)
         VALUES (:id_puesto, :tipo, :origen, :destino, :id_usuario, NOW())'
    );
    $movimiento->execute([
        'id_puesto' => $idPuesto,
        'tipo' => $tipo,
        'origen' => $idOrigen,
        'destino' => $idDestino,
        'id_usuario' => idUsuarioSesion(),
    ]);

    $conexion->commit();

    if (rolUsuarioSesion() === 'gamemaster' && $idOrigen !== null) {
        $cambios = $_SESSION['distribucion_cambios'] ?? [];
        $ultimoIndice = array_key_last($cambios);
        $ultimoCambio = null;
        if ($ultimoIndice !== null) {
            $ultimoCambio = $cambios[$ultimoIndice];
        }

        if (
            $ultimoCambio !== null
            && (int) $ultimoCambio['id_puesto'] === $idPuesto
            && (int) $ultimoCambio['id_modulo_origen'] === $idDestino
            && (int) $ultimoCambio['id_modulo_destino'] === $idOrigen
        ) {
            array_pop($cambios);
        } else {
            $cambios[] = [
                'id_puesto' => $idPuesto,
                'id_modulo_origen' => $idOrigen,
                'id_modulo_destino' => $idDestino,
            ];
        }

        $_SESSION['distribucion_cambios'] = $cambios;
    }

    redirigir($volver, 'puesto_movido');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al mover un puesto', $volver);
}
