<?php

require_once __DIR__ . '/obtener_modulo_para_uso.php';
require_once __DIR__ . '/grupo_jugando_en_conflicto.php';

// Para las reservas que hace el CLIENTE. El cliente pide un número de PUESTOS (y, si quiere,
// un tipo de zona: PC, simuladores/consolas, VIP). Aquí busco un módulo de cualquier sala de
// esa zona donde quepan esos puestos y que esté libre en ese horario.
// Descarto también los que tienen un grupo jugando ahora cuando la reserva empieza enseguida.
// Elijo el más ajustado (el de menos puestos que sirva) para no gastar un módulo grande con
// un grupo pequeño, y dejo para el final los que ahora tienen a un grupo jugando.
// Se llama DENTRO de una transacción: los candidatos quedan bloqueados (FOR UPDATE) hasta el
// commit, así dos clientes no pueden quedarse el mismo módulo a la vez.
// $idZona = null significa «cualquier zona».
// Devuelve los datos del módulo (como obtenerModuloParaUso) o null si no hay ninguno libre.
function buscarModuloLibre(PDO $conexion, ?int $idZona, int $puestos, string $inicio, string $fin): ?array
{
    $filtroZona = '';
    $parametros = ['puestos' => $puestos];
    if ($idZona !== null) {
        $filtroZona = ' AND s.id_zona = :id_zona';
        $parametros['id_zona'] = $idZona;
    }

    $candidatos = $conexion->prepare(
        "SELECT m.id_modulo
         FROM modulos AS m
         INNER JOIN salas AS s ON s.id_sala = m.id_sala AND s.activo = 1
         INNER JOIN zonas AS z ON z.id_zona = s.id_zona AND z.activo = 1
         INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo AND tm.activo = 1
         WHERE m.activo = 1 {$filtroZona}
           AND (SELECT COUNT(*) FROM puestos_juego AS p
                WHERE p.id_modulo = m.id_modulo AND p.estado = 'operativo') >= :puestos
         ORDER BY
           (SELECT COUNT(*) FROM ocupaciones AS o WHERE o.id_modulo = m.id_modulo AND o.fecha_fin IS NULL),
           (SELECT COUNT(*) FROM puestos_juego AS p
            WHERE p.id_modulo = m.id_modulo AND p.estado = 'operativo'),
           m.codigo
         FOR UPDATE"
    );
    $candidatos->execute($parametros);

    $solape = $conexion->prepare(
        'SELECT id_reserva FROM reservas
         WHERE id_modulo = :id_modulo AND cancelada_en IS NULL
           AND fecha_inicio < :fin AND fecha_fin > :inicio
         LIMIT 1'
    );

    foreach ($candidatos->fetchAll(PDO::FETCH_COLUMN) as $idModulo) {
        $solape->execute(['id_modulo' => $idModulo, 'inicio' => $inicio, 'fin' => $fin]);
        // Tampoco sirve un módulo con un grupo jugando ahora si la reserva empieza enseguida.
        if (!$solape->fetch() && !hayGrupoJugandoEnConflicto($conexion, (int) $idModulo, $inicio)) {
            return obtenerModuloParaUso($conexion, (int) $idModulo);
        }
    }

    return null;
}
