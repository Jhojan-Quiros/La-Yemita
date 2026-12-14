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
$pedidos  = [];
$detalles = [];
$mensajes = [];
try {
    $resumen = obtenerResumen();
    if ($seccion === 'pedidos') {
        $pedidos  = obtenerPedidos(null, $filtroEstado);
        $detalles = obtenerDetalles(array_column($pedidos, 'id_pedido'));
    } else {
        $mensajes = obtenerMensajes();
    }
} catch (PDOException $ex) {
    $errorBD = true;
}

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('admin.titulo')) ?></p>
                <h1><?= e(t('admin.titulo')) ?></h1>
                <p><?= e(t('admin.intro')) ?></p>
            </div>
        </section>

        <section class="seccion">
            <div class="contenedor">
                <!-- Cifras generales -->
                <div class="grid-4 resumen">
                    <div class="tarjeta cifra"><strong><?= $resumen['pendientes'] ?></strong><span><?= e(t('admin.pendientes')) ?></span></div>
                    <div class="tarjeta cifra"><strong><?= $resumen['nuevos'] ?></strong><span><?= e(t('admin.nuevos')) ?></span></div>
                    <div class="tarjeta cifra"><strong><?= formatoPrecio($resumen['ventas']) ?></strong><span><?= e(t('admin.ventas')) ?></span></div>
                    <div class="tarjeta cifra"><strong><?= $resumen['clientes'] ?></strong><span><?= e(t('admin.clientes')) ?></span></div>
                </div>

                <!-- Pestañas -->
                <div class="filtros pestanas">
                    <a href="admin.php?seccion=pedidos" class="filtro<?= $seccion === 'pedidos' ? ' activo' : '' ?>"<?= $seccion === 'pedidos' ? ' aria-current="page"' : '' ?>><?= e(t('admin.pedidos')) ?></a>
                    <a href="admin.php?seccion=mensajes" class="filtro<?= $seccion === 'mensajes' ? ' activo' : '' ?>"<?= $seccion === 'mensajes' ? ' aria-current="page"' : '' ?>><?= e(t('admin.mensajes')) ?></a>
                </div>

<?php if ($seccion === 'pedidos'): ?>
                <!-- Filtro por estado del pedido -->
                <nav class="filtros filtros-estado" aria-label="<?= e(t('admin.filtrar_estado')) ?>">
                    <a href="admin.php?seccion=pedidos" class="filtro<?= $filtroEstado === null ? ' activo' : '' ?>"><?= e(t('filtro.todos')) ?></a>
                    <?php foreach (ESTADOS_PEDIDO as $estado): ?>
                        <a href="admin.php?seccion=pedidos&amp;estado=<?= $estado ?>" class="filtro<?= $filtroEstado === $estado ? ' activo' : '' ?>"><?= e(t('estado.' . $estado)) ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if (!$pedidos && !$errorBD): ?>
                    <p class="nota"><?= e(t('admin.sin_pedidos')) ?></p>
                <?php endif; ?>
                <div class="lista-pedidos">
                    <?php foreach ($pedidos as $p): ?>
                    <article class="tarjeta pedido">
                        <div class="pedido-encabezado">
                            <h2><?= e(t('pedido.numero', ['id' => $p['id_pedido']])) ?></h2>
                            <span class="estado estado-<?= e($p['estado']) ?>"><?= e(t('estado.' . $p['estado'])) ?></span>
                        </div>
                        <p>
                            <strong><?= e(t('admin.cliente')) ?>:</strong> <?= e($p['cliente']) ?> · <?= e($p['correo']) ?><br>
                            <strong><?= e(t('pedido.recibe')) ?>:</strong> <?= e($p['nombre_contacto']) ?> · <a href="tel:<?= e($p['telefono']) ?>"><?= e($p['telefono']) ?></a><br>
                            <strong><?= e(t('admin.fecha')) ?>:</strong> <?= e(formatoFecha($p['fecha_pedido'])) ?><br>
                            <strong><?= e(t('admin.entrega')) ?>:</strong> <?= e(t('zona.' . $p['zona_entrega'])) ?> · <?= e($p['direccion_entrega']) ?>
                            <?php if ($p['notas']): ?><br><em><?= e($p['notas']) ?></em><?php endif; ?>
                        </p>
                        <table class="tabla-detalle">
                            <caption class="solo-lectores"><?= e(t('admin.detalle')) ?></caption>
                            <thead><tr>
                                <th scope="col"><?= e(t('pedido.producto')) ?></th>
                                <th scope="col"><?= e(t('pedido.cantidad')) ?></th>
                                <th scope="col"><?= e(t('pedido.subtotal')) ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($detalles[$p['id_pedido']] ?? [] as $linea): ?>
                                <tr>
                                    <td><?= e($linea['nombre']) ?></td>
                                    <td><?= (int) $linea['cantidad'] ?> × <?= formatoPrecio($linea['precio_unitario']) ?></td>
                                    <td><?= formatoPrecio($linea['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr>
                                <th scope="row" colspan="2"><?= e(t('pedido.total')) ?></th>
                                <td><strong><?= formatoPrecio($p['total']) ?></strong></td>
                            </tr></tfoot>
                        </table>
                        <form action="admin.php?seccion=pedidos<?= $filtroEstado ? '&amp;estado=' . $filtroEstado : '' ?>" method="post" class="form-estado">
                            <?= campoCsrf() ?>
                            <input type="hidden" name="tipo" value="pedido">
                            <input type="hidden" name="id" value="<?= (int) $p['id_pedido'] ?>">
                            <label for="estado-p<?= (int) $p['id_pedido'] ?>"><?= e(t('admin.cambiar_estado')) ?></label>
                            <select id="estado-p<?= (int) $p['id_pedido'] ?>" name="estado">
                                <?php foreach (ESTADOS_PEDIDO as $estado): ?>
                                    <option value="<?= $estado ?>"<?= $estado === $p['estado'] ? ' selected' : '' ?>><?= e(t('estado.' . $estado)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-verde"><?= e(t('admin.guardar')) ?></button>
                        </form>
                    </article>
                    <?php endforeach; ?>
                </div>
<?php else: ?>
                <?php if (!$mensajes && !$errorBD): ?>
                    <p class="nota"><?= e(t('admin.sin_mensajes')) ?></p>
                <?php endif; ?>
                <div class="grid-2">
                    <?php foreach ($mensajes as $m): ?>
                    <article class="tarjeta">
                        <div class="pedido-encabezado">
                            <span class="categoria"><?= e($m['tipo_consulta']) ?></span>
                            <span class="estado estado-<?= e($m['estado']) ?>"><?= e(t('estado.' . $m['estado'])) ?></span>
                        </div>
                        <h3><?= e($m['nombre_completo']) ?></h3>
                        <p>
                            <?= e($m['correo']) ?><?= $m['telefono'] ? ' · ' . e($m['telefono']) : '' ?><br>
                            <small><?= e(formatoFecha($m['fecha_envio'])) ?></small>
                        </p>
                        <?php if ($m['producto']): ?>
                            <p><strong><?= e(t('admin.producto')) ?></strong> <?= e($m['producto']) ?></p>
                        <?php endif; ?>
                        <p><?= nl2br(e($m['mensaje'])) ?></p>
                        <form action="admin.php?seccion=mensajes" method="post" class="form-estado">
                            <?= campoCsrf() ?>
                            <input type="hidden" name="tipo" value="mensaje">
                            <input type="hidden" name="id" value="<?= (int) $m['id_mensaje'] ?>">
                            <label for="estado-m<?= (int) $m['id_mensaje'] ?>"><?= e(t('admin.cambiar_estado')) ?></label>
                            <select id="estado-m<?= (int) $m['id_mensaje'] ?>" name="estado">
                                <?php foreach (ESTADOS_MENSAJE as $estado): ?>
                                    <option value="<?= $estado ?>"<?= $estado === $m['estado'] ? ' selected' : '' ?>><?= e(t('estado.' . $estado)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-verde"><?= e(t('admin.guardar')) ?></button>
                        </form>
                    </article>
                    <?php endforeach; ?>
                </div>
<?php endif; ?>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
