<?php

require_once __DIR__ . '/../../config/autorizacion.php';

$volver = '../gestion_usuarios.php';
$conexion = exigirAcceso('usuarios');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

// id = 0 -> crear; id > 0 -> editar.
$id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
$usuario = textoRecibido($_POST['username'] ?? '');
$nombre = textoRecibido($_POST['nombre'] ?? '');
$apellido = textoRecibido($_POST['apellido'] ?? '');
$idRol = enteroPositivo($_POST['id_rol'] ?? null);
// La contraseña no se recorta con trim(): los espacios también cuentan.
$contrasena = $_POST['password'] ?? '';
if (!is_string($contrasena)) {
    $contrasena = '';
}

// Valido TODO aquí, en el servidor, y cada fallo devuelve su propio mensaje (se ve en un SweetAlert).
// El formulario no se valida con JavaScript: lo que llega siempre se vuelve a comprobar.
if ($id === false || $id < 0) {
    redirigir($volver, 'datos_invalidos');
}
if (preg_match('/^[A-Za-z0-9._-]{3,30}$/', $usuario) !== 1) {
    redirigir($volver, 'usuario_invalido');
}
if (!textoValido($nombre, 50)) {
    redirigir($volver, 'nombre_invalido');
}
if (!textoValido($apellido, 80)) {
    redirigir($volver, 'apellido_invalido');
}
if ($idRol === null) {
    redirigir($volver, 'rol_invalido');
}

// Contraseña: obligatoria al crear; al editar, si la dejo vacía no se cambia.
// Máximo 72 caracteres porque password_hash (bcrypt) ignora lo que pase de ahí.
if ($contrasena === '' && $id === 0) {
    redirigir($volver, 'contrasena_obligatoria');
}
if ($contrasena !== '' && (strlen($contrasena) < 12 || strlen($contrasena) > 72)) {
    redirigir($volver, 'contrasena_invalida');
}

try {
    $conexion->beginTransaction();

    // El rol tiene que existir en la tabla roles (no me fío del valor que manda el formulario).
    $consultaRol = $conexion->prepare('SELECT nombre FROM roles WHERE id_rol = :id_rol');
    $consultaRol->execute(['id_rol' => $idRol]);
    $nombreRol = $consultaRol->fetchColumn();
    if ($nombreRol === false) {
        $conexion->rollBack();
        redirigir($volver, 'rol_no_disponible');
    }

    // Un admin no puede quitarse a sí mismo el rol de admin: se quedaría sin acceso a esta pantalla.
    if ($id === idUsuarioSesion() && $nombreRol !== 'admin') {
        $conexion->rollBack();
        redirigir($volver, 'cambio_rol_propio');
    }

    $datos = ['username' => $usuario, 'nombre' => $nombre, 'apellido' => $apellido, 'id_rol' => $idRol];

    if ($id > 0) {
        $existe = $conexion->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario = :id FOR UPDATE');
        $existe->execute(['id' => $id]);
        if (!$existe->fetch()) {
            $conexion->rollBack();
            redirigir($volver, 'no_encontrado');
        }

        $sql = 'UPDATE usuarios SET username = :username, nombre = :nombre, apellido = :apellido, id_rol = :id_rol';
        if ($contrasena !== '') {
            $sql .= ', password = :password';
            $datos['password'] = password_hash($contrasena, PASSWORD_DEFAULT);
        }
        $datos['id'] = $id;
        $conexion->prepare($sql . ' WHERE id_usuario = :id')->execute($datos);

        // Si el admin se edita a sí mismo, actualizo el nombre que muestra la cabecera.
        if ($id === idUsuarioSesion()) {
            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['apellido'] = $apellido;
        }
    } else {
        $datos['password'] = password_hash($contrasena, PASSWORD_DEFAULT);
        $conexion->prepare(
            'INSERT INTO usuarios (username, password, nombre, apellido, id_rol)
             VALUES (:username, :password, :nombre, :apellido, :id_rol)'
        )->execute($datos);
    }

    $conexion->commit();
    redirigir($volver, 'guardado');
} catch (PDOException $error) {
    errorBaseDatos($conexion, $error, 'Error al guardar un usuario', $volver);
}
