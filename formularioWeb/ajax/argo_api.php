<?php
/**
 * Cliente mínimo para consumir los endpoints REST de new-argo desde los proxy AJAX de src_web.
 */
function argoApiBasesCandidatas(): array {
    $envBase = getenv('ARGO_API_BASE');
    if ($envBase !== false && trim($envBase) !== '') {
        return [rtrim(trim($envBase), '/')];
    }
    return [
        'http://orfeo_5/new-argo/index.php',
        'http://localhost:8085/new-argo/index.php'
    ];
}

function argoApiBaseActiva(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['argo_api_base'])) {
        return $_SESSION['argo_api_base'];
    }
    $bases = argoApiBasesCandidatas();
    return $bases[0];
}

function argoApiLoginEnBase(string $base, string &$errorDetalle = ''): ?array {
    $payload = json_encode([
        'username' => 'admon',
        'apikey' => 'orfeo-iuipc'
    ]);

    $ch = curl_init($base . '/auth/api/login');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $respuesta = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($ch);
    curl_close($ch);

    if ($errorCurl) {
        $errorDetalle = $errorCurl;
        return null;
    }
    if ($httpCode !== 200) {
        $errorDetalle = 'HTTP ' . $httpCode;
        return null;
    }
    $data = json_decode($respuesta, true);
    if (!is_array($data) || empty($data['token'])) {
        $errorDetalle = 'respuesta sin token';
        return null;
    }
    return $data;
}

function argoApiToken(bool $forzar = false): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!$forzar
        && !empty($_SESSION['argo_api_token'])
        && !empty($_SESSION['argo_api_token_exp'])
        && $_SESSION['argo_api_token_exp'] > time()) {
        return $_SESSION['argo_api_token'];
    }

    $errores = [];
    foreach (argoApiBasesCandidatas() as $base) {
        $detalle = '';
        $data = argoApiLoginEnBase($base, $detalle);
        if ($data !== null) {
            $_SESSION['argo_api_base'] = $base;
            $_SESSION['argo_api_token'] = $data['token'];
            $_SESSION['argo_api_token_exp'] = time() + 150000;
            return $data['token'];
        }
        $errores[] = $base . ' (' . $detalle . ')';
    }

    throw new Exception('No fue posible autenticarse con el servicio de Argo: ' . implode('; ', $errores));
}

function argoApiRequest(string $metodo, string $ruta, $datos = null): array {
    $ejecutar = function (string $token) use ($metodo, $ruta, $datos): array {
        $responseHeaders = [];
        $ch = curl_init(argoApiBaseActiva() . $ruta);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$responseHeaders) {
                $len = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            }
        ];

        if ($metodo === 'POST') {
            $opts[CURLOPT_POST] = true;
            if (is_array($datos)) {
                $opts[CURLOPT_POSTFIELDS] = http_build_query($datos);
                $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
            } else {
                $opts[CURLOPT_POSTFIELDS] = $datos;
            }
        } else {
            $opts[CURLOPT_HTTPGET] = true;
        }

        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorCurl = curl_error($ch);
        curl_close($ch);

        return [
            'httpCode' => $httpCode,
            'body' => $body,
            'error' => $errorCurl,
            'headers' => $responseHeaders
        ];
    };

    $respuesta = $ejecutar(argoApiToken());
    if ($respuesta['httpCode'] === 401) {
        $respuesta = $ejecutar(argoApiToken(true));
    }
    return $respuesta;
}
