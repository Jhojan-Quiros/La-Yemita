<?php
// =========================================================
// acerca.php - Página "Acerca de" (HU 03 y HU 13)
// Historia, misión, visión, valores e hitos salen de la BD.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina      = 'Acerca de';
$descripcionPagina = 'Conoce la historia, misión, visión y valores de Distribuidora La Yemita.';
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
    ['❄️', 'Almacenamiento fresco y controlado', 'Guardamos el huevo en bodega ventilada, lejos del sol y de olores fuertes, con rotación diaria del inventario.'],
    ['🔍', 'Revisión de lote y fecha', 'Cada lote se revisa al recibirlo: fecha de postura, cáscara limpia y sin grietas antes de salir a ruta.'],
    ['📦', 'Empaques que protegen el huevo', 'Usamos cartones y cajas en buen estado que evitan golpes y contaminación durante el transporte.'],
    ['🧼', 'Vehículos y áreas limpias', 'Limpiamos y desinfectamos los vehículos y las áreas de carga de forma periódica.'],
];

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php">Inicio</a> › Acerca de</p>
                <h1>Acerca de La Yemita</h1>
                <p>Somos una distribuidora de huevos que une el trabajo de los productores con las mesas de las familias y los negocios.</p>
            </div>
        </section>

<?php if ($empresa): ?>
        <!-- ========== HISTORIA (HU 03 / Escenario 1) ========== -->
        <section class="seccion">
            <div class="contenedor">
                <div class="historia">
                    <div>
                        <p class="etiqueta">Nuestra historia</p>
                        <h2>De un pequeño reparto a un aliado de confianza</h2>
                        <p><?= nl2br(e($empresa['historia'])) ?></p>
                        <a href="productos.php" class="btn btn-verde">Conoce lo que ofrecemos</a>
                    </div>
                    <div class="historia-imagen">
                        <img src="./assets/img/gallina.svg" alt="Ilustración de una gallina">
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== MISIÓN, VISIÓN Y VALORES (HU 03 / Escenario 1) ========== -->
        <section class="seccion seccion-beige">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Lo que nos guía</p>
                    <h2>Misión, visión y valores</h2>
                </div>
                <div class="grid-3">
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🎯</div>
                        <h3>Misión</h3>
                        <p><?= e($empresa['mision']) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🔭</div>
                        <h3>Visión</h3>
                        <p><?= e($empresa['vision']) ?></p>
                    </article>
                    <article class="tarjeta">
                        <div class="icono" aria-hidden="true">🤝</div>
                        <h3>Valores</h3>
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
                    <p class="etiqueta">Trayectoria</p>
                    <h2>Hitos de la empresa</h2>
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
                    <p class="etiqueta">Calidad e inocuidad</p>
                    <h2>Cómo cuidamos tu producto</h2>
                    <p>Prácticas que seguimos para que el huevo llegue seguro a tu cocina.</p>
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
                <h2>Trabajemos juntos</h2>
                <p>Si buscas un proveedor confiable de huevos, estamos para ayudarte.</p>
                <a href="contacto.php" class="btn btn-amarillo">Contáctanos</a>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
