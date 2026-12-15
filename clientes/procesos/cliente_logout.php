<?php

require_once __DIR__ . '/../../config/sesion_cliente.php';

iniciarSesion();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cerrarSesionCliente();
}

redirigir('../login.php', 'hasta_pronto');
