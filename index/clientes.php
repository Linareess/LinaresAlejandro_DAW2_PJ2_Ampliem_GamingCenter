<?php

require_once __DIR__ . '/../config/autorizacion.php';
require_once __DIR__ . '/../consultas/obtener_clientes_gestion.php';

// Clientes del portal. Todo el personal con acceso puede CONSULTAR sus datos y saltar a sus
// reservas (para resolver cualquier incidencia). Solo administración puede crear, editar y eliminar.
$conexion = exigirAcceso('clientes');
$puedeGestionar = puedeAcceder('clientes_gestionar');

$clientes = obtenerClientesGestion($conexion);

$mensaje = mensajeResultado([
    'guardado' => ['correcto', 'Cliente guardado.'],
    'cliente_eliminado' => ['correcto', 'Cliente eliminado. Sus reservas que no habían empezado se han cancelado y su historial se conserva sin datos personales.'],
    'datos_invalidos' => ['error', 'Revisa los datos: nombre y apellidos, un correo válido, teléfono de 9 a 15 cifras (opcional) y contraseña de 8 a 72 caracteres.'],
    'ya_registrado' => ['error', 'Ese correo o ese teléfono ya lo tiene otro cliente.'],
    'no_encontrado' => ['error', 'Ese cliente ya no existe.'],
]);

$tituloPagina = 'Clientes';
?>
<!DOCTYPE html>
<html lang="es">
<?php require __DIR__ . '/head.php'; ?>
<body class="pagina-aplicacion">
    <?php require __DIR__ . '/header.php'; ?>

    <main class="contenedor">
        <header class="encabezado-pagina">
            <div>
                <h1>Clientes</h1>
                <?php if ($puedeGestionar): ?>
                    <p class="texto-secundario">Cuentas del portal de clientes. Escribe en la fila lo que quieras cambiar y pulsa «Guardar», o guarda varias filas a la vez con la barra de abajo.</p>
                <?php else: ?>
                    <p class="texto-secundario">Datos de los clientes registrados. Para una incidencia con una reserva, pulsa «Ver reservas» en su fila.</p>
                <?php endif; ?>
            </div>
        </header>

        <?php pintarAviso($mensaje); ?>

        <?php if ($puedeGestionar): ?>
            <details class="bloque bloque-plegable">
                <summary>+ Crear un cliente nuevo</summary>
                <form class="formulario-linea" action="../admin/procesos/guardar_cliente.php" method="post" novalidate data-validacion
                      data-confirmacion="¿Crear este cliente?" data-boton="Sí, crear">
                    <div class="campo">
                        <label for="nuevo-nombre">Nombre</label>
                        <input id="nuevo-nombre" name="nombre" maxlength="50" required>
                    </div>
                    <div class="campo">
                        <label for="nuevo-apellido">Apellidos</label>
                        <input id="nuevo-apellido" name="apellido" maxlength="80" required>
                    </div>
                    <div class="campo">
                        <label for="nuevo-email">Correo</label>
                        <input id="nuevo-email" name="email" type="email" maxlength="120" autocomplete="off" required>
                    </div>
                    <div class="campo">
                        <label for="nuevo-telefono">Teléfono (opcional)</label>
                        <input id="nuevo-telefono" name="telefono" maxlength="20" inputmode="tel" autocomplete="off">
                    </div>
                    <div class="campo">
                        <label for="nueva-contrasena">Contraseña (mín. 8)</label>
                        <input id="nueva-contrasena" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <button class="boton boton-principal" type="submit">Crear cliente</button>
                </form>
            </details>
        <?php endif; ?>

        <section class="bloque">
            <?php
            $filtro = [
                'seccion' => 'clientes',
                'buscar' => 'Nombre, apellidos, correo o teléfono',
                'selects' => [
                    'reservas' => ['etiqueta' => 'Reservas', 'opciones' => ['con' => 'Con reservas vigentes', 'sin' => 'Sin reservas vigentes']],
                ],
            ];
            require __DIR__ . '/filtros/filtro_seccion.php';
            ?>

            <?php if (count($clientes) === 0): ?>
                <p class="sin-resultados">Todavía no hay clientes registrados.</p>
            <?php else: ?>
                <div class="tabla-desplazable">
                    <table class="tabla-datos <?= $puedeGestionar ? 'tabla-gestion' : '' ?>" data-paginar="10">
                        <thead>
                            <tr>
                                <th scope="col">Nombre</th><th scope="col">Apellidos</th><th scope="col">Correo</th><th scope="col">Teléfono</th>
                                <?php if ($puedeGestionar): ?><th scope="col">Nueva contraseña</th><?php endif; ?>
                                <th scope="col">Reservas</th><th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes as $cliente): ?>
                                <?php
                                $id = (int) $cliente['id_cliente'];
                                $formulario = 'editar-cliente-' . $id;
                                $vigentes = (int) $cliente['reservas_vigentes'];
                                $telefono = $cliente['telefono'] ?? '';
                                ?>
                                <tr data-filtro-item="clientes"
                                    data-filtro-texto="<?= e($cliente['nombre'] . ' ' . $cliente['apellido'] . ' ' . $cliente['email'] . ' ' . $telefono) ?>"
                                    data-filtro-reservas="<?= $vigentes > 0 ? 'con' : 'sin' ?>">
                                    <?php if ($puedeGestionar): ?>
                                        <td>
                                            <form id="<?= $formulario ?>" action="../admin/procesos/guardar_cliente.php" method="post" novalidate data-validacion data-lote="clientes"
                                                  data-confirmacion="¿Guardar los cambios de <?= e($cliente['nombre'] . ' ' . $cliente['apellido']) ?>?" data-boton="Sí, guardar">
                                                <input type="hidden" name="id" value="<?= $id ?>">
                                            </form>
                                            <label class="solo-lectura" for="nombre-<?= $id ?>">Nombre</label>
                                            <input form="<?= $formulario ?>" id="nombre-<?= $id ?>" name="nombre" value="<?= e($cliente['nombre']) ?>" maxlength="50" required>
                                        </td>
                                        <td>
                                            <label class="solo-lectura" for="apellido-<?= $id ?>">Apellidos</label>
                                            <input form="<?= $formulario ?>" id="apellido-<?= $id ?>" name="apellido" value="<?= e($cliente['apellido']) ?>" maxlength="80" required>
                                        </td>
                                        <td>
                                            <label class="solo-lectura" for="email-<?= $id ?>">Correo</label>
                                            <input form="<?= $formulario ?>" id="email-<?= $id ?>" name="email" type="email" value="<?= e($cliente['email']) ?>" maxlength="120" autocomplete="off" required>
                                        </td>
                                        <td>
                                            <label class="solo-lectura" for="telefono-<?= $id ?>">Teléfono</label>
                                            <input form="<?= $formulario ?>" id="telefono-<?= $id ?>" name="telefono" value="<?= e($telefono) ?>" maxlength="20" inputmode="tel" autocomplete="off">
                                        </td>
                                        <td>
                                            <label class="solo-lectura" for="password-<?= $id ?>">Nueva contraseña</label>
                                            <input form="<?= $formulario ?>" id="password-<?= $id ?>" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Vacío = no cambia">
                                        </td>
                                    <?php else: ?>
                                        <td data-titulo="Nombre"><?= e($cliente['nombre']) ?></td>
                                        <td data-titulo="Apellidos"><?= e($cliente['apellido']) ?></td>
                                        <td data-titulo="Correo"><?= e($cliente['email']) ?></td>
                                        <td data-titulo="Teléfono"><?= $telefono === '' ? '—' : e($telefono) ?></td>
                                    <?php endif; ?>
                                    <td data-titulo="Reservas">
                                        <?= $vigentes ?> vigente(s) · <?= (int) $cliente['reservas_total'] ?> en total
                                    </td>
                                    <td class="acciones-tabla">
                                        <?php if ($vigentes > 0 && puedeAcceder('reservas')): ?>
                                            <a class="boton boton-secundario" href="reservas.php?cliente=<?= $id ?>">Ver reservas</a>
                                        <?php endif; ?>
                                        <?php if ($puedeGestionar): ?>
                                            <button class="boton boton-principal" form="<?= $formulario ?>" type="submit">Guardar</button>
                                            <?php
                                            $aviso = 'Se eliminará a ' . $cliente['nombre'] . ' ' . $cliente['apellido'] . '. Su historial se conserva sin datos personales.';
                                            if ($vigentes > 0) {
                                                $aviso .= ' Se cancelarán sus reservas que aún no hayan empezado.';
                                            }
                                            ?>
                                            <form action="../admin/procesos/eliminar_cliente.php" method="post" data-confirmacion="<?= e($aviso) ?>" data-boton="Sí, eliminar">
                                                <input type="hidden" name="id" value="<?= $id ?>">
                                                <button class="boton boton-peligro" type="submit">Eliminar</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($puedeGestionar): ?>
                    <?php $lote = 'clientes'; require __DIR__ . '/barra_lote.php'; ?>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
