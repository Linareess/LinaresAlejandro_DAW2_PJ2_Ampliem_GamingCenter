<?php

// Ordeno los módulos por zona y sala y cuento cuántos hay libres, ocupados y reservados.
// Lo usan el panel de salas, el resumen y el portal, así los números salen siempre del mismo cálculo.
// Resultado:
//   $local['total']                         contadores de todo el local
//   $local['zonas'][idZona]                 nombre + contadores + salas
//   $local['zonas'][idZona]['salas'][idSala] datos de la sala + contadores + lista de módulos
function agruparModulosPorZona(array $salas, array $modulos): array
{
    $local = ['total' => contadoresVacios(), 'zonas' => []];

    // Primero todas las salas, para que también salgan las que aún no tienen módulos.
    foreach ($salas as $sala) {
        $idZona = (int) $sala['id_zona'];
        $idSala = (int) $sala['id_sala'];
        if (!isset($local['zonas'][$idZona])) {
            $local['zonas'][$idZona] = contadoresVacios();
            $local['zonas'][$idZona]['nombre'] = $sala['zona'];
            $local['zonas'][$idZona]['salas'] = [];
        }
        $datosSala = contadoresVacios();
        $datosSala['id_sala'] = $idSala;
        $datosSala['nombre'] = $sala['nombre'];
        $datosSala['imagen'] = $sala['imagen'];
        $datosSala['lista'] = [];
        $local['zonas'][$idZona]['salas'][$idSala] = $datosSala;
    }

    // Después cada módulo suma en su sala, en su zona y en el total.
    foreach ($modulos as $modulo) {
        $idZona = (int) $modulo['id_zona'];
        $idSala = (int) $modulo['id_sala'];
        if (!isset($local['zonas'][$idZona]['salas'][$idSala])) {
            continue;
        }
        $local['zonas'][$idZona]['salas'][$idSala]['lista'][] = $modulo;
        $local['zonas'][$idZona]['salas'][$idSala] = sumarModulo($local['zonas'][$idZona]['salas'][$idSala], $modulo);
        $local['zonas'][$idZona] = sumarModulo($local['zonas'][$idZona], $modulo);
        $local['total'] = sumarModulo($local['total'], $modulo);
    }

    return $local;
}

function contadoresVacios(): array
{
    return ['modulos' => 0, 'libre' => 0, 'ocupado' => 0, 'reservado' => 0, 'puestos' => 0, 'puestos_libres' => 0];
}

// Suma un módulo a unos contadores y devuelve los contadores actualizados.
function sumarModulo(array $contadores, array $modulo): array
{
    $contadores['modulos']++;
    $contadores[$modulo['estado']]++;
    $contadores['puestos'] += (int) $modulo['capacidad'];
    // Puestos libres = los de los módulos que ahora mismo están libres.
    if ($modulo['estado'] === 'libre') {
        $contadores['puestos_libres'] += (int) $modulo['capacidad'];
    }

    return $contadores;
}
