<?php

require_once __DIR__ . '/../config/sesion_cliente.php';

// Perfil del cliente: sus datos, su contraseña y darse de baja.
$conexion = exigirCliente();
$consulta = $conexion->prepare('SELECT nombre, apellido, email, telefono, creado_en FROM clientes WHERE id_cliente = ?');
$consulta->execute([idClienteSesion()]);
$cliente = $consulta->fetch();

$mensaje = mensajeResultado([
    'guardado' => ['correcto', 'Datos guardados.'],
    'datos_invalidos' => ['error', 'Revisa los datos: nombre, apellidos y un correo válido. El teléfono es opcional (9 a 15 cifras).'],
    'ya_registrado' => ['error', 'Ese correo o teléfono ya lo usa otra cuenta.'],
    'contrasena_cambiada' => ['correcto', 'Contraseña cambiada.'],
    'contrasena_corta' => ['error', 'La contraseña nueva tiene que tener entre 8 y 72 caracteres.'],
    'contrasenas_distintas' => ['error', 'Las dos contraseñas nuevas no son iguales.'],
    'contrasena_actual_mal' => ['error', 'La contraseña actual no es correcta.'],
]);
$tituloPagina = 'Mi perfil';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/cabecera.php'; ?>

    <main class="contenedor contenedor-estrecho">
        <header class="encabezado-pagina">
            <div>
                <h1>Mi perfil</h1>
                <p class="texto-secundario">Cliente desde el <?= e(date('d/m/Y', strtotime($cliente['creado_en']))) ?>.</p>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <section class="bloque">
            <h2>Mis datos</h2>
            <form class="formulario-apilado" action="procesos/cliente_guardar_perfil.php" method="post" novalidate
                  data-confirmacion="¿Guardar tus datos?" data-boton="Sí, guardar">
                <div class="paso-campos">
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" value="<?= e($cliente['nombre']) ?>" maxlength="50" required>
                    </div>
                    <div class="campo">
                        <label for="apellido">Apellidos</label>
                        <input id="apellido" name="apellido" value="<?= e($cliente['apellido']) ?>" maxlength="80" required>
                    </div>
                </div>
                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="<?= e($cliente['email']) ?>" maxlength="120" required>
                </div>
                <div class="campo">
                    <label for="telefono">Teléfono (opcional)</label>
                    <input id="telefono" name="telefono" type="tel" value="<?= e($cliente['telefono']) ?>" maxlength="20" pattern="\+?[0-9 \-]{9,20}">
                    <small class="texto-secundario">Con tu correo o teléfono, el personal puede apuntar tus partidas en tu cuenta.</small>
                </div>
                <button class="boton boton-principal" type="submit">Guardar datos</button>
            </form>
        </section>

        <section class="bloque">
            <h2>Cambiar contraseña</h2>
            <form class="formulario-apilado" action="procesos/cliente_cambiar_contrasena.php" method="post" novalidate
                  data-confirmacion="¿Cambiar tu contraseña?" data-boton="Sí, cambiar">
                <div class="campo">
                    <label for="password-actual">Contraseña actual</label>
                    <input id="password-actual" name="password_actual" type="password" autocomplete="current-password" required>
                </div>
                <div class="paso-campos">
                    <div class="campo">
                        <label for="password-nueva">Contraseña nueva (mínimo 8)</label>
                        <input id="password-nueva" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="campo">
                        <label for="password-repetir">Repite la nueva</label>
                        <input id="password-repetir" name="password_repetir" type="password" minlength="8" maxlength="72" autocomplete="new-password" required data-igual-a="password">
                    </div>
                </div>
                <button class="boton boton-secundario" type="submit">Cambiar contraseña</button>
            </form>
        </section>

        <details class="bloque bloque-plegable zona-peligro">
            <summary>Darme de baja</summary>
            <p>Se borrará tu cuenta y tus datos personales. Tus reservas pendientes se cancelarán. No se puede deshacer.</p>
            <form class="formulario-apilado" action="procesos/cliente_baja.php" method="post" novalidate
                  data-confirmacion="Se borrará tu cuenta para siempre y se cancelarán tus reservas pendientes. ¿Seguro?" data-boton="Sí, borrar mi cuenta">
                <div class="campo">
                    <label for="password-baja">Escribe tu contraseña para confirmar</label>
                    <input id="password-baja" name="password_actual" type="password" autocomplete="current-password" required>
                </div>
                <button class="boton boton-peligro" type="submit">Borrar mi cuenta</button>
            </form>
        </details>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
