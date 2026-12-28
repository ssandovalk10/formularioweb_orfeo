/**
 * Frontend Form - Ventanilla de Radicacion Virtual IUIPC
 * Carga de archivos, limpieza de formularios, carga dinamica de selects.
 *
 * @package formularioWeb/js
 * @version 3.0.0
 */

$(function () {

    // ============================================
    // CACHE DE ELEMENTOS
    // ============================================
    var $formRadicacion = $('#formRadicacion');
    var $dropZone = $('#dropZone');
    var $inputArchivos = $('#campo_archivos');
    var $btnEnviar = $('#btnEnviar');
    var tiposDocumentoCache = [];

    // ============================================
    // CARGA DE ARCHIVOS
    // ============================================
    function configurarCargaArchivos() {
        if (!$dropZone.length || !$inputArchivos.length) return;

        $dropZone.on('dragenter dragover', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragover');
        });

        $dropZone.on('dragleave drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragover');
        });

        $dropZone.on('drop', function (e) {
            var archivos = e.originalEvent.dataTransfer.files;
            procesarArchivos(archivos);
        });

        $dropZone.on('click', function (e) {
            if ($(e.target).is($dropZone) || $(e.target).is('i') || $(e.target).is('p')) {
                $inputArchivos.click();
            }
        });

        $inputArchivos.on('change', function () {
            procesarArchivos(this.files);
            $(this).val('');
        });
    }

    function procesarArchivos(archivos) {
        if (!archivos || archivos.length === 0) return;

        var PESO_MAXIMO_TOTAL = Frontend.PESO_MAXIMO_TOTAL;
        var archivosCargados = Frontend.archivosCargados;

        $.each(archivos, function (i, archivo) {
            var tamanoArchivo = formatearTamano(archivo.size);

            var pesoTotalActual = obtenerPesoTotal();
            if (pesoTotalActual + archivo.size > PESO_MAXIMO_TOTAL) {
                var pesoTotal = formatearTamano(pesoTotalActual + archivo.size);
                var limiteTotal = formatearTamano(PESO_MAXIMO_TOTAL);
                mostrarErrorArchivos(
                    '<p>No se puede agregar <strong>"' + Frontend.escaparHtml(archivo.name) + '"</strong> (' + tamanoArchivo + '). ' +
                    'El total de archivos (' + pesoTotal + ') superaria el limite de <strong>' + limiteTotal + '</strong>.</p>' +
                    '<p class="mb-0 text-muted small">Elimine archivos existentes o seleccione uno mas pequeño.</p>'
                );
                return;
            }

            var duplicado = archivosCargados.some(function (a) {
                return a.name === archivo.name && a.size === archivo.size;
            });

            if (duplicado) {
                mostrarErrorArchivos(
                    '<p>El archivo <strong>"' + Frontend.escaparHtml(archivo.name) + '"</strong> ya ha sido agregado.</p>' +
                    '<p class="mb-0 text-muted small">No es posible adjuntar el mismo archivo dos veces.</p>'
                );
                return;
            }

            archivosCargados.push(archivo);
        });

        actualizarListaArchivos();
    }

    function actualizarListaArchivos() {
        var $listaArchivos = $('#archivosCargados');
        var $pesoTotal = $('#pesoTotal');
        var $barraProgreso = $('#barraProgreso');
        var $errorArchivos = $('#error_archivos');
        var archivosCargados = Frontend.archivosCargados;
        var PESO_MAXIMO_TOTAL = Frontend.PESO_MAXIMO_TOTAL;

        if (!$listaArchivos.length) return;

        var html = '';

        $.each(archivosCargados, function (index, archivo) {
            var tamano = formatearTamano(archivo.size);
            var icono = obtenerIconoArchivo(archivo.name);
            var nombreSeguro = Frontend.escaparHtml(archivo.name);

            html += '<div class="archivo-item" data-index="' + index + '">' +
                '<div class="archivo-info">' +
                '<i class="' + icono + ' archivo-icono"></i>' +
                '<div>' +
                '<div class="archivo-nombre">' + nombreSeguro + '</div>' +
                '<div class="archivo-tamano">' + tamano + '</div>' +
                '</div>' +
                '</div>' +
                '<button type="button" class="archivo-eliminar" data-index="' + index + '" ' +
                'title="Eliminar archivo" aria-label="Eliminar archivo ' + nombreSeguro + '">' +
                '<i class="fas fa-trash-alt"></i>' +
                '</button>' +
                '</div>';
        });

        $listaArchivos.html(html);

        // Evento click para eliminar (delegado)
        $listaArchivos.off('click', '.archivo-eliminar').on('click', '.archivo-eliminar', function () {
            var idx = parseInt($(this).data('index'));
            eliminarArchivo(idx);
        });

        var pesoTotal = obtenerPesoTotal();
        $pesoTotal.text((pesoTotal / (1024 * 1024)).toFixed(2));

        if ($barraProgreso.length) {
            var porcentaje = Math.min((pesoTotal / PESO_MAXIMO_TOTAL) * 100, 100);
            var $barra = $barraProgreso.find('.progress-bar');

            $barra.css('width', porcentaje + '%').attr('aria-valuenow', porcentaje);
            $barra.removeClass('bg-primary bg-warning bg-danger');

            if (porcentaje > 80) {
                $barra.addClass('bg-danger');
            } else if (porcentaje > 60) {
                $barra.addClass('bg-warning');
            } else {
                $barra.addClass('bg-primary');
            }

            if (archivosCargados.length > 0) {
                $barraProgreso.removeClass('d-none');
            } else {
                $barraProgreso.addClass('d-none');
            }
        }

        $errorArchivos.text('');
    }

    function eliminarArchivo(index) {
        Frontend.archivosCargados.splice(index, 1);
        actualizarListaArchivos();
    }

    function obtenerPesoTotal() {
        var total = 0;
        $.each(Frontend.archivosCargados, function (i, archivo) {
            total += archivo.size;
        });
        return total;
    }

    function formatearTamano(bytes) {
        if (bytes === 0) return '0 Bytes';
        var k = 1024;
        var sizes = ['Bytes', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function obtenerIconoArchivo(nombre) {
        var extension = nombre.split('.').pop().toLowerCase();
        var iconos = {
            'pdf': 'fas fa-file-pdf',
            'doc': 'fas fa-file-word',
            'docx': 'fas fa-file-word',
            'xls': 'fas fa-file-excel',
            'xlsx': 'fas fa-file-excel',
            'jpg': 'fas fa-file-image',
            'jpeg': 'fas fa-file-image',
            'png': 'fas fa-file-image',
            'gif': 'fas fa-file-image',
            'bmp': 'fas fa-file-image',
            'txt': 'fas fa-file-alt',
            'csv': 'fas fa-file-csv'
        };
        return iconos[extension] || 'fas fa-file';
    }

    function mostrarErrorArchivos(mensaje) {
        Swal.fire({
            icon: 'warning',
            title: 'Archivo no valido',
            html: mensaje,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#0d6efd',
            allowOutsideClick: true,
            allowEscapeKey: true
        });
    }

    // ============================================
    // LIMPIEZA DE FORMULARIOS
    // ============================================
    function limpiarFormularioRadicacion() {
        // Limpiar todos los inputs de texto, email, tel y textarea
        $formRadicacion.find('input[type="text"], input[type="email"], input[type="tel"], textarea').each(function () {
            $(this).val('').removeClass('is-valid is-invalid').removeAttr('aria-invalid');
        });

        // Resetear todos los selects a "Seleccione..."
        $formRadicacion.find('select').each(function () {
            $(this).val('-1').removeClass('is-valid is-invalid').removeAttr('aria-invalid');
        });

        // Resetear select de categoría
        var $tipoDocumento = $('#campo_tipoDocumento');
        $tipoDocumento.val('-1').removeClass('is-valid is-invalid').removeAttr('aria-invalid');

        // Resetear campo apellidos: limpiar, quitar readonly, quitar required
        var $campoApellidos = $('#campo_apellidos');
        var $labelNombres = $('#labelNombres');
        $campoApellidos.val('').removeClass('is-valid is-invalid').removeAttr('aria-invalid');
        $campoApellidos.prop('readonly', false).prop('required', false);

        // Restaurar label de nombres por defecto
        $labelNombres.text('Nombres');
        $('#campo_nombre').attr('placeholder', 'Ingrese sus nombres');

        // Restaurar asterisco de apellidos
        var $apellidosRequerido = $('.apellidos-requerido');
        $apellidosRequerido.css('display', 'inline');

        // Resetear campo género (oculto y deshabilitado hasta seleccionar "Natural")
        $('#colGenero').addClass('d-none');
        $('#campo_genero').val('-1').prop('disabled', true).prop('required', false)
            .removeClass('is-valid is-invalid').removeAttr('aria-invalid');

        // Resetear sección de Petición y advertencia legal
        $('#campo_tipoPersona').trigger('change');
        $('#campo_tipoDocumento').trigger('change');
        $('#advertenciaLegal').addClass('d-none');

        // Limpiar mensajes de error
        $formRadicacion.find('.invalid-feedback').text('');

        // Desmarcar checkbox anonimo y restaurar estado
        var $chkAnonimo = $('#chkAnonimo');
        if ($chkAnonimo.is(':checked')) {
            $chkAnonimo.prop('checked', false).trigger('change');
        }

        // Desmarcar checkbox de terminos
        var $chkTerminos = $('#chkTerminos');
        $chkTerminos.prop('checked', false);

        // Deshabilitar boton de envio
        $btnEnviar.prop('disabled', true);

        // Limpiar archivos adjuntos
        Frontend.archivosCargados.splice(0, Frontend.archivosCargados.length);
        actualizarListaArchivos();

        // Ocultar alerta de anonimo
        var $anonimoAlerta = $('#anonimoAlerta');
        if ($anonimoAlerta.length) {
            $anonimoAlerta.addClass('d-none');
        }
    }

    function limpiarFormularioConsulta() {
        // Limpiar inputs del formulario de consulta
        $('#campo_busqueda').val('').removeClass('is-valid is-invalid').removeAttr('aria-invalid');
        $('#campo_codigoVerificacion').val('').removeClass('is-valid is-invalid').removeAttr('aria-invalid');

        // Limpiar mensajes de error
        $('#formConsulta').find('.invalid-feedback').text('');

        // Limpiar resultados
        var $resultado = $('#resultadoConsulta');
        if ($resultado.length) {
            $resultado.addClass('d-none').html('');
        }

        // Restaurar boton de consulta
        var $btnConsultar = $('#btnConsultar');
        if ($btnConsultar.length) {
            $btnConsultar.prop('disabled', false);
            $btnConsultar.html('<i class="fas fa-search me-1"></i> Consultar');
        }
    }

    // ============================================
    // CARGA DINAMICA DE SELECTS
    // ============================================
    function cargarSelects() {
        var urlAjax = 'ajax/crud_radicacion.php';
        var selectsCargando = ['campo_tipoPersona', 'campo_medioRespuesta', 'campo_pais'];

        $.each(selectsCargando, function (i, selectId) {
            $('#' + selectId).prop('disabled', true);
        });

        // Un solo llamado al endpoint REST: trae todos los parámetros iniciales
        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { accion: 'obtenerParametrosIniciales' },
            success: function (resp) {
                if (resp && !resp.error && resp.data) {
                    // Tipo de persona: excluir "Anónima" (se controla con el switch de anónimo)
                    var tipoPersona = $.grep(resp.data.tipoPersona || [], function (item) {
                        return String(item.VALUE) !== '2';
                    });
                    poblarSelect('campo_tipoPersona', tipoPersona, 'Seleccione...');
                    tiposDocumentoCache = resp.data.tipoDocumento || [];
                    $('#campo_tipoPersona').trigger('change');
                    poblarSelect('campo_medioRespuesta', resp.data.medioRespuesta, 'Seleccione...');
                    poblarSelect('campo_genero', resp.data.genero, 'Seleccione...');
                    poblarSelect('campo_pais', resp.data.paises, 'Seleccione un país', 170);
                } else {
                    $.each(selectsCargando, function (i, selectId) {
                        $('#' + selectId).html('<option value="-1">No hay opciones disponibles</option>');
                    });
                }
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar los parámetros iniciales:', error);
                $.each(selectsCargando, function (i, selectId) {
                    $('#' + selectId).html('<option value="-1">Error al cargar datos</option>');
                });
            },
            complete: function () {
                $.each(selectsCargando, function (i, selectId) {
                    $('#' + selectId).prop('disabled', false);
                });
            }
        });
    }

    // Carga dinámica del tipo de identificación según el tipo de persona
    function configurarTipoPersona() {
        var $tipoPersona = $('#campo_tipoPersona');
        var $tipoIdentificacion = $('#campo_tipoIdentificacion');

        function poblarTipoIdentificacion() {
            var persona = parseInt($tipoPersona.val(), 10);
            var items = [];

            if (persona === 0 || persona === 1) {
                items = $.grep(tiposDocumentoCache || [], function (item) {
                    var cod = parseInt(item.VALUE, 10);
                    if (persona === 1) {
                        // Jurídica: tdid_codi 4 y 5
                        return cod >= 4 && cod <= 5;
                    }
                    // Natural: tdid_codi 0 a 3
                    return cod >= 0 && cod <= 3;
                });
            }

            if (items.length > 0) {
                poblarSelect('campo_tipoIdentificacion', items, 'Seleccione...');
                $tipoIdentificacion.prop('disabled', false);
            } else {
                $tipoIdentificacion.html('<option value="-1">Seleccione...</option>').val('-1').prop('disabled', true);
            }
            $tipoIdentificacion.removeClass('is-valid is-invalid').removeAttr('aria-invalid');
            $('#error_tipoIdentificacion').text('');
        }

        $tipoPersona.on('change', poblarTipoIdentificacion);
        poblarTipoIdentificacion();
    }

    // Carga categorías y parámetros de la sección Petición desde getParamsCategoria
    function cargarParametrosCategoria() {
        var urlAjax = 'ajax/crud_radicacion.php';
        var $categoria = $('#campo_tipoDocumento');

        $categoria.prop('disabled', true);

        $.ajax({
            url: urlAjax,
            type: 'GET',
            dataType: 'json',
            data: { accion: 'obtenerParametrosCategoria' },
            success: function (resp) {
                if (resp && !resp.error && resp.data) {
                    poblarSelect('campo_tipoDocumento', resp.data.categorias, 'Seleccione...');
                    poblarSelect('campo_motivacion', resp.data.motivacion, 'Seleccione...');
                    poblarSelect('campo_tipoPeticion', resp.data.tipoPeticion, 'Seleccione...');
                    poblarSelect('campo_tipoPeticionario', resp.data.tipoPeticionario, 'Seleccione...');
                } else {
                    $categoria.html('<option value="-1">No hay opciones disponibles</option>');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar los parámetros de categoría:', error);
                $categoria.html('<option value="-1">Error al cargar datos</option>');
            },
            complete: function () {
                $categoria.prop('disabled', false);
                // Sincronizar visibilidad de la sección Petición
                $categoria.trigger('change');
            }
        });
    }

    // Llena un select con items [{VALUE, TEXT}]
    function poblarSelect(selectId, items, placeholder, defaultValue) {
        var $select = $('#' + selectId);
        if (!$select.length) return;

        if (items && items.length > 0) {
            var html = '<option value="-1">' + (placeholder || 'Seleccione...') + '</option>';
            $.each(items, function (index, item) {
                var selected = (defaultValue !== undefined && defaultValue !== null && item.VALUE == defaultValue) ? 'selected' : '';
                html += '<option value="' + item.VALUE + '" ' + selected + '>' + Frontend.escaparHtml(item.TEXT) + '</option>';
            });
            $select.html(html);

            if (defaultValue !== undefined && defaultValue !== null) {
                $select.val(defaultValue);
            }
        } else {
            $select.html('<option value="-1">No hay opciones disponibles</option>');
        }
    }

    function cargarSelect(opciones) {
        var $select = $('#' + opciones.selectId);
        if (!$select.length) return;

        return $.ajax({
            url: opciones.url,
            type: 'GET',
            dataType: 'json',
            data: opciones.data || {},
            beforeSend: function () {
                $select.prop('disabled', true);
            },
            success: function (data) {
                if (!data.error && data.data && data.data.length > 0) {
                    var html = '<option value="-1">' + (opciones.placeholder || 'Seleccione...') + '</option>';
                    $.each(data.data, function (index, item) {
                        let selected = "";
                        if (item.VALUE == opciones.defaultValue) {
                            selected = "selected";
                        }
                        html += '<option value="' + item.VALUE + '" ' + selected + '>' + Frontend.escaparHtml(item.TEXT) + '</option>';
                    });
                    $select.html(html);

                    // Seleccionar valor predeterminado si se especifica
                    if (opciones.defaultValue) {
                        $("#" + opciones.selectId + "").val(opciones.defaultValue);
                    }
                } else {
                    $select.html('<option value="-1">No hay opciones disponibles</option>');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error al cargar ' + opciones.selectId + ':', error);
                $select.html('<option value="-1">Error al cargar datos</option>');
            },
            complete: function () {
                $select.prop('disabled', false);
            }
        });
    }

    function configurarCamposPeticion() {
        var CATEGORIA_PETICION = 'peticion';
        var CATEGORIA_OTROS_TIPOS = 'otros tipos de solicitud';
        var TIPO_PETICIONARIO_ENTE_CONTROL = 'entecontrol';

        var $categoria = $('#campo_tipoDocumento');
        var $seccion = $('#camposPeticion');
        var $campos = $('#campo_motivacion, #campo_tipoPeticion, #campo_tipoPeticionario');
        var $radios = $('input[name="competencia"]');
        var $advertenciaLegal = $('#advertenciaLegal');
        var $tipoPeticion = $('#campo_tipoPeticion');
        var $tipoPeticionario = $('#campo_tipoPeticionario');
        var $fechaVencimiento = $('#campo_fechaVencimiento');

        function normalizar(valor) {
            return $.trim((valor || '') + '').toLowerCase();
        }

        function esCategoriaPeticion() {
            return normalizar($categoria.val()) === CATEGORIA_PETICION;
        }

        function esCategoriaOtrosTipos() {
            return normalizar($categoria.val()) === CATEGORIA_OTROS_TIPOS;
        }

        function esTipoPeticionarioEnteControl() {
            return normalizar($tipoPeticionario.val()) === TIPO_PETICIONARIO_ENTE_CONTROL;
        }

        function mostrarAlertaImportante(texto) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: '¡Importante!',
                    text: texto,
                    confirmButtonText: 'Entendido'
                });
            }
        }

        function consultarFechaVencimiento(dias) {
            if (!dias || dias <= 0) {
                $fechaVencimiento.val('');
                return;
            }
            $.ajax({
                url: 'ajax/crud_radicacion.php',
                type: 'GET',
                dataType: 'json',
                data: { accion: 'obtenerFechaVencimiento', dias: dias },
                success: function (resp) {
                    if (resp && !resp.error && resp.data && resp.data.date) {
                        $fechaVencimiento.val(resp.data.date);
                    } else {
                        $fechaVencimiento.val('');
                    }
                },
                error: function () {
                    $fechaVencimiento.val('');
                }
            });
        }

        function consultarTerminoYCalcular() {
            var opcion = $tipoPeticion.val();
            if (!opcion || opcion === '-1') {
                $fechaVencimiento.val('');
                return;
            }
            $.ajax({
                url: 'ajax/crud_radicacion.php',
                type: 'GET',
                dataType: 'json',
                data: { accion: 'obtenerTermino', opcionSeleccionada: opcion },
                success: function (resp) {
                    if (resp && !resp.error && resp.data && resp.data.tiempo) {
                        consultarFechaVencimiento(parseInt(resp.data.tiempo, 10));
                    } else {
                        $fechaVencimiento.val('');
                    }
                },
                error: function () {
                    $fechaVencimiento.val('');
                }
            });
        }

        function actualizarSeccionPeticion() {
            if (esCategoriaPeticion()) {
                $seccion.removeClass('d-none');
                $campos.prop('disabled', false).prop('required', true);
                $radios.prop('disabled', false);
            } else {
                $seccion.addClass('d-none');
                $campos.prop('disabled', true).prop('required', false)
                    .val('-1').removeClass('is-valid is-invalid').removeAttr('aria-invalid');
                $radios.prop('disabled', true);
                $('#campo_competencia_si').prop('checked', true);
                $('#error_motivacion, #error_tipoPeticion, #error_tipoPeticionario').text('');
            }
        }

        function actualizarFechaVencimiento() {
            $fechaVencimiento.val('');

            if (esCategoriaOtrosTipos()) {
                // Editable y con 30 días hábiles por defecto
                $fechaVencimiento.prop('readonly', false);
                consultarFechaVencimiento(30);
                mostrarAlertaImportante('¡La categoría no requiere fecha de vencimiento pero se dejaran 30 días hábiles por defecto!');
                return;
            }

            if (esCategoriaPeticion() && esTipoPeticionarioEnteControl()) {
                // Editable manualmente por el usuario
                $fechaVencimiento.prop('readonly', false);
                mostrarAlertaImportante('¡Ingrese la fecha de forma manual de acuerdo al tiempo estipulado por el ente de control en días calendario!');
                return;
            }

            $fechaVencimiento.prop('readonly', true);

            if (esCategoriaPeticion()) {
                consultarTerminoYCalcular();
            }
        }

        // Advertencia legal para denuncias y cálculo de fecha al cambiar tipo de petición
        $tipoPeticion.on('change', function () {
            if ($(this).val() === 'DENUNCIA') {
                $advertenciaLegal.removeClass('d-none');
            } else {
                $advertenciaLegal.addClass('d-none');
            }

            if (esCategoriaPeticion() && !esTipoPeticionarioEnteControl()) {
                $fechaVencimiento.val('');
                consultarTerminoYCalcular();
            }
        });

        // Cambio de tipo de peticionario: "Entes de control" permite edición manual
        $tipoPeticionario.on('change', function () {
            if (esCategoriaPeticion() && esTipoPeticionarioEnteControl()) {
                $fechaVencimiento.val('').prop('readonly', false);
                mostrarAlertaImportante('¡Ingrese la fecha de forma manual de acuerdo al tiempo estipulado por el ente de control en días calendario!');
            } else if (esCategoriaPeticion()) {
                $fechaVencimiento.prop('readonly', true);
                $fechaVencimiento.val('');
                consultarTerminoYCalcular();
            }
        });

        $categoria.on('change', function () {
            actualizarSeccionPeticion();
            $advertenciaLegal.addClass('d-none');
            actualizarFechaVencimiento();
        });

        actualizarSeccionPeticion();
        $fechaVencimiento.prop('readonly', true);
    }

    // ============================================
    // VALIDACIÓN DE NÚMERO DE IDENTIFICACIÓN ALFANUMÉRICO
    // ============================================
    function configurarValidacionNumeroIdentificacion() {
        var $campoNumeroId = $('#campo_numeroIdentificacion');
        // Solo permitir: letras, números y guiones
        var regexAlfanumerico = /^[a-zA-Z0-9\-]+$/;

        $campoNumeroId.on('input', function () {
            var valor = $(this).val();
            // Eliminar caracteres no válidos en tiempo real
            var valorLimpio = valor.replace(/[^a-zA-Z0-9\-]/g, '');
            if (valor !== valorLimpio) {
                $(this).val(valorLimpio);
            }
        });

        // Validar al perder foco
        $campoNumeroId.on('blur', function () {
            var valor = $(this).val().trim();
            if (valor !== '' && !regexAlfanumerico.test(valor)) {
                $(this).addClass('is-invalid').removeClass('is-valid');
                $('#error_numeroIdentificacion').text(
                    'El número de identificación solo puede contener letras, números y guiones'
                );
            } else if (valor !== '') {
                $(this).removeClass('is-invalid').addClass('is-valid');
                $('#error_numeroIdentificacion').text('');
            }
        });
    }

    // ============================================
    // SELECTS DE UBICACIÓN EN CASCADA (País → Departamento → Municipio)
    // ============================================
    function configurarSelectsUbicacion() {
        var $pais = $('#campo_pais');
        var $departamento = $('#campo_departamento');
        var $municipio = $('#campo_municipio');

        // Cuando cambia el país → recargar departamentos y resetear municipio
        $pais.on('change', function () {
            var idPais = $(this).val();

            $municipio.html('<option value="-1">Seleccione un municipio</option>');

            if (!idPais || idPais === '-1') {
                $departamento.html('<option value="-1">Seleccione un departamento</option>').prop('disabled', false);
                $municipio.prop('disabled', false);
                return;
            }

            cargarSelect({
                selectId: 'campo_departamento',
                url: 'ajax/crud_radicacion.php',
                data: { accion: 'obtenerDepartamentos', idPais: idPais },
                placeholder: 'Seleccione un departamento'
            });
        });

        // Cuando cambia el departamento → recargar municipios (depende de país y departamento)
        $departamento.on('change', function () {
            var dptoCodi = $(this).val();
            var idPais = $pais.val();

            if (!dptoCodi || dptoCodi === '-1' || !idPais || idPais === '-1') {
                $municipio.html('<option value="-1">Seleccione un municipio</option>').prop('disabled', false);
                return;
            }

            cargarSelect({
                selectId: 'campo_municipio',
                url: 'ajax/crud_radicacion.php',
                data: { accion: 'obtenerMunicipios', idPais: idPais, dptoCodi: dptoCodi },
                placeholder: 'Seleccione un municipio'
            });
        });
    }

    function cargarSelectsUbicacion() {
        // Los países se cargan desde el endpoint getParamsTerceros en cargarSelects()

        // Cargar departamentos iniciales (default: 76 - Valle del Cauca)
        cargarSelect({
            selectId: 'campo_departamento',
            url: 'ajax/crud_radicacion.php',
            data: { accion: 'obtenerDepartamentos', idPais: 170 },
            placeholder: 'Seleccione un departamento',
            defaultValue: 76
        });

        // Cargar municipios iniciales (default: 1 - Cali, Valle del Cauca)
        cargarSelect({
            selectId: 'campo_municipio',
            url: 'ajax/crud_radicacion.php',
            data: { accion: 'obtenerMunicipios', idPais: 170, dptoCodi: 76 },
            placeholder: 'Seleccione un municipio',
            defaultValue: 1
        });
    }

    // ============================================
    // INICIALIZACION
    // ============================================
    configurarCargaArchivos();
    configurarCamposPeticion();
    configurarTipoPersona();
    configurarSelectsUbicacion();
    configurarValidacionNumeroIdentificacion();
    cargarSelects();
    cargarParametrosCategoria();
    cargarSelectsUbicacion();

    // Agregar funciones al objeto Frontend global
    Frontend.actualizarListaArchivos = actualizarListaArchivos;
    Frontend.limpiarFormularioRadicacion = limpiarFormularioRadicacion;
    Frontend.limpiarFormularioConsulta = limpiarFormularioConsulta;

});
