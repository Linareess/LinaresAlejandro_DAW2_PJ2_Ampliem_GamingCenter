<?php

require_once __DIR__ . '/../config/autorizacion.php';

iniciarSesion();

// Si ya hay sesión, no tiene sentido volver a entrar: a la página de inicio del rol.
if (usuarioTieneSesion()) {
    header('Location: ' . rutaAplicacion(paginaInicioRol(rolUsuarioSesion())));
    exit;
}

// Si el servidor rechazó el intento anterior, volvemos a poner el usuario que se escribió.
$usuarioEscrito = $_SESSION['login_usuario'] ?? '';
unset($_SESSION['login_usuario']);

// Mensajes de error que manda procesos/login.php (?error=...).
$erroresLogin = [
    'campos_vacios' => 'Escribe tu usuario y tu contraseña.',
    'credenciales' => 'Usuario o contraseña incorrectos.',
    'cuenta_borrada' => 'Tu cuenta ya no existe. Contacta con administración.',
    'rol' => 'La cuenta no tiene un rol válido. Contacta con administración.',
];
$codigoError = (string) ($_GET['error'] ?? '');
$errorLogin = $erroresLogin[$codigoError] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title>Iniciar sesión | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=<?= VERSION_ASSETS ?>">
</head>
<body class="pagina-acceso">
    <main class="disposicion-acceso">
        <section class="panel-intro" aria-labelledby="brand-title">
            <a class="marca" href="../index.php" aria-label="Mario DAW World, inicio">
                <img class="marca-imagen" src="../logo/logo.png" alt="Mario DAW World">
            </a>

            <div class="texto-intro">
                <p class="etiqueta">GESTIÓN DEL LOCAL</p>
                <h1 id="brand-title">¡Tu próxima partida empieza aquí!</h1>
                <p class="descripcion-intro">
                    Accede para consultar las salas y gestionar la disponibilidad de los módulos.
                </p>
            </div>

            <p class="pie-intro">PANEL DE CONTROL · MARIO DAW WORLD</p>
        </section>

        <section class="principal-acceso" aria-labelledby="login-title">
            <div class="tarjeta">
                <div class="encabezado-tarjeta">
                    <p class="etiqueta">ACCESO DE PERSONAL</p>
                    <h2 id="login-title">Iniciar sesión</h2>
                    <p>Introduce tus credenciales para entrar al centro de operaciones.</p>
                </div>

                <?php if ($errorLogin !== null): ?>
                    <p class="aviso aviso-error" role="alert"><?= e($errorLogin) ?></p>
                <?php endif; ?>

                <!-- novalidate: el navegador no comprueba nada; el servidor valida y devuelve el error. -->
                <form class="formulario-apilado" action="../procesos/login.php" method="post" novalidate>
                    <div class="campo">
                        <label for="username">Usuario</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            autocomplete="username"
                            placeholder="Tu nombre de usuario"
                            maxlength="30"
                            value="<?= e($usuarioEscrito) ?>"
                            autofocus
                        >
                    </div>

                    <div class="campo">
                        <label for="password">Contraseña</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Tu contraseña"
                        >
                    </div>

                    <button class="boton boton-principal boton-completo" type="submit">
                        Entrar al panel
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <p class="nota-acceso">Acceso exclusivo para el personal del Gaming Center.</p>
            </div>

            <!-- Los clientes tienen su propio portal: si llegan aquí, les mandamos allí. -->
            <div class="tarjeta tarjeta-clientes">
                <p class="etiqueta">¿VIENES A JUGAR?</p>
                <h2>Portal de clientes</h2>
                <p>Reserva tu módulo, consulta tus reservas y tus partidas.</p>
                <div class="botones-clientes">
                    <a class="boton boton-secundario" href="../clientes/login.php">Entrar como cliente</a>
                    <a class="boton boton-principal" href="../clientes/registro.php">Crear cuenta</a>
                </div>
            </div>
        </section>
    </main>
    <script src="../estilos/js/app.js?v=<?= VERSION_ASSETS ?>" defer></script>
</body>
</html>