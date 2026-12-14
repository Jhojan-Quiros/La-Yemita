<?php
// =========================================================
// acerca.php - Página "Acerca de" (HU 03 y HU 13)
// Historia, misión, visión, valores e hitos salen de la BD.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina      = t('acerca.titulo');
$descripcionPagina = t('acerca.descripcion');
$paginaActual      = 'acerca.php';

$empresa = null;
$valores = [];
$hitos   = [];
$errorBD = false;
try {
    $empresa = obtenerEmpresa();
    if ($empresa) {
        $valores = obtenerValores((int) $empresa['id_empresa']);
        $hitos   = obtenerHitos((int) $empresa['id_empresa']);
    }
} catch (PDOException $ex) {
    $errorBD = true;
}

// HU 13: prácticas de calidad e inocuidad
$practicas = [
    ['❄️', t('acerca.c1.titulo'), t('acerca.c1.texto')],
    ['🔍', t('acerca.c2.titulo'), t('acerca.c2.texto')],
    ['📦', t('acerca.c3.titulo'), t('acerca.c3.texto')],
    ['🧼', t('acerca.c4.titulo'), t('acerca.c4.texto')],
];

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('acerca.titulo')) ?></p>
                <h1><?= e(t('acerca.h1')) ?></h1>
                <p><?= e(t('acerca.intro')) ?></p>
            </div>
        </section>

<?php if ($empresa): ?>
        <!-- ========== HISTORIA (HU 03 / Escenario 1) ========== -->
        <section class="seccion">
            <div class="contenedor">
                <div class="historia">
                    <div>
                        <p class="etiqueta"><?= e(t('acerca.historia')) ?></p>
                        <h2><?= e(t('acerca.historia_h2')) ?></h2>
                        <p><?= nl2br(e($empresa['historia'])) ?></p>
                        <a href="productos.php" class="btn btn-verde"><?= e(t('acerca.conoce')) ?></a>
                    </div>
                    <div class="historia-imagen">
                        <img src="./assets/img/gallina.svg" alt="<?= e(t('acerca.gallina_alt')) ?>">
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== MISIÓN, VISIÓN Y VALORES (HU 03 / Escenario 1) ========== -->
        <section class="seccion seccion-beige">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('acerca.guia')) ?></p>
                    <h2><?= e(t('acerca.mvv')) ?></h2>
                </div>
                <div class="grid-3">
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🎯</div>
                        <h3><?= e(t('acerca.mision')) ?></h3>
                        <p><?= e($empresa['mision']) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🔭</div>
                        <h3><?= e(t('acerca.vision')) ?></h3>
                        <p><?= e($empresa['vision']) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🤝</div>
                        <h3><?= e(t('acerca.valores')) ?></h3>
                        <ul>
                            <?php foreach ($valores as $valor): ?>
                                <li><?= e($valor) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <!-- ========== LÍNEA DE TIEMPO (HU 03 / Escenario 2) ========== -->
        <section class="seccion" id="hitos">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('acerca.trayectoria')) ?></p>
                    <h2><?= e(t('acerca.hitos')) ?></h2>
                </div>
                <ol class="linea-tiempo">
                    <?php foreach ($hitos as $hito): ?>
                    <li>
                        <h3><?= e($hito['titulo']) ?></h3>
                        <p><?= e($hito['descripcion']) ?></p>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
<?php endif; ?>

        <!-- ========== CÓMO CUIDAMOS TU PRODUCTO (HU 13) ========== -->
        <section class="seccion seccion-beige" id="calidad">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('acerca.calidad')) ?></p>
                    <h2><?= e(t('acerca.cuidamos')) ?></h2>
                    <p><?= e(t('acerca.practicas')) ?></p>
                </div>
                <div class="grid-4">
                    <?php foreach ($practicas as [$icono, $titulo, $texto]): ?>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true"><?= $icono ?></div>
                        <h3><?= e($titulo) ?></h3>
                        <p><?= e($texto) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ========== LLAMADO A LA ACCIÓN (HU 03 / Escenario 3) ========== -->
        <section class="cta">
            <div class="contenedor">
                <h2><?= e(t('acerca.cta.titulo')) ?></h2>
                <p><?= e(t('acerca.cta.texto')) ?></p>
                <a href="contacto.php" class="btn btn-amarillo"><?= e(t('acerca.cta.boton')) ?></a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
