<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/necesidad_puestos_modulo.php';
require_once __DIR__ . '/../../consultas/bloquear_puesto.php';
require_once __DIR__ . '/../../consultas/obtener_modulo_para_uso.php';
require_once __DIR__ . '/../../consultas/registrar_movimiento_puesto.php';

$volver = '../panel_gamemaster.php';
$conexion = exigirAcceso('mover_puestos');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}
if (rolUsuarioSesion() !== 'gamemaster') {
    redirigir($volver, 'solo_gamemaster');
}

$cambios = $_SESSION['distribucion_cambios'] ?? [];
if (!is_array($cambios) || $cambios === []) {
    redirigir($volver, 'sin_cambios_sesion');
}

try {
    $conexion->beginTransaction();

    foreach (array_reverse($cambios) as $cambio) {
        $idPuesto = enteroPositivo($cambio['id_puesto'] ?? null);
        $idOrigen = enteroPositivo($cambio['id_modulo_origen'] ?? null);
        $idDestino = enteroPositivo($cambio['id_modulo_destino'] ?? null);
        if ($idPuesto === null || $idOrigen === null || $idDestino === null) {
            cancelarYRedirigir($conexion, $volver, 'deshacer_conflicto');
        }

        $puesto = bloquearPuesto($conexion, $idPuesto);
        if (
            !$puesto
            || $puesto['id_modulo'] === null
            || (int) $puesto['id_modulo'] !== $idDestino
            || $puesto['estado'] !== 'operativo'
        ) {
            cancelarYRedirigir($conexion, $volver, 'deshacer_conflicto');
        }

        if (obtenerModuloParaUso($conexion, $idOrigen) === null) {
            cancelarYRedirigir($conexion, $volver, 'deshacer_conflicto');
        }

        bloquearModulo($conexion, $idDestino);
        $puestosRestantes = contarPuestosOperativos($conexion, $idDestino) - 1;
        if ($puestosRestantes < puestosNecesariosModulo($conexion, $idDestino)) {
            cancelarYRedirigir($conexion, $volver, 'deshacer_conflicto');
        }

        $conexion->prepare(
            'UPDATE puestos_juego SET id_modulo = :origen WHERE id_puesto = :id'
        )->execute(['origen' => $idOrigen, 'id' => $idPuesto]);
        registrarMovimientoPuesto($conexion, $idPuesto, 'traslado', $idDestino, $idOrigen, idUsuarioSesion());
    }

    $conexion->commit();
    unset($_SESSION['distribucion_cambios']);
    redirigir($volver, 'distribucion_deshacida');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al restaurar la distribución de la sesión', $volver);
}
