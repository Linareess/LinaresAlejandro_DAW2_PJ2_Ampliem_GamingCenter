<?php

// Mensajes que se enseñan después de una acción (?resultado=...). Formato: código => [tipo, texto].
// Cada página tiene sus propios mensajes y añade los comunes con el operador +:
//     mensajeResultado(MENSAJES_PUESTOS + ['mi_codigo' => ['correcto', '...']])
// Lo que ya esté en la página tiene prioridad sobre lo común.

// Los de cualquier página.
const MENSAJES_COMUNES = [
    'guardado' => ['correcto', 'Cambios guardados.'],
    'datos_invalidos' => ['error', 'Falta algún dato o no es correcto. Revisa el formulario.'],
    'duplicado' => ['error', 'Ese nombre o código ya existe. Usa otro.'],
    'no_encontrado' => ['error', 'No se ha encontrado lo que buscabas. Recarga la página.'],
    'error_bd' => ['error', 'No se ha podido guardar. Inténtalo de nuevo y, si sigue fallando, avisa a administración.'],
];

// Los de mover puestos, registrar averías y el almacén: los usan el panel de salas, «Ajustar puestos» y el almacén.
const MENSAJES_PUESTOS = [
    'puesto_movido' => ['correcto', 'Distribución actualizada.'],
    'enviado_incidencia' => ['correcto', 'Avería registrada. El puesto está en el almacén y mantenimiento ya la puede ver.'],
    'enviado_incidencia_sin_sitio' => ['alerta', 'Avería registrada, pero el grupo se ha quedado con menos puestos de los necesarios. Avisa al grupo.'],
    'enviado_almacen' => ['correcto', 'Puesto devuelto al almacén.'],
    'puesto_en_uso' => ['error', 'Ese puesto no se puede quitar: su grupo se quedaría sin sitio.'],
    'puesto_averiado' => ['error', 'Ese puesto tiene una incidencia. Hay que repararlo antes de colocarlo.'],
    'modulo_no_disponible' => ['error', 'Ese módulo no está disponible.'],
    'sin_cambios' => ['error', 'No había nada que cambiar.'],
    'solo_admin' => ['error', 'Solo el administrador o un gamemaster puede colocar un puesto del almacén.'],
    'motivo_obligatorio' => ['error', 'Elige un puesto y el tipo de problema.'],
    'motivo_invalido' => ['error', 'Solo se pueden registrar problemas del equipo.'],
    'nota_obligatoria' => ['error', 'Para «Otro problema» escribe una nota explicando qué pasa.'],
    'nota_invalida' => ['error', 'La nota es demasiado larga (máximo 200 caracteres).'],
    'distribucion_deshacida' => ['correcto', 'Se han restaurado los cambios de distribución de esta sesión.'],
    'deshacer_conflicto' => ['error', 'No se pudo restaurar todo: la distribución cambió o dejaría una partida sin puestos. Revisa los módulos e inténtalo de nuevo.'],
];
