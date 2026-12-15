<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_usuarios_gestion.php';
require_once __DIR__ . '/../consultas/obtener_roles.php';

// Personal del local (solo administración).
$conexion = exigirAcceso('usuarios');
$idUsuarioSesion = idUsuarioSesion();

$roles = obtenerRoles($conexion);
$usuarios = obtenerUsuariosGestion($conexion);

$opcionesRol = [];
foreach ($roles as $rol) {
    $opcionesRol[$rol['id_rol']] = nombreRol($rol['nombre']);
}

$mensaje = mensajeResultado([
    'guardado' => ['correcto', 'Cuenta guardada.'],
    'usuario_eliminado' => ['correcto', 'Cuenta eliminada. Su historial se conserva con su nombre.'],
    'ocupaciones_abiertas' => ['error', 'Esta persona está atendiendo ahora a un grupo. Cuando lo libere ya se podrá eliminar.'],
    'cuenta_propia' => ['error', 'No puedes eliminar tu propia cuenta.'],
    'cambio_rol_propio' => ['error', 'No puedes quitarte a ti mismo el rol de administración.'],
    'datos_invalidos' => ['error', 'Revisa los datos: usuario de 3 a 30 letras o números, nombre y apellidos, rol, y contraseña de 12 a 72 caracteres.'],
    'duplicado' => ['error', 'Ese nombre de usuario ya existe. Elige otro.'],
    'usuario_invalido' => ['error', 'El usuario debe tener entre 3 y 30 caracteres: letras, números, punto, guion o guion bajo, sin espacios.'],
    'nombre_invalido' => ['error', 'El nombre es obligatorio (máximo 50 caracteres).'],
    'apellido_invalido' => ['error', 'Los apellidos son obligatorios (máximo 80 caracteres).'],
    'rol_invalido' => ['error', 'Elige un rol para la cuenta.'],
    'contrasena_obligatoria' => ['error', 'La contraseña es obligatoria al crear una cuenta.'],
    'contrasena_invalida' => ['error', 'La contraseña debe tener entre 12 y 72 caracteres.'],
    'rol_no_disponible' => ['error', 'Ese rol no existe.'],
]);

$tituloPagina = 'Personal';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/../index/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Personal</h1>
                <p class="texto-secundario">Cuentas de acceso del personal. Para cambiar algo, escríbelo en la fila y pulsa «Guardar».</p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <details class="bloque bloque-plegable">
            <summary>+ Crear una cuenta nueva</summary>
            <form class="formulario-linea" action="procesos/guardar_usuario.php" method="post" novalidate
                  data-confirmacion="¿Crear esta cuenta?" data-boton="Sí, crear">
                <div class="campo">
                    <label for="nuevo-username">Usuario (para entrar)</label>
                    <input id="nuevo-username" name="username" minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}" autocomplete="off" required>
                </div>
                <div class="campo">
                    <label for="nuevo-nombre">Nombre</label>
                    <input id="nuevo-nombre" name="nombre" maxlength="50" required>
                </div>
                <div class="campo">
                    <label for="nuevo-apellido">Apellidos</label>
                    <input id="nuevo-apellido" name="apellido" maxlength="80" required>
                </div>
                <div class="campo">
                    <label for="nuevo-rol">Puesto de trabajo</label>
                    <select id="nuevo-rol" name="id_rol" required>
                        <option value="">Elige</option>
                        <?php foreach ($opcionesRol as $idRol => $nombreRol): ?>
                            <option value="<?= (int) $idRol ?>"><?= e($nombreRol) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="nueva-contrasena">Contraseña (mín. 12)</label>
                    <input id="nueva-contrasena" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                </div>
                <button class="boton boton-principal" type="submit">Crear cuenta</button>
            </form>
        </details>

        <section class="bloque">
            <?php
            $filtro = [
                'seccion' => 'personal',
                'buscar' => 'Usuario, nombre o apellido',
                'selects' => [
                    'rol' => ['etiqueta' => 'Puesto de trabajo', 'opciones' => $opcionesRol],
                ],
            ];
            require __DIR__ . '/../index/filtros/filtro_seccion.php';
            ?>
            <div class="tabla-desplazable">
                <table class="tabla-datos tabla-gestion" data-paginar="10">
                    <thead>
                        <tr><th scope="col">Usuario</th><th scope="col">Nombre</th><th scope="col">Apellidos</th><th scope="col">Puesto</th><th scope="col">Nueva contraseña</th><th scope="col"></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <?php
                            $id = (int) $usuario['id_usuario'];
                            $formulario = 'editar-usuario-' . $id;
                            $esMiCuenta = $id === $idUsuarioSesion;
                            ?>
                            <tr data-filtro-item="personal"
                                data-filtro-texto="<?= e($usuario['username'] . ' ' . $usuario['nombre'] . ' ' . $usuario['apellido']) ?>"
                                data-filtro-rol="<?= (int) $usuario['id_rol'] ?>">
                                <td>
                                    <form id="<?= $formulario ?>" action="procesos/guardar_usuario.php" method="post" novalidate data-lote="usuarios"
                                          data-confirmacion="¿Guardar los cambios de <?= e($usuario['username']) ?>?" data-boton="Sí, guardar">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <?php if ($esMiCuenta): ?>
                                            <!-- No puedes cambiar tu propio rol: se envía el actual. -->
                                            <input type="hidden" name="id_rol" value="<?= (int) $usuario['id_rol'] ?>">
                                        <?php endif; ?>
                                    </form>
                                    <label class="solo-lectura" for="username-<?= $id ?>">Usuario</label>
                                    <input form="<?= $formulario ?>" id="username-<?= $id ?>" name="username" value="<?= e($usuario['username']) ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}" autocomplete="off" required>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="nombre-<?= $id ?>">Nombre</label>
                                    <input form="<?= $formulario ?>" id="nombre-<?= $id ?>" name="nombre" value="<?= e($usuario['nombre']) ?>" maxlength="50" required>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="apellido-<?= $id ?>">Apellidos</label>
                                    <input form="<?= $formulario ?>" id="apellido-<?= $id ?>" name="apellido" value="<?= e($usuario['apellido']) ?>" maxlength="80" required>
                                </td>
                                <td>
                                    <?php if ($esMiCuenta): ?>
                                        <?= e(nombreRol($usuario['rol'])) ?>
                                    <?php else: ?>
                                        <label class="solo-lectura" for="rol-<?= $id ?>">Puesto de trabajo</label>
                                        <select form="<?= $formulario ?>" id="rol-<?= $id ?>" name="id_rol" required>
                                            <?php foreach ($opcionesRol as $idRol => $nombreRol): ?>
                                                <option value="<?= (int) $idRol ?>" <?= (int) $idRol === (int) $usuario['id_rol'] ? 'selected' : '' ?>><?= e($nombreRol) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <label class="solo-lectura" for="password-<?= $id ?>">Nueva contraseña</label>
                                    <input form="<?= $formulario ?>" id="password-<?= $id ?>" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="Dejar vacío = no cambiar">
                                </td>
                                <td class="acciones-tabla">
                                    <button class="boton boton-principal" form="<?= $formulario ?>" type="submit">Guardar</button>
                                    <?php if ($esMiCuenta): ?>
                                        <span class="texto-secundario">Tu cuenta</span>
                                    <?php elseif ((int) $usuario['ocupaciones_abiertas'] > 0): ?>
                                        <span class="texto-secundario">Atendiendo a un grupo</span>
                                    <?php else: ?>
                                        <?php
                                        $aviso = 'Se eliminará la cuenta de ' . $usuario['username'] . '. Su historial se conserva con su nombre.';
                                        if ((int) $usuario['reservas_pendientes'] > 0) {
                                            $aviso .= ' Sus ' . (int) $usuario['reservas_pendientes'] . ' reserva(s) pendiente(s) las podrá atender cualquier gamemaster.';
                                        }
                                        ?>
                                        <form action="procesos/eliminar_usuario.php" method="post" data-confirmacion="<?= e($aviso) ?>" data-boton="Sí, eliminar">
                                            <input type="hidden" name="id" value="<?= $id ?>">
                                            <button class="boton boton-peligro" type="submit">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $lote = 'usuarios'; require __DIR__ . '/../index/barra_lote.php'; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
