<?php

require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/ajustes.php';
require_once __DIR__ . '/utilidades.php';

// Red de seguridad: si salta un error que nadie ha controlado, lo guardo en el log del servidor
// y al usuario le enseño un mensaje claro en vez de un «Fatal error» con datos técnicos.
function manejarErrorNoControlado(Throwable $error): void
{
    error_log('Error no controlado: ' . $error->getMessage() . ' en ' . $error->getFile() . ':' . $error->getLine());
    http_response_code(500);

    // 42S02 = falta una tabla, 42S22 = falta una columna: la base de datos no está actualizada.
    $codigo = (string) $error->getCode();
    if ($error instanceof PDOException && ($codigo === '42S02' || $codigo === '42S22')) {
        echo 'La base de datos no está actualizada. Importa sql/db_pj2_ampliem_gamingCenter.sql.';
        return;
    }
    echo 'Ha ocurrido un error inesperado. Avisa a administración.';
}
set_exception_handler('manejarErrorNoControlado');

// QUIÉN PUEDE HACER QUÉ. Lo decido en un único sitio: las páginas, los procesos y el menú
// consultan esta lista, así no hay permisos repartidos por todo el código.
const PERMISOS = [
    'resumen'            => ['admin', 'gerente'],
    'salas'              => ['gamemaster'],                       // ocupar y liberar módulos
    'reservas'           => ['admin', 'gerente', 'gamemaster'],   // ver las reservas
    'reservas_gestionar' => ['gamemaster'],                       // crear y terminar las suyas
    'reservas_cancelar'  => ['admin', 'gamemaster'],              // admin puede cancelar cualquiera
    'mover_puestos'      => ['admin', 'mantenimiento', 'gamemaster'], // traer un puesto de otro módulo
    'enviar_almacen'     => ['admin', 'mantenimiento', 'gamemaster'], // LLEVAR un puesto al almacén (con motivo)
    'sacar_almacen'      => ['admin', 'gamemaster'],              // SACAR un puesto listo del almacén y ponerlo en un módulo
    'resolver_incidencia' => ['admin', 'mantenimiento'],          // marcar un puesto como reparado
    'inventario'         => ['admin', 'mantenimiento', 'gamemaster'], // VER el almacén y sus incidencias (el gamemaster solo consulta)
    'gestionar_almacen'  => ['admin'],                            // dar de alta y de baja puestos del almacén
    'historial'          => ['admin', 'gerente', 'gamemaster'],
    'estructura'         => ['admin'],                            // zonas, salas, tipos y módulos
    'usuarios'           => ['admin'],                            // personal del local
    'clientes'           => ['admin', 'gerente', 'gamemaster'],   // CONSULTAR los datos de los clientes (y saltar a sus reservas)
    'clientes_gestionar' => ['admin'],                            // crear, editar y eliminar clientes
];

// Página a la que va cada rol al entrar.
const INICIO_POR_ROL = [
    'admin' => 'admin/administracion.php',
    'gerente' => 'admin/administracion.php',
    'gamemaster' => 'gamemasters/panel_gamemaster.php',
    'mantenimiento' => 'index/inventario_puestos.php',
];

// Menú principal: solo se muestran los enlaces que el rol tiene permitidos.
// 'incluye' = otras páginas que pertenecen a esa opción (para marcarla como la actual).
const MENU_PRINCIPAL = [
    ['archivo' => 'admin/administracion.php', 'texto' => 'Resumen', 'seccion' => 'resumen'],
    ['archivo' => 'gamemasters/panel_gamemaster.php', 'texto' => 'Salas', 'seccion' => 'salas', 'incluye' => ['adaptar_modulo.php']],
    ['archivo' => 'index/reservas.php', 'texto' => 'Reservas', 'seccion' => 'reservas'],
    ['archivo' => 'index/calendario.php', 'texto' => 'Calendario', 'seccion' => 'reservas'],
    ['archivo' => 'index/inventario_puestos.php', 'texto' => 'Almacén', 'seccion' => 'inventario', 'incluye' => ['adaptar_modulo.php']],
    ['archivo' => 'index/clientes.php', 'texto' => 'Clientes', 'seccion' => 'clientes'],
    ['archivo' => 'index/historial.php', 'texto' => 'Historial', 'seccion' => 'historial'],
    ['archivo' => 'admin/gestion_estructura_local.php', 'texto' => 'Local', 'seccion' => 'estructura'],
    ['archivo' => 'admin/gestion_usuarios.php', 'texto' => 'Personal', 'seccion' => 'usuarios'],
];

const NOMBRES_ROL = [
    'admin' => 'Administración',
    'gerente' => 'Gerencia',
    'gamemaster' => 'Gamemaster',
    'mantenimiento' => 'Mantenimiento',
];

function puedeAcceder(string $seccion): bool
{
    if (!isset(PERMISOS[$seccion])) {
        return false;
    }

    return in_array(rolUsuarioSesion(), PERMISOS[$seccion], true);
}

// La opción del menú que corresponde a la página actual: primero la que se llama igual
// y, si no hay, la primera permitida cuyo 'incluye' la contiene (por ejemplo, «Ajustar puestos»).
function archivoMenuActual(string $pagina): string
{
    foreach (MENU_PRINCIPAL as $enlace) {
        if (basename($enlace['archivo']) === $pagina && puedeAcceder($enlace['seccion'])) {
            return $enlace['archivo'];
        }
    }
    foreach (MENU_PRINCIPAL as $enlace) {
        if (in_array($pagina, $enlace['incluye'] ?? [], true) && puedeAcceder($enlace['seccion'])) {
            return $enlace['archivo'];
        }
    }

    return '';
}

function paginaInicioRol(string $rol): string
{
    if (!isset(INICIO_POR_ROL[$rol])) {
        return 'index/login.php';
    }

    return INICIO_POR_ROL[$rol];
}

function nombreRol(string $rol): string
{
    if (!isset(NOMBRES_ROL[$rol])) {
        return $rol;
    }

    return NOMBRES_ROL[$rol];
}

// Para las PÁGINAS y los PROCESOS: exijo sesión y permiso. Todo en un solo sitio, de arriba abajo:
//   1) hay sesión iniciada; 2) la cuenta sigue existiendo y leo su rol de la base de datos
//   (así, si el admin cambia el rol o elimina la cuenta, se aplica en la siguiente petición);
//   3) el rol tiene permiso para esta sección (matriz PERMISOS). Si no, lo mando a su página de inicio.
// Devuelve la conexión a la base de datos para que quien la llama la use.
function exigirAcceso(string $seccion): PDO
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['usuario']['id_usuario'], $_SESSION['usuario']['rol'])) {
        header('Location: ' . rutaAplicacion('index/login.php'));
        exit;
    }

    $conexion = obtenerConexion();
    $consulta = $conexion->prepare(
        'SELECT r.nombre AS rol
         FROM usuarios AS u
         INNER JOIN roles AS r ON r.id_rol = u.id_rol
         WHERE u.id_usuario = ?'
    );
    $consulta->execute([(int) $_SESSION['usuario']['id_usuario']]);
    $cuenta = $consulta->fetch();
    if (!$cuenta) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . rutaAplicacion('index/login.php') . '?error=cuenta_borrada');
        exit;
    }
    $_SESSION['usuario']['rol'] = $cuenta['rol'];

    if (!isset(PERMISOS[$seccion]) || !in_array($cuenta['rol'], PERMISOS[$seccion], true)) {
        header('Location: ' . rutaAplicacion(paginaInicioRol($cuenta['rol'])));
        exit;
    }

    return $conexion;
}
