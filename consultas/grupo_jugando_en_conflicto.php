<?php

require_once __DIR__ . '/../config/ajustes.php';

// ¿Hay ahora mismo un grupo jugando en el módulo (una ocupación sin cerrar) y la reserva que
// quiero hacer empieza dentro de los próximos MINUTOS_BLOQUEO_RESERVA minutos?
// Es la misma regla que ya aplica ocupar.php al revés: una ocupación no tiene hora de fin, así
// que no se sabe cuándo se irá el grupo, y no se puede prometer el módulo a otro grupo que llega
// enseguida. Si la reserva empieza más tarde, se acepta: el grupo habrá terminado para entonces.
function hayGrupoJugandoEnConflicto(PDO $conexion, int $idModulo, string $inicio): bool
{
    $consulta = $conexion->prepare(
        'SELECT id_ocupacion FROM ocupaciones
         WHERE id_modulo = :id_modulo AND fecha_fin IS NULL
           AND :inicio < NOW() + INTERVAL ' . MINUTOS_BLOQUEO_RESERVA . ' MINUTE
         LIMIT 1'
    );
    $consulta->execute(['id_modulo' => $idModulo, 'inicio' => $inicio]);

    return $consulta->fetch() !== false;
}
