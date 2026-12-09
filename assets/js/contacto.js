// =========================================================
// contacto.js - Página "Contacto"
// HU 09: validación del formulario con mensajes por campo
// HU 08 / Escenario 3: envío con AJAX al servidor (PHP)
// HU 14 / Escenario 2: abrir y cerrar preguntas frecuentes
// (El tipo de consulta y el mensaje precargado de HU 06/07
//  los coloca PHP al cargar la página.)
// =========================================================

$(document).ready(function () {

    var $form = $('#formContacto');
    var $exito = $('#mensajeExito');
    var $errorGeneral = $('#mensajeError');

    // ---------------------------------------------------------
    // HU 09: reglas de validación (las mismas que en PHP)
    // ---------------------------------------------------------
    var reglas = {
        nombre: function (valor) {
            return valor.trim().length >= 3 ? '' : 'Ingresa tu nombre (mínimo 3 caracteres).';
        },
        correo: function (valor) {
            var patron = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return patron.test(valor.trim()) ? '' : 'Ingresa un correo válido.';
        },
        telefono: function (valor) {
            // Opcional: si está vacío no genera error
            valor = valor.trim();
            return valor === '' || /^[0-9]{8,15}$/.test(valor) ? '' : 'Usa solo números, de 8 a 15 dígitos.';
        },
        tipoConsulta: function (valor) {
            return valor ? '' : 'Selecciona el tipo de consulta.';
        },
        mensaje: function (valor) {
            return valor.trim().length >= 10 ? '' : 'Escribe tu mensaje (mínimo 10 caracteres).';
        },
        acepto: function () {
            return $('#acepto').is(':checked') ? '' : 'Debes aceptar para poder enviar el formulario.';
        }
    };

    // Muestra u oculta el error de un campo
    function mostrarError(campo, texto) {
        var $campo = $('#' + campo);
        $('#error-' + campo).text(texto);
        $campo.toggleClass('con-error', texto !== '');
        $campo.attr('aria-invalid', texto !== '' ? 'true' : 'false');
    }

    // Valida un campo y devuelve true si está correcto
    function validarCampo(campo) {
        var texto = reglas[campo]($('#' + campo).val() || '');
        mostrarError(campo, texto);
        return texto === '';
    }

    // Valida todo el formulario y enfoca el primer campo con error
    function validarFormulario() {
        var primero = null;
        $.each(reglas, function (campo) {
            if (!validarCampo(campo) && primero === null) {
                primero = campo;
            }
        });
        if (primero) {
            $('#' + primero).trigger('focus');
        }
        return primero === null;
    }

    // Si el campo ya tenía error, se revisa de nuevo mientras se corrige
    $form.on('input change', 'input, select, textarea', function () {
        var campo = this.id;
        if (reglas[campo] && $(this).hasClass('con-error')) {
            validarCampo(campo);
        }
        $exito.fadeOut(150);
    });

    // Al salir de un campo con contenido se valida
    $form.on('blur', 'input, select, textarea', function () {
        var campo = this.id;
        if (reglas[campo] && campo !== 'acepto' && $(this).val() !== '') {
            validarCampo(campo);
        }
    });

    // ---------------------------------------------------------
    // HU 08 / Escenario 3: envío del formulario
    // ---------------------------------------------------------
    $form.on('submit', function (e) {
        e.preventDefault();
        $errorGeneral.hide();
        $exito.hide();

        // HU 09: si hay errores no se envía
        if (!validarFormulario()) {
            return;
        }

        var $boton = $('#btnEnviar');
        $boton.prop('disabled', true).text('Enviando...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        })
            .done(function (respuesta) {
                // Mensaje de éxito y formulario limpio
                $exito.text(respuesta.mensaje).fadeIn();
                // Se limpia campo por campo: reset() volvería al mensaje precargado
                $form.find('input[type="text"], input[type="email"], input[type="tel"], textarea').val('');
                $('#tipoConsulta').val('');
                $('#acepto').prop('checked', false);
                $('#idProducto').val('0');
                $('#avisoProducto').hide();
                $form.find('.con-error').removeClass('con-error').attr('aria-invalid', 'false');
                $form.find('.error-campo').text('');

                $('html, body').animate({ scrollTop: $exito.offset().top - 110 }, 400);
                $exito.trigger('focus');
            })
            .fail(function (xhr) {
                var respuesta = xhr.responseJSON || {};
                if (respuesta.errores) {
                    // Errores encontrados por el servidor (PHP)
                    $.each(respuesta.errores, function (campo, texto) {
                        mostrarError(campo, texto);
                    });
                    $('#' + Object.keys(respuesta.errores)[0]).trigger('focus');
                } else {
                    $errorGeneral
                        .text(respuesta.error || 'No pudimos enviar tu mensaje. Intenta de nuevo o escríbenos por WhatsApp.')
                        .fadeIn();
                }
            })
            .always(function () {
                $boton.prop('disabled', false).text('Enviar mensaje');
            });
    });

    // ---------------------------------------------------------
    // HU 14 / Escenario 2: preguntas frecuentes
    // ---------------------------------------------------------
    // Las respuestas inician ocultas (sin JS quedan visibles)
    $('.faq-respuesta').hide();

    $('.faq-pregunta').on('click', function () {
        var $pregunta = $(this);
        var abierta = $pregunta.attr('aria-expanded') === 'true';
        $('#' + $pregunta.attr('aria-controls')).stop(true, true).slideToggle(200);
        $pregunta.attr('aria-expanded', String(!abierta));
    });
});
