<?php

require_once __DIR__ . '/../config/sesion_cliente.php';

iniciarSesion();
// Si el cliente ya ha entrado, directo a su inicio.
if (clienteTieneSesion()) {
    header('Location: index.php');
    exit;
}

// Si el servidor rechazó el intento anterior, volvemos a poner el correo que se escribió.
$emailEscrito = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_email']);

$mensaje = mensajeResultado([
    'campos_vacios' => ['error', 'Escribe tu correo y tu contraseña.'],
    'email_invalido' => ['error', 'Ese correo no tiene un formato válido (ejemplo: nombre@correo.com).'],
    'credenciales' => ['error', 'El correo o la contraseña no son correctos.'],
    'hasta_pronto' => ['correcto', '¡Hasta pronto!'],
    'cuenta_borrada' => ['correcto', 'Tu cuenta se ha borrado. ¡Gracias por jugar con nosotros!'],
]);
$tituloPagina = 'Clientes · Entrar';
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
                <h1>¡Tu próxima partida empieza aquí!</h1>
                <p class="descripcion-intro">Reserva tu módulo, mira cuántos sitios libres hay ahora mismo y consulta tus partidas.</p>
            </div>
            <p class="pie-intro">ABIERTO 24 HORAS · MARIO DAW WORLD</p>
        </section>

        <section class="principal-acceso">
            <div class="tarjeta">
                <div class="encabezado-tarjeta">
                    <p class="etiqueta">CLIENTES</p>
                    <h2>Entrar</h2>
                    <p>¿Aún no tienes cuenta? <a href="registro.php">Créala en un minuto</a>.</p>
                </div>

                <?php pintarAviso($mensaje); ?>

                <!-- novalidate: el navegador no comprueba nada; el servidor valida y devuelve el error. -->
                <form class="formulario-apilado" action="procesos/cliente_login.php" method="post" novalidate>
                    <div class="campo">
                        <label for="email">Correo electrónico</label>
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="120" value="<?= e($emailEscrito) ?>" autofocus>
                    </div>
                    <div class="campo">
                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" autocomplete="current-password">
                    </div>
                    <button class="boton boton-principal boton-completo" type="submit">Entrar</button>
                </form>

                <p class="nota-acceso">¿Trabajas aquí? <a href="../index/login.php">Acceso del personal</a></p>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/../index/scripts.php'; ?>
</body>
</html>
