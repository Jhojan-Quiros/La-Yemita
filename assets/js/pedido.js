// =========================================================
// pedido.js - Página "Mis pedidos"
// Calcula subtotales y total mientras el cliente escribe
// y revisa el formulario antes de enviarlo.
// El total real lo calcula PHP con los precios de la BD.
// =========================================================

$(document).ready(function () {

    var $form = $('#formPedido');

    // Formato de colones: 3500 -> "₡ 3 500"
    function colones(valor) {
        return '₡ ' + Math.round(valor).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function recalcular() {
        var total = 0;
        $('.linea').each(function () {
            var cantidad = parseInt($(this).find('.cantidad').val(), 10) || 0;
            var subtotal = Math.max(cantidad, 0) * parseFloat($(this).data('precio'));
            $(this).find('.subtotal').text(colones(subtotal));
            $(this).toggleClass('linea-activa', cantidad > 0);
            total += subtotal;
        });
        $('#totalPedido').text(colones(total));
        return total;
    }

    function mostrarError(campo, texto) {
        $('#error-' + campo).text(texto);
        $('#' + campo).toggleClass('con-error', texto !== '').attr('aria-invalid', texto !== '' ? 'true' : 'false');
    }

    $form.on('input change', '.cantidad', function () {
        if (recalcular() > 0) {
            $('#error-cantidades').text('');
        }
    });

    $form.on('submit', function (e) {
        var valido = true;

        if (recalcular() <= 0) {
            $('#error-cantidades').text(TEXTOS.sinProductos);
            valido = false;
        }
        if ($.trim($('#nombre').val()).length < 3) {
            mostrarError('nombre', TEXTOS.nombre);
            valido = false;
        } else {
            mostrarError('nombre', '');
        }
        if (!/^[0-9]{8,15}$/.test($.trim($('#telefono').val()))) {
            mostrarError('telefono', TEXTOS.telefono);
            valido = false;
        } else {
            mostrarError('telefono', '');
        }
        if (!$('#zona').val()) {
            mostrarError('zona', TEXTOS.zona);
            valido = false;
        } else {
            mostrarError('zona', '');
        }
        if ($.trim($('#direccion').val()).length < 10) {
            mostrarError('direccion', TEXTOS.direccion);
            valido = false;
        } else {
            mostrarError('direccion', '');
        }

        if (!valido) {
            e.preventDefault();
            $form.find('.con-error, .cantidad').first().trigger('focus');
        }
    });

    recalcular();
});
