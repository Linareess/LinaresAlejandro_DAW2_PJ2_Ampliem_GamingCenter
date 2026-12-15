<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Llevo un puesto de un módulo al ALMACÉN. Lo puede hacer el gamemaster, mantenimiento y el admin,
// pero SACARLO del almacén (ya reparado) solo el admin o un gamemaster (mover_puesto.php).
// Hay que indicar el motivo:
//   - averia / periferico / revision / otra: abro una incidencia y el puesto queda averiado
//     (no se podrá colocar hasta que se marque como reparado).
//   - sobrante: el puesto no tiene ningún problema, solo sobraba en el módulo.
// Se registra desde el almacén o desde la tarjeta de un módulo del panel de salas.
$volver = '../index/inventario_puestos.php';
if (($_POST['volver'] ?? '') === 'salas') {
    $volver = '../gamemasters/panel_gamemaster.php';
}
$conexion = exigirAcceso('enviar_almacen');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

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

    // 1) Bloqueo el puesto (FOR UPDATE) y miro dónde está.
    $consultaPuesto = $conexion->prepare('SELECT id_modulo FROM puestos_juego WHERE id_puesto = :id FOR UPDATE');
    $consultaPuesto->execute(['id' => $idPuesto]);
    $puesto = $consultaPuesto->fetch();
    if (!$puesto) {
        $conexion->rollBack();
        redirigir($volver, 'no_encontrado');
    }
    // Solo se llevan al almacén puestos que están en un módulo.
    if ($puesto['id_modulo'] === null) {
        $conexion->rollBack();
        redirigir($volver, 'sin_cambios');
    }
    $idOrigen = (int) $puesto['id_modulo'];

    // 2) Bloqueo el módulo y miro cuántos puestos le quedarían sin este.
    $bloquearModulo = $conexion->prepare('SELECT id_modulo FROM modulos WHERE id_modulo = :id FOR UPDATE');
    $bloquearModulo->execute(['id' => $idOrigen]);

    $contar = $conexion->prepare("SELECT COUNT(*) FROM puestos_juego WHERE id_modulo = :id AND estado = 'operativo'");
    $contar->execute(['id' => $idOrigen]);
    $quedarian = (int) $contar->fetchColumn() - 1;

    // Puestos que necesita el módulo: el máximo entre los jugadores de su ocupación abierta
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
    $dejaSinSitio = $quedarian < $necesarios;

    if ($motivo === 'sobrante') {
        // Un puesto sin problema solo se devuelve si al módulo le siguen quedando puestos para su grupo.
        if ($dejaSinSitio) {
            $conexion->rollBack();
            redirigir($volver, 'puesto_en_uso');
        }
        $conexion->prepare('UPDATE puestos_juego SET id_modulo = NULL WHERE id_puesto = :id')->execute(['id' => $idPuesto]);
        $resultado = 'enviado_almacen';
    } else {
        // Si hay un problema lo retiro SIEMPRE (el equipo no funciona), aunque el grupo se quede corto:
        // en ese caso aviso para que busquen otro puesto.
        // Sale del módulo y queda marcado como averiado hasta que mantenimiento lo repare.
        $conexion->prepare("UPDATE puestos_juego SET id_modulo = NULL, estado = 'averiado' WHERE id_puesto = :id")->execute(['id' => $idPuesto]);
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
        $resultado = 'enviado_incidencia';
        if ($dejaSinSitio) {
            $resultado = 'enviado_incidencia_sin_sitio';
        }
    }

    // 3) Apunto en el registro de movimientos que el puesto salió del módulo hacia el almacén.
    $movimiento = $conexion->prepare(
        'INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha)
         VALUES (:id_puesto, :tipo, :origen, NULL, :id_usuario, NOW())'
    );
    $movimiento->execute(['id_puesto' => $idPuesto, 'tipo' => 'retirada', 'origen' => $idOrigen, 'id_usuario' => idUsuarioSesion()]);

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
