<?php
/**
 * Ventanilla de Radicación Virtual - Institución Universitaria de las Culturas y las Artes Populares
 * Formulario público para radicación de PQRSD ciudadanas.
 *
 * @package formularioWeb
 * @version 2.0.0
 * @author lfalonsoc
 */

// Sesión (necesaria para captcha)
session_start();

// Detectar si se debe mostrar la sección de consulta directamente
$mostrarConsulta = isset($_GET['consulta']) && $_GET['consulta'] === '1';

// Charset
header('Content-Type: text/html; charset=utf-8');

// Incluir librería captcha (sin FreeType)
// TODO: Captcha pendiente de reactivar cuando se entreguen los datos para reCAPTCHA.
// include_once "captcha/captcha-cvp.php";

// Generar captcha y almacenar en sesión
// $_SESSION['captcha_formulario'] = captcha();

// Content Security Policy (CSP)
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self';");

// Headers de seguridad
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="description" content="Ventanilla de Radicación Virtual - Institución Universitaria de las Culturas y las Artes Populares - Radique su petición, queja, reclamo, solicitud o denuncia en línea">
    <meta name="robots" content="noindex, nofollow">

    <title>Ventanilla de Radicación Virtual - IUIPC</title>

    <!-- Favicon IUIPC -->
    <link rel="icon" type="image/png" href="../imagenes/favicon.png">

    <!-- Librerías (servidas localmente desde assets/) -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/bootstrap-datepicker.min.css">
    <link rel="stylesheet" href="assets/css/all.min.css">
    <link href="assets/css/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/inter.css" rel="stylesheet">

    <!-- Estilos propios -->
    <link href="css/radicacionWeb.css" rel="stylesheet">
</head>
<body>
    <!-- Skip to main content (WCAG 2.2) -->
    <a href="#main-content" class="visually-hidden-focusable">Saltar al contenido principal</a>

    <!-- ============================================ -->
    <!-- BARRA GOV.CO -->
    <!-- ============================================ -->
    <div class="govco-bar" role="banner">
        <div class="container-fluid px-3">
            <a href="https://www.gov.co" target="_blank" rel="noopener noreferrer">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <img src="./img/logo_gov_co.svg"
                            alt="GOV.CO" class="govco-logo" height="20">
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- HEADER INSTITUCIONAL -->
    <!-- ============================================ -->
    <header class="header-institucional">
        <div class="container-fluid px-3">
            <div class="row align-items-center">
                <div class="col-auto">
                    <a href="https://iuipc.edu.co" class="d-flex align-items-center text-decoration-none">
                        <img src="./img/logo_iuipc.png"
                            alt="IUIPC" class="logo-iuipc" height="60">
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- ============================================ -->
    <!-- CONTENIDO PRINCIPAL -->
    <!-- ============================================ -->
    <main id="main-content" class="main-content">
        <div class="container-fluid px-3 py-4">
            <!-- Título y Nota Aclaratoria -->
            <section id="seccionBienvenida" aria-labelledby="tituloBienvenida">
                <div class="row justify-content-center">
                    <div class="col-12 col-lg-10">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <h2 id="tituloBienvenida" class="h4 text-center iuipc-color-text mb-3">
                                <i class="fas fa-file-alt me-2"></i>
                                Bienvenido(a) a la Ventanilla de Radicación Virtual de la Institución Universitaria de las Culturas y las Artes Populares
                            </h2>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ============================================ -->
            <!-- SECCIÓN 1: Textos Legales y Notas -->
            <!-- ============================================ -->
            <section id="seccionLegalWrapper" aria-labelledby="tituloLegal">
            <div class="card shadow-sm border-0 mb-4" id="seccionLegal">
                <div class="card-header bg-warning text-dark">
                    <h3 id="tituloLegal" class="h5 mb-0">
                        <i class="fas fa-gavel me-2"></i>
                        Información Legal Importante
                    </h3>
                </div>
                <div class="card-body p-4">
                    <!-- Cita obligatoria - Directiva 005 de 2023 -->
                    <div class="alert alert-warning border-start border-warning border-4 mb-3" role="alert">
                        <h6 class="alert-heading fw-bold">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Advertencia Legal
                        </h6>
                        <p class="mb-0 fst-italic">
                            En cumplimiento de la Directiva Conjunta 005 de 2023 de la Secretaría General de la Alcaldía Mayor de Bogotá, D. C. y la Secretaría Jurídica Distrital, numeral 2.2. Registro de petición, cuando la denuncia sea recibida a través de un canal de doble vía, se informa al denunciante que: “las denuncias y quejas falsas o temerarias, una vez ejecutoriada la decisión que así lo reconoce, originarán responsabilidad patrimonial en contra del denunciante o quejoso exigible ante las autoridades judiciales competentes”.
                        </p>
                    </div>

                    <!-- Nota aclaratoria -->
                    <div class="alert alert-info border-start border-info border-4 mb-3" role="alert">
                        <h6 class="alert-heading fw-bold">
                            <i class="fas fa-info-circle me-1"></i> Nota aclaratoria
                        </h6>
                        <ul>
                            <li class="mb-2">
                                De no indicar el medio de envío de la respuesta y su solicitud es anónima será publicada mediante
                                notificación por aviso, la cual podrá ser consultada en la página web con el número de radicado.
                            </li>
                            <li class="mb-2">
                                Es de recordar que la entidad atenderá los diferentes tipos de peticiones de acuerdo con los términos,
                                conforme a lo establecido en la <strong>Ley 1755 de 2015</strong>, que sustituyó los artículos 13 al 33
                                de la Parte Primera de la Ley 1437 de 2011.
                            </li>
                            <li class="mb-0">
                                En caso de que la solicitud de información sea de naturaleza de identidad reservada, deberá efectuar
                                el respectivo trámite ante la Procuraduría General de la Nación como lo establece el <strong>artículo 4 de la ley 1712 de 2014</strong>, haciendo clic en el siguiente enlace:
                                <a href="https://www.procuraduria.gov.co/PQRSDF/Pages/default.aspx"
                                    target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                    Procuraduría General de la Nación
                                    <i class="fas fa-external-link-alt ms-1"></i>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Nota para peticiones anónimas -->
                    <aside class="alert alert-secondary border-start border-secondary border-4 mb-3 d-none" id="notaAnonima" role="note" aria-labelledby="tituloNotaAnonima">
                        <h6 id="tituloNotaAnonima" class="alert-heading fw-bold">
                            <i class="fas fa-user-secret me-1" aria-hidden="true"></i> Información para peticiones anónimas
                        </h6>
                        <p class="mb-0">
                            Para peticiones anónimas, sus datos personales no serán requeridos.
                            Los datos de contacto dependerán del medio de respuesta que seleccione.
                            Si desea recibir notificaciones por correo, puede ingresarlo voluntariamente.
                        </p>
                    </aside>

                    <!-- Política de tratamiento de datos -->
                    <div class="accordion" id="accordionDatosPersonales">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed iuipc-accordion-accesible" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#collapseDatos"
                                        aria-expanded="false" aria-controls="collapseDatos">
                                    <div class="d-flex align-items-center w-100">
                                        <i class="fas fa-shield-alt me-3 iuipc-accordion-icono"></i>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold iuipc-accordion-titulo">
                                                Política de Tratamiento de Datos Personales
                                            </div>
                                            <small class="iuipc-accordion-subtexto">
                                                Haga clic para ver más información
                                            </small>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapseDatos" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionDatosPersonales">
                                <div class="accordion-body">
                                    <p>
                                        Recuerde que, en cumplimiento con lo dispuesto en la <strong>Ley 1581 de 2012</strong>,
                                        los datos consignados en este formulario tienen carácter de reserva y confidencialidad,
                                        serán recolectados y utilizados de acuerdo con la Política de Tratamiento de Datos a nivel
                                        interno y/o distrital los cuales en cumplimiento del artículo 3, numeral 3, del decreto
                                        distrital 371 de 2010, serán registrados en el Sistema Distrital para la Gestión de
                                        Peticiones Ciudadanas - Bogotá te escucha.
                                    </p>
                                    <p class="mb-0">
                                        Igualmente, podrá solicitar su actualización o eliminación de estos cuando lo considere
                                        necesario escribiendo a <a href="mailto:noreply@iuipc.edu.co" class="fw-semibold">
                                        noreply@iuipc.edu.co</a> o por los diferentes canales de atención.
                                        Puede consultar en el siguiente enlace:
                                        <a href="https://iuipc.edu.co/transparencia-terminos-y-condiciones-politica-de-privacidad-y-tratamiento-de-datos-personales" target="_blank" rel="noopener noreferrer" class="fw-semibold">
                                            Institución Universitaria de las Culturas y las Artes Populares - Términos y condiciones, Política de privacidad y
                                            tratamiento de datos personales
                                            <i class="fas fa-external-link-alt ms-1"></i>
                                        </a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </section>

            <!-- ============================================ -->
            <!-- CONTENEDOR DE BOTONES DE ACCIÓN -->
            <!-- ============================================ -->
            <div class="row justify-content-center mt-4 mb-4" id="contenedorBotones">
                <div class="col-12 col-lg-10 text-center">
                    <button type="button" id="btnIniciarPQRSD" class="btn btn-primary btn-lg me-3 mb-2">
                        <i class="fas fa-edit me-2"></i> Iniciar PQRSD
                    </button>
                    <button type="button" id="btnConsultarRadicado" class="btn btn-outline-primary btn-lg mb-2">
                        <i class="fas fa-search me-2"></i> Consulte su PQRSD
                    </button>
                </div>
            </div>

            <!-- ============================================ -->
            <!-- FORMULARIO DE CONSULTA (oculto por defecto) -->
            <!-- ============================================ -->
            <div class="row justify-content-center d-none" id="contenedorConsulta">
                <div class="col-12 col-lg-10">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header iuipc-color-bg text-white">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-search me-2"></i>
                                Consulta de PQRSD
                            </h3>
                        </div>
                        <div class="card-body p-4">
                            <div class="alert alert-info border-0 bg-light-info mb-4">
                                <p class="mb-0">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Ingrese el número de radicado y el código de verificación para consultar el estado de su petición. Si no cuenta con el código de verificación, haga clic en Consultar y le llegará el código al correo electrónico registrado al momento de crear el radicado.
                                </p>
                            </div>
                            <form id="formConsulta" novalidate>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label for="campo_busqueda" class="form-label fw-semibold">
                                            Número de radicado <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_busqueda" name="busqueda"
                                               maxlength="20" required tabindex="1"
                                               placeholder="Ej: 1-2026-000045"
                                               data-error="Ingrese un número de radicado válido (ej: 1-2026-000045)">
                                        <div class="invalid-feedback" id="error_busqueda"></div>
                                        <div class="form-text">Ingrese el número de radicado (Alfresco), por ejemplo: 1-2026-000045.</div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label for="campo_codigoVerificacion" class="form-label fw-semibold">
                                            Código de verificación del radicado
                                        </label>
                                        <input type="text" class="form-control" id="campo_codigoVerificacion" name="codigoVerificacion"
                                               maxlength="5" tabindex="2"
                                               placeholder="Ej: A1b2C"
                                               data-error="El código de verificación debe tener exactamente 5 caracteres alfanuméricos">
                                        <div class="invalid-feedback" id="error_codigoVerificacion"></div>
                                        <div class="form-text">5 caracteres alfanuméricos proporcionados al momento de la radicación.</div>
                                        <div class="form-text text-primary mt-1">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Si no cuenta con el código de verificación, haga clic en Consultar y le llegará el código al correo electrónico registrado al momento de crear el radicado.
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary px-4" id="btnConsultar">
                                            <i class="fas fa-search me-1"></i> Consultar
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <!-- Resultado de la consulta -->
                            <div id="resultadoConsulta" class="d-none mt-4"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================ -->
            <!-- BOTONES DINÁMICOS (oculto por defecto) -->
            <!-- ============================================ -->
            <div class="row justify-content-center d-none" id="contenedorBotonesDinamicos">
                <div class="col-12 col-lg-10 text-center mb-4">
                    <button type="button" id="btnIrPQRSD" class="btn btn-primary me-2 mb-2 d-none">
                        <i class="fas fa-edit me-1"></i> Iniciar PQRSD
                    </button>
                    <button type="button" id="btnIrConsulta" class="btn btn-outline-primary me-2 mb-2 d-none">
                        <i class="fas fa-search me-1"></i> Consulte su PQRSD
                    </button>
                    <button type="button" id="btnVerLegal" class="btn btn-outline-warning mb-2">
                        <i class="fas fa-gavel me-1"></i> Ver Información Legal
                    </button>
                </div>
            </div>

            <!-- Formulario de Radicación -->
            <section id="seccionFormularioWrapper" aria-labelledby="tituloFormulario">
            <div class="row justify-content-center d-none" id="formularioRadicacion">
                <div class="col-12 col-lg-10">
                    <form id="formRadicacion" name="formRadicacion" novalidate autocomplete="on">
                        <!-- Token CSRF -->
                        <input type="hidden" name="csrf_token" id="csrf_token" value="">

                        <!-- ============================================ -->
                        <!-- SECCIÓN 2: Datos del Peticionario -->
                        <!-- ============================================ -->
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header iuipc-color-bg text-white">
                                <h3 class="h5 mb-0">
                                    <span class="badge bg-white text-primary me-2">1</span>
                                    Datos del Peticionario
                                </h3>
                            </div>
                            <div class="card-body p-4">
                                <!-- Petición Anónima -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <fieldset class="anonimo-fieldset" aria-labelledby="anonimo-legend">
                                            <legend id="anonimo-legend" class="visually-hidden">Opción de petición anónima</legend>
                                            <div class="anonimo-container" id="anonimoContainer">
                                                <div class="anonimo-header">
                                                    <div class="anonimo-icon" id="anonimoIcon">
                                                        <i class="fas fa-user-secret" aria-hidden="true"></i>
                                                    </div>
                                                    <div class="anonimo-content">
                                                        <h4 class="anonimo-title">¿Desea que su petición sea anónima?</h4>
                                                        <p class="anonimo-description" id="helpAnonimo">
                                                            Al activar esta opción, su identidad no será revelada.
                                                            Sus datos personales no serán requeridos. Los campos de contacto
                                                            dependerán del medio de respuesta seleccionado.
                                                        </p>
                                                    </div>
                                                    <div class="anonimo-toggle">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox"
                                                                   id="chkAnonimo" name="anonimo" value="1"
                                                                   role="switch" aria-checked="false"
                                                                   aria-describedby="helpAnonimo">
                                                            <label class="form-check-label fw-semibold" for="chkAnonimo">
                                                                <span class="switch-text">No</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="anonimo-info-inicial">
                                                    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                                                    <small>
                                                        <strong>Información importante:</strong> Si presenta su petición de forma anónima y no suministra un medio para recibir la respuesta, esta será comunicada mediante aviso, de conformidad con las disposiciones legales aplicables.
                                                    </small>
                                                </div>
                                                <div class="anonimo-alert d-none" id="anonimoAlerta" role="alert" aria-live="polite">
                                                    <i class="fas fa-check-circle me-2" aria-hidden="true"></i>
                                                    <strong>Petición anónima activada:</strong> Sus datos personales
                                                    (nombre, identificación, teléfonos) no serán requeridos.
                                                    El medio de respuesta determinará qué datos de contacto son necesarios.
                                                </div>
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>

                                <!-- Fila 1: Tipo de persona, Tipo de identificación y Número de identificación -->
                                <div class="row mb-3 row-campo-anonimo" id="rowIdentificacion">
                                    <div class="col-12 col-md-4">
                                        <label for="campo_tipoPersona" class="form-label fw-semibold">
                                            Tipo de persona <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_tipoPersona" name="tipoPersona"
                                                required tabindex="1" data-error="Debe seleccionar un tipo de persona">
                                            <option value="-1">Seleccione...</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_tipoPersona"></div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="campo_tipoIdentificacion" class="form-label fw-semibold">
                                            Tipo de identificación <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_tipoIdentificacion" name="tipoDocumento"
                                                required tabindex="2" data-error="Debe seleccionar un tipo de identificación" disabled>
                                            <option value="-1">Seleccione...</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_tipoIdentificacion"></div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="campo_numeroIdentificacion" class="form-label fw-semibold">
                                            Número de identificación <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_numeroIdentificacion" name="numeroIdentificacion"
                                               maxlength="20" required tabindex="3"
                                               pattern="[a-zA-Z0-9\-]+"
                                               data-error="El número de identificación solo puede contener letras, números y guiones"
                                               placeholder="Ingrese su número de documento">
                                        <div class="invalid-feedback" id="error_numeroIdentificacion"></div>
                                    </div>
                                </div>

                                <!-- Fila 2: Nombres, Apellidos y Género -->
                                <div class="row mb-3 row-campo-anonimo" id="rowNombre">
                                    <div class="col-12 col-md-4">
                                        <label for="campo_nombre" class="form-label fw-semibold">
                                            <span id="labelNombres">Nombres</span> <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_nombre" name="nombre"
                                               maxlength="200" required tabindex="4"
                                               data-error="Debe ingresar los nombres"
                                               placeholder="Ingrese sus nombres">
                                        <div class="invalid-feedback" id="error_nombre"></div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="campo_apellidos" class="form-label fw-semibold">
                                            Apellidos <span class="text-danger apellidos-requerido">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_apellidos" name="apellidos"
                                               maxlength="100" tabindex="5"
                                               data-error="Debe ingresar los apellidos"
                                               placeholder="Ingrese sus apellidos">
                                        <div class="invalid-feedback" id="error_apellidos"></div>
                                    </div>
                                    <div class="col-12 col-md-4 d-none" id="colGenero">
                                        <label for="campo_genero" class="form-label fw-semibold">
                                            Género <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_genero" name="genero"
                                                tabindex="6" data-error="Debe seleccionar un género" disabled>
                                            <option value="-1">Seleccione...</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_genero"></div>
                                    </div>
                                </div>

                                <!-- Medio de Respuesta -->
                                <div class="row mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="campo_medioRespuesta" class="form-label fw-semibold">
                                            Medio de respuesta <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_medioRespuesta" name="medioRespuesta"
                                                required tabindex="7" data-error="Debe seleccionar un medio de respuesta"
                                                data-carga-select="mediosRespuesta">
                                            <option value="-1">Seleccione...</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_medioRespuesta"></div>
                                    </div>
                                </div>

                                <!-- Correo Electrónico -->
                                <div class="row mb-3" id="rowCorreo">
                                    <div class="col-12 col-md-6">
                                        <label for="campo_correo" class="form-label fw-semibold">
                                            Correo electrónico <span class="text-danger correo-requerido">*</span>
                                        </label>
                                        <input type="email" class="form-control" id="campo_correo" name="correo"
                                               maxlength="100" tabindex="8"
                                               data-error="Ingrese un correo electrónico válido"
                                               placeholder="ejemplo@correo.com">
                                        <div class="invalid-feedback" id="error_correo"></div>
                                        <div class="form-text">Recibirá la confirmación y respuesta en este correo.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="campo_confirmarCorreo" class="form-label fw-semibold">
                                            Confirmar correo electrónico <span class="text-danger correo-requerido">*</span>
                                        </label>
                                        <input type="email" class="form-control" id="campo_confirmarCorreo" name="confirmarCorreo"
                                               maxlength="100" tabindex="9"
                                               data-error="Los correos electrónicos no coinciden"
                                               data-match="#campo_correo"
                                               placeholder="Repita su correo electrónico">
                                        <div class="invalid-feedback" id="error_confirmarCorreo"></div>
                                    </div>
                                </div>

                                <!-- Teléfonos -->
                                <div class="row mb-3 row-campo-anonimo" id="rowTelefonos">
                                    <div class="col-12 col-md-6">
                                        <label for="campo_telefonoFijo" class="form-label fw-semibold">
                                            Teléfono fijo
                                        </label>
                                        <input type="tel" class="form-control" id="campo_telefonoFijo" name="telefonoFijo"
                                               maxlength="10" tabindex="10"
                                               placeholder="Ej: 6011234567">
                                        <div class="invalid-feedback" id="error_telefonoFijo"></div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="campo_telefonoMovil" class="form-label fw-semibold">
                                            Teléfono móvil
                                        </label>
                                        <input type="tel" class="form-control" id="campo_telefonoMovil" name="telefonoMovil"
                                               maxlength="10" tabindex="11"
                                               placeholder="Ej: 3001234567">
                                        <div class="invalid-feedback" id="error_telefonoMovil"></div>
                                    </div>
                                </div>

                                <!-- Dirección -->
                                <div class="row mb-3" id="rowDireccion">
                                    <div class="col-12">
                                        <label for="campo_direccion" class="form-label fw-semibold">
                                            Dirección <span class="text-danger direccion-requerido">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_direccion" name="direccion"
                                               maxlength="150" tabindex="12"
                                               data-error="Debe ingresar su dirección"
                                               placeholder="Ej: Carrera 7 # 40-62 Sur">
                                        <div class="invalid-feedback" id="error_direccion"></div>
                                    </div>
                                </div>

                                <!-- País, Departamento, Municipio -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="campo_pais" class="form-label fw-semibold">
                                            País <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_pais" name="pais" required
                                                data-error="Seleccione un país">
                                            <option value="-1">Seleccione un país</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_pais"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="campo_departamento" class="form-label fw-semibold">
                                            Departamento <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_departamento" name="departamento" required
                                                data-error="Seleccione un departamento">
                                            <option value="-1">Seleccione un departamento</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_departamento"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="campo_municipio" class="form-label fw-semibold">
                                            Municipio <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_municipio" name="municipio" required
                                                data-error="Seleccione un municipio">
                                            <option value="-1">Seleccione un municipio</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_municipio"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============================================ -->
                        <!-- SECCIÓN 3: Tipo de Petición -->
                        <!-- ============================================ -->
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header iuipc-color-bg text-white">
                                <h3 class="h5 mb-0">
                                    <span class="badge bg-white text-primary me-2">2</span>
                                    Tipo de Petición
                                </h3>
                            </div>
                            <div class="card-body p-4">
                                <!-- Categoría, Fecha y Hora de Vencimiento y Observaciones -->
                                <div class="row mb-3">
                                    <div class="col-12 col-md-3">
                                        <label for="campo_tipoDocumento" class="form-label fw-semibold">
                                            Categoría <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="campo_tipoDocumento" name="categoria"
                                                required tabindex="13" data-error="Debe seleccionar una categoría"
                                                data-carga-select="categorias">
                                            <option value="-1">Seleccione...</option>
                                        </select>
                                        <div class="invalid-feedback" id="error_tipoDocumento"></div>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label for="campo_fechaVencimiento" class="form-label fw-semibold">
                                            Fecha y Hora de Vencimiento
                                        </label>
                                        <input type="text" class="form-control" id="campo_fechaVencimiento" name="fechaVencimiento"
                                               readonly tabindex="14" placeholder="YYYY-MM-DD HH:MM:SS"
                                               data-error="Debe ingresar una fecha y hora de vencimiento válida">
                                        <div class="invalid-feedback" id="error_fechaVencimiento"></div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="campo_observaciones" class="form-label fw-semibold">
                                            Observaciones
                                        </label>
                                        <textarea class="form-control" id="campo_observaciones" name="observaciones"
                                                  rows="2" tabindex="15" maxlength="150"
                                                  placeholder="Ingrese observaciones adicionales (opcional)"></textarea>
                                        <div class="invalid-feedback" id="error_observaciones"></div>
                                    </div>
                                </div>

                                <!-- Advertencia Legal - Denuncias -->
                                <div id="advertenciaLegal" class="d-none mb-3">
                                    <div class="alert alert-warning border-0 py-2 px-3 mb-0" role="alert" style="font-size: 0.9rem; line-height: 1.5;">
                                        <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                                        <strong>Advertencia Legal:</strong> En cumplimiento de la Directiva Conjunta 005 de 2023 de la Secretaría General de la Alcaldía Mayor de Bogotá, D. C. y la Secretaría Jurídica Distrital, numeral 2.2. Registro de petición, cuando la denuncia sea recibida a través de un canal de doble vía, se informa al denunciante que: <em>"las denuncias y quejas falsas o temerarias, una vez ejecutoriada la decisión que así lo reconoce, originarán responsabilidad patrimonial en contra del denunciante o quejoso exigible ante las autoridades judiciales competentes"</em>
                                    </div>
                                </div>

                                <!-- Campos adicionales para categoría Petición (ocultos por defecto) -->
                                <div id="camposPeticion" class="d-none">
                                    <div class="row mb-3">
                                        <div class="col-12 col-md-6">
                                            <label for="campo_motivacion" class="form-label fw-semibold">
                                                Motivación <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select" id="campo_motivacion" name="motivacion"
                                                    tabindex="18" disabled
                                                    data-error="Debe seleccionar una motivación">
                                                <option value="-1">Seleccione...</option>
                                            </select>
                                            <div class="invalid-feedback" id="error_motivacion"></div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label fw-semibold d-block">
                                                Competencia <span class="text-danger">*</span>
                                            </label>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="competencia"
                                                       id="campo_competencia_si" value="Si" tabindex="19" checked disabled>
                                                <label class="form-check-label" for="campo_competencia_si">Sí</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="competencia"
                                                       id="campo_competencia_no" value="No" tabindex="19" disabled>
                                                <label class="form-check-label" for="campo_competencia_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-12 col-md-6">
                                            <label for="campo_tipoPeticion" class="form-label fw-semibold">
                                                Tipo de petición <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select" id="campo_tipoPeticion" name="tipoPeticion"
                                                    tabindex="20" disabled
                                                    data-error="Debe seleccionar un tipo de petición">
                                                <option value="-1">Seleccione...</option>
                                            </select>
                                            <div class="invalid-feedback" id="error_tipoPeticion"></div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="campo_tipoPeticionario" class="form-label fw-semibold">
                                                Tipo de peticionario <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select" id="campo_tipoPeticionario" name="tipoPeticionario"
                                                    tabindex="21" disabled
                                                    data-error="Debe seleccionar un tipo de peticionario">
                                                <option value="-1">Seleccione...</option>
                                            </select>
                                            <div class="invalid-feedback" id="error_tipoPeticionario"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Asunto -->
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label for="campo_asunto" class="form-label fw-semibold">
                                            Asunto <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="campo_asunto" name="asunto"
                                               maxlength="200" required tabindex="16"
                                               data-error="Debe ingresar el asunto de la petición"
                                               placeholder="Describa brevemente el asunto de su petición">
                                        <div class="invalid-feedback" id="error_asunto"></div>
                                    </div>
                                </div>

                                <!-- Descripción -->
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label for="campo_descripcion" class="form-label fw-semibold">
                                            Descripción de la petición <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control" id="campo_descripcion" name="descripcion"
                                                  rows="6" required tabindex="17"
                                                  data-error="Debe ingresar la descripción de la petición"
                                                  placeholder="Describa detalladamente su petición, queja, reclamo, sugerencia o denuncia..."></textarea>
                                        <div class="invalid-feedback" id="error_descripcion"></div>
                                        <div class="form-text">Mínimo 20 caracteres. Sea lo más específico posible.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============================================ -->
                        <!-- SECCIÓN 4: Archivos Adjuntos -->
                        <!-- ============================================ -->
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header iuipc-color-bg text-white">
                                <h3 class="h5 mb-0">
                                    <span class="badge bg-white text-primary me-2">3</span>
                                    Archivos Adjuntos (Opcional)
                                </h3>
                            </div>
                            <div class="card-body p-4">
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="alert alert-light border mb-3" role="alert">
                                            <h6 class="alert-heading fw-bold">
                                                <i class="fas fa-info-circle me-1"></i> Condiciones de carga de archivos
                                            </h6>
                                            <ul class="mb-0 small">
                                                <li>Cualquier tipo de archivo (PDF, Word, Excel, imágenes, etc.)</li>
                                                <li><strong>Tamaño máximo total:</strong> 20 MB</li>
                                                <li>Puede adjuntar múltiples archivos</li>
                                            </ul>
                                        </div>

                                        <!-- Zona de carga de archivos -->
                                        <div class="file-upload-zone border rounded p-4 text-center" id="dropZone">
                                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                            <p class="mb-2 fw-semibold">Arrastre sus archivos aquí</p>
                                            <p class="mb-3 text-muted small">o</p>
                                            <label for="campo_archivos" class="btn btn-outline-primary">
                                                <i class="fas fa-folder-open me-1"></i> Seleccionar archivos
                                            </label>
                                            <input type="file" class="d-none" id="campo_archivos" name="archivos[]" multiple
                                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.txt,.csv,.rtf,.xml,.json,.html,.htm,.jpg,.jpeg,.png,.gif,.bmp,.webp,.svg,.tiff,.tif,.ico,.mp3,.wav,.ogg,.mp4,.avi,.mov,.wmv,.mkv,.webm,.zip,.rar,.7z,.tar,.gz"
                                                tabindex="22">
                                        </div>

                                        <!-- Lista de archivos cargados -->
                                        <div class="mt-3" id="listaArchivos">
                                            <div id="archivosCargados"></div>
                                            <div class="text-muted small" id="totalArchivos">
                                                <i class="fas fa-weight-hanging me-1"></i>
                                                Total: <span id="pesoTotal">0</span> MB de 20 MB máximo
                                            </div>
                                            <!-- Barra de progreso -->
                                            <div class="progress mt-2 d-none" style="height: 8px;" id="barraProgreso">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: 0%"
                                                     aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </div>

                                        <div class="invalid-feedback d-block" id="error_archivos"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============================================ -->
                        <!-- SECCIÓN 5: Confirmación y Envío -->
                        <!-- ============================================ -->
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <!-- Fila: Acepto + Captcha -->
                                <div class="row mb-3 align-items-start">
                                    <!-- Checkbox Términos -->
                                    <div class="col-md-6">
                                        <div class="form-check pt-2">
                                            <input class="form-check-input" type="checkbox" id="chkTerminos" name="terminos"
                                                   required tabindex="23" data-error="Debe aceptar los términos y condiciones">
                                            <label class="form-check-label fw-semibold" for="chkTerminos">
                                                Acepto la <a href="https://iuipc.edu.co/transparencia-terminos-y-condiciones-politica-de-privacidad-y-tratamiento-de-datos-personales" target="_blank">Política de Tratamiento de Datos Personales</a>
                                                <span class="text-danger">*</span>
                                            </label>
                                            <div class="invalid-feedback" id="error_terminos"></div>
                                        </div>
                                    </div>

                                    <!-- Captcha (oculto inicialmente) -->
                                    <div class="col-md-6 d-none" id="contenedorCaptcha">
                                        <label for="campo_captcha" class="form-label fw-semibold">
                                            Código de verificación <span class="text-danger">*</span>
                                        </label>
                                        <div class="alert alert-info border-0 bg-light-info py-2 px-3 mb-2" role="note">
                                            <p class="mb-0 fw-semibold" style="font-size: 0.95rem;">
                                                <i class="fas fa-info-circle me-2 text-primary" style="font-size: 1.1rem;"></i>
                                                Si no puede leer el código o le da error, haga clic en el botón
                                                <i class="fas fa-sync-alt text-primary" style="font-size: 1rem;"></i>
                                                para generar uno nuevo
                                            </p>
                                        </div>
                                        <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                                            <img id="imgcaptcha"
                                                src="ajax/captcha.php?_CAPTCHA&t=<?= microtime() ?>"
                                                alt="Código de verificación — imagen con caracteres que debe escribir en el campo de texto"
                                                aria-label="Imagen del código de verificación"
                                                class="captcha-img"
                                                style="border:1px solid #ccc;padding:5px;border-radius:4px;max-width:240px;width:100%;height:auto;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0 align-self-start"
                                                    id="btnRecargarCaptcha" title="Generar nuevo código de verificación"
                                                    aria-label="Recargar imagen del código de verificación">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                            <input type="text" id="campo_captcha" name="captcha"
                                                class="form-control flex-grow-1" maxlength="10"
                                                placeholder="Escriba el código de la imagen"
                                                autocomplete="off" tabindex="24"
                                                data-error="Debe ingresar el código de verificación"
                                                aria-describedby="error_captcha">
                                        </div>
                                        <div class="invalid-feedback" id="error_captcha"></div>
                                    </div>
                                </div>

                                <!-- Botón Enviar -->
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <button type="submit" class="btn btn-primary btn-lg px-5 py-3 fw-bold"
                                                id="btnEnviar" tabindex="25" disabled>
                                            <i class="fas fa-paper-plane me-2"></i>
                                            Enviar Petición
                                        </button>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-lock me-1"></i>
                                            Su información es protegida bajo la Ley 1581 de 2012
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            </section>
        </div>
    </main>

    <!-- ============================================ -->
    <!-- FOOTER -->
    <!-- ============================================ -->
    <footer class="footer-institucional">
        <div class="container-fluid px-3 py-4">
            <div class="row align-items-center">
                <div class="col-12 col-md-6 text-center text-md-start">
                    <p class="mb-1 small">
                        &copy; <?= date('Y') ?> Institución Universitaria de las Culturas y las Artes Populares
                    </p>
                    <p class="mb-0 small">
                        <i class="fas fa-map-marker-alt me-1"></i>
                        Cali, Colombia
                    </p>
                </div>
                <div class="col-12 col-md-6 text-center text-md-end">
                    <p class="mb-1 small">
                        <i class="fas fa-envelope me-1"></i>
                        <a href="mailto:noreply@iuipc.edu.co">noreply@iuipc.edu.co</a>
                    </p>
                    <p class="mb-0 small">
                        <a href="https://iuipc.edu.co/transparencia-terminos-y-condiciones-politica-de-privacidad-y-tratamiento-de-datos-personales">Política de tratamiento de datos</a>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Librerías (servidas localmente desde assets/) -->
    <script src="assets/js/jquery-3.6.0.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/bootstrap-datepicker.min.js"></script>
    <script src="assets/js/bootstrap-datepicker.es.min.js"></script>
    <script src="assets/js/sweetalert2.min.js"></script>

    <!-- Scripts propios (orden: core -> form -> radicacion -> consulta) -->
    <!-- Variables PHP para JavaScript -->
    <script>
        var MOSTRAR_CONSULTA = <?= $mostrarConsulta ? 'true' : 'false' ?>;
    </script>

    <script src="js/frontend-core.js?v=<?=md5(time())?>"></script>
    <script src="js/frontend-form.js?v=<?=md5(time())?>"></script>
    <script src="js/radicacion.js?v=<?=md5(time())?>"></script>
    <script src="js/consulta.js?v=<?=md5(time())?>"></script>
</body>
</html>
