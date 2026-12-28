<?php
/**
 * Endpoint para visualizar/descargar archivos (imagen principal o anexos).
 * Sigue el patrón de linkArchivo.php del proyecto Orfeo.
 *
 * Parámetros GET:
 *   - radicado: número de radicado (15 dígitos)
 *   - tipo: 'imagen' (PDF principal), 'anexo' (archivo adjunto) o 'respuesta' (PDF respuesta vinculada)
 *   - codigo: código del anexo (requerido si tipo='anexo')
 *
 * @package formularioWeb/ajax
 */

$ruta_raiz = "../..";
include_once "$ruta_raiz/include/db/ConnectionHandler.php";
require_once "../models/ConsultaWeb.class.php";

try {
    $modelo = new ConsultaWeb();

    $radicado = trim($_GET['radicado'] ?? '');
    $tipo = trim($_GET['tipo'] ?? '');
    $codigo = trim($_GET['codigo'] ?? '');

    /* =============================================
     * VALIDACIONES DE ENTRADA
     * ============================================= */

    if (!preg_match('/^\d{15}$/', $radicado)) {
        throw new Exception("Numero de radicado invalido.");
    }

    if (!in_array($tipo, ['imagen', 'anexo', 'respuesta'])) {
        throw new Exception("Tipo de archivo no valido.");
    }

    if ($tipo === 'anexo' && empty($codigo)) {
        throw new Exception("Codigo de anexo requerido.");
    }

    /* Verificar que el radicado existe */
    if (!$modelo->validarRadicadoExiste($radicado)) {
        throw new Exception("Radicado no encontrado.");
    }

    /* =============================================
     * DETERMINAR RUTA DEL ARCHIVO
     * ============================================= */

    $anio = substr($radicado, 0, 4);
    $ln = 4; /* digitos de dependencia */
    $carpetaDependencia = intval(substr($radicado, 4, $ln));

    if ($tipo === 'imagen') {
        /* Obtener ruta de imagen principal desde RADI_PATH */
        $rutaRelativa = $modelo->obtenerRutaImagenPrincipal($radicado);
        if (empty($rutaRelativa)) {
            throw new Exception("Este radicado no tiene imagen principal asociada.");
        }

        /* Seguir patrón de linkArchivo.php: $ruta_raiz/bodega + $pathImagen */
        $file = "$ruta_raiz/bodega" . $rutaRelativa;

    } elseif ($tipo === 'respuesta') {
        /* Obtener ruta del PDF de respuesta vinculado */
        $rutaRelativa = $modelo->obtenerRutaRespuestaVinculada($radicado);
        if (empty($rutaRelativa)) {
            throw new Exception("Este radicado no tiene respuesta vinculada.");
        }

        /* Seguir patrón de linkArchivo.php: $ruta_raiz/bodega + $pathRespuesta */
        $file = "$ruta_raiz/bodega/" . $rutaRelativa;

    } else {
        /* Buscar anexo por código */
        $datosAnexo = $modelo->obtenerDatosAnexo($radicado, $codigo);

        if (!$datosAnexo) {
            throw new Exception("Anexo no encontrado.");
        }

        $nombreArchivo = $datosAnexo['ANEX_NOMB_ARCHIVO'];

        /* Seguir patrón de linkArchivo.php: bodega/{año}/{dep}/docs/{archivo} */
        $file = "$ruta_raiz/bodega/$anio/$carpetaDependencia/docs/" . $nombreArchivo;
    }

    /* =============================================
     * VERIFICAR QUE EL ARCHIVO EXISTE
     * ============================================= */

    if (!file_exists($file)) {
        throw new Exception("El archivo no se encontro en el servidor.");
    }

    /* =============================================
     * DETERMINAR TIPO MIME
     * ============================================= */

    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    /* Seguir patrón de linkArchivo.php para Content-Type */
    $contentType = 'application/octet-stream';
    switch ($extension) {
        case 'odt':
            $contentType = 'application/vnd.oasis.opendocument.text';
            break;
        case 'doc':
        case 'docx':
            $contentType = 'application/msword';
            break;
        case 'tif':
        case 'tiff':
            $contentType = 'image/TIFF';
            break;
        case 'pdf':
            $contentType = 'application/pdf';
            break;
        case 'xls':
        case 'xlsx':
        case 'csv':
        case 'ods':
            $contentType = 'application/vnd.ms-excel';
            break;
        case 'html':
            $contentType = 'text/html';
            break;
        case 'jpg':
        case 'jpeg':
            $contentType = 'image/jpeg';
            break;
        case 'png':
            $contentType = 'image/png';
            break;
        case 'gif':
            $contentType = 'image/gif';
            break;
    }

    /* =============================================
     * SERVIR ARCHIVO — Patrón linkArchivo.php
     * ============================================= */

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $contentType);

    /* inline para pdf y html (visualización en navegador), attachment para el resto */
    if ($extension === 'pdf' || $extension === 'html') {
        header('Content-Disposition: inline; filename=' . basename($file));
    } else {
        header('Content-Disposition: attachment; filename=' . basename($file));
    }

    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file));

    ob_clean();
    flush();
    readfile($file);
    exit;

} catch (Exception $e) {
    /* Retornar error como HTML amigable (patrón linkArchivo.php) */
    http_response_code(400);
    echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error - Archivo</title>
    <link href="' . $ruta_raiz . '/bower_components/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="alert alert-warning alert-dismissible" role="alert">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <strong>Atencion!</strong> ' . htmlspecialchars($e->getMessage()) . '
        </div>
    </div>
</body>
</html>';
    exit;
}
