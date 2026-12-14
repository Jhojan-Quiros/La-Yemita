<?php
// =========================================================
// productos.php - Productos y servicios
// HU 04 catálogo, HU 05 filtros, HU 06/HU 08 pedir o cotizar,
// HU 07 servicios, HU 12 zonas de entrega
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina      = t('productos.titulo');
$descripcionPagina = t('productos.descripcion');
$paginaActual      = 'productos.php';
$scriptsPagina     = ['productos.js'];

$catalogo   = [];
$categorias = [];
$servicios  = [];
$errorBD    = false;
try {
    $catalogo   = obtenerCatalogo();
    $categorias = obtenerCategorias();
    $servicios  = obtenerServicios();
} catch (PDOException $ex) {
    $errorBD = true;
}

// HU 05: filtro inicial (también funciona sin JavaScript con ?categoria=...)
$codigosCategoria = array_column($categorias, 'codigo');
$filtroActivo = $_GET['categoria'] ?? 'todos';
if (!in_array($filtroActivo, $codigosCategoria, true)) {
    $filtroActivo = 'todos';
}

// Texto de cada filtro
$textosFiltro = ['hogar' => t('filtro.hogar'), 'negocio' => t('filtro.negocio'), 'mayoreo' => t('filtro.mayoreo')];

// Cantidad de productos visibles al cargar
$visibles = 0;
foreach ($catalogo as $producto) {
    if ($filtroActivo === 'todos' || $producto['categoria_codigo'] === $filtroActivo) {
        $visibles++;
    }
}

// HU 12: zonas de entrega
$zonas = [
    [t('zona.central'), t('zona.central.dias'), '₡ 10 000'],
    [t('zona.norte'),   t('zona.norte.dias'),   '₡ 15 000'],
    [t('zona.sur'),     t('zona.sur.dias'),     '₡ 15 000'],
    [t('zona.otra'),    t('zona.otra.dias'),    t('zona.otra.minimo')],
];

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('productos.titulo')) ?></p>
                <h1><?= e(t('productos.titulo')) ?></h1>
                <p><?= e(t('productos.intro')) ?></p>
            </div>
        </section>

        <!-- ========== CATÁLOGO (HU 04, HU 05, HU 06) ========== -->
        <section class="seccion" id="catalogo">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('productos.catalogo')) ?></p>
                    <h2><?= e(t('productos.nuestros')) ?></h2>
                    <p><?= e(t('productos.filtra')) ?>
                       <span id="contador" aria-live="polite"><?= e($visibles === 1 ? t('productos.uno') : t('productos.varios', ['n' => $visibles])) ?></span></p>
                </div>

                <!-- HU 05: botones de filtro (las categorías vienen de la BD) -->
                <div class="filtros" role="group" aria-label="<?= e(t('productos.filtrar_aria')) ?>">
                    <a href="productos.php#catalogo" class="filtro<?= $filtroActivo === 'todos' ? ' activo' : '' ?>"
                       data-filtro="todos" aria-pressed="<?= $filtroActivo === 'todos' ? 'true' : 'false' ?>" role="button"><?= e(t('filtro.todos')) ?></a>
                    <?php foreach ($categorias as $categoria): ?>
                        <?php $activo = $filtroActivo === $categoria['codigo']; ?>
                        <a href="productos.php?categoria=<?= e($categoria['codigo']) ?>#catalogo" class="filtro<?= $activo ? ' activo' : '' ?>"
                           data-filtro="<?= e($categoria['codigo']) ?>" aria-pressed="<?= $activo ? 'true' : 'false' ?>" role="button">
                            <?= e($textosFiltro[$categoria['codigo']] ?? $categoria['nombre']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- HU 04: productos con nombre, descripción, especificaciones y precio -->
                <div class="grid-3">
                    <?php foreach ($catalogo as $producto): ?>
                        <?php
                        $oculto = $filtroActivo !== 'todos' && $producto['categoria_codigo'] !== $filtroActivo;
                        // HU 06 / HU 08: el botón lleva el tipo de consulta y el producto
                        $enlace = 'contacto.php?tipo=' . urlencode($producto['tipo_consulta_codigo']) .
                                  '&producto=' . (int) $producto['id_producto'];
                        ?>
                    <article class="producto" data-categoria="<?= e($producto['categoria_codigo']) ?>"<?= $oculto ? ' hidden' : '' ?>>
                        <div class="producto-imagen"><img src="./assets/img/<?= e($producto['imagen']) ?>" alt=""></div>
                        <div class="producto-cuerpo">
                            <span class="categoria"><?= e($producto['categoria']) ?></span>
                            <h3><?= e($producto['nombre']) ?></h3>
                            <p class="producto-desc"><?= e($producto['descripcion']) ?></p>
                            <!-- HU 04 / Escenario 2: especificaciones -->
                            <ul class="especificaciones">
                                <li><strong><?= e(t('productos.presentacion')) ?></strong> <?= e($producto['presentacion']) ?></li>
                                <li><strong><?= e(t('productos.peso')) ?></strong> <?= e($producto['peso_aproximado']) ?></li>
                                <li><strong><?= e(t('productos.uso')) ?></strong> <?= e($producto['uso_recomendado']) ?></li>
                            </ul>
                            <?php if ($producto['precio'] !== null): ?>
                                <p class="precio"><?= formatoPrecio($producto['precio']) ?>
                                    <small><?= e(t('por')) ?> <?= e($producto['unidad_precio']) ?> <?= e(t('nota.precio_ejemplo')) ?></small></p>
                            <?php else: ?>
                                <p class="precio"><?= e(t('productos.cotizar')) ?> <small><?= e(t('productos.segun')) ?></small></p>
                            <?php endif; ?>
                            <?php if ($producto['precio'] !== null && !esAdmin()): ?>
                                <!-- HU 06: los pedidos se hacen con sesión iniciada.
                                     pedido.php manda a iniciar sesión o registrarse si hace falta. -->
                                <a href="pedido.php?producto=<?= (int) $producto['id_producto'] ?>" class="btn btn-verde btn-bloque"><?= e(t('productos.pedir')) ?></a>
                                <?php if ($producto['tipo_consulta_codigo'] === 'mayoreo'): ?>
                                    <a href="<?= e($enlace) ?>" class="btn btn-borde btn-bloque btn-comprar"><?= e(t('inicio.cotizar')) ?></a>
                                <?php endif; ?>
                                <?php if (!usuarioActual()): ?>
                                    <p class="nota nota-pedido"><?= e(t('productos.requiere_cuenta')) ?></p>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="<?= e($enlace) ?>" class="btn btn-verde btn-bloque"><?= e($producto['texto_boton']) ?></a>
                            <?php endif; ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- HU 04 / Escenario 3 -->
                <p class="nota"><?= e(t('productos.nota')) ?></p>
            </div>
        </section>

        <!-- ========== SERVICIOS (HU 07 / Escenario 1) ========== -->
        <section class="seccion seccion-beige" id="servicios">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('productos.servicios')) ?></p>
                    <h2><?= e(t('productos.completo')) ?></h2>
                </div>
                <div class="grid-2">
                    <?php foreach ($servicios as $servicio): ?>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true"><?= e($servicio['icono']) ?></div>
                        <h3><?= e($servicio['titulo']) ?></h3>
                        <p><?= e($servicio['descripcion']) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ========== ZONAS DE ENTREGA (HU 12) ========== -->
        <section class="seccion" id="zonas">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('productos.cobertura')) ?></p>
                    <h2><?= e(t('productos.zonas')) ?></h2>
                    <p><?= e(t('productos.revisa')) ?></p>
                </div>
                <table class="tabla-zonas">
                    <caption class="solo-lectores"><?= e(t('productos.zonas_caption')) ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('productos.zona')) ?></th>
                            <th scope="col"><?= e(t('productos.dias')) ?></th>
                            <th scope="col"><?= e(t('productos.minimo')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zonas as [$zona, $dias, $minimo]): ?>
                        <tr>
                            <th scope="row" data-titulo="<?= e(t('productos.zona')) ?>"><?= e($zona) ?></th>
                            <td data-titulo="<?= e(t('productos.dias')) ?>"><?= e($dias) ?></td>
                            <td data-titulo="<?= e(t('productos.minimo')) ?>"><?= e($minimo) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="nota"><?= e(t('productos.no_aparece')) ?> <a href="contacto.php?tipo=cobertura"><?= e(t('productos.consulta')) ?></a> <?= e(t('productos.coordinamos')) ?></p>
            </div>
        </section>

        <!-- ========== LLAMADO A LA ACCIÓN (HU 07 / Escenario 2) ========== -->
        <section class="cta">
            <div class="contenedor">
                <h2><?= e(t('productos.cta.titulo')) ?></h2>
                <p><?= e(t('productos.cta.texto')) ?></p>
                <a href="contacto.php?tipo=mayoreo" class="btn btn-amarillo"><?= e(t('inicio.cotizar')) ?></a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
