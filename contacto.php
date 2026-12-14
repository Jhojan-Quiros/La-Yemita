<?php
// =========================================================
// contacto.php - Página "Contacto"
// HU 06 pedir desde un producto, HU 07/HU 08 cotización,
// HU 09 validaciones, HU 10 datos de contacto y mapa,
// HU 14 preguntas frecuentes.
//
// La misma página recibe el formulario (POST):
//  - Si llega por AJAX (jQuery) responde en JSON.
//  - Si llega sin JavaScript, vuelve a mostrar la página.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina      = t('contacto.titulo');
$descripcionPagina = t('contacto.descripcion');
$paginaActual      = 'contacto.php';
$scriptsPagina     = ['contacto.js'];

$esAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$textoExito = t('contacto.exito');

// Función auxiliar para responder en JSON
function responderJson(int $codigo, array $datos): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Valores iniciales del formulario
$datos = [
    'nombre'       => '',
    'correo'       => '',
    'telefono'     => '',
    'tipoConsulta' => '',
    'mensaje'      => '',
    'acepto'       => false,
    'idProducto'   => 0,
];
$errores       = [];
$errorGeneral  = '';
$productoPedido = null;
$tiposConsulta = [];
$errorBD       = false;

try {
    $tiposConsulta = obtenerTiposConsulta();
} catch (PDOException $ex) {
    $errorBD = true;
}
$codigosTipo = array_column($tiposConsulta, 'codigo');

// ---------------------------------------------------------
// Envío del formulario (HU 08 / Escenario 3 y HU 09)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'       => trim($_POST['nombre'] ?? ''),
        'correo'       => trim($_POST['correo'] ?? ''),
        'telefono'     => trim($_POST['telefono'] ?? ''),
        'tipoConsulta' => trim($_POST['tipoConsulta'] ?? ''),
        'mensaje'      => trim($_POST['mensaje'] ?? ''),
        'acepto'       => isset($_POST['acepto']),
        'idProducto'   => (int) ($_POST['idProducto'] ?? 0),
    ];

    if ($errorBD) {
        $errorGeneral = t('contacto.error_envio');
        if ($esAjax) {
            responderJson(500, ['ok' => false, 'error' => $errorGeneral]);
        }
    } else {
        // Las mismas reglas que valida jQuery se revisan en el servidor
        $errores = validarMensaje($datos, $codigosTipo);

        if ($errores) {
            if ($esAjax) {
                responderJson(422, ['ok' => false, 'errores' => $errores]);
            }
        } else {
            try {
                guardarMensaje($datos);
                if ($esAjax) {
                    responderJson(200, ['ok' => true, 'mensaje' => $textoExito]);
                }
                // Patrón POST/Redirect/GET: evita reenviar al recargar
                header('Location: contacto.php?enviado=1');
                exit;
            } catch (PDOException $ex) {
                $errorGeneral = t('contacto.error_guardar');
                if ($esAjax) {
                    responderJson(500, ['ok' => false, 'error' => $errorGeneral]);
                }
            }
        }
    }

    // Si el mensaje venía de un producto, se vuelve a mostrar el aviso
    if ($datos['idProducto'] > 0 && !$errorBD) {
        $productoPedido = obtenerProducto($datos['idProducto']);
    }
} else {
    // -----------------------------------------------------
    // Llegada desde un enlace (GET)
    // HU 06 / HU 07 / HU 08: preseleccionar tipo de consulta
    // -----------------------------------------------------
    $tipo = $_GET['tipo'] ?? '';
    if (in_array($tipo, $codigosTipo, true)) {
        $datos['tipoConsulta'] = $tipo;
    }

    // HU 06 / Escenario 2: mensaje precargado con el producto
    $idProducto = (int) ($_GET['producto'] ?? 0);
    if ($idProducto > 0 && !$errorBD) {
        try {
            $productoPedido = obtenerProducto($idProducto);
        } catch (PDOException $ex) {
            $productoPedido = null;
        }
        if ($productoPedido) {
            $datos['idProducto'] = $idProducto;
            $datos['mensaje']    = mensajePrecargado($productoPedido['nombre']);
        }
    }

    // Si hay sesión iniciada, se llenan el nombre y el correo
    if ($usuario = usuarioActual()) {
        $datos['nombre'] = $usuario['nombre'];
        $datos['correo'] = $usuario['correo'];
    }
}

$enviado = isset($_GET['enviado']);

// Devuelve los atributos de error de un campo (HU 09)
function atributosError(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? ' class="con-error" aria-invalid="true" aria-describedby="error-' . $campo . '"'
        : ' aria-describedby="error-' . $campo . '"';
}

// HU 14: preguntas frecuentes
// Las respuestas tienen HTML propio (enlaces), escrito en lang/*.php
$preguntas = [];
for ($i = 1; $i <= 5; $i++) {
    $preguntas[] = [t("faq.$i.p"), t("faq.$i.r")];
}

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('contacto.titulo')) ?></p>
                <h1><?= e(t('contacto.h1')) ?></h1>
                <p><?= e(t('contacto.intro')) ?></p>
            </div>
        </section>

        <!-- ========== FORMULARIO Y DATOS (HU 06, HU 08, HU 09, HU 10) ========== -->
        <section class="seccion">
            <div class="contenedor">
                <div class="contacto-grid">

                    <div class="tarjeta formulario" id="formulario">
                        <h2><?= e(t('contacto.envianos')) ?></h2>

                        <!-- HU 08 / Escenario 3: mensaje de confirmación -->
                        <div id="mensajeExito" class="mensaje-exito" role="status" tabindex="-1"<?= $enviado ? ' style="display:block"' : '' ?>><?= $enviado ? e($textoExito) : '' ?></div>
                        <div id="mensajeError" class="mensaje-error" role="alert"<?= $errorGeneral ? ' style="display:block"' : '' ?>><?= e($errorGeneral) ?></div>

                        <!-- HU 06 / Escenario 3: aviso de mensaje precargado -->
                        <div id="avisoProducto" class="mensaje-aviso"<?= $productoPedido ? ' style="display:block"' : '' ?>>
                            <?php if ($productoPedido): ?>
                                <?= str_replace(e($productoPedido['nombre']), '<strong>' . e($productoPedido['nombre']) . '</strong>', e(t('contacto.aviso_producto', ['producto' => $productoPedido['nombre']]))) ?>
                            <?php endif; ?>
                        </div>

                        <form id="formContacto" action="contacto.php" method="post" novalidate>
                            <input type="hidden" id="idProducto" name="idProducto" value="<?= $productoPedido ? (int) $productoPedido['id_producto'] : 0 ?>">

                            <div class="campo">
                                <label for="nombre"><?= e(t('campo.nombre')) ?> <span aria-hidden="true">*</span></label>
                                <input type="text" id="nombre" name="nombre" maxlength="100" autocomplete="name"
                                       placeholder="<?= e(t('campo.nombre_ph')) ?>" value="<?= e($datos['nombre']) ?>"<?= atributosError($errores, 'nombre') ?> required>
                                <p class="error-campo" id="error-nombre"><?= e($errores['nombre'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="correo"><?= e(t('campo.correo')) ?> <span aria-hidden="true">*</span></label>
                                <input type="email" id="correo" name="correo" maxlength="120" autocomplete="email"
                                       placeholder="nombre@correo.com" value="<?= e($datos['correo']) ?>"<?= atributosError($errores, 'correo') ?> required>
                                <p class="error-campo" id="error-correo"><?= e($errores['correo'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="telefono"><?= e(t('campo.telefono')) ?></label>
                                <input type="tel" id="telefono" name="telefono" maxlength="15" inputmode="numeric" autocomplete="tel"
                                       placeholder="<?= e(t('campo.telefono_ph')) ?>" value="<?= e($datos['telefono']) ?>"<?= atributosError($errores, 'telefono') ?>>
                                <p class="error-campo" id="error-telefono"><?= e($errores['telefono'] ?? '') ?></p>
                            </div>

                            <!-- HU 08 / Escenario 1: tipos de consulta (desde la BD) -->
                            <div class="campo">
                                <label for="tipoConsulta"><?= e(t('campo.tipo')) ?> <span aria-hidden="true">*</span></label>
                                <select id="tipoConsulta" name="tipoConsulta"<?= atributosError($errores, 'tipoConsulta') ?> required>
                                    <option value=""><?= e(t('campo.tipo_opcion')) ?></option>
                                    <?php foreach ($tiposConsulta as $tipoConsulta): ?>
                                        <option value="<?= e($tipoConsulta['codigo']) ?>"<?= $datos['tipoConsulta'] === $tipoConsulta['codigo'] ? ' selected' : '' ?>><?= e($tipoConsulta['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="error-campo" id="error-tipoConsulta"><?= e($errores['tipoConsulta'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="mensaje"><?= e(t('campo.mensaje')) ?> <span aria-hidden="true">*</span></label>
                                <textarea id="mensaje" name="mensaje" maxlength="2000"
                                          placeholder="<?= e(t('campo.mensaje_ph')) ?>"<?= atributosError($errores, 'mensaje') ?> required><?= e($datos['mensaje']) ?></textarea>
                                <p class="error-campo" id="error-mensaje"><?= e($errores['mensaje'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label class="campo-check">
                                    <input type="checkbox" id="acepto" name="acepto" value="1"<?= $datos['acepto'] ? ' checked' : '' ?><?= atributosError($errores, 'acepto') ?> required>
                                    <span><?= e(t('campo.acepto')) ?> <span aria-hidden="true">*</span></span>
                                </label>
                                <p class="error-campo" id="error-acepto"><?= e($errores['acepto'] ?? '') ?></p>
                            </div>

                            <button type="submit" class="btn btn-verde" id="btnEnviar"><?= e(t('contacto.enviar')) ?></button>
                            <p class="ayuda-form"><?= e(t('form.obligatorios')) ?></p>
                        </form>
                    </div>

                    <!-- ========== DATOS DE CONTACTO (HU 10 / Escenario 1) ========== -->
                    <aside>
                        <div class="tarjeta datos-contacto">
                            <h2><?= e(t('contacto.datos')) ?></h2>
                            <ul>
                                <li><span aria-hidden="true">📞</span> <strong><?= e(t('contacto.telefono')) ?></strong> <a href="tel:<?= e(EMPRESA_TELEFONO_LINK) ?>"><?= e(EMPRESA_TELEFONO) ?></a></li>
                                <li><span aria-hidden="true">💬</span> <strong><?= e(t('contacto.whatsapp')) ?></strong> <a href="<?= e(enlaceWhatsApp()) ?>" target="_blank" rel="noopener"><?= e(EMPRESA_WHATSAPP_VISIBLE) ?></a></li>
                                <li><span aria-hidden="true">✉️</span> <strong><?= e(t('contacto.correo')) ?></strong> <a href="mailto:<?= e(EMPRESA_CORREO) ?>"><?= e(EMPRESA_CORREO) ?></a></li>
                                <li><span aria-hidden="true">📍</span> <strong><?= e(t('contacto.direccion')) ?></strong> <?= e(EMPRESA_DIRECCION) ?></li>
                                <li><span aria-hidden="true">🕕</span> <strong><?= e(t('contacto.horario')) ?></strong> <?= e(t('pie.horario')) ?></li>
                            </ul>
                        </div>

                        <!-- HU 10 / Escenario 2: espacio reservado para el mapa -->
                        <div class="mapa" role="img" aria-label="<?= e(t('contacto.mapa_aria')) ?>">
                            <span aria-hidden="true">🗺️</span>
                            <p><strong><?= e(t('contacto.mapa_titulo')) ?></strong><br><?= e(t('contacto.mapa_texto')) ?></p>
                        </div>
                    </aside>

                </div>
            </div>
        </section>

        <!-- ========== PREGUNTAS FRECUENTES (HU 14) ========== -->
        <section class="seccion seccion-beige" id="preguntas">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta"><?= e(t('contacto.ayuda')) ?></p>
                    <h2><?= e(t('contacto.faq')) ?></h2>
                </div>

                <div class="faq">
                    <?php foreach ($preguntas as $i => [$pregunta, $respuesta]): ?>
                    <div class="faq-item">
                        <h3>
                            <button type="button" class="faq-pregunta" aria-expanded="false" aria-controls="respuesta-<?= $i ?>">
                                <?= e($pregunta) ?>
                            </button>
                        </h3>
                        <div class="faq-respuesta" id="respuesta-<?= $i ?>">
                            <p><?= $respuesta /* texto fijo con HTML propio */ ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- HU 14 / Escenario 3: duda no resuelta -->
                <div class="faq-otra-via">
                    <p><?= e(t('contacto.no_encontraste')) ?></p>
                    <div class="hero-botones">
                        <a href="#formulario" class="btn btn-verde"><?= e(t('contacto.escribenos')) ?></a>
                        <a href="<?= e(enlaceWhatsApp()) ?>" class="btn btn-borde" target="_blank" rel="noopener"><?= e(t('contacto.preguntanos')) ?></a>
                    </div>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
