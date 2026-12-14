<?php
// =========================================================
// index.php - Página de Inicio (HU 01)
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina = t('inicio.titulo');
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
                    <p class="etiqueta"><?= e(t('inicio.etiqueta')) ?></p>
                    <h1><?= e(t('inicio.h1')) ?></h1>
                    <p><?= e(t('inicio.intro')) ?></p>
                    <div class="hero-botones">
                        <!-- HU 01 / Escenario 3: ir al catálogo -->
                        <a href="productos.php" class="btn btn-amarillo"><?= e(t('inicio.ver_productos')) ?></a>
                        <a href="contacto.php?tipo=mayoreo" class="btn btn-borde"><?= e(t('inicio.cotizar')) ?></a>
                    </div>
                </div>
                <div class="hero-imagen">
                    <img src="./assets/img/huevos-hero.svg" alt="<?= e(t('inicio.hero_alt')) ?>">
                </div>
            </div>
        </section>

        <!-- ========== BENEFICIOS (HU 01 / Escenario 2) ========== -->
        <section class="seccion" id="por-que">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('inicio.por_que')) ?></p>
                    <h2><?= e(t('inicio.confianza')) ?></h2>
                    <p><?= e(t('inicio.cuidamos')) ?></p>
                </div>

                <div class="grid-3">
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🥚</div>
                        <h3><?= e(t('inicio.b1.titulo')) ?></h3>
                        <p><?= e(t('inicio.b1.texto')) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🚚</div>
                        <h3><?= e(t('inicio.b2.titulo')) ?></h3>
                        <p><?= e(t('inicio.b2.texto')) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">💼</div>
                        <h3><?= e(t('inicio.b3.titulo')) ?></h3>
                        <p><?= e(t('inicio.b3.texto')) ?></p>
                    </article>
                </div>
            </div>
        </section>

<?php if ($destacados): ?>
        <!-- ========== PRODUCTOS DESTACADOS (desde la base de datos) ========== -->
        <section class="seccion seccion-beige">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('inicio.destacados')) ?></p>
                    <h2><?= e(t('inicio.elige')) ?></h2>
                </div>

                <div class="grid-3">
                    <?php foreach ($destacados as $producto): ?>
                    <article class="producto">
                        <div class="producto-imagen"><img src="./assets/img/<?= e($producto['imagen']) ?>" alt=""></div>
                        <div class="producto-cuerpo">
                            <span class="categoria"><?= e($producto['categoria']) ?></span>
                            <h3><?= e($producto['nombre']) ?></h3>
                            <p class="producto-desc"><?= e($producto['descripcion']) ?></p>
                            <a href="productos.php#catalogo" class="btn btn-verde btn-bloque"><?= e(t('inicio.ver_present')) ?></a>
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
                    <p class="etiqueta"><?= e(t('inicio.facil')) ?></p>
                    <h2><?= e(t('inicio.tres_pasos')) ?></h2>
                </div>
                <div class="grid-3">
                    <div class="paso">
                        <div class="numero">1</div>
                        <h3><?= e(t('inicio.p1.titulo')) ?></h3>
                        <p><?= e(t('inicio.p1.texto')) ?></p>
                    </div>
                    <div class="paso">
                        <div class="numero">2</div>
                        <h3><?= e(t('inicio.p2.titulo')) ?></h3>
                        <p><?= e(t('inicio.p2.texto')) ?></p>
                    </div>
                    <div class="paso">
                        <div class="numero">3</div>
                        <h3><?= e(t('inicio.p3.titulo')) ?></h3>
                        <p><?= e(t('inicio.p3.texto')) ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== LLAMADO A LA ACCIÓN ========== -->
        <section class="cta">
            <div class="contenedor">
                <h2><?= e(t('inicio.cta.titulo')) ?></h2>
                <p><?= e(t('inicio.cta.texto')) ?></p>
                <a href="contacto.php" class="btn btn-amarillo"><?= e(t('inicio.cta.boton')) ?></a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
