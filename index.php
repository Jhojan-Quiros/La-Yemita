<?php
// =========================================================
// index.php - Página de Inicio (HU 01)
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina = 'Inicio';
$paginaActual = 'index.php';

// Productos destacados: uno por categoría, tomados de la base de datos
$destacados = [];
$errorBD = false;
try {
    foreach (obtenerCatalogo() as $producto) {
        $categoria = $producto['categoria_codigo'];
        if (!isset($destacados[$categoria])) {
            $destacados[$categoria] = $producto;
        }
    }
} catch (PDOException $ex) {
    $errorBD = true;
}

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== HERO: PROPUESTA DE VALOR (HU 01 / Escenario 1) ========== -->
        <section class="hero">
            <div class="contenedor">
                <div class="hero-texto">
                    <p class="etiqueta">Frescura que llega a tu mesa</p>
                    <h1>Huevos frescos, entregados a tiempo.</h1>
                    <p>Distribuimos huevo de calidad para hogares, restaurantes, panaderías y pulperías.
                       Elige tu tamaño, tu presentación y recíbelo donde lo necesites.</p>
                    <div class="hero-botones">
                        <!-- HU 01 / Escenario 3: ir al catálogo -->
                        <a href="productos.php" class="btn btn-amarillo">Ver productos</a>
                        <a href="contacto.php?tipo=mayoreo" class="btn btn-borde">Solicitar cotización</a>
                    </div>
                </div>
                <div class="hero-imagen">
                    <img src="./assets/img/huevos-hero.svg" alt="Ilustración de tres huevos frescos">
                </div>
            </div>
        </section>

        <!-- ========== BENEFICIOS (HU 01 / Escenario 2) ========== -->
        <section class="seccion" id="por-que">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">¿Por qué La Yemita?</p>
                    <h2>Un proveedor en el que puedes confiar</h2>
                    <p>Cuidamos cada paso, desde la granja hasta tu puerta.</p>
                </div>

                <div class="grid-3">
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🥚</div>
                        <h3>Frescura garantizada</h3>
                        <p>Rotación constante de inventario y almacenamiento adecuado para que cada huevo llegue en su mejor punto.</p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🚚</div>
                        <h3>Entrega puntual</h3>
                        <p>Rutas programadas a domicilio y a comercios, con pedidos recurrentes semanales o quincenales.</p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">💼</div>
                        <h3>Precios para mayoreo</h3>
                        <p>Cotizaciones a la medida para restaurantes, panaderías, hoteles y pulperías.</p>
                    </article>
                </div>
            </div>
        </section>

<?php if ($destacados): ?>
        <!-- ========== PRODUCTOS DESTACADOS (desde la base de datos) ========== -->
        <section class="seccion seccion-beige">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Productos destacados</p>
                    <h2>Elige el huevo ideal para cada necesidad</h2>
                </div>

                <div class="grid-3">
                    <?php foreach ($destacados as $producto): ?>
                    <article class="producto">
                        <div class="producto-imagen"><img src="./assets/img/<?= e($producto['imagen']) ?>" alt=""></div>
                        <div class="producto-cuerpo">
                            <span class="categoria"><?= e($producto['categoria']) ?></span>
                            <h3><?= e($producto['nombre']) ?></h3>
                            <p class="producto-desc"><?= e($producto['descripcion']) ?></p>
                            <a href="productos.php#catalogo" class="btn btn-verde btn-bloque">Ver presentaciones</a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
<?php endif; ?>

        <!-- ========== PASOS PARA PEDIR ========== -->
        <section class="seccion">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Así de fácil</p>
                    <h2>Tu pedido en tres pasos</h2>
                </div>
                <div class="grid-3">
                    <div class="paso">
                        <div class="numero">1</div>
                        <h3>Explora</h3>
                        <p>Revisa el catálogo y escoge tamaño y presentación.</p>
                    </div>
                    <div class="paso">
                        <div class="numero">2</div>
                        <h3>Contáctanos</h3>
                        <p>Escríbenos por el formulario o por WhatsApp.</p>
                    </div>
                    <div class="paso">
                        <div class="numero">3</div>
                        <h3>Recibe</h3>
                        <p>Coordinamos la entrega en tu zona, en el horario acordado.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== LLAMADO A LA ACCIÓN ========== -->
        <section class="cta">
            <div class="contenedor">
                <h2>¿Listo para abastecer tu negocio o tu hogar?</h2>
                <p>Cuéntanos qué necesitas y te enviamos una propuesta.</p>
                <a href="contacto.php" class="btn btn-amarillo">Hablemos</a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
