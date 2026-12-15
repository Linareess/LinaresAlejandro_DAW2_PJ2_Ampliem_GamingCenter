<?php

require_once __DIR__ . '/../config/sesion_cliente.php';

iniciarSesion();
if (clienteTieneSesion()) {
    header('Location: index.php');
    exit;
}

$mensaje = mensajeResultado([
    'datos_invalidos' => ['error', 'Revisa los datos: nombre, apellidos y un correo válido. El teléfono es opcional (9 a 15 cifras).'],
    'contrasena_corta' => ['error', 'La contraseña tiene que tener entre 8 y 72 caracteres.'],
    'contrasenas_distintas' => ['error', 'Las dos contraseñas no son iguales.'],
    'ya_registrado' => ['error', 'Ya hay una cuenta con ese correo o teléfono. Prueba a entrar.'],
]);
$tituloPagina = 'Clientes · Crear cuenta';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/../index/head.php'; ?>
<body class="pagina-acceso">
    <main class="disposicion-acceso">
        <section class="panel-intro">
            <a class="marca" href="login.php" aria-label="Mario DAW World">
                <img class="marca-imagen" src="../logo/logo.png" alt="Mario DAW World">
            </a>
            <div class="texto-intro">
                <p class="etiqueta">PORTAL DE CLIENTES</p>
                <h1>Crea tu cuenta y reserva cuando quieras</h1>
                <p class="descripcion-intro">Con tu cuenta puedes reservar módulo online, ver tus reservas y llevar la cuenta de tus horas de juego.</p>
            </div>
            <p class="pie-intro">ABIERTO 24 HORAS · MARIO DAW WORLD</p>
        </section>

        <section class="principal-acceso">
            <div class="tarjeta">
                <div class="encabezado-tarjeta">
                    <p class="etiqueta">CLIENTES</p>
                    <h2>Crear cuenta</h2>
                    <p>¿Ya tienes cuenta? <a href="login.php">Entra aquí</a>.</p>
                </div>

                <?php pintarAviso($mensaje); ?>

                <form class="formulario-apilado" action="procesos/cliente_registro.php" method="post" novalidate>
                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" maxlength="50" autocomplete="given-name" required>
                    </div>
                    <div class="campo">
                        <label for="apellido">Apellidos</label>
                        <input id="apellido" name="apellido" maxlength="80" autocomplete="family-name" required>
                    </div>
                    <div class="campo">
                        <label for="email">Correo electrónico</label>
                        <input id="email" name="email" type="email" maxlength="120" autocomplete="email" required>
                    </div>
                    <div class="campo">
                        <label for="telefono">Teléfono (opcional)</label>
                        <input id="telefono" name="telefono" type="tel" maxlength="20" autocomplete="tel" pattern="\+?[0-9 \-]{9,20}" placeholder="Para que te encuentren en el mostrador">
                    </div>
                    <div class="campo">
                        <label for="password">Contraseña (mínimo 8)</label>
                        <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="campo">
                        <label for="password_repetir">Repite la contraseña</label>
                        <input id="password_repetir" name="password_repetir" type="password" minlength="8" maxlength="72" autocomplete="new-password" required data-igual-a="password">
                    </div>
                    <button class="boton boton-principal boton-completo" type="submit">Crear cuenta</button>
                </form>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
