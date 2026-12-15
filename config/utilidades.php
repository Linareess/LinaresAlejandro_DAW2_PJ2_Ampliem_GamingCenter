<?php

// Funciones pequeñas que se usan en muchas páginas y procesos.

require_once __DIR__ . '/mensajes.php';

// Escapa un texto antes de mostrarlo en HTML (evita XSS).
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Construye una URL desde la raíz de la aplicación, también desde páginas anidadas por rol.
function rutaAplicacion(string $ruta = ''): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $directorios = explode('/', trim(dirname($script), '/'));
    $carpetasRol = ['admin', 'clientes', 'gamemasters', 'index', 'procesos'];

    while ($directorios !== [] && in_array(end($directorios), $carpetasRol, true)) {
        array_pop($directorios);
    }

    $base = implode('/', $directorios);
    $destino = trim($ruta, '/');

    return '/' . ($base !== '' ? $base . '/' : '') . $destino;
}

// Redirige a otra página. Si se indica un resultado, se añade como ?resultado=...
// para que la página de destino muestre el mensaje correspondiente.
// Si la ruta lleva un ancla (#seccion), el parámetro se coloca antes del #.
function redirigir(string $ruta, string $resultado = ''): void
{
    $ancla = '';
    $posicionAncla = strpos($ruta, '#');
    if ($posicionAncla !== false) {
        $ancla = substr($ruta, $posicionAncla);
        $ruta = substr($ruta, 0, $posicionAncla);
    }

    if ($resultado !== '') {
        $separador = strpos($ruta, '?') === false ? '?' : '&';
        $ruta = $ruta . $separador . 'resultado=' . urlencode($resultado);
    }

    header('Location: ' . $ruta . $ancla);
    exit;
}

// Deshace la transacción abierta (si la hay) y redirige con un mensaje.
function cancelarYRedirigir(PDO $conexion, string $ruta, string $resultado): void
{
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    redirigir($ruta, $resultado);
}

// Si falla la base de datos: guarda el detalle en el log, deshace la transacción y avisa con un mensaje sencillo.
function errorBaseDatos(PDO $conexion, PDOException $error, string $contexto, string $volver): void
{
    error_log($contexto . ': ' . $error->getMessage());
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    // El código 23000 significa que se ha repetido un valor único (nombre, código, usuario...).
    if ($error->getCode() === '23000') {
        redirigir($volver, 'duplicado');
    }
    redirigir($volver, 'error_bd');
}

// Devuelve el número si es un entero mayor que 0; si no, null.
function enteroPositivo($valor): ?int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT);
    if ($numero === false || $numero < 1) {
        return null;
    }

    return $numero;
}

// Devuelve el texto recibido sin espacios al principio ni al final ('' si no es texto).
function textoRecibido($valor): string
{
    if (!is_string($valor)) {
        return '';
    }

    return trim($valor);
}

// Texto obligatorio, con longitud máxima y sin caracteres raros (de control o UTF-8 inválido).
function textoValido(string $texto, int $maximo): bool
{
    if ($texto === '' || mb_strlen($texto, 'UTF-8') > $maximo) {
        return false;
    }
    if (preg_match('//u', $texto) !== 1) {
        return false;
    }

    return preg_match('/[\x00-\x1F\x7F]/u', $texto) === 0;
}

// Nota opcional de hasta 200 caracteres, sin caracteres de control. Vale vacía.
function notaValida(string $nota): bool
{
    if ($nota === '') {
        return true;
    }

    return mb_strlen($nota, 'UTF-8') <= 200 && preg_match('//u', $nota) === 1 && preg_match('/[\x00-\x1F\x7F]/u', $nota) === 0;
}

// Fecha con formato AAAA-MM-DD que exista de verdad (no vale 2026-02-31).
function fechaValida(string $fecha): bool
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
        return false;
    }

    return checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4));
}

// Lista de horas del día en pasos de 15 minutos: 00:00, 00:15 ... 23:45.
function horasDelDia(): array
{
    $horas = [];
    for ($minutos = 0; $minutos < 24 * 60; $minutos += MINUTOS_FRANJA) {
        $horas[] = sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    return $horas;
}

// Une un día y una hora del formulario en una fecha para MySQL ('AAAA-MM-DD HH:MM:00').
// Devuelve null si el día no es válido o la hora no es de la lista (pasos de 15 minutos).
function unirFechaHora(string $fecha, string $hora): ?string
{
    if (!fechaValida($fecha) || !in_array($hora, horasDelDia(), true)) {
        return null;
    }

    return $fecha . ' ' . $hora . ':00';
}

// Fecha de la base de datos en formato español: 07/12/2026 18:30.
function formatoFecha(?string $fecha): string
{
    if ($fecha === null) {
        return '';
    }

    return date('d/m/Y H:i', strtotime($fecha));
}

// Solo la hora (18:30).
function formatoHora(?string $fecha): string
{
    if ($fecha === null) {
        return '';
    }

    return date('H:i', strtotime($fecha));
}

// Busca el mensaje que corresponde a ?resultado=... Primero los de la página y luego los comunes.
function mensajeResultado(array $mensajesPagina): ?array
{
    $comunes = MENSAJES_COMUNES;

    $codigo = (string) ($_GET['resultado'] ?? '');
    if (isset($mensajesPagina[$codigo])) {
        return $mensajesPagina[$codigo];
    }
    if (isset($comunes[$codigo])) {
        return $comunes[$codigo];
    }

    return null;
}

// Pinta el aviso del resultado. app.js lo muestra además como ventana de SweetAlert.
function pintarAviso(?array $mensaje): void
{
    if ($mensaje === null) {
        return;
    }
    echo '<p class="aviso aviso-' . e($mensaje[0]) . '" role="status">' . e($mensaje[1]) . '</p>';
}
