<?php
/**
 * Proxy AJAX para consulta de radicados.
 * Consume el endpoint REST /ventanillaWeb/api/consultarRadicado de new-argo.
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

require_once __DIR__ . '/argo_api.php';

$response = ['error' => false];

try {
    $busqueda = trim($_POST['busqueda'] ?? '');
    $codigoVerificacion = trim($_POST['codigoVerificacion'] ?? '');

    if ($busqueda === '') {
        throw new Exception('Debe ingresar el número de radicado.');
    }

    $respuesta = argoApiRequest('POST', '/ventanillaWeb/api/consultarRadicado', [
        'numAlfresco' => $busqueda,
        'codigoVerificacion' => $codigoVerificacion
    ]);

    if ($respuesta['error']) {
        throw new Exception('Error al conectar con el servicio de consulta: ' . $respuesta['error']);
    }
    if ((int)$respuesta['httpCode'] !== 200) {
        throw new Exception('El servicio de consulta respondió con HTTP ' . $respuesta['httpCode']);
    }

    $datos = json_decode($respuesta['body'], true);
    if (!is_array($datos)) {
        throw new Exception('Respuesta inválida del servicio de consulta.');
    }

    echo json_encode($datos);
    exit;
} catch (Throwable $e) {
    $response['error'] = true;
    $response['mensaje'] = $e->getMessage();
    error_log('Error en consulta_radicacion.php: ' . $e->getMessage());
}

echo json_encode($response);
