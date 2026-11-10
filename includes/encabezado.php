<?php
// =========================================================
// encabezado.php - <head>, encabezado y menú (HU 02)
// Variables que define cada página antes de incluirlo:
//   $tituloPagina, $descripcionPagina, $paginaActual
// =========================================================

$tituloPagina      = $tituloPagina      ?? 'Inicio';
$descripcionPagina = $descripcionPagina ?? 'Distribuidora La Yemita: huevos frescos para hogares, restaurantes, panaderías y pulperías.';
$paginaActual      = $paginaActual      ?? 'index.php';

// Opciones del menú principal (HU 02 / Escenario 1)
$menu = [
    'index.php'     => 'Inicio',
    'acerca.php'    => 'Acerca de',
    'productos.php' => 'Productos y servicios',
    'contacto.php'  => 'Contacto',
];
?>
<!DOCTYPE html>
<html lang="es">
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
    <a class="saltar" href="#contenido">Saltar al contenido</a>

    <!-- ========== ENCABEZADO Y MENÚ (HU 02) ========== -->
    <header class="encabezado">
        <div class="contenedor">
            <!-- HU 02 / Escenario 2: el logo regresa al inicio -->
            <a href="index.php" class="logo">
                <img src="./assets/img/logo.svg" alt="">
                <span class="logo-texto">Distribuidora <strong>La Yemita</strong></span>
            </a>

            <!-- HU 02 / Escenario 3: botón para celular -->
            <button id="btnMenu" class="btn-menu" type="button" aria-expanded="false" aria-controls="menuPrincipal">☰ Menú</button>

            <nav id="menuPrincipal" class="menu" aria-label="Menú principal">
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
                </ul>
            </nav>
        </div>
    </header>

    <main id="contenido">
<?php if (!empty($errorBD)): ?>
        <div class="contenedor">
            <div class="alerta-error" role="alert">
                <strong>No se pudo conectar con la base de datos.</strong>
                Verifica que MySQL esté encendido en XAMPP y que importaste el archivo
                <code>database/la_yemita.sql</code> en phpMyAdmin.
            </div>
        </div>
<?php endif; ?>
