// =========================================================
// pedido.js - Página "Mis pedidos"
// Botones − y + de cada producto, resumen con total,
// resumen de entrega y revisión del formulario antes de enviar.
// El total real lo calcula PHP con los precios de la BD.
// =========================================================

$(document).ready(function () {

    var $form = $('#formPedido');
    var MAXIMO = 500;

    // Formato de colones: 3500 -> "₡ 3 500"
    function colones(valor) {
        return '₡ ' + Math.round(valor).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function cantidadDe($item) {
        var n = parseInt($item.find('.cantidad').val(), 10);
        return isNaN(n) || n < 0 ? 0 : n;
    }

    // Recalcula subtotales, líneas del resumen, unidades y total
    function recalcular() {
        var total = 0;
        var unidades = 0;
        var $lineas = $('#resumenLineas').empty();

        $('.item-pedido').each(function () {
            var $item = $(this);
            var cantidad = cantidadDe($item);
            var subtotal = cantidad * parseFloat($item.data('precio'));

            $item.toggleClass('activo', cantidad > 0);
            $item.find('.subtotal').text(colones(subtotal));
            $item.find('.item-subtotal').prop('hidden', cantidad === 0);
            $item.find('.paso-menos').prop('disabled', cantidad === 0);

            if (cantidad > 0) {
                // .text() evita insertar HTML con el nombre del producto
                $('<li>')
                    .append($('<span>').text(cantidad + ' × ' + $item.data('nombre')))
                    .append($('<strong>').text(colones(subtotal)))
                    .appendTo($lineas);
            }
            total += subtotal;
            unidades += cantidad;
        });

        $('#totalPedido').text(colones(total));
        $('#unidadesPedido').text(unidades === 1 ? TEXTOS.unaUnidad : TEXTOS.unidades.replace('{n}', unidades));
        $('#resumenVacio').prop('hidden', unidades > 0);
        return total;
    }

    // Resumen de entrega: refleja lo que el cliente escribe abajo
    function actualizarEntrega() {
        var nombre = $.trim($('#nombre').val());
        var telefono = $.trim($('#telefono').val());
        var zona = $('#zona').val();
        var direccion = $.trim($('#direccion').val());
        $('#resumenRecibe').text(nombre + (telefono ? ' · ' + telefono : ''));
        $('#resumenDireccion').text((zona ? TEXTOS.zonas[zona] + ' · ' : '') + direccion);
    }

    // Botones − y +
    $form.on('click', '.paso', function () {
        var $item = $(this).closest('.item-pedido');
        var cambio = $(this).hasClass('paso-mas') ? 1 : -1;
        var nueva = Math.min(MAXIMO, Math.max(0, cantidadDe($item) + cambio));
        $item.find('.cantidad').val(nueva);
        if (recalcular() > 0) {
            $('#error-cantidades').text('');
        }
    });

    $form.on('input change', '.cantidad', function () {
        if (recalcular() > 0) {
            $('#error-cantidades').text('');
        }
    });

    $form.on('input change', '#nombre, #telefono, #zona, #direccion', actualizarEntrega);

    function mostrarError(campo, texto) {
        $('#error-' + campo).text(texto);
        $('#' + campo).toggleClass('con-error', texto !== '').attr('aria-invalid', texto !== '' ? 'true' : 'false');
    }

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
            var $primero = $form.find('.con-error').first();
            ($primero.length ? $primero : $('.productos-pedido .paso-mas').first()).trigger('focus');
        }
    });

    recalcular();
});
