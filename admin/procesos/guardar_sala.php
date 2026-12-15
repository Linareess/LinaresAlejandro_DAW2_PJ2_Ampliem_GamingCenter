<?php

require_once __DIR__ . '/../../config/autorizacion.php';
require_once __DIR__ . '/../../consultas/comprobar_actividad_modulos.php';

$volver = '../gestion_estructura_local.php#salas';
$conexion = exigirAcceso('estructura');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$nombre = textoRecibido($_POST['nombre'] ?? '');
$idZona = enteroPositivo($_POST['id_zona'] ?? null);
if ($id === false || $id < 0 || !textoValido($nombre, 50) || $idZona === null) {
    redirigir($volver, 'datos_invalidos');
}

// ---------- Imagen de la sala (opcional) ----------
// Si no subo ninguna, la sala conserva la que tenía.
// En la base de datos guardo la RUTA del archivo dentro de imagenes/ ('subidas/abc123.png').
// Las imágenes que sube el admin van a imagenes/subidas/; las de fábrica (imagenes/salas/) no se tocan nunca.
$carpetaImagenes = __DIR__ . '/../../imagenes/';
$imagenNueva = null;
$archivo = $_FILES['imagen'] ?? null;
if (is_array($archivo) && $archivo['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        redirigir($volver, 'imagen_invalida');
    }
    if ($archivo['size'] > IMAGEN_SALA_MAX_BYTES) {
        redirigir($volver, 'imagen_grande');
    }
    // El tipo lo miro en el CONTENIDO del archivo (finfo), no en la extensión ni en lo que dice el
    // navegador, porque eso lo puede falsificar cualquiera.
    $detector = new finfo(FILEINFO_MIME_TYPE);
    $tipoReal = $detector->file($archivo['tmp_name']);
    if (!isset(IMAGEN_SALA_TIPOS[$tipoReal])) {
        redirigir($volver, 'imagen_invalida');
    }
    // EL NOMBRE ORIGINAL NO SE USA NUNCA: le pongo un nombre al azar. Así dos archivos que se
    // llamen igual no se pisan, y nadie puede subir un nombre peligroso (../ o .php).
    $imagenNueva = 'subidas/' . bin2hex(random_bytes(16)) . '.' . IMAGEN_SALA_TIPOS[$tipoReal];
    if (!move_uploaded_file($archivo['tmp_name'], $carpetaImagenes . $imagenNueva)) {
        redirigir($volver, 'imagen_invalida');
    }
}
$imagenAnterior = null;

try {
    $conexion->beginTransaction();

    $consultaZona = $conexion->prepare('SELECT id_zona FROM zonas WHERE id_zona = :id AND activo = 1 FOR UPDATE');
    $consultaZona->execute(['id' => $idZona]);
    if (!$consultaZona->fetch()) {
        if ($imagenNueva !== null) {
            unlink($carpetaImagenes . $imagenNueva);
        }
        $conexion->rollBack();
        redirigir($volver, 'zona_no_disponible');
    }

    if ($id > 0) {
        $consultaSala = $conexion->prepare('SELECT id_zona, imagen FROM salas WHERE id_sala = :id FOR UPDATE');
        $consultaSala->execute(['id' => $id]);
        $sala = $consultaSala->fetch();
        if (!$sala) {
            if ($imagenNueva !== null) {
            unlink($carpetaImagenes . $imagenNueva);
        }
            $conexion->rollBack();
            redirigir($volver, 'no_encontrado');
        }

        // Cambiar de zona una sala en uso descuadraría la operativa, así que lo bloqueo.
        if ((int) $sala['id_zona'] !== $idZona) {
            $bloqueo = bloqueoPorActividad($conexion, 'sala', $id);
            if ($bloqueo !== null) {
                if ($imagenNueva !== null) {
            unlink($carpetaImagenes . $imagenNueva);
        }
                $conexion->rollBack();
                redirigir($volver, $bloqueo);
            }
        }

        // Si hay imagen nueva, la anterior la borro al terminar.
        if ($imagenNueva !== null) {
            $imagenAnterior = $sala['imagen'];
        }
        $actualizar = $conexion->prepare(
            'UPDATE salas SET nombre = :nombre, id_zona = :id_zona, imagen = COALESCE(:imagen, imagen)
             WHERE id_sala = :id'
        );
        $actualizar->execute(['nombre' => $nombre, 'id_zona' => $idZona, 'imagen' => $imagenNueva, 'id' => $id]);
    } else {
        $insertar = $conexion->prepare('INSERT INTO salas (nombre, id_zona, imagen) VALUES (:nombre, :id_zona, :imagen)');
        $insertar->execute(['nombre' => $nombre, 'id_zona' => $idZona, 'imagen' => $imagenNueva]);
    }

    $conexion->commit();
    // Borro la imagen antigua DESPUÉS del commit: si algo fallara antes, no pierdo la que había.
    // Solo borro la anterior si la había subido el admin (subidas/). Las de fábrica (salas/) se quedan.
    if ($imagenAnterior !== null && strpos($imagenAnterior, 'subidas/') === 0 && is_file($carpetaImagenes . 'subidas/' . basename($imagenAnterior))) {
        unlink($carpetaImagenes . 'subidas/' . basename($imagenAnterior));
    }
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    if ($imagenNueva !== null) {
        unlink($carpetaImagenes . $imagenNueva);
    }
    errorBaseDatos($conexion, $error, 'Error al guardar una sala', $volver);
}
