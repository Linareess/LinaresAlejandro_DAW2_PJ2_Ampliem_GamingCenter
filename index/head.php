<?php
// <head> común. Cada página define $tituloPagina antes de incluirlo.
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#050b1b">
    <title><?= e($tituloPagina ?? 'Mario DAW World') ?> | Mario DAW World</title>
    <link rel="icon" type="image/png" href="../logo/logo.png">
    <link rel="stylesheet" href="../estilos/css/estilos.css?v=<?= VERSION_ASSETS ?>">
</head>
