<?php
// =========================================================
// mensajes.php - Bandeja de mensajes recibidos (vista vw_mensajes)
// Página interna para comprobar que el formulario guarda en la BD.
// No aparece en el menú del sitio.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina = 'Mensajes recibidos';
$paginaActual = '';

$mensajes = [];
$errorBD  = false;
try {
    $mensajes = obtenerMensajes();
} catch (PDOException $ex) {
    $errorBD = true;
}

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php">Inicio</a> › Mensajes recibidos</p>
                <h1>Mensajes recibidos</h1>
                <p>Solicitudes enviadas desde el formulario de contacto (<?= count($mensajes) ?> en total).</p>
            </div>
        </section>

        <section class="seccion">
            <div class="contenedor">
                <?php if (!$mensajes && !$errorBD): ?>
                    <p class="nota">Todavía no hay mensajes.</p>
                <?php endif; ?>
                <div class="grid-2">
                    <?php foreach ($mensajes as $m): ?>
                    <article class="tarjeta">
                        <span class="categoria"><?= e($m['tipo_consulta']) ?></span>
                        <h3><?= e($m['nombre_completo']) ?></h3>
                        <p>
                            <?= e($m['correo']) ?><?= $m['telefono'] ? ' · ' . e($m['telefono']) : '' ?><br>
                            <small><?= e(date('d/m/Y h:i a', strtotime($m['fecha_envio']))) ?> · Estado: <?= e($m['estado']) ?></small>
                        </p>
                        <?php if ($m['producto']): ?>
                            <p><strong>Producto:</strong> <?= e($m['producto']) ?></p>
                        <?php endif; ?>
                        <p><?= nl2br(e($m['mensaje'])) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
