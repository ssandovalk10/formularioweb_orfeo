/**
 * Modulo de Radicacion - Validaciones, envio y generacion de radicado.
 * Maneja validaciones del formulario, envio al backend y respuestas.
 *
 * @package formularioWeb/js
 * @version 3.0.0
 */

$(function () {

    // ============================================
    // CONFIGURACION
    // ============================================
    var config = {
        urlAjax: 'ajax/crud_radicacion.php'
    };

    // ============================================
    // CACHE DE ELEMENTOS
    // ============================================
    var $btnEnviar = $('#btnEnviar');
    var $formRadicacion = $('#formRadicacion');

    // ============================================
    // CAPTCHA DE IMAGEN
    // ============================================
    function recargarCaptcha() {
        $.ajax({
            url: 'ajax/captcha.php',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.image_src) {
                    $('#imgcaptcha').attr('src', response.image_src);
                }
            }
        });
        $('#campo_captcha').val('').removeClass('is-valid is-invalid');
    }

    function mostrarCaptcha(mostrar) {
        var $contenedor = $('#contenedorCaptcha');
        var $campo = $('#campo_captcha');
        if (mostrar) {
            $contenedor.removeClass('d-none');
            $campo.prop('required', true);
            recargarCaptcha();
        } else {
            $contenedor.addClass('d-none');
            $campo.prop('required', false).val('').removeClass('is-valid is-invalid');
        }
    }

    // ============================================
    // VALIDACIONES
    // ============================================
    function configurarValidaciones() {
        var campos = [
            'campo_nombre',
            'campo_tipoPersona',
            'campo_tipoIdentificacion',
            'campo_numeroIdentificacion',
            'campo_genero',
            'campo_medioRespuesta',
            'campo_correo',
            'campo_confirmarCorreo',
            'campo_direccion',
            'campo_tipoDocumento',
            'campo_motivacion',
            'campo_tipoPeticion',
            'campo_tipoPeticionario',
            'campo_asunto',
            'campo_descripcion',
            'campo_captcha'
        ];

        $.each(campos, function (i, campoId) {
            var $campo = $('#' + campoId);
            if ($campo.length) {
                $campo.on('blur', function () {
                    validarCampo(this);
                });
                $campo.on('input', function () {
                    if ($(this).hasClass('is-invalid')) {
                        validarCampo(this);
                    }
                });
            }
        });

        // Confirmacion de correo
        $('#campo_confirmarCorreo').on('input', function () {
            var valor = $(this).val();
            var valorCorreo = $('#campo_correo').val();
            if (valor && valor !== valorCorreo) {
                this.setCustomValidity('Los correos no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });

        // Telefonos solo numeros
        $('#campo_telefonoMovil, #campo_telefonoFijo').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Numero de identificacion - solo numeros para todos los tipos
        $('#campo_numeroIdentificacion').on('input', function () {
            this.value = this.value.replace(/[^a-zA-Z0-9\-]/g, '');
        });
    }

    function validarCampo(campo) {
        var $campo = $(campo);
        var valor = $campo.val();
        // Validacion defensiva: si el campo no existe o no tiene valor, retornar true
        if (valor === null || valor === undefined || valor === false) {
            mostrarEstadoCampo(campo, true, '');
            return true;
        }
        if (valor === '-1') valor = '';
        valor = valor.trim();
        var esRequerido = campo.required;
        var esValido = true;
        var mensajeError = '';

        var esCampoCorreo = (campo.id === 'campo_correo' || campo.id === 'campo_confirmarCorreo');
        var esAnonimo = $('#chkAnonimo').is(':checked');

        if (esCampoCorreo && esAnonimo) {
            // En modo anónimo, validar required si aplica
            if (esRequerido && !valor) {
                esValido = false;
                mensajeError = $campo.data('error') || 'Este campo es requerido';
            } else if (valor) {
                // Si tiene valor, validar formato email
                esValido = validarEmail(valor);
                mensajeError = esValido ? '' : 'Ingrese un correo electronico valido';
            }
        } else if (esRequerido && !valor) {
            esValido = false;
            mensajeError = $campo.data('error') || 'Este campo es requerido';
        } else if (valor) {
            switch (campo.id) {
                case 'campo_nombre':
                    esValido = valor.length >= 3;
                    mensajeError = esValido ? '' : 'Ingrese al menos 3 caracteres';
                    break;
                case 'campo_numeroIdentificacion':
                    esValido = valor.length >= 5;
                    mensajeError = esValido ? '' : 'Ingrese al menos 5 caracteres';
                    break;
                case 'campo_correo':
                    esValido = validarEmail(valor);
                    mensajeError = esValido ? '' : 'Ingrese un correo electronico valido';
                    break;
                case 'campo_confirmarCorreo':
                    var valorCorreo = $('#campo_correo').val();
                    esValido = valor === valorCorreo;
                    mensajeError = esValido ? '' : 'Los correos electronicos no coinciden';
                    break;
                case 'campo_telefonoMovil':
                    esValido = /^\d{10}$/.test(valor);
                    mensajeError = esValido ? '' : 'Ingrese un numero de 10 digitos';
                    break;
                case 'campo_telefonoFijo':
                    if (valor) {
                        esValido = /^\d{7,10}$/.test(valor);
                        mensajeError = esValido ? '' : 'Ingrese un numero valido (7 a 10 digitos)';
                    }
                    break;
                case 'campo_descripcion':
                    esValido = valor.length >= 20;
                    mensajeError = esValido ? '' : 'Ingrese al menos 20 caracteres';
                    break;
                case 'campo_asunto':
                    esValido = valor.length >= 5;
                    mensajeError = esValido ? '' : 'Ingrese al menos 5 caracteres';
                    break;
            }
        }

        mostrarEstadoCampo(campo, esValido, mensajeError);
        return esValido;
    }

    function mostrarEstadoCampo(campo, esValido, mensajeError) {
        var $campo = $(campo);
        var errorId = 'error_' + campo.id.replace('campo_', '');
        var $errorElem = $('#' + errorId);

        if (esValido) {
            $campo.removeClass('is-invalid').addClass('is-valid').removeAttr('aria-invalid');
            $errorElem.text('');
        } else {
            $campo.removeClass('is-valid').addClass('is-invalid').attr('aria-invalid', 'true');
            $errorElem.text(mensajeError);
        }
    }

    function validarEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // ============================================
    // CAMPOS DINAMICOS SEGUN MEDIO DE RESPUESTA
    // ============================================
    function obtenerCamposDinamicos() {
        var campos = [];
        var medio = $('#campo_medioRespuesta').val();

        // Agregar campos según medio de respuesta (aplica tanto para modo identificado como anónimo)
        switch (medio) {
            case '1':  // Correo electrónico
                campos.push('campo_correo');
                campos.push('campo_confirmarCorreo');
                break;
            case '2':  // A la dirección
                campos.push('campo_direccion');
                break;
            case '4':  // Correo y dirección
                campos.push('campo_correo');
                campos.push('campo_confirmarCorreo');
                campos.push('campo_direccion');
                break;
            // -1, '3' (Publicación web) y otros: sin campos dinámicos
        }

        return campos;
    }

    // ============================================
    // VALIDACION COMPLETA DEL FORMULARIO
    // ============================================
    function validarFormulario() {
        var esValido = true;
        var esAnonimo = $('#chkAnonimo').is(':checked');

        // Campos obligatorios base (siempre se validan)
        var camposObligatorios = [
            'campo_pais',
            'campo_departamento',
            'campo_municipio',
            'campo_tipoDocumento',
            'campo_asunto',
            'campo_descripcion'
        ];

        // Solo agregar campos personales y medio de respuesta si NO es anonimo
        if (!esAnonimo) {
            camposObligatorios.unshift(
                'campo_nombre',
                'campo_tipoPersona',
                'campo_tipoIdentificacion',
                'campo_numeroIdentificacion',
                'campo_medioRespuesta'
            );
            // Género es obligatorio solo cuando el tipo de persona es Natural (0)
            if ($('#campo_tipoPersona').val() === '0') {
                camposObligatorios.push('campo_genero');
            }
        } else {
            // En modo anónimo, validar medioRespuesta solo si se seleccionó una opción válida
            var medioSeleccionado = $('#campo_medioRespuesta').val();
            if (medioSeleccionado && medioSeleccionado !== '-1') {
                camposObligatorios.push('campo_medioRespuesta');
            }
        }

        // Agregar campos dinamicos segun medio de respuesta
        var camposDinamicos = obtenerCamposDinamicos();
        $.each(camposDinamicos, function (i, campoId) {
            camposObligatorios.push(campoId);
        });

        // Campos obligatorios de la sección Petición (cuando la categoría es "Peticion")
        var categoriaSeleccionada = ($('#campo_tipoDocumento').val() || '').toLowerCase();
        if (categoriaSeleccionada === 'peticion') {
            camposObligatorios.push(
                'campo_motivacion',
                'campo_tipoPeticion',
                'campo_tipoPeticionario'
            );
        }

        $.each(camposObligatorios, function (i, campoId) {
            var campo = document.getElementById(campoId);
            if (campo && !validarCampo(campo)) {
                esValido = false;
            }
        });

        var $chkTerminos = $('#chkTerminos');
        if ($chkTerminos.length && !$chkTerminos.is(':checked')) {
            esValido = false;
            $('#error_terminos').text('Debe aceptar los terminos y condiciones').show();
        }

        if (!esValido) {
            var $primerError = $formRadicacion.find('.is-invalid').first();
            if ($primerError.length) {
                $primerError.focus();
            }
        }

        return esValido;
    }

    // ============================================
    // OBTENER DATOS DEL FORMULARIO
    // ============================================
    function obtenerDatosFormulario() {
        var datos = {};
        var formData = new FormData($formRadicacion[0]);

        formData.forEach(function (value, key) {
            datos[key] = value;
        });

        datos.archivos = Frontend.archivosCargados;
        return datos;
    }

    // ============================================
    // ENVIO DEL FORMULARIO
    // ============================================
    function enviar(datos) {
        var self = Radicacion;

        self.mostrarCarga();

        var formData = new FormData();

        // Agregar campos de texto
        $.each(datos, function (key, value) {
            if (key !== 'archivos') {
                formData.append(key, value);
            }
        });

        // Agregar archivos
        if (datos.archivos && datos.archivos.length > 0) {
            $.each(datos.archivos, function (index, archivo) {
                formData.append('archivos[' + index + ']', archivo);
            });
        }

        // CSRF token
        if (typeof Frontend !== 'undefined') {
            formData.append('csrf_token', Frontend.csrfToken());
        }

        // Enviar al backend
        formData.append('accion', 'crear');
        $.ajax({
            url: config.urlAjax,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (response) {
                Swal.close();

                if (!response.error) {
                    self.mostrarExito(response);
                } else {
                    self.mostrarError(response.message || 'Error al procesar la solicitud');
                }
            },
            error: function (xhr, status, error) {
                Swal.close();
                console.error('Error en la peticion:', error);
                self.mostrarError('Error de conexion. Por favor intente nuevamente.');
            }
        });
    }

    // ============================================
    // SWEETALERT2 - ESTADOS
    // ============================================
    function mostrarCarga() {
        Swal.fire({
            title: 'Procesando su peticion...',
            html: 'Por favor espere un momento',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: function () {
                Swal.showLoading();
            }
        });

        if ($btnEnviar.length) {
            $btnEnviar.prop('disabled', true);
            $btnEnviar.html('<span class="spinner-border spinner-border-sm me-2" role="status"></span> Procesando...');
        }
    }

    function mostrarExito(data) {
        var radicado = data.radicado || 'N/A';
        var codigoVerificacion = data.codigoVerificacion || 'N/A';
        var fecha = data.fecha || new Date().toLocaleString('es-CO');

        Swal.fire({
            icon: 'success',
            title: 'Peticion Radicada Exitosamente',
            html:
                '<div class="text-start">' +
                    '<p class="mb-3 fw-bold">Su peticion ha sido registrada</p>' +
                    '<div class="alert alert-success mb-3">' +
                        '<p class="mb-2"><strong>Numero de radicado:</strong></p>' +
                        '<p class="h4 mb-2 fw-bold">' + radicado + '</p>' +
                        '<p class="mb-2"><strong>Codigo de verificacion:</strong></p>' +
                        '<p class="h5 mb-2 fw-bold text-primary">' + codigoVerificacion + '</p>' +
                        '<p class="mb-0 small">' +
                            '<i class="fas fa-calendar me-1"></i> Fecha y hora: ' + fecha +
                        '</p>' +
                    '</div>' +
                    '<div class="alert alert-warning mb-3">' +
                        '<p class="mb-1"><i class="fas fa-exclamation-triangle me-1"></i> <strong>Guarde estos datos</strong>, los necesita para consultar el estado de su peticion.</p>' +
                    '</div>' +
                    // Bloque de información sobre confirmación
                    (data.alertaCorreo ?
                        '<div class="alert alert-warning mb-0">' +
                            '<p class="mb-1"><i class="fas fa-clock me-1"></i> Recibira confirmacion en un plazo maximo de <strong>24 horas habiles</strong>.</p>' +
                            '<p class="mb-0"><i class="fas fa-exclamation-triangle me-1"></i> <strong>Atencion:</strong> ' + Frontend.escaparHtml(data.alertaCorreo) + '</p>' +
                        '</div>'
                    :
                        '<div class="alert alert-info mb-0">' +
                            '<p class="mb-1"><i class="fas fa-clock me-1"></i> Recibira confirmacion en un plazo maximo de <strong>24 horas habiles</strong>.</p>' +
                            '<p class="mb-0"><i class="fas fa-envelope me-1"></i> Tambien puede consultar esta informacion en su correo electronico registrado.</p>' +
                        '</div>'
                    ) +
                '</div>',
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#198754',
            allowOutsideClick: false,
            allowEscapeKey: true,
            width: '600px'
        }).then(function (result) {
            if (result.isConfirmed) {
                habilitarBotonEnvio();
                if (typeof Frontend !== 'undefined') {
                    Frontend.mostrarSeccionLegal();
                }
                limpiarFormulario();
            } else {
                habilitarBotonEnvio();
            }
        });
    }

    function mostrarError(mensaje) {
        Swal.fire({
            icon: 'error',
            title: 'Error en el Sistema',
            html:
                '<div class="text-start">' +
                    '<p class="mb-3 fw-bold">No se pudo completar su solicitud</p>' +
                    '<div class="alert alert-danger mb-3"><p class="mb-0">' + mensaje + '</p></div>' +
                    '<div class="alert alert-warning mb-0">' +
                        '<p class="mb-0 small"><i class="fas fa-info-circle me-1"></i> Si el problema persiste, por favor contacte a ' +
                        '<a href="mailto:noreply@iuipc.edu.co" class="fw-semibold">noreply@iuipc.edu.co</a></p>' +
                    '</div>' +
                '</div>',
            confirmButtonText: 'Cerrar',
            confirmButtonColor: '#dc3545',
            allowOutsideClick: true,
            allowEscapeKey: true
        }).then(function () {
            habilitarBotonEnvio();
        });
    }

    // ============================================
    // UTILIDADES
    // ============================================
    function habilitarBotonEnvio() {
        if ($btnEnviar.length) {
            $btnEnviar.prop('disabled', false);
            $btnEnviar.html('<i class="fas fa-paper-plane me-2"></i> Enviar Peticion');
        }
    }

    function limpiarFormulario() {
        if (typeof Frontend !== 'undefined') {
            Frontend.limpiarFormularioRadicacion();
        }
        // Limpiar y recargar captcha
        $('#campo_captcha').val('').removeClass('is-valid is-invalid');
        recargarCaptcha();
    }

    // ============================================
    // EVENTO SUBMIT FORMULARIO RADICACION
    // ============================================
    $formRadicacion.on('submit', function (e) {
        e.preventDefault();

        if (!validarFormulario()) {
            return;
        }

        var datos = obtenerDatosFormulario();
        enviar(datos);
    });

    // ============================================
    // INICIALIZACION
    // ============================================
    configurarValidaciones();

    // Evento recargar captcha
    $('#btnRecargarCaptcha').on('click', function () {
        recargarCaptcha();
    });

    // Checkbox Términos: mostrar/ocultar captcha
    $('#chkTerminos').on('change', function () {
        mostrarCaptcha($(this).is(':checked'));
    });

    // ============================================
    // EXPONER OBJETO GLOBAL
    // ============================================
    window.Radicacion = {
        enviar: enviar,
        validarFormulario: validarFormulario,
        validarCampo: validarCampo,
        mostrarCarga: mostrarCarga,
        mostrarExito: mostrarExito,
        mostrarError: mostrarError,
        habilitarBotonEnvio: habilitarBotonEnvio,
        limpiarFormulario: limpiarFormulario,
        recargarCaptcha: recargarCaptcha
    };

});
