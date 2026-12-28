<?php
/**
 * Endpoint AJAX para consulta de radicados.
 * Valida radicado con código de verificación y retorna datos.
 *
 * @package formularioWeb/ajax
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$ruta_raiz = "../..";
require_once "../models/ConsultaWeb.class.php";

/* Inicializar respuesta (patrón TRD) */
$response = [];
$response["error"] = false;

try {
    $modelo = new ConsultaWeb();

    /* Obtener parámetros */
    $radicado = trim($_POST['busqueda'] ?? '');
    $codigoVerificacion = trim($_POST['codigoVerificacion'] ?? '');

    /* Validar inputs */
    if (!preg_match('/^\d{15}$/', $radicado)) {
        throw new Exception("Número de radicado inválido. Debe tener exactamente 15 dígitos.");
    }
    if (!preg_match('/^[A-Za-z0-9]{5}$/', $codigoVerificacion)) {
        throw new Exception("Código de verificación inválido. Debe tener exactamente 5 caracteres.");
    }

    /* Validar radicado con código de verificación */
    $radicadoValido = $modelo->validarRadicadoConCodigo($radicado, $codigoVerificacion);

    if (!$radicadoValido) {
        $response["error"] = true;
        $response["mensaje"] = "Radicado no encontrado o código de verificación incorrecto.";
        echo json_encode($response);
        exit;
    }

    /* Obtener datos del radicado */
    $datosRadicado = $modelo->obtenerDatosRadicado($radicadoValido);

    if (!$datosRadicado) {
        throw new Exception("Error al obtener datos del radicado.");
    }

    /* Obtener datos adicionales */
    $nombreRemitente = $modelo->obtenerNombreRemitente($radicadoValido);
    $dependenciaActual = $modelo->obtenerDependenciaActual($datosRadicado['RADI_DEPE_ACTU']);
    $dependenciaRadicacion = $modelo->obtenerDependenciaRadicacion($datosRadicado['RADI_DEPE_RADI']);
    $tipoDocumento = $modelo->obtenerTipoDocumento($datosRadicado['SGD_TMA_CODIGO']);
    $estadoActual = $modelo->obtenerEstadoActual($radicadoValido);
    $rutaImagen = $modelo->obtenerRutaImagenPrincipal($radicadoValido);
    $anexos = $modelo->obtenerAnexos($radicadoValido);
    $rutaRespuesta = $modelo->obtenerRutaRespuestaVinculada($radicadoValido);
    $esFinalizado = ($estadoActual === 'Finalizado');

    /* Determinar clase CSS del estado */
    $estadoClase = 'bg-secondary';
    if ($esFinalizado) {
        $estadoClase = 'bg-success';
    } elseif (stripos($estadoActual, 'trámite') !== false || stripos($estadoActual, 'tramite') !== false) {
        $estadoClase = 'bg-warning';
    } elseif (stripos($estadoActual, 'archivado') !== false) {
        $estadoClase = 'bg-success';
    } elseif (stripos($estadoActual, 'devuelto') !== false) {
        $estadoClase = 'bg-danger';
    }

    /* Formatear anexos para la respuesta */
    $anexosFormateados = [];
    foreach ($anexos as $anexo) {
        $anexosFormateados[] = [
            'codigo' => $anexo['ANEX_CODIGO'],
            'nombre' => $anexo['ANEX_NOMB_ARCHIVO'],
            'descripcion' => $anexo['ANEX_DESC'],
            'tamano' => $anexo['ANEX_TAMANO'],
            'tipo' => $anexo['ANEX_TIPO']
        ];
    }

    /* Construir respuesta */
    $response["data"] = [
        'radicado' => $datosRadicado['RADI_NUME_RADI'],
        'fechaRadicacion' => $datosRadicado['RADI_FECH_RADI'],
        'asunto' => $datosRadicado['RA_ASUN'],
        'tipoDocumento' => $tipoDocumento,
        'estado' => $estadoActual,
        'estadoClase' => $estadoClase,
        'dependenciaActual' => $dependenciaActual,
        'dependenciaRadicacion' => $dependenciaRadicacion,
        'nombreRemitente' => $nombreRemitente,
        'rutaImagen' => $rutaImagen,
        'anexos' => $anexosFormateados,
        'rutaRespuesta' => $rutaRespuesta,
        'esFinalizado' => $esFinalizado,
        'fechaActualizacion' => date('d/m/Y H:i:s')
    ];

} catch (Exception $e) {
    $response["error"] = true;
    $response["mensaje"] = $e->getMessage();
    error_log("Error en consulta_radicacion.php: " . $e->getMessage());
}

echo json_encode($response);
