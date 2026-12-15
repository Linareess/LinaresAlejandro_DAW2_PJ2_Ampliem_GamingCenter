<?php

// Valores de configuración de la aplicación en un único sitio.

// Se añade a las URLs del CSS y JS (?v=...) para que el navegador
// descargue la versión nueva cuando cambian. Cambiarla al tocar estilos o scripts.
const VERSION_ASSETS = '20261213-sin-js-validacion';

// Las reservas se hacen en franjas de 15 minutos (900 segundos).
const MINUTOS_FRANJA = 15;

// Un módulo se marca como "Reservado" si tiene una reserva que empieza en las próximas X horas.
const HORAS_AVISO_RESERVA = 12;

// Un módulo no se puede ocupar «sin reserva» si tiene una reserva que empieza en los próximos X minutos
// (una ocupación no tiene hora de fin y pisaría a los clientes que van a llegar).
const MINUTOS_BLOQUEO_RESERVA = 60;

// Motivos para llevar un puesto de juego al almacén. Los cuatro primeros abren una incidencia
// (el puesto no se puede volver a colocar hasta que se repare); 'sobrante' es solo una devolución.
const MOTIVOS_ALMACEN = [
    'averia' => 'Avería: no funciona',
    'periferico' => 'Pantalla, teclado, ratón o mando dañado',
    'revision' => 'Revisión o limpieza',
    'otra' => 'Otro problema (explícalo en la nota)',
    'sobrante' => 'Sobra en este módulo (no tiene ningún problema)',
];

const MOTIVOS_INCIDENCIA = [
    'averia' => 'Avería: no funciona',
    'periferico' => 'Pantalla, teclado, ratón o mando dañado',
    'revision' => 'Revisión o limpieza',
    'otra' => 'Otro problema (explícalo en la nota)',
];

// Imagen de sala: tamaño máximo y formatos permitidos (MIME real => extensión).
const IMAGEN_SALA_MAX_BYTES = 2 * 1024 * 1024;
const IMAGEN_SALA_TIPOS = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
