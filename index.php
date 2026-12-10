<?php

require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/autorizacion.php';

iniciarSesion();

// Cada rol tiene su página de inicio (INICIO_POR_ROL); sin sesión, al login.
if (usuarioTieneSesion()) {
    header('Location: ' . rutaAplicacion(paginaInicioRol(rolUsuarioSesion())));
    exit;
}

header('Location: ' . rutaAplicacion('index/login.php'));
exit;
