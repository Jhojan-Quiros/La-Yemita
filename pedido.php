<?php
// =========================================================
// pedido.php - Pedido en línea e historial (rol "cliente")
// El pedido se guarda con una transacción de PDO:
// encabezado + líneas se confirman juntos o no se guarda nada.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

requerirRol('cliente');

$tituloPagina  = t('pedido.titulo');
$paginaActual  = 'pedido.php';
$scriptsPagina = ['pedido.js'];
$usuario       = usuarioActual();

$productos = [];
$perfil    = null;
$errorBD   = false;
try {
    $productos = obtenerProductosConPrecio();
    $perfil    = obtenerPerfil($usuario['id']);
} catch (PDOException $ex) {
    $errorBD = true;
}
$idsPermitidos = array_map('intval', array_column($productos, 'id_producto'));

// Valores iniciales: los datos de entrega se llenan con la cuenta del cliente.
// Si llegó desde "Pedir este producto", ese producto empieza en 1.
$datos = [
    'cantidades' => array_fill_keys($idsPermitidos, 0),
    'nombre'     => $perfil['nombre_completo'] ?? $usuario['nombre'],
    'telefono'   => $perfil['telefono'] ?? '',
    'zona'       => $perfil['zona_entrega'] ?? '',
    'direccion'  => $perfil['direccion'] ?? '',
    'notas'      => '',
    // Si la cuenta aún no tiene dirección, se ofrece guardarla
    'guardar'    => empty($perfil['direccion']) || empty($perfil['zona_entrega']) || empty($perfil['telefono']),
];
$productoInicial = (int) ($_GET['producto'] ?? 0);
if (isset($datos['cantidades'][$productoInicial])) {
    $datos['cantidades'][$productoInicial] = 1;
}

$errores = [];
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errorBD) {
    $cantidades = [];
    foreach ((array) ($_POST['cantidad'] ?? []) as $id => $cantidad) {
        $cantidades[(int) $id] = filter_var($cantidad, FILTER_VALIDATE_INT) !== false ? (int) $cantidad : -1;
    }
    $datos = [
        'cantidades' => $cantidades + array_fill_keys($idsPermitidos, 0),
        'nombre'     => trim($_POST['nombre'] ?? ''),
        'telefono'   => trim($_POST['telefono'] ?? ''),
        'zona'       => (string) ($_POST['zona'] ?? ''),
        'direccion'  => trim($_POST['direccion'] ?? ''),
        'notas'      => trim($_POST['notas'] ?? ''),
        'guardar'    => isset($_POST['guardar']),
    ];

    if (!csrfValido()) {
        $error = t('error.csrf');
    } else {
        $errores = validarPedido($datos, $idsPermitidos);
        if (!$errores) {
            try {
                $idPedido = guardarPedido($usuario['id'], $datos);
                $pedido   = obtenerPedidos($usuario['id'])[0] ?? ['total' => 0];
                avisar(t('pedido.exito', ['id' => $idPedido, 'total' => formatoPrecio($pedido['total'])]));
                header('Location: pedido.php#historial');
                exit;
            } catch (Throwable $ex) {
                // La transacción ya hizo rollBack: no quedó nada a medias
                $error = t('error.pedido');
            }
        }
    }
}

$historial = [];
$detalles  = [];
try {
    $historial = obtenerPedidos($usuario['id']);
    $detalles  = obtenerDetalles(array_column($historial, 'id_pedido'));
} catch (PDOException $ex) {
    $errorBD = true;
}

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('pedido.titulo')) ?></p>
                <h1><?= e(t('pedido.titulo')) ?></h1>
                <p><?= e(t('pedido.intro')) ?></p>
            </div>
        </section>

        <section class="seccion">
            <div class="contenedor">
                <?php if ($error): ?>
                    <div class="mensaje-error" role="alert" style="display:block"><?= e($error) ?></div>
                <?php endif; ?>

                <form id="formPedido" class="pedido-layout" action="pedido.php" method="post" novalidate>
                    <?= campoCsrf() ?>

                    <!-- Columna principal: productos y datos de entrega -->
                    <div class="pedido-principal">
                        <div class="pedido-intro">
                            <h2><?= e(t('pedido.nuevo')) ?></h2>
                            <p><?= e(t('pedido.toca_mas')) ?></p>
                        </div>

                        <div class="productos-pedido">
                            <?php $totalInicial = 0; $unidadesIniciales = 0; $lineasIniciales = []; ?>
                            <?php foreach ($productos as $producto): ?>
                                <?php
                                $id       = (int) $producto['id_producto'];
                                $cantidad = max(0, $datos['cantidades'][$id] ?? 0);
                                $subtotal = $cantidad * (float) $producto['precio'];
                                $totalInicial      += $subtotal;
                                $unidadesIniciales += $cantidad;
                                if ($cantidad > 0) {
                                    $lineasIniciales[] = [$cantidad, $producto['nombre'], $subtotal];
                                }
                                ?>
                            <article class="item-pedido<?= $cantidad > 0 ? ' activo' : '' ?>" data-precio="<?= (float) $producto['precio'] ?>" data-nombre="<?= e($producto['nombre']) ?>">
                                <div class="item-cabeza">
                                    <div class="item-icono" aria-hidden="true"><img src="./assets/img/<?= e($producto['imagen']) ?>" alt=""></div>
                                    <div class="item-texto">
                                        <span class="categoria"><?= e($producto['categoria']) ?></span>
                                        <h3><?= e($producto['nombre']) ?></h3>
                                        <span class="item-presentacion"><?= e($producto['presentacion']) ?></span>
                                    </div>
                                </div>
                                <div class="item-pie">
                                    <p class="item-precio"><?= formatoPrecio($producto['precio']) ?></p>
                                    <!-- Sin JavaScript se escribe la cantidad; con jQuery funcionan − y + -->
                                    <div class="stepper">
                                        <button type="button" class="paso paso-menos" aria-label="<?= e(t('pedido.quitar_uno', ['producto' => $producto['nombre']])) ?>">−</button>
                                        <input type="number" class="cantidad" name="cantidad[<?= $id ?>]" min="0" max="<?= CANTIDAD_MAXIMA ?>" step="1" inputmode="numeric"
                                               value="<?= $cantidad ?>" aria-label="<?= e(t('pedido.cantidad_de', ['producto' => $producto['nombre']])) ?>">
                                        <button type="button" class="paso paso-mas" aria-label="<?= e(t('pedido.agregar_uno', ['producto' => $producto['nombre']])) ?>">+</button>
                                    </div>
                                </div>
                                <p class="item-subtotal"<?= $cantidad > 0 ? '' : ' hidden' ?>><?= e(t('pedido.subtotal')) ?> <span class="subtotal"><?= formatoPrecio($subtotal) ?></span></p>
                            </article>
                            <?php endforeach; ?>

                            <a class="item-cotizar" href="contacto.php?tipo=mayoreo">
                                <strong><?= e(t('pedido.caja360')) ?></strong>
                                <span><?= e(t('pedido.mayoreo_link')) ?></span>
                            </a>
                        </div>
                        <p class="error-campo" id="error-cantidades" role="alert"><?= e($errores['cantidades'] ?? '') ?></p>

                        <!-- Datos de entrega: vienen de la cuenta y se pueden cambiar para este pedido -->
                        <fieldset class="grupo-campos tarjeta-entrega" id="datosEntrega">
                            <legend><?= e(t('pedido.datos_entrega')) ?></legend>
                            <p class="ayuda-form"><?= e(t('pedido.datos_ayuda', ['correo' => $perfil['correo'] ?? $usuario['correo']])) ?></p>

                            <div class="grid-2">
                                <div class="campo">
                                    <label for="nombre"><?= e(t('pedido.recibe')) ?> <span aria-hidden="true">*</span></label>
                                    <input type="text" id="nombre" name="nombre" maxlength="100" autocomplete="name"
                                           value="<?= e($datos['nombre']) ?>"
                                           <?= isset($errores['nombre']) ? 'class="con-error" aria-invalid="true"' : '' ?> aria-describedby="error-nombre" required>
                                    <p class="error-campo" id="error-nombre"><?= e($errores['nombre'] ?? '') ?></p>
                                </div>

                                <div class="campo">
                                    <label for="telefono"><?= e(t('campo.telefono_req')) ?> <span aria-hidden="true">*</span></label>
                                    <input type="tel" id="telefono" name="telefono" maxlength="15" inputmode="numeric" autocomplete="tel"
                                           placeholder="<?= e(t('campo.telefono_ph')) ?>" value="<?= e($datos['telefono']) ?>"
                                           <?= isset($errores['telefono']) ? 'class="con-error" aria-invalid="true"' : '' ?> aria-describedby="error-telefono" required>
                                    <p class="error-campo" id="error-telefono"><?= e($errores['telefono'] ?? '') ?></p>
                                </div>

                                <div class="campo">
                                    <label for="zona"><?= e(t('pedido.zona')) ?> <span aria-hidden="true">*</span></label>
                                    <select id="zona" name="zona"<?= isset($errores['zona']) ? ' class="con-error" aria-invalid="true"' : '' ?> aria-describedby="error-zona" required>
                                        <option value=""><?= e(t('campo.tipo_opcion')) ?></option>
                                        <?php foreach (ZONAS_ENTREGA as $zona): ?>
                                            <option value="<?= $zona ?>"<?= $datos['zona'] === $zona ? ' selected' : '' ?>><?= e(t('zona.' . $zona)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="error-campo" id="error-zona"><?= e($errores['zona'] ?? '') ?></p>
                                </div>

                                <div class="campo">
                                    <label for="direccion"><?= e(t('pedido.direccion')) ?> <span aria-hidden="true">*</span></label>
                                    <input type="text" id="direccion" name="direccion" maxlength="255" autocomplete="street-address"
                                           placeholder="<?= e(t('pedido.direccion_ph')) ?>" value="<?= e($datos['direccion']) ?>"
                                           <?= isset($errores['direccion']) ? 'class="con-error" aria-invalid="true"' : '' ?> aria-describedby="error-direccion" required>
                                    <p class="error-campo" id="error-direccion"><?= e($errores['direccion'] ?? '') ?></p>
                                </div>
                            </div>

                            <div class="campo">
                                <label for="notas"><?= e(t('pedido.notas')) ?></label>
                                <textarea id="notas" name="notas" maxlength="500" placeholder="<?= e(t('pedido.notas_ph')) ?>"><?= e($datos['notas']) ?></textarea>
                                <p class="error-campo" id="error-notas"><?= e($errores['notas'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label class="campo-check">
                                    <input type="checkbox" name="guardar" value="1"<?= $datos['guardar'] ? ' checked' : '' ?>>
                                    <span><?= e(t('pedido.guardar')) ?></span>
                                </label>
                            </div>
                        </fieldset>
                    </div>

                    <!-- Resumen: se actualiza con jQuery mientras el cliente elige -->
                    <aside class="resumen-pedido" aria-labelledby="tituloResumen">
                        <div class="resumen-cabeza">
                            <h2 id="tituloResumen"><?= e(t('pedido.tu_pedido')) ?></h2>
                            <span class="contador-unidades" id="unidadesPedido"><?= e($unidadesIniciales === 1 ? t('pedido.una_unidad') : t('pedido.unidades', ['n' => $unidadesIniciales])) ?></span>
                        </div>
                        <p class="resumen-vacio" id="resumenVacio"<?= $lineasIniciales ? ' hidden' : '' ?>><?= e(t('pedido.carrito_vacio')) ?></p>
                        <ul class="resumen-lineas" id="resumenLineas" aria-live="polite">
                            <?php foreach ($lineasIniciales as [$c, $nombre, $sub]): ?>
                                <li><span><?= $c ?> × <?= e($nombre) ?></span><strong><?= formatoPrecio($sub) ?></strong></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="resumen-total">
                            <span><?= e(t('pedido.total')) ?></span>
                            <strong id="totalPedido"><?= formatoPrecio($totalInicial) ?></strong>
                        </div>
                        <div class="resumen-entrega">
                            <div class="resumen-entrega-cabeza">
                                <strong><?= e(t('pedido.entrega')) ?></strong>
                                <a href="#datosEntrega"><?= e(t('pedido.cambiar')) ?></a>
                            </div>
                            <p id="resumenEntrega">
                                <span id="resumenRecibe"><?= e($datos['nombre']) ?><?= $datos['telefono'] !== '' ? ' · ' . e($datos['telefono']) : '' ?></span><br>
                                <span id="resumenDireccion"><?= $datos['zona'] !== '' ? e(t('zona.' . $datos['zona'])) . ' · ' : '' ?><?= e($datos['direccion']) ?></span>
                            </p>
                            <span class="resumen-origen"><?= e(t('pedido.de_tu_cuenta')) ?></span>
                        </div>
                        <button type="submit" class="btn btn-verde btn-bloque btn-confirmar"><?= e(t('pedido.confirmar')) ?></button>
                        <p class="resumen-nota"><?= e(t('pedido.pago')) ?></p>
                    </aside>
                </form>
            </div>
        </section>

        <!-- Historial de pedidos del cliente -->
        <section class="seccion seccion-beige" id="historial">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <h2><?= e(t('pedido.historial')) ?></h2>
                </div>
                <?php if (!$historial): ?>
                    <p class="nota"><?= e(t('pedido.vacio')) ?></p>
                <?php endif; ?>
                <div class="lista-pedidos">
                    <?php foreach ($historial as $p): ?>
                    <article class="tarjeta pedido">
                        <div class="pedido-encabezado">
                            <h3><?= e(t('pedido.numero', ['id' => $p['id_pedido']])) ?></h3>
                            <span class="estado estado-<?= e($p['estado']) ?>"><?= e(t('estado.' . $p['estado'])) ?></span>
                        </div>
                        <p><small><?= e(formatoFecha($p['fecha_pedido'])) ?> · <?= e(t('zona.' . $p['zona_entrega'])) ?> · <?= e(t('pedido.unidades', ['n' => $p['unidades']])) ?></small></p>
                        <ul>
                            <?php foreach ($detalles[$p['id_pedido']] ?? [] as $linea): ?>
                                <li><?= (int) $linea['cantidad'] ?> × <?= e($linea['nombre']) ?> — <?= formatoPrecio($linea['subtotal']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="precio"><?= formatoPrecio($p['total']) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
