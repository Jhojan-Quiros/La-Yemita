<?php
// =========================================================
// login.php - Iniciar sesión
// Compara la contraseña con password_verify() y guarda el
// usuario y su rol en la sesión.
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

$tituloPagina = t('login.titulo');
$paginaActual = 'login.php';

// Página a la que se vuelve después de ingresar (solo internas)
$volver = destinoSeguro($_GET['volver'] ?? $_POST['volver'] ?? null, '');

// Si ya hay sesión, no tiene sentido mostrar el formulario
if (usuarioActual()) {
    header('Location: ' . ($volver ?: (esAdmin() ? 'admin.php' : 'pedido.php')));
    exit;
}

$correo  = '';
$error   = '';
$errorBD = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = (string) ($_POST['clave'] ?? '');

    if (!csrfValido()) {
        $error = t('error.csrf');
    } else {
        try {
            if (iniciarSesion($correo, $clave)) {
                avisar(t('login.bienvenida', ['nombre' => usuarioActual()['nombre']]));
                header('Location: ' . ($volver ?: (esAdmin() ? 'admin.php' : 'pedido.php')));
                exit;
            }
            // Mismo mensaje si falla el correo o la clave: no revela qué cuentas existen
            $error = t('error.login');
        } catch (PDOException $ex) {
            $errorBD = true;
        }
    }
}

require __DIR__ . '/includes/encabezado.php';
?>
        <section class="banner">
            <div class="contenedor">
                <p class="migas"><a href="index.php"><?= e(t('migas.inicio')) ?></a> › <?= e(t('login.titulo')) ?></p>
                <h1><?= e(t('login.titulo')) ?></h1>
                <p><?= e(t('login.intro')) ?></p>
            </div>
        </section>

        <section class="seccion">
            <div class="contenedor contenedor-angosto">
                <div class="tarjeta formulario">
                    <?php if (str_starts_with($volver, 'pedido.php')): ?>
                        <!-- Llegó desde "Pedir este producto": se explica por qué debe ingresar -->
                        <p class="aviso-info" role="status"><?= e(t('login.para_pedir')) ?></p>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="mensaje-error" role="alert" style="display:block"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form action="login.php" method="post">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="volver" value="<?= e($volver) ?>">

                        <div class="campo">
                            <label for="correo"><?= e(t('campo.correo')) ?></label>
                            <input type="email" id="correo" name="correo" maxlength="120" autocomplete="username"
                                   value="<?= e($correo) ?>" required autofocus>
                        </div>

                        <div class="campo">
                            <label for="clave"><?= e(t('login.clave')) ?></label>
                            <input type="password" id="clave" name="clave" autocomplete="current-password" required>
                        </div>

                        <button type="submit" class="btn btn-verde btn-bloque"><?= e(t('login.boton')) ?></button>
                    </form>

                    <p class="ayuda-form"><?= e(t('login.sin_cuenta')) ?>
                        <a href="registro.php<?= $volver ? '?volver=' . e(urlencode($volver)) : '' ?>"><?= e(t('login.crear')) ?></a></p>
                    <p class="nota"><?= e(t('login.prueba')) ?></p>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
