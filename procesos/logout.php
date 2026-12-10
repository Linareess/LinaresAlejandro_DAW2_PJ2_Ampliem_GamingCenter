<?php

require_once __DIR__ . '/../config/sesion.php';

iniciarSesion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cerrarSesion();
}

redirigirLogin();
