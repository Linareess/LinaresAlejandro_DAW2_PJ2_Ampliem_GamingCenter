<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';
require_once __DIR__ . '/../../consultas/buscar_modulo_libre.php';

// Reserva que hace el propio cliente desde el portal.
// El cliente pide PUESTOS (cuántos) y, si quiere, un tipo de zona (PC, simuladores, VIP).
// La sala y el módulo los decido yo en el servidor: el cliente no tiene que conocer el local.
$volver = '../reservar.php';
$conexion = exigirClientePost($volver);

$idZona = enteroPositivo($_POST['id_zona'] ?? null);      // vacío = cualquier zona
$jugadores = enteroPositivo($_POST['num_jugadores'] ?? null);
$inicio = unirFechaHora(textoRecibido($_POST['fecha_inicio'] ?? ''), textoRecibido($_POST['hora_inicio'] ?? ''));
$fin = unirFechaHora(textoRecibido($_POST['fecha_fin'] ?? ''), textoRecibido($_POST['hora_fin'] ?? ''));

if ($jugadores === null || $inicio === null || $fin === null) {
    redirigir($volver, 'datos_invalidos');
}
// Si ha elegido una zona, tiene que ser un número válido; si no, han manipulado el formulario.
if (textoRecibido($_POST['id_zona'] ?? '') !== '' && $idZona === null) {
    redirigir($volver, 'datos_invalidos');
}
if ($fin <= $inicio) {
    redirigir($volver, 'franja_invalida');
}

try {
    $conexion->beginTransaction();

    // La reserva tiene que empezar en el futuro (comparo con la hora de MySQL).
    $esFutura = $conexion->prepare('SELECT :inicio > NOW()');
    $esFutura->execute(['inicio' => $inicio]);
    if ((int) $esFutura->fetchColumn() !== 1) {
        cancelarYRedirigir($conexion, $volver, 'reserva_pasada');
    }

    // Busco un módulo libre en ese horario y con puestos para el grupo (queda bloqueado hasta el commit).
    $modulo = buscarModuloLibre($conexion, $idZona, $jugadores, $inicio, $fin);
    if ($modulo === null) {
        cancelarYRedirigir($conexion, $volver, 'sin_hueco');
    }

    // id_usuario se queda vacío: no la ha hecho ningún gamemaster.
    $insertar = $conexion->prepare(
        'INSERT INTO reservas (
            id_modulo, id_cliente, num_jugadores, fecha_inicio, fecha_fin,
            id_zona_snapshot, id_sala_snapshot, nombre_zona_snapshot, nombre_sala_snapshot,
            codigo_modulo_snapshot, tipo_modulo_snapshot
         ) VALUES (
            :id_modulo, :id_cliente, :jugadores, :inicio, :fin,
            :id_zona, :id_sala, :zona, :sala, :codigo, :tipo
         )'
    );
    $insertar->execute([
        'id_modulo' => (int) $modulo['id_modulo'],
        'id_cliente' => idClienteSesion(),
        'jugadores' => $jugadores,
        'inicio' => $inicio,
        'fin' => $fin,
        'id_zona' => (int) $modulo['id_zona'],
        'id_sala' => (int) $modulo['id_sala'],
        'zona' => $modulo['nombre_zona'],
        'sala' => $modulo['nombre_sala'],
        'codigo' => $modulo['codigo'],
        'tipo' => $modulo['tipo_modulo'],
    ]);

    $conexion->commit();
    redirigir('../reservas.php', 'reserva_creada');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al reservar desde el portal', $volver);
}
