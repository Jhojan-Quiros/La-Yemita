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

$tituloPagina      = 'Contacto';
$descripcionPagina = 'Haz un pedido, solicita una cotización al por mayor o resuelve tus dudas con La Yemita.';
$paginaActual      = 'contacto.php';
$scriptsPagina     = ['contacto.js'];

$esAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$textoExito = '¡Mensaje enviado! Gracias por escribirnos. Te responderemos pronto al correo indicado.';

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
        $errorGeneral = 'No pudimos enviar tu mensaje en este momento. Intenta de nuevo o escríbenos por WhatsApp.';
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
                $errorGeneral = 'No pudimos guardar tu mensaje. Intenta de nuevo o escríbenos por WhatsApp.';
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
$preguntas = [
    [
        '¿Hacen entregas a domicilio?',
        'Sí. Entregamos en casas, oficinas y comercios dentro de nuestras rutas. Revisa los días y el pedido mínimo de tu zona en '
        . '<a href="productos.php#zonas">la sección de cobertura</a>.',
    ],
    [
        '¿Cuál es el pedido mínimo para mayoreo?',
        'El precio de mayoreo aplica desde una caja de 360 huevos (12 cartones de 30). Para volúmenes mayores preparamos una cotización a la medida.',
    ],
    [
        '¿Puedo programar pedidos semanales?',
        'Claro. Con el servicio de pedidos recurrentes coordinamos entregas semanales o quincenales para que no te quedes sin producto.',
    ],
    [
        '¿Qué formas de pago aceptan?',
        'Aceptamos efectivo, SINPE Móvil y transferencia bancaria. Los comercios con pedidos recurrentes pueden solicitar crédito sujeto a aprobación.',
    ],
    [
        '¿En cuánto tiempo responden?',
        'Respondemos los mensajes del formulario en un máximo de 24 horas hábiles. Por WhatsApp solemos contestar el mismo día dentro del horario de atención.',
    ],
];

require __DIR__ . '/includes/encabezado.php';
?>
        <!-- ========== ENCABEZADO DE LA PÁGINA ========== -->
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php">Inicio</a> › Contacto</p>
                <h1>Contáctanos</h1>
                <p>Pide tu cotización, haz un pedido o resuelve tus dudas. Respondemos en un máximo de 24 horas hábiles.</p>
            </div>
        </section>

        <!-- ========== FORMULARIO Y DATOS (HU 06, HU 08, HU 09, HU 10) ========== -->
        <section class="seccion">
            <div class="contenedor">
                <div class="contacto-grid">

                    <div class="tarjeta formulario" id="formulario">
                        <h2>Envíanos un mensaje</h2>

                        <!-- HU 08 / Escenario 3: mensaje de confirmación -->
                        <div id="mensajeExito" class="mensaje-exito" role="status" tabindex="-1"<?= $enviado ? ' style="display:block"' : '' ?>><?= $enviado ? e($textoExito) : '' ?></div>
                        <div id="mensajeError" class="mensaje-error" role="alert"<?= $errorGeneral ? ' style="display:block"' : '' ?>><?= e($errorGeneral) ?></div>

                        <!-- HU 06 / Escenario 3: aviso de mensaje precargado -->
                        <div id="avisoProducto" class="mensaje-aviso"<?= $productoPedido ? ' style="display:block"' : '' ?>>
                            <?php if ($productoPedido): ?>
                                Llenamos el mensaje con el producto <strong><?= e($productoPedido['nombre']) ?></strong>. Puedes modificarlo antes de enviar.
                            <?php endif; ?>
                        </div>

                        <form id="formContacto" action="contacto.php" method="post" novalidate>
                            <input type="hidden" id="idProducto" name="idProducto" value="<?= $productoPedido ? (int) $productoPedido['id_producto'] : 0 ?>">

                            <div class="campo">
                                <label for="nombre">Nombre completo <span aria-hidden="true">*</span></label>
                                <input type="text" id="nombre" name="nombre" maxlength="100" autocomplete="name"
                                       placeholder="Ej.: María Rodríguez" value="<?= e($datos['nombre']) ?>"<?= atributosError($errores, 'nombre') ?> required>
                                <p class="error-campo" id="error-nombre"><?= e($errores['nombre'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="correo">Correo electrónico <span aria-hidden="true">*</span></label>
                                <input type="email" id="correo" name="correo" maxlength="120" autocomplete="email"
                                       placeholder="nombre@correo.com" value="<?= e($datos['correo']) ?>"<?= atributosError($errores, 'correo') ?> required>
                                <p class="error-campo" id="error-correo"><?= e($errores['correo'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="telefono">Teléfono (opcional)</label>
                                <input type="tel" id="telefono" name="telefono" maxlength="15" inputmode="numeric" autocomplete="tel"
                                       placeholder="Ej.: 88888888" value="<?= e($datos['telefono']) ?>"<?= atributosError($errores, 'telefono') ?>>
                                <p class="error-campo" id="error-telefono"><?= e($errores['telefono'] ?? '') ?></p>
                            </div>

                            <!-- HU 08 / Escenario 1: tipos de consulta (desde la BD) -->
                            <div class="campo">
                                <label for="tipoConsulta">Tipo de consulta <span aria-hidden="true">*</span></label>
                                <select id="tipoConsulta" name="tipoConsulta"<?= atributosError($errores, 'tipoConsulta') ?> required>
                                    <option value="">Selecciona una opción</option>
                                    <?php foreach ($tiposConsulta as $tipoConsulta): ?>
                                        <option value="<?= e($tipoConsulta['codigo']) ?>"<?= $datos['tipoConsulta'] === $tipoConsulta['codigo'] ? ' selected' : '' ?>><?= e($tipoConsulta['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="error-campo" id="error-tipoConsulta"><?= e($errores['tipoConsulta'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="mensaje">Mensaje <span aria-hidden="true">*</span></label>
                                <textarea id="mensaje" name="mensaje" maxlength="2000"
                                          placeholder="Cuéntanos qué necesitas: producto, cantidad, zona de entrega..."<?= atributosError($errores, 'mensaje') ?> required><?= e($datos['mensaje']) ?></textarea>
                                <p class="error-campo" id="error-mensaje"><?= e($errores['mensaje'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label class="campo-check">
                                    <input type="checkbox" id="acepto" name="acepto" value="1"<?= $datos['acepto'] ? ' checked' : '' ?><?= atributosError($errores, 'acepto') ?> required>
                                    <span>Acepto que La Yemita use mis datos para responder esta solicitud. <span aria-hidden="true">*</span></span>
                                </label>
                                <p class="error-campo" id="error-acepto"><?= e($errores['acepto'] ?? '') ?></p>
                            </div>

                            <button type="submit" class="btn btn-verde" id="btnEnviar">Enviar mensaje</button>
                            <p class="ayuda-form">Los campos con * son obligatorios.</p>
                        </form>
                    </div>

                    <!-- ========== DATOS DE CONTACTO (HU 10 / Escenario 1) ========== -->
                    <aside>
                        <div class="tarjeta datos-contacto">
                            <h2>Datos de contacto</h2>
                            <ul>
                                <li><span aria-hidden="true">📞</span> <strong>Teléfono:</strong> <a href="tel:<?= e(EMPRESA_TELEFONO_LINK) ?>"><?= e(EMPRESA_TELEFONO) ?></a></li>
                                <li><span aria-hidden="true">💬</span> <strong>WhatsApp:</strong> <a href="<?= e(enlaceWhatsApp()) ?>" target="_blank" rel="noopener"><?= e(EMPRESA_WHATSAPP_VISIBLE) ?></a></li>
                                <li><span aria-hidden="true">✉️</span> <strong>Correo:</strong> <a href="mailto:<?= e(EMPRESA_CORREO) ?>"><?= e(EMPRESA_CORREO) ?></a></li>
                                <li><span aria-hidden="true">📍</span> <strong>Dirección:</strong> <?= e(EMPRESA_DIRECCION) ?></li>
                                <li><span aria-hidden="true">🕕</span> <strong>Horario:</strong> <?= e(EMPRESA_HORARIO) ?></li>
                            </ul>
                        </div>

                        <!-- HU 10 / Escenario 2: espacio reservado para el mapa -->
                        <div class="mapa" role="img" aria-label="Espacio reservado para el mapa de ubicación de la bodega">
                            <span aria-hidden="true">🗺️</span>
                            <p><strong>Mapa de ubicación de la bodega</strong><br>Espacio reservado para el mapa.</p>
                        </div>
                    </aside>

                </div>
            </div>
        </section>

        <!-- ========== PREGUNTAS FRECUENTES (HU 14) ========== -->
        <section class="seccion seccion-beige" id="preguntas">
            <div class="contenedor">
                <div class="titulo-seccion">
                    <p class="etiqueta">Ayuda</p>
                    <h2>Preguntas frecuentes</h2>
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
                    <p>¿No encontraste tu respuesta?</p>
                    <div class="hero-botones">
                        <a href="#formulario" class="btn btn-verde">Escríbenos en el formulario</a>
                        <a href="<?= e(enlaceWhatsApp()) ?>" class="btn btn-borde" target="_blank" rel="noopener">Pregúntanos por WhatsApp</a>
                    </div>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
