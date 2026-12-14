// =========================================================
// productos.js - Página "Productos y servicios"
// HU 05: filtrar el catálogo por tipo de cliente sin recargar.
// (Sin JavaScript, los filtros funcionan con ?categoria=...)
// =========================================================

$(document).ready(function () {

    // Actualiza el texto del contador con los productos visibles
    function actualizarContador() {
        var visibles = $('.producto').not('[hidden]').length;
        $('#contador').text(visibles === 1 ? TEXTOS.unProducto : TEXTOS.productos.replace('{n}', visibles));
    }

    $('.filtro').on('click', function (e) {
        e.preventDefault();

        // Categoría guardada en el botón: todos, hogar, negocio o mayoreo
        var categoria = $(this).data('filtro');

        // Se resalta solo el filtro activo
        $('.filtro').removeClass('activo').attr('aria-pressed', 'false');
        $(this).addClass('activo').attr('aria-pressed', 'true');

        $('.producto').each(function () {
            var mostrar = categoria === 'todos' || $(this).data('categoria') === categoria;
            $(this).prop('hidden', !mostrar);
        });

        actualizarContador();

        // Se actualiza la dirección para poder compartir el filtro
        var url = categoria === 'todos' ? 'productos.php' : 'productos.php?categoria=' + categoria;
        history.replaceState(null, '', url + '#catalogo');
    });

    // La barra espaciadora también activa los filtros (tienen role="button")
    $('.filtro').on('keydown', function (e) {
        if (e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });
});
