<?php
// =========================================================
// pie.php - Pie de página (HU 10 / Escenario 3),
// botón flotante de WhatsApp (HU 11) y scripts.
// Variable opcional: $scriptsPagina (arreglo de archivos JS)
// =========================================================

$scriptsPagina = $scriptsPagina ?? [];
?>
    </main>

    <!-- ========== PIE DE PÁGINA ========== -->
    <footer class="pie">
        <div class="contenedor">
            <div class="pie-grid">
                <div>
                    <h2 class="pie-titulo"><?= e(EMPRESA_NOMBRE) ?></h2>
                    <p><?= e(t('pie.lema')) ?></p>
                </div>
                <div>
                    <h2 class="pie-titulo"><?= e(t('pie.navegacion')) ?></h2>
                    <ul>
                        <li><a href="index.php"><?= e(t('menu.inicio')) ?></a></li>
                        <li><a href="acerca.php"><?= e(t('menu.acerca')) ?></a></li>
                        <li><a href="productos.php"><?= e(t('menu.productos')) ?></a></li>
                        <li><a href="contacto.php"><?= e(t('menu.contacto')) ?></a></li>
                    </ul>
                </div>
                <!-- HU 10 / Escenario 3: teléfono, correo y horario en el pie -->
                <div>
                    <h2 class="pie-titulo"><?= e(t('pie.atencion')) ?></h2>
                    <ul class="pie-contacto">
                        <li>📞 <a href="tel:<?= e(EMPRESA_TELEFONO_LINK) ?>"><?= e(EMPRESA_TELEFONO) ?></a></li>
                        <li>✉️ <a href="mailto:<?= e(EMPRESA_CORREO) ?>"><?= e(EMPRESA_CORREO) ?></a></li>
                        <li>🕕 <?= e(t('pie.horario')) ?></li>
                    </ul>
                </div>
            </div>
            <p class="pie-copy">© <?= date('Y') ?> <?= e(EMPRESA_NOMBRE) ?>. <?= e(t('pie.copy')) ?></p>
        </div>
    </footer>

    <!-- ========== BOTÓN FLOTANTE DE WHATSAPP (HU 11) ========== -->
    <a class="whatsapp-flotante" href="<?= e(enlaceWhatsApp()) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('whatsapp.aria')) ?>">
        <svg viewBox="0 0 32 32" width="26" height="26" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M16 3C8.8 3 3 8.7 3 15.8c0 2.5.7 4.9 2 7L3 29l6.4-2c2 1.1 4.3 1.7 6.6 1.7 7.2 0 13-5.7 13-12.8S23.2 3 16 3zm0 23.4c-2.1 0-4.1-.6-5.9-1.7l-.4-.3-3.8 1.2 1.2-3.7-.3-.4a10.4 10.4 0 0 1-1.7-5.7C5.1 10 10 5.3 16 5.3S26.9 10 26.9 15.8 22 26.4 16 26.4zm6-7.8c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.1 1.1-1.1 2.7s1.2 3.2 1.3 3.4c.2.2 2.3 3.5 5.6 4.9 2.8 1.1 3.3.9 3.9.8.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/>
        </svg>
        <span class="whatsapp-texto">WhatsApp</span>
    </a>

    <!-- Textos que usan los scripts, en el idioma actual -->
    <script>
        window.TEXTOS = <?= json_encode([
            'unProducto'   => t('productos.uno'),
            'productos'    => t('productos.varios'),
            'enviar'       => t('contacto.enviar'),
            'enviando'     => t('contacto.enviando'),
            'errorEnvio'   => t('contacto.error_envio'),
            'nombre'       => t('error.nombre'),
            'correo'       => t('error.correo'),
            'telefono'     => t('error.telefono'),
            'tipo'         => t('error.tipo'),
            'mensaje'      => t('error.mensaje'),
            'acepto'       => t('error.acepto'),
            'sinProductos' => t('error.sin_productos'),
            'direccion'    => t('error.direccion'),
            'zona'         => t('error.zona'),
            'unaUnidad'    => t('pedido.una_unidad'),
            'unidades'     => t('pedido.unidades'),
            'zonas'        => array_combine(ZONAS_ENTREGA, array_map(fn ($z) => t('zona.' . $z), ZONAS_ENTREGA)),
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>

    <!-- jQuery y scripts propios -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="./assets/js/general.js"></script>
<?php foreach ($scriptsPagina as $script): ?>
    <script src="./assets/js/<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
