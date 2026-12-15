<?php

require_once __DIR__ . '/../config/ajustes.php';
require_once __DIR__ . '/obtener_modulos_operativos.php';

// Para el portal de clientes: ¿hay sitio a cada hora de un día?
// Devuelvo, para cada tipo de puesto (zona), 24 casillas (una por hora) con un estado:
//   'pasada'  = esa hora ya ha acabado (solo pasa si el día es hoy);
//   'libre'   = hay al menos un módulo con tantos puestos como pide el cliente y libre toda esa hora;
//   'completo'= no hay ninguno.
// Solo cuento módulos libres: no devuelvo ningún dato de otros clientes.
// Un módulo con un grupo jugando sin hora de fin se considera ocupado en las horas que empiezan
// dentro de MINUTOS_BLOQUEO_RESERVA minutos (la misma regla que al reservar).
// Devuelve [id_zona => ['nombre' => ..., 'horas' => [0 => 'libre', 1 => 'completo', ...]]].
function obtenerDisponibilidadDia(PDO $conexion, string $dia, int $puestos, string $ahora): array
{
    // Módulos donde caben los puestos pedidos, agrupados por zona.
    $modulosPorZona = [];
    $zonas = [];
    foreach (obtenerModulosOperativos($conexion, $ahora) as $modulo) {
        if ((int) $modulo['capacidad'] < $puestos) {
            continue;
        }
        $idZona = (int) $modulo['id_zona'];
        $zonas[$idZona] = $modulo['zona'];
        // obtenerModulosOperativos puede repetir un módulo; me quedo con una sola fila por módulo.
        $modulosPorZona[$idZona][(int) $modulo['id_modulo']] = true;
    }

    // Reservas vigentes que tocan el día, por módulo.
    $inicioDia = $dia . ' 00:00:00';
    $finDia = date('Y-m-d', strtotime($dia . ' +1 day')) . ' 00:00:00';
    $consulta = $conexion->prepare(
        'SELECT id_modulo, fecha_inicio, fecha_fin FROM reservas
         WHERE cancelada_en IS NULL AND fecha_inicio < :fin AND fecha_fin > :inicio'
    );
    $consulta->execute(['fin' => $finDia, 'inicio' => $inicioDia]);
    $reservasPorModulo = [];
    foreach ($consulta->fetchAll() as $reserva) {
        $reservasPorModulo[(int) $reserva['id_modulo']][] = $reserva;
    }

    // Módulos con un grupo jugando ahora, sin hora de fin.
    $abiertos = [];
    foreach ($conexion->query('SELECT DISTINCT id_modulo FROM ocupaciones WHERE fecha_fin IS NULL')->fetchAll(PDO::FETCH_COLUMN) as $idModulo) {
        $abiertos[(int) $idModulo] = true;
    }
    $limiteAbiertos = date('Y-m-d H:i:s', strtotime($ahora . ' +' . MINUTOS_BLOQUEO_RESERVA . ' minutes'));

    $resultado = [];
    foreach ($modulosPorZona as $idZona => $modulos) {
        $horas = [];
        for ($hora = 0; $hora < 24; $hora++) {
            $inicio = sprintf('%s %02d:00:00', $dia, $hora);
            $fin = date('Y-m-d H:i:s', strtotime($inicio . ' +1 hour'));

            if ($fin <= $ahora) {
                $horas[$hora] = 'pasada';
                continue;
            }

            $estado = 'completo';
            foreach ($modulos as $idModulo => $unused) {
                if (isset($abiertos[$idModulo]) && $inicio < $limiteAbiertos) {
                    continue;
                }
                $libre = true;
                foreach ($reservasPorModulo[$idModulo] ?? [] as $reserva) {
                    if ($reserva['fecha_inicio'] < $fin && $reserva['fecha_fin'] > $inicio) {
                        $libre = false;
                        break;
                    }
                }
                if ($libre) {
                    $estado = 'libre';
                    break;
                }
            }
            $horas[$hora] = $estado;
        }
        $resultado[$idZona] = ['nombre' => $zonas[$idZona], 'horas' => $horas];
    }

    return $resultado;
}
