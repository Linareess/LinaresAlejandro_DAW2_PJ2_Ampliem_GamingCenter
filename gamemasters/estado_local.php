<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_momento_actual.php';
require_once __DIR__ . '/../consultas/obtener_modulos_operativos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$conexion = exigirAcceso('salas');
$momento = obtenerMomentoActual($conexion);
$modulos = obtenerModulosOperativos($conexion, $momento);
$totales = ['libre' => 0, 'ocupado' => 0, 'reservado' => 0];
$estados = [];
$salas = [];

foreach ($modulos as $modulo) {
    $estado = $modulo['estado'];
    $totales[$estado]++;
    $idSala = (int) $modulo['id_sala'];
    if (!isset($salas[$idSala])) {
        $salas[$idSala] = ['id' => $idSala, 'libres' => 0, 'modulos' => 0];
    }
    $salas[$idSala]['modulos']++;
    if ($estado === 'libre') {
        $salas[$idSala]['libres']++;
    }
    $estados[] = [
        'id' => (int) $modulo['id_modulo'],
        'estado' => $estado,
        'bloqueado' => $modulo['proxima_reserva'] !== null
            && strtotime($modulo['proxima_reserva']) - strtotime($momento) <= MINUTOS_BLOQUEO_RESERVA * 60,
        'firma' => $estado . ':' . ($modulo['id_ocupacion'] ?? '-') . ':' . ($modulo['id_reserva'] ?? '-'),
    ];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
echo json_encode([
    'totales' => $totales,
    'modulos' => $estados,
    'salas' => array_values($salas),
], JSON_THROW_ON_ERROR);
