<?php
// =========================================================
// registro.php - Crear cuenta de cliente
// Toda cuenta creada aquí recibe el rol "cliente".
// Las cuentas de administrador se crean desde la base de datos.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina = t('registro.titulo');
$paginaActual = 'login.php';

$volver = destinoSeguro($_GET['volver'] ?? $_POST['volver'] ?? null, 'pedido.php');

if (usuarioActual()) {
    header('Location: ' . $volver);
    exit;
}

$datos   = ['nombre' => '', 'correo' => '', 'telefono' => '', 'zona' => '', 'direccion' => '', 'clave' => '', 'clave2' => ''];
$errores = [];
$error   = '';
$errorBD = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'   => trim($_POST['nombre'] ?? ''),
        'correo'   => trim($_POST['correo'] ?? ''),
        'telefono'  => trim($_POST['telefono'] ?? ''),
        'zona'      => (string) ($_POST['zona'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'clave'    => (string) ($_POST['clave'] ?? ''),
        'clave2'   => (string) ($_POST['clave2'] ?? ''),
    ];

    if (!csrfValido()) {
        $error = t('error.csrf');
    } else {
        try {
            $errores = validarRegistro($datos);
            if (!$errores) {
                registrarUsuario($datos);
                iniciarSesion($datos['correo'], $datos['clave']);
                avisar(t('registro.exito', ['nombre' => $datos['nombre']]));
                header('Location: ' . $volver);
                exit;
            }
        } catch (PDOException $ex) {
            $errorBD = true;
        }
    }
}

// Atributos de error de un campo
function atributos(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? ' class="con-error" aria-invalid="true" aria-describedby="error-' . $campo . '"'
        : '';
}

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('registro.titulo')) ?></p>
                <h1><?= e(t('registro.titulo')) ?></h1>
                <p><?= e(t('registro.intro')) ?></p>
            </div>
        </section>

        <section class="seccion">
            <div class="contenedor contenedor-angosto">
                <div class="tarjeta formulario">
                    <?php if ($error): ?>
                        <div class="mensaje-error" role="alert" style="display:block"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form action="registro.php" method="post" novalidate>
                        <?= campoCsrf() ?>
                        <input type="hidden" name="volver" value="<?= e($volver) ?>">

                        <div class="campo">
                            <label for="nombre"><?= e(t('campo.nombre')) ?> <span aria-hidden="true">*</span></label>
                            <input type="text" id="nombre" name="nombre" maxlength="100" autocomplete="name"
                                   value="<?= e($datos['nombre']) ?>"<?= atributos($errores, 'nombre') ?> required>
                            <p class="error-campo" id="error-nombre"><?= e($errores['nombre'] ?? '') ?></p>
                        </div>

                        <div class="campo">
                            <label for="correo"><?= e(t('campo.correo')) ?> <span aria-hidden="true">*</span></label>
                            <input type="email" id="correo" name="correo" maxlength="120" autocomplete="email"
                                   value="<?= e($datos['correo']) ?>"<?= atributos($errores, 'correo') ?> required>
                            <p class="error-campo" id="error-correo"><?= e($errores['correo'] ?? '') ?></p>
                        </div>

                        <div class="campo">
                            <label for="telefono"><?= e(t('campo.telefono_req')) ?> <span aria-hidden="true">*</span></label>
                            <input type="tel" id="telefono" name="telefono" maxlength="15" inputmode="numeric" autocomplete="tel"
                                   placeholder="<?= e(t('campo.telefono_ph')) ?>"
                                   value="<?= e($datos['telefono']) ?>"<?= atributos($errores, 'telefono') ?> required>
                            <p class="error-campo" id="error-telefono"><?= e($errores['telefono'] ?? '') ?></p>
                        </div>

                        <!-- Datos de entrega: llenan automáticamente el formulario de pedido -->
                        <fieldset class="grupo-campos">
                            <legend><?= e(t('registro.entrega')) ?></legend>
                            <p class="ayuda-form"><?= e(t('registro.entrega_ayuda')) ?></p>

                            <div class="campo">
                                <label for="zona"><?= e(t('pedido.zona')) ?></label>
                                <select id="zona" name="zona"<?= atributos($errores, 'zona') ?>>
                                    <option value=""><?= e(t('campo.tipo_opcion')) ?></option>
                                    <?php foreach (ZONAS_ENTREGA as $zona): ?>
                                        <option value="<?= $zona ?>"<?= $datos['zona'] === $zona ? ' selected' : '' ?>><?= e(t('zona.' . $zona)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="error-campo" id="error-zona"><?= e($errores['zona'] ?? '') ?></p>
                            </div>

                            <div class="campo">
                                <label for="direccion"><?= e(t('pedido.direccion')) ?></label>
                                <input type="text" id="direccion" name="direccion" maxlength="255" autocomplete="street-address"
                                       placeholder="<?= e(t('pedido.direccion_ph')) ?>"
                                       value="<?= e($datos['direccion']) ?>"<?= atributos($errores, 'direccion') ?>>
                                <p class="error-campo" id="error-direccion"><?= e($errores['direccion'] ?? '') ?></p>
                            </div>
                        </fieldset>

                        <div class="campo">
                            <label for="clave"><?= e(t('login.clave')) ?> <span aria-hidden="true">*</span></label>
                            <input type="password" id="clave" name="clave" autocomplete="new-password"
                                   aria-describedby="ayuda-clave"<?= atributos($errores, 'clave') ?> required>
                            <p class="ayuda-form" id="ayuda-clave"><?= e(t('registro.ayuda_clave')) ?></p>
                            <p class="error-campo" id="error-clave"><?= e($errores['clave'] ?? '') ?></p>
                        </div>

                        <div class="campo">
                            <label for="clave2"><?= e(t('registro.clave2')) ?> <span aria-hidden="true">*</span></label>
                            <input type="password" id="clave2" name="clave2" autocomplete="new-password"<?= atributos($errores, 'clave2') ?> required>
                            <p class="error-campo" id="error-clave2"><?= e($errores['clave2'] ?? '') ?></p>
                        </div>

                        <button type="submit" class="btn btn-verde btn-bloque"><?= e(t('registro.boton')) ?></button>
                        <p class="ayuda-form"><?= e(t('form.obligatorios')) ?></p>
                    </form>

                    <p class="ayuda-form"><?= e(t('registro.ya_tienes')) ?>
                        <a href="login.php?volver=<?= e(urlencode($volver)) ?>"><?= e(t('registro.ingresa')) ?></a></p>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
