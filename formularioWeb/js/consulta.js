/**
 * Modulo de Consulta - Consulta de estado de radicado.
 * Maneja la busqueda y visualizacion del estado de peticiones.
 *
 * @package formularioWeb/js
 * @version 3.0.0
 */

$(function () {

    // ============================================
    // CONFIGURACION
    // ============================================
    var config = {
        urlAjax: 'ajax/consulta_radicacion.php'
    };

    // ============================================
    // CACHE DE ELEMENTOS
    // ============================================
    var $formConsulta = $('#formConsulta');
    var $btnConsultar = $('#btnConsultar');
    var $campoBusqueda = $('#campo_busqueda');
    var $campoCodigoVerificacion = $('#campo_codigoVerificacion');
    var $resultadoConsulta = $('#resultadoConsulta');

    // ============================================
    // VALIDACIONES
    // ============================================
    function mostrarErrorCampo($campo, errorId, mensaje) {
        $campo.addClass('is-invalid').removeClass('is-valid');
        $campo.attr('aria-invalid', 'true');
        $('#' + errorId).text(mensaje);
    }

    function limpiarErrorCampo($campo, errorId) {
        $campo.removeClass('is-invalid').addClass('is-valid');
        $campo.removeAttr('aria-invalid');
        $('#' + errorId).text('');
    }

    function validar() {
        var esValido = true;

        // Validar numero de radicado (num_alfresco): formato X-YYYY-NNNNNN
        var valorBusqueda = $campoBusqueda.val().trim();
        if (!valorBusqueda) {
            mostrarErrorCampo($campoBusqueda, 'error_busqueda', 'El número de radicado es requerido');
            esValido = false;
        } else if (!/^\d{1,3}-\d{4}-\d{6}$/.test(valorBusqueda)) {
            mostrarErrorCampo($campoBusqueda, 'error_busqueda', 'Ingrese un número de radicado válido (ej: 1-2026-000045)');
            esValido = false;
        } else {
            limpiarErrorCampo($campoBusqueda, 'error_busqueda');
        }

        // Codigo de verificacion: opcional; si se ingresa debe tener 5 caracteres alfanumericos
        var valorCodigo = $campoCodigoVerificacion.val().trim();
        $campoCodigoVerificacion.val(valorCodigo);

        if (valorCodigo) {
            if (!/^[A-Za-z0-9]{5}$/.test(valorCodigo)) {
                mostrarErrorCampo($campoCodigoVerificacion, 'error_codigoVerificacion', 'El código de verificación debe tener exactamente 5 caracteres alfanuméricos');
                esValido = false;
            } else {
                limpiarErrorCampo($campoCodigoVerificacion, 'error_codigoVerificacion');
            }
        } else {
            $campoCodigoVerificacion.removeClass('is-invalid is-valid').removeAttr('aria-invalid');
            $('#error_codigoVerificacion').text('');
        }

        if (!esValido) {
            var $primerError = $formConsulta.find('.is-invalid').first();
            if ($primerError.length) {
                $primerError.focus();
            }
        }

        return esValido;
    }

    // ============================================
    // CONSULTA
    // ============================================
    function realizar() {
        if (!validar()) {
            return;
        }

        var busqueda = $campoBusqueda.val().trim();
        var codigoVerificacion = $campoCodigoVerificacion.val().trim();

        mostrarCargaConsulta();

        $.ajax({
            url: config.urlAjax,
            type: 'POST',
            data: {
                busqueda: busqueda,
                codigoVerificacion: codigoVerificacion
            },
            success: function (response) {
                var objDatos = (typeof response === 'string') ? JSON.parse(response) : response;
                habilitarBotonConsulta();
                if (!objDatos.error) {
                    if (objDatos.codigoEnviado) {
                        mostrarMensajeCodigoEnviado(objDatos.mensaje);
                    } else if (objDatos.data) {
                        mostrarResultado(objDatos.data);
                    }
                } else {
                    mostrarResultadoNoEncontrado(busqueda, objDatos.mensaje, objDatos.titulo);
                }
            },
            error: function (xhr, status, error) {
                habilitarBotonConsulta();
                console.error('Error en la consulta:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error de conexion',
                    text: 'No se pudo realizar la consulta. Por favor intente nuevamente.',
                    confirmButtonColor: '#dc3545'
                });
            }
        });
    }

    // ============================================
    // UI - ESTADOS
    // ============================================
    function mostrarCargaConsulta() {
        if ($btnConsultar.length) {
            $btnConsultar.prop('disabled', true);
            $btnConsultar.html('<span class="spinner-border spinner-border-sm me-1"></span> Consultando...');
        }
    }

    function mostrarResultado(data) {
        if (!$resultadoConsulta.length) return;

        var html = '<div class="alert alert-info">';
        html += '<h6 class="alert-heading fw-bold">';
        html += '<i class="fas fa-info-circle me-1"></i> Resultado de la consulta';
        html += '</h6>';
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>NÚmero de radicado:</strong></p>';
        html += '<p class="mb-2 fw-bold">' + data.radicado + '</p>';
        html += '</div>';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>Estado:</strong></p>';
        html += '<p class="mb-2"><span class="badge ' + (data.estadoClase || 'bg-secondary') + '">' + data.estado + '</span></p>';
        html += '</div>';
        html += '</div>';
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>Fecha de radicación:</strong></p>';
        html += '<p class="mb-2">' + data.fechaRadicacion + '</p>';
        html += '</div>';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>Tipo de petición:</strong></p>';
        html += '<p class="mb-2">' + (data.tipoDocumento || 'No especificado') + '</p>';
        html += '</div>';
        html += '</div>';
        html += '<div class="row mb-3">';
        html += '<div class="col-md-12">';
        html += '<p class="mb-1"><strong>Asunto:</strong></p>';
        html += '<p class="mb-2">' + data.asunto + '</p>';
        html += '</div>';
        html += '</div>';

        if (data.nombreRemitente) {
            html += '<div class="row mb-3">';
            html += '<div class="col-md-12">';
            html += '<p class="mb-1"><strong>Remitente:</strong></p>';
            html += '<p class="mb-2">' + data.nombreRemitente + '</p>';
            html += '</div>';
            html += '</div>';
        }

        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>Dependencia actual:</strong></p>';
        html += '<p class="mb-2">' + (data.dependenciaActual || 'No disponible') + '</p>';
        html += '</div>';
        html += '<div class="col-md-6">';
        html += '<p class="mb-1"><strong>Dependencia de radicación:</strong></p>';
        html += '<p class="mb-2">' + (data.dependenciaRadicacion || 'No disponible') + '</p>';
        html += '</div>';
        html += '</div>';

        /* =============================================
         * ACCIONES: Imagen principal y Anexos
         * ============================================= */
        html += '<div class="row mb-3">';
        html += '<div class="col-md-12">';
        html += '<hr class="my-3">';
        html += '<p class="mb-2 fw-bold"><i class="fas fa-paperclip me-1"></i> Documentos adjuntos</p>';

        /* Botón imagen principal */
        if (data.rutaImagen) {
            var radicadoUrl = data.radiNumeRadi || data.radicado;
            var urlImagen = 'documento/' + radicadoUrl + '/imagen';
            html += '<a href="' + urlImagen + '" target="_blank" class="btn btn-outline-primary btn-sm me-2 mb-2">';
            html += '<i class="fas fa-file-pdf me-1"></i> Ver documento principal';
            html += '</a>';
        }

        /* Lista de anexos */
        if (data.anexos && data.anexos.length > 0) {
            html += '<div class="mt-2">';
            html += '<p class="mb-1 small text-muted">Anexos (' + data.anexos.length + '):</p>';
            html += '<div class="list-group list-group-flush">';
            for (var i = 0; i < data.anexos.length; i++) {
                var anexo = data.anexos[i];
                var urlAnexo = 'documento/' + (data.radiNumeRadi || data.radicado) + '/anexo/' + Frontend.escaparHtml(anexo.codigo);
                var nombreMostrar = Frontend.escaparHtml(anexo.descripcion || anexo.nombre);
                var tamano = anexo.tamano ? ' (' + Frontend.escaparHtml(anexo.tamano) + ' bytes)' : '';
                html += '<a href="' + urlAnexo + '" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">';
                html += '<span><i class="fas fa-file me-2 text-muted"></i>' + nombreMostrar + '</span>';
                html += '<span class="badge bg-light text-dark"><i class="fas fa-download"></i></span>';
                html += '</a>';
            }
            html += '</div>';
            html += '</div>';
        } else if (!data.rutaImagen) {
            html += '<p class="text-muted mb-0">No hay documentos adjuntos.</p>';
        }

        html += '</div>';
        html += '</div>';
        /* ============================================= */

        /* =============================================
         * ACCIONES: Respuesta vinculada (solo si finalizado)
         * ============================================= */
        if (data.esFinalizado && data.rutaRespuesta) {
            html += '<div class="row mb-3">';
            html += '<div class="col-md-12">';
            html += '<hr class="my-3">';
            html += '<p class="mb-2 fw-bold"><i class="fas fa-reply-all me-1"></i> Respuesta</p>';
            var urlRespuesta = 'documento/' + (data.radiNumeRadi || data.radicado) + '/respuesta';
            html += '<a href="' + urlRespuesta + '" target="_blank" class="btn btn-success btn-sm mb-2">';
            html += '<i class="fas fa-file-pdf me-1"></i> Descargar respuesta';
            html += '</a>';
            html += '</div>';
            html += '</div>';
        }
        /* ============================================= */

        html += '<p class="mb-0 small text-muted">';
        html += '<i class="fas fa-clock me-1"></i>';
        html += 'Última actualización: ' + data.fechaActualizacion;
        html += '</p>';
        html += '</div>';
        html += '<div class="alert alert-light border mb-0">';
        html += '<p class="mb-0 small">';
        html += '<i class="fas fa-envelope me-1"></i>';
        html += 'Si desea informacion mas detallada, por favor contacte a ';
        html += '<a href="mailto:noreply@iuipc.edu.co" class="fw-semibold">noreply@iuipc.edu.co</a>';
        html += '</p>';
        html += '</div>';

        $resultadoConsulta.html(html).removeClass('d-none').hide().fadeIn(300);
    }

    function mostrarResultadoNoEncontrado(busqueda, mensaje, titulo) {
        if (!$resultadoConsulta.length) return;

        var tituloMostrar = titulo || 'No se pudo realizar la consulta';
        var mensajeDetallado = mensaje || 'Verifique el número de radicado y el código de verificación, o contacte a ';

        var html = '<div class="alert alert-warning">';
        html += '<h6 class="alert-heading fw-bold">';
        html += '<i class="fas fa-exclamation-triangle me-1"></i> ' + Frontend.escaparHtml(tituloMostrar);
        html += '</h6>';
        html += '<p class="mb-2">' + Frontend.escaparHtml(mensajeDetallado) + '</p>';
        html += '<p class="mb-0 small">Si necesita ayuda, contacte a ';
        html += '<a href="mailto:noreply@iuipc.edu.co" class="fw-semibold">noreply@iuipc.edu.co</a>';
        html += '</p>';
        html += '</div>';

        $resultadoConsulta.html(html).removeClass('d-none').hide().fadeIn(300);
    }

    function mostrarMensajeCodigoEnviado(mensaje) {
        if (!$resultadoConsulta.length) return;

        var texto = mensaje || 'El código de verificación fue enviado al correo electrónico registrado.';
        var html = '<div class="alert alert-success">';
        html += '<h6 class="alert-heading fw-bold">';
        html += '<i class="fas fa-paper-plane me-1"></i> Código enviado';
        html += '</h6>';
        html += '<p class="mb-0">' + Frontend.escaparHtml(texto) + '</p>';
        html += '</div>';

        $resultadoConsulta.html(html).removeClass('d-none').hide().fadeIn(300);
    }

    function habilitarBotonConsulta() {
        if ($btnConsultar.length) {
            $btnConsultar.prop('disabled', false);
            $btnConsultar.html('<i class="fas fa-search me-1"></i> Consultar');
        }
    }

    // ============================================
    // EVENTO SUBMIT
    // ============================================
    $formConsulta.on('submit', function (e) {
        e.preventDefault();
        realizar();
    });

    // ============================================
    // EXPONER OBJETO GLOBAL
    // ============================================
    window.Consulta = {
        realizar: realizar,
        validar: validar,
        mostrarCargaConsulta: mostrarCargaConsulta,
        mostrarResultado: mostrarResultado,
        mostrarResultadoNoEncontrado: mostrarResultadoNoEncontrado,
        mostrarMensajeCodigoEnviado: mostrarMensajeCodigoEnviado,
        habilitarBotonConsulta: habilitarBotonConsulta
    };

});
