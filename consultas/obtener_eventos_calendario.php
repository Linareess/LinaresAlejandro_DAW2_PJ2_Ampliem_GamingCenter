<?php

// Consultas del calendario. Un «evento» es una reserva o una ocupación directa (un grupo que
// llegó sin reserva). Las dos se pintan igual: un bloque en la franja en la que el módulo se usa.

// Eventos que tocan un día. Una reserva que empieza el día 10 y acaba el 11 sale en los dos.
// Salen también las reservas CANCELADAS (estado «cancelada»), para poder ver que ese hueco estuvo
// reservado y se liberó. Una ocupación sin cerrar tiene fecha_fin NULL y «abierta» = 1: todavía
// no se sabe cuándo acabará, y de eso se encarga la página al dibujarla.
function obtenerEventosDelDia(PDO $conexion, string $dia): array
{
    $inicioDia = $dia . ' 00:00:00';
    $finDia = date('Y-m-d', strtotime($dia . ' +1 day')) . ' 00:00:00';

    $consulta = $conexion->prepare(
        "SELECT 'reserva' AS origen, r.id_reserva AS id, r.id_modulo, r.id_usuario,
                r.fecha_inicio, r.fecha_fin, r.num_jugadores, 0 AS abierta,
                r.nombre_usuario_snapshot AS gamemaster,
                CONCAT_WS(' ', c.nombre, c.apellido) AS cliente,
                CASE
                    WHEN r.cancelada_en IS NOT NULL THEN 'cancelada'
                    WHEN r.fecha_inicio > NOW() THEN 'pendiente'
                    WHEN r.fecha_fin > NOW() THEN 'en_curso'
                    ELSE 'finalizada'
                END AS estado
         FROM reservas AS r
         LEFT JOIN clientes AS c ON c.id_cliente = r.id_cliente
         WHERE r.fecha_inicio < :fin1 AND r.fecha_fin > :inicio1
         UNION ALL
         SELECT 'ocupacion', o.id_ocupacion, o.id_modulo, o.id_usuario,
                o.fecha_inicio, o.fecha_fin, o.num_jugadores,
                CASE WHEN o.fecha_fin IS NULL THEN 1 ELSE 0 END,
                o.nombre_usuario_snapshot,
                CONCAT_WS(' ', c.nombre, c.apellido),
                CASE WHEN o.fecha_fin IS NULL THEN 'en_curso' ELSE 'finalizada' END
         FROM ocupaciones AS o
         LEFT JOIN clientes AS c ON c.id_cliente = o.id_cliente
         WHERE o.fecha_inicio < :fin2 AND (o.fecha_fin IS NULL OR o.fecha_fin > :inicio2)
         ORDER BY fecha_inicio"
    );
    $consulta->execute(['fin1' => $finDia, 'inicio1' => $inicioDia, 'fin2' => $finDia, 'inicio2' => $inicioDia]);

    return $consulta->fetchAll();
}

// Cuántas reservas hay cada día de un mes (para el número pequeño de cada casilla).
// Devuelve ['2026-12-10' => 3, ...]. Cuento una reserva en cada día que toca.
function contarReservasPorDia(PDO $conexion, string $primerDiaMes): array
{
    $primerDiaSiguiente = date('Y-m-d', strtotime($primerDiaMes . ' +1 month'));

    $consulta = $conexion->prepare(
        'SELECT fecha_inicio, fecha_fin FROM reservas
         WHERE cancelada_en IS NULL AND fecha_inicio < :fin AND fecha_fin > :inicio'
    );
    $consulta->execute(['fin' => $primerDiaSiguiente . ' 00:00:00', 'inicio' => $primerDiaMes . ' 00:00:00']);

    $cuentas = [];
    foreach ($consulta->fetchAll() as $reserva) {
        $dia = substr($reserva['fecha_inicio'], 0, 10);
        // Último día que toca: si acaba justo a las 00:00, ese día ya no cuenta.
        $ultimo = date('Y-m-d', strtotime($reserva['fecha_fin'] . ' -1 second'));
        while ($dia <= $ultimo) {
            if ($dia >= $primerDiaMes && $dia < $primerDiaSiguiente) {
                if (!isset($cuentas[$dia])) {
                    $cuentas[$dia] = 0;
                }
                $cuentas[$dia]++;
            }
            $dia = date('Y-m-d', strtotime($dia . ' +1 day'));
        }
    }

    return $cuentas;
}

// Qué puede hacer la persona que mira el calendario con un evento. Devuelve 'cancelar',
// 'terminar' o '' (nada). Son las mismas reglas que en la página de Reservas, y los procesos
// las vuelven a comprobar en el servidor:
//  - cancelar: reserva pendiente; el gamemaster las suyas y las online, el admin cualquiera;
//  - terminar: reserva en curso; el gamemaster que la hizo, o cualquiera si es online.
function accionDelEvento(array $evento): string
{
    if ($evento['origen'] !== 'reserva') {
        return '';
    }
    $esOnline = $evento['id_usuario'] === null;
    $esMia = !$esOnline && (int) $evento['id_usuario'] === idUsuarioSesion();

    if ($evento['estado'] === 'pendiente' && puedeAcceder('reservas_cancelar')) {
        if (rolUsuarioSesion() === 'admin' || $esMia || $esOnline) {
            return 'cancelar';
        }
    }
    if ($evento['estado'] === 'en_curso' && puedeAcceder('reservas_gestionar') && ($esMia || $esOnline)) {
        return 'terminar';
    }

    return '';
}

// Todos los módulos activos con su sala y su zona, en el orden del local.
function obtenerModulosParaCalendario(PDO $conexion): array
{
    return $conexion->query(
        'SELECT m.id_modulo, m.codigo, tm.nombre AS tipo,
                s.id_sala, s.nombre AS sala, z.id_zona, z.nombre AS zona
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
         WHERE m.activo = 1
         ORDER BY z.id_zona, s.id_sala, m.codigo'
    )->fetchAll();
}

// Minuto del día (0 a 1440) en el que cae una fecha, para colocar el bloque en la línea del tiempo.
// Si la fecha es de un día anterior vale 0 (el bloque empieza en el borde izquierdo) y si es de
// un día posterior vale 1440 (llega hasta el borde derecho).
function minutoDelDia(string $fechaHora, string $dia): int
{
    $diaFecha = substr($fechaHora, 0, 10);
    if ($diaFecha < $dia) {
        return 0;
    }
    if ($diaFecha > $dia) {
        return 1440;
    }

    return (int) substr($fechaHora, 11, 2) * 60 + (int) substr($fechaHora, 14, 2);
}

// Convierte los eventos de un día en bloques para la línea del tiempo, agrupados por módulo.
// $desdeVentana y $hastaVentana son los minutos del día que se están enseñando (0 a 1440 si se
// ve el día entero; menos si se hace zoom a una parte). Cada bloque lleva su posición en
// porcentaje de esa ventana y el «carril» en el que va: si dos eventos del mismo módulo se
// pisan en el tiempo (por ejemplo una reserva y un grupo sin reserva) no se dibujan uno
// encima del otro, sino en carriles distintos, uno debajo de otro.
// Devuelve [id_modulo => ['carriles' => n, 'bloques' => [...]]].
function colocarEventosEnLineaDeTiempo(array $eventos, string $dia, string $ahora, int $desdeVentana, int $hastaVentana): array
{
    $hoy = substr($ahora, 0, 10);
    $anchoVentana = $hastaVentana - $desdeVentana;
    $resultado = [];
    $finDeCarril = [];   // por módulo: en qué minuto acaba lo último que hay en cada carril

    foreach ($eventos as $evento) {
        $idModulo = (int) $evento['id_modulo'];
        $desde = minutoDelDia($evento['fecha_inicio'], $dia);

        // Cada evento se dibuja con una o dos piezas: [desde, hasta, clase].
        $piezas = [];
        $hasta = 0;
        $ayuda = formatoHora($evento['fecha_inicio']) . '–' . formatoHora($evento['fecha_fin']);

        if ((int) $evento['abierta'] === 1) {
            // Grupo sin reserva que sigue jugando: no se sabe cuándo acabará.
            //  - día pasado: estuvo ocupado todo el día (sigue abierto hoy);
            //  - hoy: ocupado hasta ahora y, desde ahora, «sin hora de fin» (rayado);
            //  - día futuro: todo el día «sin hora de fin».
            $hasta = 1440;
            $ayuda = 'Desde ' . formatoHora($evento['fecha_inicio']) . ' · sin hora de fin';
            if ($dia < $hoy) {
                $piezas[] = [$desde, 1440, 'evento-ocupacion'];
            } elseif ($dia === $hoy) {
                $minutoAhora = minutoDelDia($ahora, $dia);
                $piezas[] = [$desde, $minutoAhora, 'evento-ocupacion'];
                $piezas[] = [$minutoAhora, 1440, 'evento-ocupacion evento-abierto'];
            } else {
                $desde = 0;
                $piezas[] = [0, 1440, 'evento-ocupacion evento-abierto'];
            }
        } else {
            $hasta = minutoDelDia($evento['fecha_fin'], $dia);
            $clase = 'evento-' . $evento['estado'];
            if ($evento['origen'] === 'ocupacion') {
                $clase = 'evento-ocupacion';
            }
            $piezas[] = [$desde, $hasta, $clase];
        }

        $ayuda .= ' · ' . (int) $evento['num_jugadores'] . ' jugador(es)';
        if ($evento['cliente'] !== null && $evento['cliente'] !== '') {
            $ayuda .= ' · ' . $evento['cliente'];
        }
        if ($evento['estado'] === 'cancelada') {
            $ayuda = 'CANCELADA · ' . $ayuda;
        }

        // Carril: el primero donde lo anterior ya haya acabado cuando empieza este evento.
        if (!isset($finDeCarril[$idModulo])) {
            $finDeCarril[$idModulo] = [];
        }
        $carril = 0;
        while (isset($finDeCarril[$idModulo][$carril]) && $finDeCarril[$idModulo][$carril] > $desde) {
            $carril++;
        }
        $finDeCarril[$idModulo][$carril] = $hasta;

        if (!isset($resultado[$idModulo])) {
            $resultado[$idModulo] = ['carriles' => 1, 'bloques' => []];
        }

        // Recorto cada pieza a la ventana que se está viendo y la paso a porcentajes.
        foreach ($piezas as $pieza) {
            $izquierda = max($pieza[0], $desdeVentana);
            $derecha = min($pieza[1], $hastaVentana);
            if ($derecha <= $izquierda) {
                continue;
            }
            $ancho = ($derecha - $izquierda) / $anchoVentana * 100;
            if ($ancho < 0.8) {
                $ancho = 0.8;
            }
            // La fila solo crece si este bloque se ve de verdad en la ventana.
            if ($carril + 1 > $resultado[$idModulo]['carriles']) {
                $resultado[$idModulo]['carriles'] = $carril + 1;
            }
            $resultado[$idModulo]['bloques'][] = [
                'izquierda' => ($izquierda - $desdeVentana) / $anchoVentana * 100,
                'ancho' => $ancho,
                'clase' => $pieza[2],
                'carril' => $carril,
                'ayuda' => $ayuda,
                'jugadores' => (int) $evento['num_jugadores'],
                'evento' => $evento,
            ];
        }
    }

    return $resultado;
}
