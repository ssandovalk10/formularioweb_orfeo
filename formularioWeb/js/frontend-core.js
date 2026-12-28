/**
 * Frontend Core - Ventanilla de Radicación Virtual IUIPC
 * Variables globales, cache de elementos, CSRF, navegación,
 * checkbox anónimo, medio de respuesta, botón enviar, utilidades.
 *
 * @package formularioWeb/js
 * @version 3.0.0
 */
console.log("ALgo");

$(function () {

    // ============================================
    // VARIABLES GLOBALES
    // ============================================
    var archivosCargados = [];
    var PESO_MAXIMO_TOTAL = 20 * 1024 * 1024; // 20 MB
    var csrfToken = '';
    var TIPOS_CON_APELLIDOS = [0, 1, 2, 3, 6, 7]; // CC, CE, Pasaporte, Tarjeta de Identidad, Permiso Protección Personal, Otros

    // ============================================
    // CACHE DE ELEMENTOS
    // ============================================
    var $formRadicacion = $('#formRadicacion');
    var $formConsulta = $('#formConsulta');
    var $btnEnviar = $('#btnEnviar');
    var $btnIniciarPQRSD = $('#btnIniciarPQRSD');
    var $btnConsultarRadicado = $('#btnConsultarRadicado');
    var $btnIrPQRSD = $('#btnIrPQRSD');
    var $btnIrConsulta = $('#btnIrConsulta');
    var $btnVerLegal = $('#btnVerLegal');
    var $contenedorBotones = $('#contenedorBotones');
    var $contenedorConsulta = $('#contenedorConsulta');
    var $contenedorBotonesDinamicos = $('#contenedorBotonesDinamicos');
    var $formularioRadicacion = $('#formularioRadicacion');
    var $seccionLegal = $('#seccionLegal');
    var $dropZone = $('#dropZone');
    var $inputArchivos = $('#campo_archivos');

    // ============================================
    // CSRF TOKEN
    // ============================================
    function generarCSRFToken() {
        var $tokenInput = $('#csrf_token');
        if ($tokenInput.length && !$tokenInput.val()) {
            var array = new Uint8Array(32);
            crypto.getRandomValues(array);
            var token = '';
            for (var i = 0; i < array.length; i++) {
                token += array[i].toString(16).padStart(2, '0');
            }
            $tokenInput.val(token);
            csrfToken = token;
        }
    }

    // ============================================
    // UTILIDADES
    // ============================================
    function escaparHtml(texto) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(texto));
        return div.innerHTML;
    }

    // ============================================
    // NAVEGACIÓN ENTRE SECCIONES
    // ============================================
    function configurarEventosNavegacion() {
        $btnIniciarPQRSD.on('click', function () {
            mostrarFormularioRadicacion();
        });

        $btnConsultarRadicado.on('click', function () {
            mostrarFormularioConsulta();
        });

        $btnIrPQRSD.on('click', function () {
            mostrarFormularioRadicacion();
        });

        $btnIrConsulta.on('click', function () {
            mostrarFormularioConsulta();
        });

        $btnVerLegal.on('click', function () {
            mostrarSeccionLegal();
        });
    }

    function mostrarBotonesDinamicos(active) {
        animarSalida($contenedorBotones, function () {
            $contenedorBotones.addClass('d-none');
        });

        if (active === 'pqrsd') {
            $btnIrConsulta.removeClass('d-none');
            $btnIrPQRSD.addClass('d-none');
        } else if (active === 'consulta') {
            $btnIrPQRSD.removeClass('d-none');
            $btnIrConsulta.addClass('d-none');
        }

        $contenedorBotonesDinamicos.removeClass('d-none');
        animarEntrada($contenedorBotonesDinamicos);
    }

    function mostrarBotonesIniciales() {
        animarSalida($contenedorBotonesDinamicos, function () {
            $contenedorBotonesDinamicos.addClass('d-none');
            $btnIrPQRSD.addClass('d-none');
            $btnIrConsulta.addClass('d-none');
        });

        $contenedorBotones.removeClass('d-none');
        animarEntrada($contenedorBotones);
    }

    function mostrarFormularioRadicacion() {
        animarSalida($seccionLegal, function () {
            $seccionLegal.addClass('d-none');
        });

        if (!$contenedorConsulta.hasClass('d-none')) {
            animarSalida($contenedorConsulta, function () {
                $contenedorConsulta.addClass('d-none');
                if (typeof Frontend !== 'undefined') {
                    Frontend.limpiarFormularioConsulta();
                }
            });
        }

        mostrarBotonesDinamicos('pqrsd');

        setTimeout(function () {
            if (typeof Frontend !== 'undefined') {
                Frontend.limpiarFormularioRadicacion();
            }
            $formularioRadicacion.removeClass('d-none');
            animarEntrada($formularioRadicacion);

            setTimeout(function () {
                $('html, body').animate({
                    scrollTop: $formularioRadicacion.offset().top - 80
                }, 300);
            }, 300);
        }, 350);
    }

    function mostrarFormularioConsulta() {
        animarSalida($seccionLegal, function () {
            $seccionLegal.addClass('d-none');
        });

        if (!$formularioRadicacion.hasClass('d-none')) {
            animarSalida($formularioRadicacion, function () {
                $formularioRadicacion.addClass('d-none');
                if (typeof Frontend !== 'undefined') {
                    Frontend.limpiarFormularioRadicacion();
                }
            });
        }

        mostrarBotonesDinamicos('consulta');

        setTimeout(function () {
            if (typeof Frontend !== 'undefined') {
                Frontend.limpiarFormularioConsulta();
            }
            $contenedorConsulta.removeClass('d-none');
            animarEntrada($contenedorConsulta);

            setTimeout(function () {
                $('html, body').animate({
                    scrollTop: $contenedorConsulta.offset().top - 80
                }, 300);
            }, 300);
        }, 350);
    }

    function mostrarSeccionLegal() {
        if (!$formularioRadicacion.hasClass('d-none')) {
            animarSalida($formularioRadicacion, function () {
                $formularioRadicacion.addClass('d-none');
                if (typeof Frontend !== 'undefined') {
                    Frontend.limpiarFormularioRadicacion();
                }
            });
        }

        if (!$contenedorConsulta.hasClass('d-none')) {
            animarSalida($contenedorConsulta, function () {
                $contenedorConsulta.addClass('d-none');
                if (typeof Frontend !== 'undefined') {
                    Frontend.limpiarFormularioConsulta();
                }
            });
        }

        mostrarBotonesIniciales();

        setTimeout(function () {
            $seccionLegal.removeClass('d-none');
            animarEntrada($seccionLegal);
        }, 350);

        setTimeout(function () {
            $('html, body').animate({ scrollTop: 0 }, 300);
        }, 500);
    }

    function animarSalida($elemento, callback) {
        if (!$elemento || !$elemento.length) {
            if (callback) callback();
            return;
        }
        $elemento.fadeOut(300, function () {
            if (callback) callback();
        });
    }

    function animarEntrada($elemento) {
        if (!$elemento || !$elemento.length) return;
        $elemento.hide().fadeIn(300);
    }

    // ============================================
    // CHECKBOX ANÓNIMO
    // ============================================
    function configurarCheckboxAnonimo() {
        var $chkAnonimo = $('#chkAnonimo');
        var $notaAnonima = $('#notaAnonima');
        var $correoRequerido = $('.correo-requerido');
        var $direccionRequerido = $('.direccion-requerido');
        var $container = $('#anonimoContainer');
        var $icon = $('#anonimoIcon');
        var $switchText = $chkAnonimo.closest('.form-check').find('.switch-text');
        var $anonimoAlerta = $('#anonimoAlerta');

        // Filas que se ocultan en modo anónimo
        var $filasAnonimo = $('#rowNombre, #rowIdentificacion, #rowTelefonos');

        // Campos que pierden required y se limpian en modo anónimo
        var $camposRequeridosAnonimo = $('#campo_nombre, #campo_apellidos, #campo_tipoIdentificacion, #campo_numeroIdentificacion');

        // Campos de contacto que dependen del medio de respuesta
        var $campoCorreo = $('#campo_correo');
        var $campoConfirmarCorreo = $('#campo_confirmarCorreo');
        var $campoDireccion = $('#campo_direccion');

        $chkAnonimo.on('change', function () {
            var esAnonimo = $(this).is(':checked');
            var medio = $('#campo_medioRespuesta').val();

            // Actualizar aria-checked
            $(this).attr('aria-checked', esAnonimo.toString());

            // Toggle clase active en contenedor
            $container.toggleClass('active', esAnonimo);

            // Cambiar icono
            if (esAnonimo) {
                $icon.html('<i class="fas fa-user-shield" aria-hidden="true"></i>');
                $switchText.text('Si');
            } else {
                $icon.html('<i class="fas fa-user-secret" aria-hidden="true"></i>');
                $switchText.text('No');
            }

            // Ocultar/mostrar filas de datos personales
            if (esAnonimo) {
                $filasAnonimo.addClass('oculto');
            } else {
                $filasAnonimo.removeClass('oculto');
            }

            // Quitar/agregar required en campos personales y limpiar valores
            $camposRequeridosAnonimo.each(function () {
                $(this).prop('required', !esAnonimo);
                if (esAnonimo) {
                    $(this).val('').removeClass('is-valid is-invalid');
                }
            });

            // Recalcular campos de contacto segun modo y medio de respuesta
            var $rowCorreo = $('#rowCorreo');
            var $rowDireccion = $('#rowDireccion');
            var $medioRespuestaSelect = $('#campo_medioRespuesta');

            if (esAnonimo) {
                // MODO ANÓNIMO: Limpiar campos, resetear medio y ocultar ambos grupos
                $campoCorreo.prop('required', false).val('').removeClass('is-valid is-invalid');
                $campoConfirmarCorreo.prop('required', false).val('').removeClass('is-valid is-invalid');
                $campoDireccion.prop('required', false).val('').removeClass('is-valid is-invalid');
                
                // Resetear medio de respuesta a -1 y quitar required
                $medioRespuestaSelect.val('-1').prop('required', false);
                
                // Ocultar ambos grupos en modo anónimo
                $rowCorreo.addClass('d-none');
                $rowDireccion.addClass('d-none');
            } else {
                // MODO IDENTIFICADO: Mostrar ambos grupos y restaurar required del medio
                $medioRespuestaSelect.prop('required', true);
                $rowCorreo.removeClass('d-none');
                $rowDireccion.removeClass('d-none');
                
                // Recalcular required según medio actual
                var medioActual = $medioRespuestaSelect.val();
                if (medioActual === '1') {
                    $campoCorreo.prop('required', true);
                    $campoConfirmarCorreo.prop('required', true);
                } else if (medioActual === '2') {
                    $campoDireccion.prop('required', true);
                } else if (medioActual === '4') {
                    $campoCorreo.prop('required', true);
                    $campoConfirmarCorreo.prop('required', true);
                    $campoDireccion.prop('required', true);
                }
            }

            // Actualizar asteriscos visuales
            $correoRequerido.css('display', $campoCorreo.prop('required') ? 'inline' : 'none');
            $direccionRequerido.css('display', $campoDireccion.prop('required') ? 'inline' : 'none');

            // Mostrar/ocultar alerta de anonimo
            if (esAnonimo) {
                $anonimoAlerta.removeClass('d-none').hide().fadeIn(300);
            } else {
                $anonimoAlerta.fadeOut(200, function () {
                    $(this).addClass('d-none');
                });
            }

            // Mostrar/ocultar nota anonima en seccion legal
            if ($notaAnonima.length) {
                if (esAnonimo) {
                    $notaAnonima.removeClass('d-none').show();
                } else {
                    $notaAnonima.addClass('d-none');
                }
            }
        });
    }

    // ============================================
    // MEDIO DE RESPUESTA
    // ============================================
    function configurarMedioRespuesta() {
        var $medioRespuesta = $('#campo_medioRespuesta');
        var $campoCorreo = $('#campo_correo');
        var $campoConfirmarCorreo = $('#campo_confirmarCorreo');
        var $campoDireccion = $('#campo_direccion');
        var $rowCorreo = $('#rowCorreo');
        var $rowDireccion = $('#rowDireccion');
        var $correoRequerido = $('.correo-requerido');
        var $direccionRequerido = $('.direccion-requerido');

        $medioRespuesta.on('change', function () {
            var medio = $(this).val();
            var esAnonimo = $('#chkAnonimo').is(':checked');

            // Limpiar estados previos de required
            $campoCorreo.prop('required', false).val('').removeClass('is-valid is-invalid');
            $campoConfirmarCorreo.prop('required', false).val('').removeClass('is-valid is-invalid');
            $campoDireccion.prop('required', false).val('').removeClass('is-valid is-invalid');

            if (esAnonimo) {
                // MODO ANÓNIMO: Visibilidad condicional según medio
                $rowCorreo.addClass('d-none');
                $rowDireccion.addClass('d-none');

                switch (medio) {
                    case '1':  // Correo electrónico - solo correo
                        $rowCorreo.removeClass('d-none');
                        $campoCorreo.prop('required', true);
                        $campoConfirmarCorreo.prop('required', true);
                        break;
                    case '2':  // A la dirección - solo dirección
                        $rowDireccion.removeClass('d-none');
                        $campoDireccion.prop('required', true);
                        break;
                    case '4':  // Correo y dirección - ambos
                        $rowCorreo.removeClass('d-none');
                        $rowDireccion.removeClass('d-none');
                        $campoCorreo.prop('required', true);
                        $campoConfirmarCorreo.prop('required', true);
                        $campoDireccion.prop('required', true);
                        break;
                    // -1 y otros: nada required, ambos ocultos
                }
            } else {
                // MODO IDENTIFICADO: Ambos siempre visibles
                $rowCorreo.removeClass('d-none');
                $rowDireccion.removeClass('d-none');

                switch (medio) {
                    case '1':  // Correo electrónico
                        $campoCorreo.prop('required', true);
                        $campoConfirmarCorreo.prop('required', true);
                        break;
                    case '2':  // A la dirección
                        $campoDireccion.prop('required', true);
                        break;
                    case '4':  // Correo y dirección
                        $campoCorreo.prop('required', true);
                        $campoConfirmarCorreo.prop('required', true);
                        $campoDireccion.prop('required', true);
                        break;
                    // -1 y otros: nada required
                }
            }

            // Actualizar asteriscos visuales
            $correoRequerido.css('display', $campoCorreo.prop('required') ? 'inline' : 'none');
            $direccionRequerido.css('display', $campoDireccion.prop('required') ? 'inline' : 'none');
        });
    }

    // ============================================
    // CAMPO APELLIDOS SEGÚN TIPO DE IDENTIFICACIÓN
    // ============================================
    function configurarCampoApellidos() {
        var $tipoIdentificacion = $('#campo_tipoIdentificacion');
        var $campoApellidos = $('#campo_apellidos');
        var $campoNombre = $('#campo_nombre');
        var $labelNombres = $('#labelNombres');
        var $apellidosRequerido = $('.apellidos-requerido');

        $tipoIdentificacion.on('change', function () {
            var tipoIdent = parseInt($(this).val());
            var esAnonimo = $('#chkAnonimo').is(':checked');

            // No aplicar lógica si es anónimo
            if (esAnonimo) {
                return;
            }

            // Verificar si el tipo de identificación requiere apellidos
            if (TIPOS_CON_APELLIDOS.indexOf(tipoIdent) !== -1) {
                // Tipos 0, 1, 2, 3, 6, 7: Apellidos obligatorio, label "Nombres"
                $campoApellidos.prop('readonly', false).prop('required', true);
                $apellidosRequerido.css('display', 'inline');
                $labelNombres.text('Nombres');
                $campoNombre.attr('placeholder', 'Ingrese sus nombres');
                $campoNombre.attr('data-error', 'Debe ingresar los nombres');
            } else {
                // Tipos 4, 5 (NIT, etc.): Apellidos readonly, label "Razón social"
                $campoApellidos.prop('readonly', true).prop('required', false).val('').removeClass('is-valid is-invalid');
                $apellidosRequerido.css('display', 'none');
                $labelNombres.text('Razón social');
                $campoNombre.attr('placeholder', 'Ingrese la razón social');
                $campoNombre.attr('data-error', 'Debe ingresar la razón social');
            }
        });

        // Inicializar estado al cargar la página
        var tipoIdentInicial = parseInt($tipoIdentificacion.val());
        if (!isNaN(tipoIdentInicial) && TIPOS_CON_APELLIDOS.indexOf(tipoIdentInicial) !== -1) {
            $campoApellidos.prop('readonly', false).prop('required', true);
            $apellidosRequerido.css('display', 'inline');
        } else if (!isNaN(tipoIdentInicial)) {
            $campoApellidos.prop('readonly', true).prop('required', false);
            $apellidosRequerido.css('display', 'none');
        }
    }

    // ============================================
    // CAMPO GÉNERO SEGÚN TIPO DE IDENTIFICACIÓN
    // ============================================
    function configurarCampoGenero() {
        var $tipoIdentificacion = $('#campo_tipoIdentificacion');
        var $chkAnonimo = $('#chkAnonimo');
        var $colGenero = $('#colGenero');
        var $campoGenero = $('#campo_genero');

        function actualizarGenero() {
            var esAnonimo = $chkAnonimo.is(':checked');
            var tipoIdent = parseInt($tipoIdentificacion.val());
            // Género solo aplica para persona Natural (0) y en modo identificado
            var mostrar = !esAnonimo && tipoIdent === 0;

            if (mostrar) {
                $colGenero.removeClass('d-none');
                $campoGenero.prop('disabled', false).prop('required', true);
            } else {
                $colGenero.addClass('d-none');
                $campoGenero.val('-1')
                    .removeClass('is-valid is-invalid')
                    .removeAttr('aria-invalid')
                    .prop('disabled', true)
                    .prop('required', false);
                $('#error_genero').text('');
            }
        }

        $tipoIdentificacion.on('change', actualizarGenero);
        $chkAnonimo.on('change', actualizarGenero);
        actualizarGenero();
    }

    // ============================================
    // BOTÓN ENVIAR - Toggle disabled segun checkbox
    // ============================================
    function configurarBotonEnviar() {
        var $chkTerminos = $('#chkTerminos');

        $chkTerminos.on('change', function () {
            var aceptado = $(this).is(':checked');
            $btnEnviar.prop('disabled', !aceptado);
        });
    }

    // ============================================
    // INICIALIZACIÓN
    // ============================================
    generarCSRFToken();
    configurarEventosNavegacion();
    configurarCheckboxAnonimo();
    configurarMedioRespuesta();
    configurarCampoApellidos();
    configurarCampoGenero();
    configurarBotonEnviar();

    // Auto-mostrar consulta si se accedió vía /consulta
    if (typeof MOSTRAR_CONSULTA !== 'undefined' && MOSTRAR_CONSULTA) {
        $contenedorBotones.addClass('d-none');
        $formularioRadicacion.addClass('d-none');
        $seccionLegal.addClass('d-none');
        $contenedorConsulta.removeClass('d-none');
        $contenedorBotonesDinamicos.removeClass('d-none');
        $btnIrConsulta.addClass('d-none');
        $btnIrPQRSD.removeClass('d-none');
    }

    // Exponer funciones y datos para otros modulos
    window.Frontend = {
        archivosCargados: archivosCargados,
        PESO_MAXIMO_TOTAL: PESO_MAXIMO_TOTAL,
        mostrarSeccionLegal: mostrarSeccionLegal,
        mostrarFormularioRadicacion: mostrarFormularioRadicacion,
        mostrarFormularioConsulta: mostrarFormularioConsulta,
        generarCSRFToken: generarCSRFToken,
        csrfToken: function () { return csrfToken; },
        escaparHtml: escaparHtml
    };

});
