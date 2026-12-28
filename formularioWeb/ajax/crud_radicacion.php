<?php
/**
 * Endpoint API REST para radicación web.
 * Maneja las operaciones CRUD de peticiones ciudadanas.
 *
 * @package formularioWeb/ajax
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$ruta_raiz = "../..";

/* Configuración del servicio REST de Argo (new-argo) */
if (!defined('ARGO_API_USER')) {
    define('ARGO_API_USER', 'admon');
}
if (!defined('ARGO_API_KEY')) {
    define('ARGO_API_KEY', 'orfeo-iuipc');
}

/* Inicializar respuesta (patrón TRD) */
$response = [];
$response["error"] = false;

// Identificar el tipo de acción
if (isset($_GET['accion']) && $_GET['accion'] !== "") {
    $accion = $_GET['accion'];
} else if (isset($_POST['accion']) && $_POST['accion'] !== "") {
    $accion = $_POST['accion'];
} else {
    $response["error"] = true;
    $response["message"] = "Acción no especificada";
}

try {
    // Captcha deshabilitado temporalmente (datos de reCAPTCHA pendientes)

    switch ($accion) {
        /* =============================================
         * CONSULTA DE PARÁMETROS INICIALES DESDE ENDPOINT REST
         * ============================================= */

        case 'obtenerParametrosIniciales':
            $response["data"] = obtenerParametrosInicialesDesdeEndpoint();
            break;

        case 'obtenerParametrosCategoria':
            $response["data"] = obtenerParametrosCategoriaDesdeEndpoint();
            break;

        case 'obtenerTermino':
            $opcionSeleccionada = isset($_GET['opcionSeleccionada']) ? trim($_GET['opcionSeleccionada']) : '';
            if ($opcionSeleccionada === '') {
                throw new Exception("Tipo de petición no válido");
            }
            $response["data"] = obtenerTerminoDesdeEndpoint($opcionSeleccionada);
            break;

        case 'obtenerFechaVencimiento':
            $dias = isset($_GET['dias']) ? intval($_GET['dias']) : 0;
            if ($dias <= 0) {
                throw new Exception("El término en días no es válido");
            }
            $response["data"] = convertirTiempoDesdeEndpoint($dias);
            break;

        case 'obtenerDepartamentos':
            $idPais = isset($_GET['idPais']) ? intval($_GET['idPais']) : 170;
            $response["data"] = obtenerDepartamentosDesdeEndpoint($idPais);
            break;

        case 'obtenerMunicipios':
            $dptoCodi = isset($_GET['dptoCodi']) ? intval($_GET['dptoCodi']) : 0;
            $idPais = isset($_GET['idPais']) ? intval($_GET['idPais']) : 170;

            if ($dptoCodi <= 0) {
                throw new Exception("Departamento no válido");
            }
            $response["data"] = obtenerMunicipiosDesdeEndpoint($idPais, $dptoCodi);
            break;

        /* =============================================
         * ACCIONES CRUD
         * ============================================= */

        case 'crear':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Método no permitido. Use POST.");
            }

            $response = enviarRadicacionAEndpoint();
            break;

        case 'consultar':
            throw new Exception("Acción no implementada aún");

        default:
            throw new Exception("Acción no válida: $accion");
    }
} catch (Exception $e) {
    $response['error'] = true;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);

/* =============================================
 * INTEGRACIÓN CON ENDPOINTS REST DE ARGO (new-argo)
 * ============================================= */

/**
 * Devuelve las URLs base candidatas del servicio new-argo.
 * Si existe la variable de entorno ARGO_API_BASE se usa solo esa.
 *
 * @return string[]
 */
function obtenerBasesCandidatasArgo(): array {
    $envBase = getenv('ARGO_API_BASE');
    if ($envBase !== false && trim($envBase) !== '') {
        return [rtrim(trim($envBase), '/')];
    }

    return [
        'http://orfeo_5/new-argo/index.php',       // Red Docker (contenedor web_5 -> orfeo_5)
        'http://localhost:8085/new-argo/index.php' // Ejecución local fuera de Docker
    ];
}

/**
 * Devuelve la URL base activa (guardada en sesión o la primera candidata).
 */
function obtenerBaseArgoActiva(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['argo_api_base'])) {
        return $_SESSION['argo_api_base'];
    }
    $bases = obtenerBasesCandidatasArgo();
    return $bases[0];
}

/**
 * Intenta autenticarse contra una URL base.
 *
 * @param string $base         URL base (ej: http://orfeo_5/new-argo/index.php)
 * @param string $errorDetalle Detalle del fallo (por referencia)
 * @return array|null Payload de login (con 'token') o null si falló
 */
function loginArgoEnBase(string $base, string &$errorDetalle = ''): ?array {
    $payload = json_encode([
        'username' => ARGO_API_USER,
        'apikey'   => ARGO_API_KEY
    ]);

    $ch = curl_init($base . '/auth/api/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $respuesta = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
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

/**
 * Obtiene (o reutiliza de la sesión) el token JWT de Argo.
 *
 * @param bool $forzar Forzar nuevo login
 * @return string Token JWT
 */
function obtenerTokenArgo(bool $forzar = false): string {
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
    foreach (obtenerBasesCandidatasArgo() as $base) {
        $detalle = '';
        $data = loginArgoEnBase($base, $detalle);
        if ($data !== null) {
            $_SESSION['argo_api_base'] = $base;
            $_SESSION['argo_api_token'] = $data['token'];
            // El JWT expira a los 155000 s; se renueva con margen
            $_SESSION['argo_api_token_exp'] = time() + 150000;
            return $data['token'];
        }
        $errores[] = $base . ' (' . $detalle . ')';
    }

    throw new Exception('No fue posible autenticarse con el servicio de Argo: ' . implode('; ', $errores));
}

/**
 * Realiza una petición GET a un endpoint REST de Argo.
 *
 * @param string $ruta  Ruta relativa al index.php (ej: /ventanillaWeb/api/getParamsTerceros)
 * @param string $token Token JWT
 * @return array ['httpCode' => int, 'body' => string|false, 'error' => string]
 */
function peticionGetArgo(string $ruta, string $token): array {
    $ch = curl_init(obtenerBaseArgoActiva() . $ruta);
    curl_setopt_array($ch, [
        CURLOPT_HTTPGET        => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $body      = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($ch);
    curl_close($ch);

    return [
        'httpCode' => $httpCode,
        'body'     => $body,
        'error'    => $errorCurl
    ];
}

/**
 * Convierte un arreglo asociativo (valor => texto) en lista [{VALUE, TEXT}].
 */
function mapearMapaATextoValor(array $mapa): array {
    $resultado = [];
    foreach ($mapa as $valor => $texto) {
        $resultado[] = [
            'VALUE' => (string)$valor,
            'TEXT'  => (string)$texto
        ];
    }
    return $resultado;
}

/**
 * Convierte filas de BD en lista [{VALUE, TEXT}] usando las columnas indicadas.
 */
function mapearFilasATextoValor(array $filas, string $colValor, string $colTexto, ?string $colTextoAlt = null): array {
    $resultado = [];
    foreach ($filas as $fila) {
        if (isset($fila['VALUE'])) {
            $resultado[] = [
                'VALUE' => (string)$fila['VALUE'],
                'TEXT'  => (string)($fila['TEXT'] ?? '')
            ];
            continue;
        }

        $valor = $fila[$colValor] ?? '';
        $texto = $fila[$colTexto] ?? ($colTextoAlt !== null ? ($fila[$colTextoAlt] ?? '') : '');

        $resultado[] = [
            'VALUE' => (string)$valor,
            'TEXT'  => (string)$texto
        ];
    }
    return $resultado;
}

/**
 * Realiza una petición POST a un endpoint REST de Argo (body JSON).
 *
 * @param string $ruta    Ruta relativa al index.php
 * @param string $token   Token JWT
 * @param array  $payload Datos a enviar en el body
 * @return array ['httpCode' => int, 'body' => string|false, 'error' => string]
 */
function peticionPostArgo(string $ruta, string $token, array $payload): array {
    $ch = curl_init(obtenerBaseArgoActiva() . $ruta);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $body      = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($ch);
    curl_close($ch);

    return [
        'httpCode' => $httpCode,
        'body'     => $body,
        'error'    => $errorCurl
    ];
}

/**
 * Ejecuta una petición a un endpoint REST de Argo con manejo de token,
 * reintento ante 401 y validación de respuesta JSON.
 *
 * @param string     $metodo  'GET' o 'POST'
 * @param string     $ruta    Ruta relativa al index.php
 * @param array|null $payload Body para POST
 * @return array Datos JSON decodificados
 */
function llamarArgo(string $metodo, string $ruta, ?array $payload = null): array {
    $ejecutar = function (string $token) use ($metodo, $ruta, $payload): array {
        return $metodo === 'POST'
            ? peticionPostArgo($ruta, $token, $payload ?? [])
            : peticionGetArgo($ruta, $token);
    };

    $respuesta = $ejecutar(obtenerTokenArgo());

    if ($respuesta['httpCode'] === 401) {
        // Token vencido o inválido: renovar y reintentar una vez
        $respuesta = $ejecutar(obtenerTokenArgo(true));
    }

    if ($respuesta['error']) {
        throw new Exception('Error al conectar con el servicio de Argo: ' . $respuesta['error']);
    }
    if ($respuesta['httpCode'] !== 200) {
        throw new Exception('El servicio de Argo respondió con HTTP ' . $respuesta['httpCode']);
    }

    $datos = json_decode($respuesta['body'], true);
    if (!is_array($datos)) {
        throw new Exception('Respuesta inválida del servicio de Argo');
    }

    return $datos;
}

/**
 * Obtiene los parámetros iniciales del formulario desde el endpoint REST
 * getParamsTerceros de new-argo, autenticándose por JWT.
 *
 * @return array Listas [{VALUE, TEXT}] por cada select del formulario
 */
function obtenerParametrosInicialesDesdeEndpoint(): array {
    $datos = llamarArgo('GET', '/ventanillaWeb/api/getParamsTerceros');

    return [
        'tipoPersona' => mapearMapaATextoValor($datos['tipoPersona'] ?? []),
        'medioRespuesta'     => mapearFilasATextoValor($datos['medioRespuesta'] ?? [], 'codigo_medio', 'nombre_medio', 'descripcion_medio'),
        'tipoDocumento'      => mapearFilasATextoValor($datos['tipoDocumento'] ?? [], 'tdid_codi', 'tdid_desc'),
        'genero'             => mapearMapaATextoValor($datos['genero'] ?? []),
        'paises'             => mapearFilasATextoValor($datos['paises'] ?? [], 'id_pais', 'nombre_pais')
    ];
}

/**
 * Obtiene los parámetros de categoría (categorías, tipo de petición,
 * tipo de peticionario y motivación) desde el endpoint REST
 * getParamsCategoria de new-argo.
 * No se expone tipoTramite.
 *
 * @return array Listas [{VALUE, TEXT}]
 */
function obtenerParametrosCategoriaDesdeEndpoint(): array {
    $datos = llamarArgo('GET', '/ventanillaWeb/api/getParamsCategoria');

    return [
        'categorias'       => mapearFilasATextoValor($datos['categorias'] ?? [], 'list_value', 'list_label'),
        'tipoPeticion'     => mapearFilasATextoValor($datos['tipoPeticion'] ?? [], 'sgd_tpr_name', 'sgd_tpr_name'),
        'tipoPeticionario' => mapearFilasATextoValor($datos['tipoPeticionario'] ?? [], 'list_value', 'list_label'),
        'motivacion'       => mapearFilasATextoValor($datos['motivacion'] ?? [], 'list_value', 'list_label')
    ];
}

/**
 * Obtiene el término (en días) asociado a un tipo de petición desde el
 * endpoint REST termino de new-argo.
 *
 * @param string $opcionSeleccionada Nombre del tipo de petición (sgd_tpr_name)
 * @return array ['tiempo' => string|null]
 */
function obtenerTerminoDesdeEndpoint(string $opcionSeleccionada): array {
    $datos = llamarArgo('POST', '/tiposComunicacion/api/termino', [
        'opcionSeleccionada' => $opcionSeleccionada,
        'tramiteSubtramite'  => ''
    ]);

    $tiempo = $datos['tiempo'] ?? null;

    return [
        'tiempo' => ($tiempo !== null && $tiempo !== '') ? (string)$tiempo : null
    ];
}

/**
 * Calcula la fecha y hora de vencimiento sumando días hábiles a la fecha
 * actual mediante el endpoint convertirTiempo de new-argo.
 *
 * @param int $dias Número de días hábiles
 * @return array ['date' => string] (formato YYYY-MM-DD HH:MM:SS)
 */
function convertirTiempoDesdeEndpoint(int $dias): array {
    $datos = llamarArgo('POST', '/tiposComunicacion/api/convertirTiempo', [
        'dias'          => $dias,
        'fechaRadicado' => date('Y-m-d')
    ]);

    return [
        'date' => isset($datos['date']) ? (string)$datos['date'] : ''
    ];
}

/**
 * Obtiene los departamentos de un país desde el endpoint REST
 * departamentosXPais de new-argo.
 *
 * @param int $idPais Código del país
 * @return array Lista [{VALUE, TEXT}]
 */
function obtenerDepartamentosDesdeEndpoint(int $idPais): array {
    $datos = llamarArgo('POST', '/ventanillaWeb/api/departamentosXPais', [
        'id_pais' => $idPais
    ]);

    return mapearFilasATextoValor($datos, 'dpto_codi', 'dpto_nomb');
}

/**
 * Obtiene los municipios de un departamento (y país) desde el endpoint REST
 * municipiosXDepartamento de new-argo.
 *
 * @param int $idPais   Código del país
 * @param int $dptoCodi Código del departamento
 * @return array Lista [{VALUE, TEXT}]
 */
function obtenerMunicipiosDesdeEndpoint(int $idPais, int $dptoCodi): array {
    $datos = llamarArgo('POST', '/ventanillaWeb/api/municipiosXDepartamento', [
        'id_pais'         => $idPais,
        'id_departamento' => $dptoCodi
    ]);

    return mapearFilasATextoValor($datos, 'muni_codi', 'muni_nomb');
}

/**
 * Reenvía la radicación al endpoint REST ventanillaWeb/api/radicar de new-argo
 * usando multipart/form-data (campos + archivos) y autenticación Bearer.
 *
 * @return array Respuesta del endpoint (formato esperado por el frontend)
 */
function enviarRadicacionAEndpoint(): array {
    $campos = $_POST;
    unset($campos['accion'], $campos['csrf_token']);

    $postFields = [];
    foreach ($campos as $k => $v) {
        if (is_array($v)) {
            continue;
        }
        $postFields[$k] = $v;
    }

    // Adjuntar archivos (archivos[0], archivos[1], ...)
    if (!empty($_FILES['archivos']['name'])) {
        $nombres = $_FILES['archivos']['name'];
        if (is_array($nombres)) {
            foreach ($nombres as $i => $nombre) {
                $error = $_FILES['archivos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($error === UPLOAD_ERR_OK && $nombre !== '') {
                    $postFields['archivos[' . $i . ']'] = new CURLFile(
                        $_FILES['archivos']['tmp_name'][$i],
                        $_FILES['archivos']['type'][$i] ?: 'application/octet-stream',
                        $nombre
                    );
                }
            }
        } else {
            $error = $_FILES['archivos']['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_OK && $nombres !== '') {
                $postFields['archivos[0]'] = new CURLFile(
                    $_FILES['archivos']['tmp_name'],
                    $_FILES['archivos']['type'] ?: 'application/octet-stream',
                    $nombres
                );
            }
        }
    }

    $ejecutar = function (string $token) use ($postFields): array {
        $ch = curl_init(obtenerBaseArgoActiva() . '/ventanillaWeb/api/radicar');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_CONNECTTIMEOUT => 10
        ]);

        $body      = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorCurl = curl_error($ch);
        curl_close($ch);

        return [
            'httpCode' => $httpCode,
            'body'     => $body,
            'error'    => $errorCurl
        ];
    };

    $respuesta = $ejecutar(obtenerTokenArgo());
    if ($respuesta['httpCode'] === 401) {
        $respuesta = $ejecutar(obtenerTokenArgo(true));
    }

    if ($respuesta['error']) {
        return ['error' => true, 'message' => 'Error al conectar con el servicio de radicación: ' . $respuesta['error']];
    }
    if ($respuesta['httpCode'] !== 200) {
        return ['error' => true, 'message' => 'El servicio de radicación respondió con HTTP ' . $respuesta['httpCode']];
    }

    $datos = json_decode($respuesta['body'], true);
    if (!is_array($datos)) {
        return ['error' => true, 'message' => 'Respuesta inválida del servicio de radicación'];
    }

    return $datos;
}
