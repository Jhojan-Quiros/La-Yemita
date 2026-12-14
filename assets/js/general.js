// =========================================================
// general.js - Funciones que se usan en todas las páginas
// HU 02 / Escenario 3: botón "☰ Menú" en pantallas pequeñas
// (El enlace activo del menú lo marca PHP en encabezado.php)
// =========================================================

$(document).ready(function () {

    var $menu = $('#menuPrincipal');
    var $boton = $('#btnMenu');

    // Al tocar el botón se despliega u oculta el menú
    $boton.on('click', function () {
        var abierto = $boton.attr('aria-expanded') === 'true';
        $menu.stop(true, true).slideToggle(200);
        $boton.attr('aria-expanded', String(!abierto));
    });

    // Si la pantalla vuelve a ser grande, se quita el estilo que puso slideToggle
    $(window).on('resize', function () {
        if (window.innerWidth > 980) {
            $menu.removeAttr('style');
            $boton.attr('aria-expanded', 'false');
        }
    });
});
