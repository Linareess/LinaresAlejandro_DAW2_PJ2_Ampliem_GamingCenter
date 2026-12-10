<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_modulo_para_uso.php';
require_once __DIR__ . '/../consultas/necesidad_puestos_modulo.php';
require_once __DIR__ . '/../consultas/bloquear_puesto.php';
require_once __DIR__ . '/../consultas/registrar_movimiento_puesto.php';

// Pongo un puesto en un módulo. Hay dos casos:
//   - de otro módulo al módulo de destino (lo puede hacer el gamemaster, mantenimiento o el admin);
//   - del ALMACÉN a un módulo: solo el admin. Es la regla del almacén: cualquiera puede llevar un
//     puesto al almacén (enviar_almacen.php), pero solo el admin lo vuelve a colocar.
// Regla clave: el módulo del que sale el puesto tiene que seguir teniendo sitio para su grupo
// y sus reservas pendientes. Así nunca molesto a otros jugadores.

// Vuelvo a la página desde la que se ha pulsado el botón.
$idModuloPagina = enteroPositivo($_POST['modulo'] ?? null);
$volver = '../index/inventario_puestos.php';
if (($_POST['volver'] ?? '') === 'adaptar' && $idModuloPagina !== null) {
    $volver = '../gamemasters/adaptar_modulo.php?modulo=' . $idModuloPagina;
}
$conexion = exigirPeticionPost('mover_puestos', $volver);

$idPuesto = enteroPositivo($_POST['id_puesto'] ?? null);
$idDestino = enteroPositivo($_POST['id_modulo_destino'] ?? null);
if ($idPuesto === null || $idDestino === null) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    // Bloqueo el puesto mientras lo muevo.
    $puesto = bloquearPuesto($conexion, $idPuesto);
    if ($puesto === null) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }
    $idOrigen = null;
    if ($puesto['id_modulo'] !== null) {
        $idOrigen = (int) $puesto['id_modulo'];
    }

    if ($idOrigen === $idDestino) {
        cancelarYRedirigir($conexion, $volver, 'sin_cambios');
    }
    // Sacar un puesto del almacén es cosa del admin.
    if ($idOrigen === null && !puedeAcceder('sacar_almacen')) {
        cancelarYRedirigir($conexion, $volver, 'solo_admin');
    }
    // Un puesto con una incidencia abierta (averiado) no se puede colocar hasta que se repare.
    if ($puesto['estado'] !== 'operativo') {
        cancelarYRedirigir($conexion, $volver, 'puesto_averiado');
    }
    // El módulo de destino tiene que estar activo (también lo bloqueo).
    if (obtenerModuloParaUso($conexion, $idDestino) === null) {
        cancelarYRedirigir($conexion, $volver, 'modulo_no_disponible');
    }

    // Si el puesto sale de otro módulo, compruebo que a ese módulo le sigan quedando puestos suficientes.
    if ($idOrigen !== null) {
        bloquearModulo($conexion, $idOrigen);
        $quedarian = contarPuestosOperativos($conexion, $idOrigen) - 1;
        if ($quedarian < puestosNecesariosModulo($conexion, $idOrigen)) {
            cancelarYRedirigir($conexion, $volver, 'puesto_en_uso');
        }
    }

    $actualizar = $conexion->prepare('UPDATE puestos_juego SET id_modulo = :destino WHERE id_puesto = :id');
    $actualizar->execute(['destino' => $idDestino, 'id' => $idPuesto]);

    // Apunto quién lo ha movido, de dónde a dónde y cuándo.
    $tipo = 'traslado';
    if ($idOrigen === null) {
        $tipo = 'asignacion';
    }
    registrarMovimientoPuesto($conexion, $idPuesto, $tipo, $idOrigen, $idDestino, idUsuarioSesion());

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
