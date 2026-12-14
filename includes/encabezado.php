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

// El administrador ve cuántos pedidos esperan confirmación
$pendientesMenu = 0;
if ($usuario !== null && $usuario['rol'] === 'admin') {
    try {
        $pendientesMenu = (int) obtenerConexion()->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'")->fetchColumn();
    } catch (PDOException $ex) {
        $pendientesMenu = 0;
    }
}

// Iniciales para la ficha del usuario: "María Rodríguez" -> "M"
$inicial = $usuario ? mb_strtoupper(mb_substr($usuario['nombre'], 0, 1)) : '';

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
                        if (in_array($archivo, ['login.php', 'pedido.php', 'admin.php'], true)) { $clases[] = 'menu-cuenta'; }
                        if ($archivo === $paginaActual)  { $clases[] = 'activo'; }
                        ?>
                        <li>
                            <a href="<?= $archivo ?>"<?= $clases ? ' class="' . implode(' ', $clases) . '"' : '' ?><?= $archivo === $paginaActual ? ' aria-current="page"' : '' ?>>
                                <?php if ($archivo === 'login.php'): ?>
                                    <svg class="icono" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"></path></svg>
                                <?php endif; ?>
                                <?= e($texto) ?>
                                <?php if ($archivo === 'admin.php' && $pendientesMenu > 0): ?>
                                    <span class="insignia"><?= $pendientesMenu ?><span class="solo-lectores"> <?= e(t('admin.pendientes')) ?></span></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php if ($usuario !== null): ?>
                        <!-- Ficha de la sesión: inicial, nombre, rol y Salir (por POST, con token CSRF) -->
                        <li class="ficha-usuario<?= $usuario['rol'] === 'admin' ? ' ficha-admin' : '' ?>">
                            <span class="avatar" aria-hidden="true"><?= e($inicial) ?></span>
                            <span class="ficha-texto">
                                <strong><?= e($usuario['nombre']) ?></strong>
                                <span><?= e(t('rol.' . $usuario['rol'])) ?></span>
                            </span>
                            <form action="salir.php" method="post" class="form-salir">
                                <?= campoCsrf() ?>
                                <button type="submit" class="btn-salir">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"></path><path d="M10 17l-5-5 5-5"></path><path d="M5 12h11"></path></svg>
                                    <?= e(t('menu.salir')) ?>
                                </button>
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
