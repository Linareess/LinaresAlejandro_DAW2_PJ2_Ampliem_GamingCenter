<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

$volver = '../gestion_estructura_local.php#modulos';
$conexion = exigirAcceso('estructura');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$codigo = strtoupper(textoRecibido($_POST['codigo'] ?? ''));
$idSala = enteroPositivo($_POST['id_sala'] ?? null);
$idTipoModulo = enteroPositivo($_POST['id_tipo_modulo'] ?? null);
if (
    $id === false || $id < 0 || $idSala === null || $idTipoModulo === null
    || preg_match('/^[A-Z0-9][A-Z0-9._-]{0,9}$/', $codigo) !== 1
) {
    redirigir($volver, 'datos_invalidos');
}

try {
    $conexion->beginTransaction();

    // La sala (con su zona) y el tipo tienen que estar activos.
    $destino = $conexion->prepare(
        'SELECT s.id_sala
         FROM salas AS s
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = :id_tipo AND tm.activo = 1
         WHERE s.id_sala = :id_sala AND s.activo = 1
         FOR UPDATE'
    );
    $destino->execute(['id_sala' => $idSala, 'id_tipo' => $idTipoModulo]);
    if (!$destino->fetch()) {
        cancelarYRedirigir($conexion, $volver, 'destino_no_disponible');
    }

    if ($id > 0) {
        // No cambio ni muevo un módulo mientras se está usando o tiene reservas.
        $bloqueo = bloqueoPorActividad($conexion, 'modulo', $id);
        if ($bloqueo !== null) {
            cancelarYRedirigir($conexion, $volver, $bloqueo);
        }
        $consulta = $conexion->prepare(
            'UPDATE modulos SET codigo = :codigo, id_sala = :id_sala, id_tipo_modulo = :id_tipo WHERE id_modulo = :id'
        );
        $consulta->execute(['codigo' => $codigo, 'id_sala' => $idSala, 'id_tipo' => $idTipoModulo, 'id' => $id]);
    } else {
        // El módulo nace VACÍO: los puestos no aparecen de la nada, el admin se los coloca desde el almacén.
        $consulta = $conexion->prepare(
            'INSERT INTO modulos (codigo, id_sala, id_tipo_modulo) VALUES (:codigo, :id_sala, :id_tipo)'
        );
        $consulta->execute(['codigo' => $codigo, 'id_sala' => $idSala, 'id_tipo' => $idTipoModulo]);
    }

    $conexion->commit();
    if ($id > 0) {
        redirigir($volver, 'guardado');
    }
    redirigir($volver, 'modulo_creado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al guardar un módulo', $volver);
}
