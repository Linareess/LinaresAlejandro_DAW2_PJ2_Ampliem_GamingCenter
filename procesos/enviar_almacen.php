<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/necesidad_puestos_modulo.php';
require_once __DIR__ . '/../consultas/registrar_movimiento_puesto.php';
require_once __DIR__ . '/../consultas/bloquear_puesto.php';

// Llevo un puesto de un módulo al ALMACÉN. Lo puede hacer el gamemaster, mantenimiento y el admin,
// pero SACARLO del almacén solo el admin (mover_puesto.php).
// Hay que indicar el motivo:
//   - averia / periferico / revision / otra: abro una incidencia y el puesto queda averiado
//     (no se podrá colocar hasta que se marque como reparado).
//   - sobrante: el puesto no tiene ningún problema, solo sobraba en el módulo.
// Se registra desde el almacén o desde la tarjeta de un módulo del panel de salas.
$volver = '../index/inventario_puestos.php';
if (($_POST['volver'] ?? '') === 'salas') {
    $volver = '../gamemasters/panel_gamemaster.php';
}
$conexion = exigirPeticionPost('enviar_almacen', $volver);

$idPuesto = enteroPositivo($_POST['id_puesto'] ?? null);
$motivo = textoRecibido($_POST['motivo'] ?? '');
$nota = textoRecibido($_POST['nota'] ?? '');

if ($idPuesto === null || !isset(MOTIVOS_ALMACEN[$motivo])) {
    redirigir($volver, 'motivo_obligatorio');
}
if (rolUsuarioSesion() === 'gamemaster' && !isset(MOTIVOS_INCIDENCIA[$motivo])) {
    redirigir($volver, 'motivo_invalido');
}
if (!notaValida($nota)) {
    redirigir($volver, 'nota_invalida');
}
// «Otro problema» no explica nada por sí solo, así que exijo la nota.
if ($motivo === 'otra' && $nota === '') {
    redirigir($volver, 'nota_obligatoria');
}
// Una nota vacía la guardo como NULL en la base de datos.
$descripcion = null;
if ($nota !== '') {
    $descripcion = $nota;
}

try {
    $conexion->beginTransaction();

    $puesto = bloquearPuesto($conexion, $idPuesto);
    if ($puesto === null) {
        cancelarYRedirigir($conexion, $volver, 'no_encontrado');
    }
    // Solo se llevan al almacén puestos que están en un módulo.
    if ($puesto['id_modulo'] === null) {
        cancelarYRedirigir($conexion, $volver, 'sin_cambios');
    }
    $idOrigen = (int) $puesto['id_modulo'];

    // Bloqueo el módulo y miro cuántos puestos le quedarían sin este.
    bloquearModulo($conexion, $idOrigen);
    $quedarian = contarPuestosOperativos($conexion, $idOrigen) - 1;
    $dejaSinSitio = $quedarian < puestosNecesariosModulo($conexion, $idOrigen);

    if ($motivo === 'sobrante') {
        // Un puesto sin problema solo se devuelve si al módulo le siguen quedando puestos para su grupo.
        if ($dejaSinSitio) {
            cancelarYRedirigir($conexion, $volver, 'puesto_en_uso');
        }
        $conexion->prepare('UPDATE puestos_juego SET id_modulo = NULL WHERE id_puesto = :id')->execute(['id' => $idPuesto]);
        registrarMovimientoPuesto($conexion, $idPuesto, 'retirada', $idOrigen, null, idUsuarioSesion());
        $resultado = 'enviado_almacen';
    } else {
        // Si hay un problema lo retiro SIEMPRE (el equipo no funciona), aunque el grupo se quede corto:
        // en ese caso aviso para que busquen otro puesto.
        $conexion->prepare('UPDATE puestos_juego SET id_modulo = NULL WHERE id_puesto = :id')->execute(['id' => $idPuesto]);
        $incidencia = $conexion->prepare(
            'INSERT INTO incidencias_puesto (id_puesto, tipo, descripcion, id_modulo_origen, id_usuario_abre)
             VALUES (:id_puesto, :tipo, :descripcion, :origen, :usuario)'
        );
        $incidencia->execute([
            'id_puesto' => $idPuesto,
            'tipo' => $motivo,
            'descripcion' => $descripcion,
            'origen' => $idOrigen,
            'usuario' => idUsuarioSesion(),
        ]);
        // El problema queda en la incidencia (con su motivo); el movimiento solo apunta que salió del módulo.
        registrarMovimientoPuesto($conexion, $idPuesto, 'retirada', $idOrigen, null, idUsuarioSesion());
        $resultado = 'enviado_incidencia';
        if ($dejaSinSitio) {
            $resultado = 'enviado_incidencia_sin_sitio';
        }
    }

    $conexion->commit();

    if (rolUsuarioSesion() === 'gamemaster') {
        $cambios = $_SESSION['distribucion_cambios'] ?? [];
        $_SESSION['distribucion_cambios'] = array_values(array_filter(
            $cambios,
            static function (array $cambio) use ($idPuesto): bool {
                return (int) $cambio['id_puesto'] !== $idPuesto;
            }
        ));
    }

    redirigir($volver, $resultado);
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al llevar un puesto al almacén', $volver);
}
