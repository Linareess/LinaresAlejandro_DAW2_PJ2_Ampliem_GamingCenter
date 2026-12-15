<?php

require_once __DIR__ . '/../config/autorizacion.php';

// Mantenimiento (o el admin) marca un puesto del almacén como REPARADO: cierro su incidencia
// y el puesto queda listo. Sigue en el almacén: solo el admin puede volver a colocarlo en un módulo.
$volver = '../index/inventario_puestos.php';
$conexion = exigirAcceso('resolver_incidencia');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$idPuesto = enteroPositivo($_POST['id_puesto'] ?? null);
$nota = textoRecibido($_POST['nota'] ?? '');
if ($idPuesto === null) {
    redirigir($volver, 'datos_invalidos');
}
if (!notaValida($nota)) {
    redirigir($volver, 'nota_invalida');
}
$notaCierre = null;
if ($nota !== '') {
    $notaCierre = $nota;
}

try {
    $conexion->beginTransaction();

    // La incidencia abierta de ese puesto (solo puede haber una a la vez).
    $consulta = $conexion->prepare(
        'SELECT id_incidencia FROM incidencias_puesto WHERE id_puesto = :id AND cerrada_en IS NULL FOR UPDATE'
    );
    $consulta->execute(['id' => $idPuesto]);
    $incidencia = $consulta->fetch();
    if (!$incidencia) {
        $conexion->rollBack();
        redirigir($volver, 'sin_incidencia');
    }

    $cerrar = $conexion->prepare(
        'UPDATE incidencias_puesto
         SET cerrada_en = NOW(), id_usuario_cierra = :usuario, nota_cierre = :nota
         WHERE id_incidencia = :id'
    );
    $cerrar->execute([
        'usuario' => idUsuarioSesion(),
        'nota' => $notaCierre,
        'id' => (int) $incidencia['id_incidencia'],
    ]);
    // Al cerrar la incidencia, el puesto vuelve a estar operativo (sigue en el almacén).
    $conexion->prepare("UPDATE puestos_juego SET estado = 'operativo' WHERE id_puesto = :id")->execute(['id' => $idPuesto]);

    $conexion->commit();
    redirigir($volver, 'puesto_reparado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al cerrar una incidencia', $volver);
}
