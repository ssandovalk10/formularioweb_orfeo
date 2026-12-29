<?php
/**
 * Proxy AJAX para visualizar/descargar archivos (imagen principal, anexos o respuesta).
 * Consume el endpoint REST /ventanillaWeb/api/descargarArchivo de new-argo.
 *
 * Parámetros GET:
 *   - radicado: número de radicado (15 dígitos radi_nume_radi)
 *   - tipo: 'imagen' (PDF principal), 'anexo' (archivo adjunto) o 'respuesta' (PDF respuesta vinculada)
 *   - codigo: código del anexo (requerido si tipo='anexo')
 *
 * @package formularioWeb/ajax
 */

require_once __DIR__ . '/argo_api.php';

try {
    $radicado = trim($_GET['radicado'] ?? '');
    $tipo = trim($_GET['tipo'] ?? '');
    $codigo = trim($_GET['codigo'] ?? '');

    if (!preg_match('/^\d{15}$/', $radicado)) {
        throw new Exception("Numero de radicado invalido.");
    }
    if (!in_array($tipo, ['imagen', 'anexo', 'respuesta'], true)) {
        throw new Exception("Tipo de archivo no valido.");
    }
    if ($tipo === 'anexo' && $codigo === '') {
        throw new Exception("Codigo de anexo requerido.");
    }

    $qs = http_build_query([
        'radi' => $radicado,
        'tipo' => $tipo,
        'codigo' => $codigo
    ]);

    $respuesta = argoApiRequest('GET', '/ventanillaWeb/api/descargarArchivo?' . $qs);

    if ($respuesta['error']) {
        throw new Exception('Error al conectar con el servicio de descarga: ' . $respuesta['error']);
    }
    if ((int)$respuesta['httpCode'] !== 200) {
        $mensaje = 'No se pudo descargar el archivo.';
        $json = json_decode($respuesta['body'], true);
        if (is_array($json) && !empty($json['mensaje'])) {
            $mensaje = $json['mensaje'];
        }
        throw new Exception($mensaje);
    }

    $contentType = $respuesta['headers']['content-type'] ?? 'application/octet-stream';
    $contentDisposition = $respuesta['headers']['content-disposition'] ?? '';

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $contentType);
    if ($contentDisposition !== '') {
        header('Content-Disposition: ' . $contentDisposition);
    }
    header('Content-Length: ' . strlen($respuesta['body']));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');

    echo $respuesta['body'];
    exit;

} catch (Throwable $e) {
    http_response_code(400);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error - Archivo</title>
</head>
<body style="font-family: Arial, sans-serif; margin: 30px; color: #333;">
    <div style="border:1px solid #f5c2c7; background:#f8d7da; color:#842029; padding:16px; border-radius:6px; max-width:600px;">
        <strong>Atención:</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '
    </div>
</body>
</html>';
    exit;
}
