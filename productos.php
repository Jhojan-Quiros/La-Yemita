<?php
// =========================================================
// productos.php - Productos y servicios
// HU 04 catálogo, HU 05 filtros, HU 06/HU 08 pedir o cotizar,
// HU 07 servicios, HU 12 zonas de entrega
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina      = 'Productos y servicios';
$descripcionPagina = 'Catálogo de huevos por tamaño y presentación, servicios de distribución y zonas de entrega.';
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
$textosFiltro = ['hogar' => 'Para el hogar', 'negocio' => 'Para negocios', 'mayoreo' => 'Mayoreo'];

// Cantidad de productos visibles al cargar
$visibles = 0;
foreach ($catalogo as $producto) {
    if ($filtroActivo === 'todos' || $producto['categoria_codigo'] === $filtroActivo) {
        $visibles++;
    }
}

// HU 12: zonas de entrega
$zonas = [
    ['Zona central', 'Lunes, miércoles y viernes', '₡ 10 000'],
    ['Zona norte',   'Martes y jueves',            '₡ 15 000'],
    ['Zona sur',     'Martes y sábado',            '₡ 15 000'],
    ['Otras zonas',  'Se coordinan según la ruta', 'Depende del volumen'],
];

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php">Inicio</a> › Productos y servicios</p>
                <h1>Productos y servicios</h1>
                <p>Huevo fresco en distintos tamaños y presentaciones, con entrega a domicilio y precios especiales para mayoreo.</p>
            </div>
        </section>

        <!-- ========== CATÁLOGO (HU 04, HU 05, HU 06) ========== -->
        <section class="seccion" id="catalogo">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Catálogo</p>
                    <h2>Nuestros huevos</h2>
                    <p>Filtra por tipo de cliente para encontrar la presentación que necesitas.
                       <span id="contador" aria-live="polite"><?= $visibles === 1 ? '1 producto' : $visibles . ' productos' ?></span></p>
                </div>

                <!-- HU 05: botones de filtro (las categorías vienen de la BD) -->
                <div class="filtros" role="group" aria-label="Filtrar por tipo de cliente">
                    <a href="productos.php#catalogo" class="filtro<?= $filtroActivo === 'todos' ? ' activo' : '' ?>"
                       data-filtro="todos" aria-pressed="<?= $filtroActivo === 'todos' ? 'true' : 'false' ?>" role="button">Todos</a>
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
                                <li><strong>Presentación:</strong> <?= e($producto['presentacion']) ?></li>
                                <li><strong>Peso aprox.:</strong> <?= e($producto['peso_aproximado']) ?></li>
                                <li><strong>Uso:</strong> <?= e($producto['uso_recomendado']) ?></li>
                            </ul>
                            <?php if ($producto['precio'] !== null): ?>
                                <p class="precio"><?= formatoPrecio($producto['precio']) ?>
                                    <small>por <?= e($producto['unidad_precio']) ?> (precio de ejemplo)</small></p>
                            <?php else: ?>
                                <p class="precio">Cotizar <small>según volumen y frecuencia</small></p>
                            <?php endif; ?>
                            <a href="<?= e($enlace) ?>" class="btn btn-verde btn-bloque"><?= e($producto['texto_boton']) ?></a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- HU 04 / Escenario 3 -->
                <p class="nota">Los precios y pesos son de ejemplo y deben ser confirmados por la empresa.</p>
            </div>
        </section>

        <!-- ========== SERVICIOS (HU 07 / Escenario 1) ========== -->
        <section class="seccion seccion-beige" id="servicios">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Servicios</p>
                    <h2>Más que huevos: un servicio completo</h2>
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
                    <p class="etiqueta">Cobertura</p>
                    <h2>Zonas de entrega</h2>
                    <p>Revisa los días de ruta y el pedido mínimo de tu zona.</p>
                </div>
                <table class="tabla-zonas">
                    <caption class="solo-lectores">Zonas de entrega, días de ruta y pedido mínimo</caption>
                    <thead>
                        <tr>
                            <th scope="col">Zona</th>
                            <th scope="col">Días de ruta</th>
                            <th scope="col">Pedido mínimo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zonas as [$zona, $dias, $minimo]): ?>
                        <tr>
                            <th scope="row" data-titulo="Zona"><?= e($zona) ?></th>
                            <td data-titulo="Días de ruta"><?= e($dias) ?></td>
                            <td data-titulo="Pedido mínimo"><?= e($minimo) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="nota">¿Tu zona no aparece? <a href="contacto.php?tipo=cobertura">Consúltanos la cobertura</a> y coordinamos la entrega.</p>
            </div>
        </section>

        <!-- ========== LLAMADO A LA ACCIÓN (HU 07 / Escenario 2) ========== -->
        <section class="cta">
            <div class="contenedor">
                <h2>¿No encuentras lo que buscas?</h2>
                <p>Escríbenos y armamos una propuesta para tu hogar o negocio.</p>
                <a href="contacto.php?tipo=mayoreo" class="btn btn-amarillo">Solicitar cotización</a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
