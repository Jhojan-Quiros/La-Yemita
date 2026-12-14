<?php
// =========================================================
// admin.php - Panel del administrador (rol "admin")
// Pedidos y mensajes del formulario, con cambio de estado.
// Un cliente o un visitante sin sesión no puede entrar.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

requerirRol('admin');

$tituloPagina = t('admin.titulo');
$paginaActual = 'admin.php';
$seccion = ($_GET['seccion'] ?? 'pedidos') === 'mensajes' ? 'mensajes' : 'pedidos';
$filtroEstado = in_array($_GET['estado'] ?? '', ESTADOS_PEDIDO, true) ? $_GET['estado'] : null;

$errorBD = false;

// Cambio de estado de un pedido o de un mensaje
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido()) {
        avisar(t('error.csrf'));
    } else {
        try {
            $id     = (int) ($_POST['id'] ?? 0);
            $estado = (string) ($_POST['estado'] ?? '');
            $cambio = ($_POST['tipo'] ?? '') === 'mensaje'
                ? cambiarEstadoMensaje($id, $estado)
                : cambiarEstadoPedido($id, $estado);
            if ($cambio) {
                avisar(t('admin.actualizado'));
            }
        } catch (PDOException $ex) {
            avisar(t('error.bd.titulo'));
        }
    }
    // Patrón POST/Redirect/GET
    header('Location: admin.php?seccion=' . $seccion . ($filtroEstado ? '&estado=' . $filtroEstado : ''));
    exit;
}

$resumen  = ['pendientes' => 0, 'nuevos' => 0, 'ventas' => 0, 'clientes' => 0];
$conteo   = array_fill_keys(ESTADOS_PEDIDO, 0);
$pedidos  = [];
$detalles = [];
$mensajes = [];
try {
    $resumen = obtenerResumen();
    $conteo  = contarPedidosPorEstado();
    if ($seccion === 'pedidos') {
        $pedidos  = obtenerPedidos(null, $filtroEstado);
        $detalles = obtenerDetalles(array_column($pedidos, 'id_pedido'));
    } else {
        $mensajes = obtenerMensajes();
    }
} catch (PDOException $ex) {
    $errorBD = true;
}

// Tarjetas de cifras: valor, texto, tono e ícono (trazo SVG)
$cifras = [
    [$resumen['pendientes'],               t('admin.pendientes'), 'amarillo', 'M6 2h12v20l-6-4-6 4z'],
    [$resumen['nuevos'],                   t('admin.nuevos'),     'azul',     'M4 4h16v12H8l-4 4z'],
    [formatoPrecio($resumen['ventas']),    t('admin.ventas'),     'verde',    'M3 17l6-6 4 4 8-8M15 7h6v6'],
    [$resumen['clientes'],                 t('admin.clientes'),   'beige',    'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c1-4 4-6 7-6s6 2 7 6M17 11a3 3 0 1 0 0-6M22 21c-.5-3-2-4.5-4-5.3'],
];

$enlaceFiltro = fn (?string $estado) => 'admin.php?seccion=pedidos' . ($estado ? '&estado=' . $estado : '');
$accionForm   = 'admin.php?seccion=' . $seccion . ($filtroEstado ? '&estado=' . $filtroEstado : '');

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="seccion panel">
            <div class="contenedor">
                <!-- Encabezado del panel con pestañas -->
                <div class="panel-cabeza">
                    <div>
                        <p class="etiqueta etiqueta-verde"><?= e(t('admin.solo')) ?></p>
                        <h1><?= e(t('admin.titulo')) ?></h1>
                        <p><?= e($resumen['pendientes'] === 1 ? t('admin.espera_uno') : t('admin.esperan', ['n' => $resumen['pendientes']])) ?></p>
                    </div>
                    <nav class="pestanas-panel" aria-label="<?= e(t('admin.secciones')) ?>">
                        <a href="admin.php?seccion=pedidos" class="pestana<?= $seccion === 'pedidos' ? ' activo' : '' ?>"<?= $seccion === 'pedidos' ? ' aria-current="page"' : '' ?>>
                            <?= e(t('admin.pedidos')) ?> <span class="insignia"><?= array_sum($conteo) ?></span>
                        </a>
                        <a href="admin.php?seccion=mensajes" class="pestana<?= $seccion === 'mensajes' ? ' activo' : '' ?>"<?= $seccion === 'mensajes' ? ' aria-current="page"' : '' ?>>
                            <?= e(t('admin.mensajes')) ?> <?php if ($resumen['nuevos'] > 0): ?><span class="insignia insignia-amarilla"><?= $resumen['nuevos'] ?></span><?php endif; ?>
                        </a>
                    </nav>
                </div>

                <!-- Cifras generales -->
                <div class="cifras-panel">
                    <?php foreach ($cifras as [$valor, $texto, $tono, $trazo]): ?>
                        <div class="cifra-panel">
                            <span class="cifra-icono tono-<?= $tono ?>" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $trazo ?>"></path></svg>
                            </span>
                            <div>
                                <strong><?= e((string) $valor) ?></strong>
                                <span><?= e($texto) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

<?php if ($seccion === 'pedidos'): ?>
                <!-- Filtro por estado, con la cantidad de pedidos de cada uno -->
                <nav class="chips-estado" aria-label="<?= e(t('admin.filtrar_estado')) ?>">
                    <a href="<?= e($enlaceFiltro(null)) ?>" class="chip<?= $filtroEstado === null ? ' activo' : '' ?>"<?= $filtroEstado === null ? ' aria-current="page"' : '' ?>>
                        <?= e(t('filtro.todos')) ?> <span><?= array_sum($conteo) ?></span>
                    </a>
                    <?php foreach (ESTADOS_PEDIDO as $estado): ?>
                        <a href="<?= e($enlaceFiltro($estado)) ?>" class="chip<?= $filtroEstado === $estado ? ' activo' : '' ?>"<?= $filtroEstado === $estado ? ' aria-current="page"' : '' ?>>
                            <?= e(t('estado.' . $estado)) ?> <span><?= $conteo[$estado] ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="tabla-panel-caja">
                    <table class="tabla-panel">
                        <caption class="solo-lectores"><?= e(t('admin.pedidos')) ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?= e(t('admin.pedido')) ?></th>
                                <th scope="col"><?= e(t('admin.cliente')) ?></th>
                                <th scope="col"><?= e(t('admin.entrega')) ?></th>
                                <th scope="col"><?= e(t('pedido.total')) ?></th>
                                <th scope="col"><?= e(t('admin.estado')) ?></th>
                                <th scope="col"><?= e(t('admin.cambiar_estado')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pedidos as $p): ?>
                            <?php
                            $id = (int) $p['id_pedido'];
                            $lineas = array_map(
                                fn ($l) => (int) $l['cantidad'] . ' × ' . $l['nombre'],
                                $detalles[$id] ?? []
                            );
                            ?>
                            <tr>
                                <td>
                                    <strong class="numero-pedido">#<?= $id ?></strong>
                                    <span class="dato-sec"><?= e(formatoFecha($p['fecha_pedido'])) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($p['cliente']) ?></strong>
                                    <span class="dato-sec"><?= e(implode(', ', $lineas)) ?></span>
                                </td>
                                <td>
                                    <span><?= e($p['nombre_contacto']) ?> · <a href="tel:<?= e($p['telefono']) ?>"><?= e($p['telefono']) ?></a></span>
                                    <span class="dato-sec"><?= e(t('zona.' . $p['zona_entrega'])) ?> · <?= e($p['direccion_entrega']) ?></span>
                                    <?php if ($p['notas']): ?><span class="dato-sec"><em><?= e($p['notas']) ?></em></span><?php endif; ?>
                                </td>
                                <td><strong class="numero-pedido"><?= formatoPrecio($p['total']) ?></strong></td>
                                <td><span class="estado estado-<?= e($p['estado']) ?>"><?= e(t('estado.' . $p['estado'])) ?></span></td>
                                <td>
                                    <form action="<?= e($accionForm) ?>" method="post" class="form-estado">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="tipo" value="pedido">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <label class="solo-lectores" for="estado-p<?= $id ?>"><?= e(t('admin.estado_de', ['id' => $id])) ?></label>
                                        <select id="estado-p<?= $id ?>" name="estado">
                                            <?php foreach (ESTADOS_PEDIDO as $estado): ?>
                                                <option value="<?= $estado ?>"<?= $estado === $p['estado'] ? ' selected' : '' ?>><?= e(t('estado.' . $estado)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn-guardar"><?= e(t('admin.guardar')) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$pedidos && !$errorBD): ?>
                        <p class="tabla-vacia"><?= e($filtroEstado ? t('admin.sin_estado') : t('admin.sin_pedidos')) ?></p>
                    <?php endif; ?>
                </div>
<?php else: ?>
                <?php if (!$mensajes && !$errorBD): ?>
                    <p class="nota"><?= e(t('admin.sin_mensajes')) ?></p>
                <?php endif; ?>
                <div class="mensajes-panel">
                    <?php foreach ($mensajes as $m): ?>
                    <article class="mensaje-panel">
                        <div class="mensaje-cabeza">
                            <span class="dato-tipo"><?= e($m['tipo_consulta']) ?></span>
                            <span class="estado estado-<?= e($m['estado']) ?>"><?= e(t('estado.' . $m['estado'])) ?></span>
                        </div>
                        <h2><?= e($m['nombre_completo']) ?></h2>
                        <p class="dato-sec">
                            <a href="mailto:<?= e($m['correo']) ?>"><?= e($m['correo']) ?></a><?= $m['telefono'] ? ' · ' . e($m['telefono']) : '' ?> · <?= e(formatoFecha($m['fecha_envio'])) ?>
                        </p>
                        <?php if ($m['producto']): ?>
                            <p class="dato-sec"><strong><?= e(t('admin.producto')) ?></strong> <?= e($m['producto']) ?></p>
                        <?php endif; ?>
                        <p><?= nl2br(e($m['mensaje'])) ?></p>
                        <form action="<?= e($accionForm) ?>" method="post" class="form-estado">
                            <?= campoCsrf() ?>
                            <input type="hidden" name="tipo" value="mensaje">
                            <input type="hidden" name="id" value="<?= (int) $m['id_mensaje'] ?>">
                            <label class="solo-lectores" for="estado-m<?= (int) $m['id_mensaje'] ?>"><?= e(t('admin.cambiar_estado')) ?></label>
                            <select id="estado-m<?= (int) $m['id_mensaje'] ?>" name="estado">
                                <?php foreach (ESTADOS_MENSAJE as $estado): ?>
                                    <option value="<?= $estado ?>"<?= $estado === $m['estado'] ? ' selected' : '' ?>><?= e(t('estado.' . $estado)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn-guardar"><?= e(t('admin.guardar')) ?></button>
                        </form>
                    </article>
                    <?php endforeach; ?>
                </div>
<?php endif; ?>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
