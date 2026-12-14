<?php
// =========================================================
// encabezado.php - <head>, encabezado y menú (HU 02)
// Variables que define cada página antes de incluirlo:
//   $tituloPagina, $descripcionPagina, $paginaActual
// El menú cambia según el rol del usuario y el idioma.
// =========================================================

$tituloPagina      = $tituloPagina      ?? t('inicio.titulo');
$descripcionPagina = $descripcionPagina ?? t('sitio.descripcion');
$paginaActual      = $paginaActual      ?? 'index.php';
$usuario           = usuarioActual();

// Opciones del menú principal (HU 02 / Escenario 1)
$menu = [
    'index.php'     => t('menu.inicio'),
    'acerca.php'    => t('menu.acerca'),
    'productos.php' => t('menu.productos'),
    'contacto.php'  => t('menu.contacto'),
];

// Opciones según el rol
if ($usuario === null) {
    $menu['login.php'] = t('menu.ingresar');
} elseif ($usuario['rol'] === 'admin') {
    $menu['admin.php'] = t('menu.panel');
} else {
    $menu['pedido.php'] = t('menu.pedidos');
}

$aviso = tomarAviso();
?>
<!DOCTYPE html>
<html lang="<?= e(t('html.lang')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?> | <?= e(EMPRESA_NOMBRE) ?></title>
    <meta name="description" content="<?= e($descripcionPagina) ?>">
    <link rel="icon" href="./assets/img/logo.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/estilos.css">
</head>
<body>
    <a class="saltar" href="#contenido"><?= e(t('saltar')) ?></a>

    <!-- ========== ENCABEZADO Y MENÚ (HU 02) ========== -->
    <header class="encabezado">
        <div class="contenedor">
            <!-- HU 02 / Escenario 2: el logo regresa al inicio -->
            <a href="index.php" class="logo">
                <img src="./assets/img/logo.svg" alt="">
                <span class="logo-texto">Distribuidora <strong>La Yemita</strong></span>
            </a>

            <!-- HU 02 / Escenario 3: botón para celular -->
            <button id="btnMenu" class="btn-menu" type="button" aria-expanded="false" aria-controls="menuPrincipal"><?= e(t('menu.boton')) ?></button>

            <nav id="menuPrincipal" class="menu" aria-label="<?= e(t('menu.aria')) ?>">
                <ul>
                    <?php foreach ($menu as $archivo => $texto): ?>
                        <?php
                        $clases = [];
                        if ($archivo === 'contacto.php') { $clases[] = 'menu-contacto'; }
                        if ($archivo === $paginaActual)  { $clases[] = 'activo'; }
                        ?>
                        <li>
                            <a href="<?= $archivo ?>"<?= $clases ? ' class="' . implode(' ', $clases) . '"' : '' ?><?= $archivo === $paginaActual ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
                        </li>
                    <?php endforeach; ?>

                    <?php if ($usuario !== null): ?>
                        <!-- Cerrar sesión por POST, con token CSRF -->
                        <li>
                            <form action="salir.php" method="post" class="form-salir">
                                <?= campoCsrf() ?>
                                <button type="submit" title="<?= e(t('menu.usuario', ['nombre' => $usuario['nombre']])) ?>"><?= e(t('menu.salir')) ?></button>
                            </form>
                        </li>
                    <?php endif; ?>

                    <!-- Cambio de idioma -->
                    <li class="idiomas" aria-label="<?= e(t('menu.idioma')) ?>">
                        <?php foreach (IDIOMAS as $lang): ?>
                            <a href="<?= e(enlaceIdioma($lang)) ?>" lang="<?= $lang ?>" hreflang="<?= $lang ?>"
                               <?= idioma() === $lang ? 'class="activo" aria-current="true"' : '' ?>><?= strtoupper($lang) ?></a>
                        <?php endforeach; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="contenido">
<?php if ($aviso): ?>
        <div class="contenedor">
            <div class="aviso-flotante" role="status"><?= e($aviso) ?></div>
        </div>
<?php endif; ?>
<?php if (!empty($errorBD)): ?>
        <div class="contenedor">
            <div class="alerta-error" role="alert">
                <strong><?= e(t('error.bd.titulo')) ?></strong>
                <?= e(t('error.bd.texto')) ?>
                <code>database/la_yemita.sql</code>.
            </div>
        </div>
<?php endif; ?>
