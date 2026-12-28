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

/* Carga opcional del modelo local (usado solo por acciones aún no migradas) */
$rutaModelo = __DIR__ . '/../models/RadicacionWeb.class.php';
if (file_exists($rutaModelo)) {
    require_once $rutaModelo;
    $modelo = new RadicacionWeb();
} else {
    $modelo = null;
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
    // =============================================
    // VALIDAR CAPTCHA (solo para acción 'crear')
    // =============================================
    if (isset($accion) && $accion === 'crear') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $captchaIngresado = trim($_POST['captcha'] ?? '');
        $captchaEsperado = $_SESSION['captcha_formulario']['code'] ?? '';
        
        // Limpiar captcha de la sesión (uso único)
        unset($_SESSION['captcha_formulario']);
        
        if (empty($captchaIngresado)) {
            throw new Exception("Debe ingresar el código de verificación");
        }
        
        if (strcasecmp($captchaIngresado, $captchaEsperado) !== 0) {
            throw new Exception(
                'El código de verificación es incorrecto. Intente nuevamente.' .
                '<br><br>' .
                '<i class="fas fa-info-circle me-2 text-primary" style="font-size: 1.1rem;"></i> ' .
                'Si no puede leer el código o le da error, haga clic en el botón ' .
                '<i class="fas fa-sync-alt text-primary" style="font-size: 1rem;"></i> ' .
                'para generar uno nuevo'
            );
        }
    }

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
            if ($modelo === null) {
                throw new Exception("La acción 'crear' está pendiente de migrar a los endpoints REST");
            }

            // Validar que sea petición POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Método no permitido. Use POST.");
            }

            // Capturar datos del formulario
            $datos = $_POST;

            // Detectar modo anónimo
            $esAnonimo = isset($datos['anonimo']) && $datos['anonimo'] === '1';

            // =============================================
            // VALIDACIONES Y SANITIZACIÓN
            // =============================================

            // Tipo de identificación
            $tipoIdentificacion = isset($datos['tipoIdentificacion']) ? (int)$datos['tipoIdentificacion'] : -1;

            if ($esAnonimo) {
                // Modo anónimo: valores por defecto
                $datos['tipoIdentificacion'] = 0;
                $datos['numeroIdentificacion'] = '';
                $datos['nombre'] = 'Peticionario';
                $datos['apellidos'] = 'Anonimo';
                $datos['nomRemDes'] = 'Peticionario Anonimo';
            } else {
                // Modo identificado: sanitizar número de identificación
                if (isset($datos['numeroIdentificacion'])) {
                    $numeroIdentLimpio = preg_replace('/[^a-zA-Z0-9\-]/', '', trim($datos['numeroIdentificacion']));
                    if (empty($numeroIdentLimpio)) {
                        throw new Exception("El número de identificación es inválido o está vacío");
                    }
                    $datos['numeroIdentificacion'] = $numeroIdentLimpio;
                }

                // Determinar sgd_dir_nomremdes según tipo de identificación
                $nombre = trim($datos['nombre'] ?? '');
                $apellidos = trim($datos['apellidos'] ?? '');

                if ($tipoIdentificacion >= 4) {
                    // Tipos 4, 5 (NIT, etc.): sgd_dir_nomremdes = solo razón social (nombre)
                    $datos['nomRemDes'] = $nombre;
                } else {
                    // Tipos 0, 1, 2, 3: sgd_dir_nomremdes = nombre + apellidos
                    $datos['nomRemDes'] = $nombre . ' ' . $apellidos;
                }
            }

            // Validar campos de ubicación (país, departamento, municipio)
            $pais = isset($datos['pais']) ? (int)$datos['pais'] : -1;
            $departamento = isset($datos['departamento']) ? (int)$datos['departamento'] : -1;
            $municipio = isset($datos['municipio']) ? (int)$datos['municipio'] : -1;

            if ($pais === -1) {
                throw new Exception("Debe seleccionar un país");
            }
            if ($departamento === -1) {
                throw new Exception("Debe seleccionar un departamento");
            }
            if ($municipio === -1) {
                throw new Exception("Debe seleccionar un municipio");
            }

            // Obtener datos del modelo (consultas)
            $parametros = $modelo->getParametrosOrfeo();
            $depeRadica = $parametros['VENTANILLA_RADICA_DEP'];
            $numeroRadicado = $modelo->generarNumeroRadicado($depeRadica);
            $codigoVerificacion = $modelo->generarCodigoVerificacion();
            $nombreTipoTramite = $modelo->getNombreTipoTemaOrfeo((int)$datos['tipoDocumento']);

            // Construir metadatos
            $metaDatos = json_encode([
                "Contenido" => "Radicacion Web",
                "Tipo solicitud" => $nombreTipoTramite
            ], JSON_UNESCAPED_UNICODE);

            // =============================================
            // PREPARAR ARCHIVOS SUBIDOS
            // =============================================

            // Procesar archivos subidos ($_FILES)
            $archivos = [];
            if (isset($_FILES['archivos']) && !empty($_FILES['archivos']['name'][0])) {
                for ($i = 0; $i < count($_FILES['archivos']['name']); $i++) {
                    if ($_FILES['archivos']['error'][$i] === UPLOAD_ERR_OK) {
                        $archivos[] = [
                            'nombre'   => $_FILES['archivos']['name'][$i],
                            'tmp_name' => $_FILES['archivos']['tmp_name'][$i],
                            'size'     => $_FILES['archivos']['size'][$i],
                            'type'     => $_FILES['archivos']['type'][$i],
                            'error'    => $_FILES['archivos']['error'][$i]
                        ];
                    }
                }
            }
            $cantidadAnexos = count($archivos);

            // =============================================
            // ORGANIZAR DATOS PARA CADA TABLA
            // =============================================

            // 1. Radicado
            $paramsRadicado = organizarDatosRadicado(
                $datos, $parametros, $numeroRadicado, $codigoVerificacion, $metaDatos, $cantidadAnexos
            );

            // 2. Historial de eventos
            $paramsHistorial = organizarDatosHistorial(
                $parametros, $numeroRadicado
            );

            // 3. Ciudadano: verificar existencia y preparar INSERT o UPDATE
            if ($esAnonimo) {
                // Modo anónimo: siempre INSERT (no buscar ciudadano existente)
                $codigoCiudadanoExistente = 0;
                $paramsCiudadano = organizarDatosCiudadano($datos);
                $accionCiudadano = 'insert';
            } else {
                // Modo identificado: verificar si el ciudadano ya existe
                $numeroIdent = trim($datos['numeroIdentificacion'] ?? '');
                $codigoCiudadanoExistente = $modelo->validarExisteCiudadano($numeroIdent);

                if ($codigoCiudadanoExistente > 0) {
                    // Ciudadano existe → preparar UPDATE
                    $paramsCiudadano = organizarDatosUpdateCiudadano($datos, $codigoCiudadanoExistente);
                    $accionCiudadano = 'update';
                } else {
                    // Ciudadano no existe → preparar INSERT
                    $paramsCiudadano = organizarDatosCiudadano($datos);
                    $accionCiudadano = 'insert';
                }
            }

            // 4. Dirección del remitente (siempre se almacena, con datos disponibles)
            $paramsDireccion = organizarDatosDireccion($datos, $numeroRadicado);

            // Datos para generar PDF de imagen principal
            $datosPdf = [
                'nombre'      => $datos['nombre'] ?? '',
                'apellidos'   => $datos['apellidos'] ?? '',
                'asunto'      => $datos['asunto'] ?? '',
                'descripcion' => $datos['descripcion'] ?? '',
                'esAnonimo'   => $esAnonimo
            ];

            // =============================================
            // INSERTAR EN TRANSACCIÓN (radicado + historial + ciudadano + dirección + archivos)
            // =============================================

            $resultado = $modelo->insert(
                $paramsRadicado,
                $paramsHistorial,
                $paramsCiudadano,
                $paramsDireccion,
                $accionCiudadano,
                $codigoCiudadanoExistente,
                $datosPdf,
                $archivos
            );

            if (isset($resultado['error'])) {
                throw new Exception($resultado['error']);
            }

            $response["radicado"] = $numeroRadicado;
            $response["codigoVerificacion"] = $codigoVerificacion;
            $response["fecha"] = date('Y-m-d H:i:s');

            // =============================================
            // ENVÍO DE CORREO DE CONFIRMACIÓN
            // =============================================
            $correoCiudadano = trim($datos['correo'] ?? '');
            if (!empty($correoCiudadano)) {
                // Construir nombre del peticionario
                if ($esAnonimo) {
                    $nombrePeticionario = "Peticionario Anonimo";
                } else {
                    $nombre = trim($datos['nombre'] ?? '');
                    $apellidos = trim($datos['apellidos'] ?? '');
                    $nombrePeticionario = trim($nombre . ' ' . $apellidos);
                }

                // Enviar correo (no falla la radicación si hay error)
                $resultadoCorreo = $modelo->envioEmailUsuario(
                    $correoCiudadano,
                    $numeroRadicado,
                    $codigoVerificacion,
                    trim($datos['asunto'] ?? ''),
                    $response["fecha"],
                    $nombrePeticionario
                );

                // Si hubo error, agregar alerta a la respuesta
                if (isset($resultadoCorreo['error'])) {
                    error_log("Error enviando correo para radicado $numeroRadicado: " . $resultadoCorreo['error']);
                    $response["alertaCorreo"] = "No fue posible enviar la confirmacion al correo "
                        . $correoCiudadano
                        . ". Su radicado sigue siendo valido.";
                }
            }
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
        'tipoIdentificacion' => mapearMapaATextoValor($datos['tipoPersona'] ?? []),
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

/* =============================================
 * FUNCIONES AUXILIARES
 * ============================================= */

/**
 * Organiza datos para INSERT en tabla radicado.
 * Retorna array posicional con los 35 valores para placeholders.
 *
 * @param array $datos Datos del formulario ($_POST)
 * @param array $parametros Parámetros de Orfeo
 * @param string $numeroRadicado Número de radicado generado
 * @param string $codigoVerificacion Código de verificación generado
 * @param string $metaDatos JSON de metadatos
 * @return array Array posicional
 */
function organizarDatosRadicado(array $datos, array $parametros, string $numeroRadicado, string $codigoVerificacion, string $metaDatos, int $cantidadAnexos): array {
    $fechaOficial = date('d') . "/" . date('m') . "/" . date('Y');

    return [
        $numeroRadicado,                        // radi_nume_radi
        0,                                      // tdoc_codi
        3,                                      // mrec_codi
        0,                                      // eesp_codi
        $fechaOficial,                          // radi_fech_ofic
        'COLOMBIA',                             // radi_pais
        (int)$datos['municipio'],               // muni_codi
        0,                                      // carp_codi
        (int)$datos['departamento'],            // dpto_codi
        1,                                      // radi_nume_hoja
        0,                                      // radi_nume_folio
        $cantidadAnexos . ' Anexos',                   // radi_desc_anex
        null,                                   // radi_path
        $parametros['VENTANILLA_ASIGNA_US'],    // radi_usua_actu
        $parametros['VENTANILLA_ASIGNA_DEP'],   // radi_depe_actu
        trim($datos['asunto']),                 // ra_asun
        $parametros['VENTANILLA_RADICA_DEP'],   // radi_depe_radi
        $parametros['VENTANILLA_RADICA_US'],    // radi_usua_radi
        1,                                      // codi_nivel
        1,                                      // flag_nivel
        0,                                      // carp_per
        0,                                      // radi_leido
        1,                                      // radi_tipo_deri
        0,                                      // sgd_fld_codigo
        0,                                      // sgd_apli_codi
        0,                                      // sgd_ttr_codigo
        0,                                      // sgd_spub_codigo
        (int)$datos['tipoDocumento'],           // sgd_tma_codigo
        $codigoVerificacion,                    // sgd_rad_codigoverificacion
        $parametros['VENTANILLA_ASIGNA_DEP'],   // depe_codi
        2,                                      // sgd_trad_codigo
        (int)$datos['medioRespuesta'],          // codigo_medio
        0,                                      // codigo_tipo_poblacion
        $metaDatos                              // meta_datos
    ];
}

/**
 * Organiza datos para INSERT en tabla hist_eventos.
 * Retorna array posicional con los 10 valores para placeholders.
 *
 * @param array $parametros Parámetros de Orfeo
 * @param string $numeroRadicado Número de radicado generado
 * @return array Array posicional
 */
function organizarDatosHistorial(array $parametros, string $numeroRadicado): array {
    return [
        $parametros['VENTANILLA_RADICA_DEP'],   // depe_codi
        $parametros['VENTANILLA_RADICA_US'],    // usua_codi
        $numeroRadicado,                        // radi_nume_radi
        'Radicación desde Página Web',          // hist_obse
        $parametros['VENTANILLA_RADICA_US'],    // usua_codi_dest
        '8888',                                 // usua_doc
        2,                                      // sgd_ttr_codigo
        '8888',                                 // hist_doc_dest
        $parametros['VENTANILLA_RADICA_DEP']    // depe_codi_dest
    ];
}

/**
 * Organiza datos para INSERT en tabla sgd_ciu_ciudadano.
 * Retorna array posicional COMPLETO con los 17 valores para placeholders.
 * El placeholder en posición 1 (sgd_ciu_codigo) es reemplazado por el modelo.
 *
 * @param array $datos Datos del formulario ($_POST)
 * @return array Array posicional de 17 elementos
 */
function organizarDatosCiudadano(array $datos): array {
    $nombre = trim($datos['nombre'] ?? '');
    $apellidos = trim($datos['apellidos'] ?? '');
    $numeroIdent = trim($datos['numeroIdentificacion'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $telefonoMovil = trim($datos['telefonoMovil'] ?? '');
    $telefonoFijo = trim($datos['telefonoFijo'] ?? '');
    $tipoIdentificacion = (int)($datos['tipoIdentificacion'] ?? 0);

    // Concatenar teléfonos si ambos están diligenciados
    $telefono = concatenarTelefonos($telefonoMovil, $telefonoFijo);

    return [
        $tipoIdentificacion,// tdid_codi
        null,               // sgd_ciu_codigo (placeholder - modelo reemplaza con consecutivo)
        $nombre,            // sgd_ciu_nombre
        $direccion,         // sgd_ciu_direccion
        $apellidos,         // sgd_ciu_apell1
        null,               // sgd_ciu_apell2
        $telefono,          // sgd_ciu_telefono
        $correo,            // sgd_ciu_email
        (int)$datos['municipio'],               // muni_codi
        (int)$datos['departamento'],            // dpto_codi
        $numeroIdent,       // sgd_ciu_cedula
        1,                  // id_cont
        (int)$datos['pais'],                    // id_pais
        null,               // relacionado
        null,               // sgd_ciu_creador
        null                // sgd_ciu_fecha
    ];
}

/**
 * Organiza datos para UPDATE en tabla sgd_ciu_ciudadano.
 * Retorna array posicional con los 14 valores actualizables.
 * NO incluye sgd_ciu_cedula (identificador).
 *
 * @param array $datos Datos del formulario ($_POST)
 * @param int $codigoCiudadano Código del ciudadano existente
 * @return array Array posicional de 14 elementos
 */
function organizarDatosUpdateCiudadano(array $datos, int $codigoCiudadano): array {
    $nombre = trim($datos['nombre'] ?? '');
    $apellidos = trim($datos['apellidos'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $telefonoMovil = trim($datos['telefonoMovil'] ?? '');
    $telefonoFijo = trim($datos['telefonoFijo'] ?? '');
    $tipoIdentificacion = (int)($datos['tipoIdentificacion'] ?? 0);

    // Concatenar teléfonos si ambos están diligenciados
    $telefono = concatenarTelefonos($telefonoMovil, $telefonoFijo);

    return [
        $tipoIdentificacion,// tdid_codi
        $nombre,            // sgd_ciu_nombre
        $direccion,         // sgd_ciu_direccion
        $apellidos,         // sgd_ciu_apell1
        null,               // sgd_ciu_apell2
        $telefono,          // sgd_ciu_telefono
        $correo,            // sgd_ciu_email
        (int)$datos['municipio'],               // muni_codi
        (int)$datos['departamento'],            // dpto_codi
        1,                  // id_cont
        (int)$datos['pais'],                    // id_pais
        null,               // relacionado
        null                // sgd_ciu_creador
        // sgd_ciu_fecha = NULL es literal en el SQL (sin placeholder)
    ];
}

/**
 * Organiza datos para INSERT en tabla sgd_dir_drecciones.
 * Retorna array posicional COMPLETO con los 35 valores para placeholders.
 * El placeholder en posición 0 (sgd_dir_codigo) es reemplazado por el modelo con la secuencia.
 * El placeholder en posición 3 (sgd_ciu_codigo) es reemplazado por el modelo con el código del ciudadano.
 *
 * @param array $datos Datos del formulario ($_POST)
 * @param string $numeroRadicado Número de radicado generado
 * @return array Array posicional de 35 elementos
 */
function organizarDatosDireccion(array $datos, string $numeroRadicado): array {
    $nombre = trim($datos['nombre'] ?? '');
    $apellidos = trim($datos['apellidos'] ?? '');
    $numeroIdent = trim($datos['numeroIdentificacion'] ?? '');
    $direccion = trim($datos['direccion'] ?? '');
    $correo = trim($datos['correo'] ?? '');
    $telefonoMovil = trim($datos['telefonoMovil'] ?? '');
    $telefonoFijo = trim($datos['telefonoFijo'] ?? '');
    $tipoIdentificacion = (int)($datos['tipoIdentificacion'] ?? 0);
    $nomRemDes = $datos['nomRemDes'] ?? ($nombre . ' ' . $apellidos);

    // Concatenar teléfonos si ambos están diligenciados
    $telefono = concatenarTelefonos($telefonoMovil, $telefonoFijo);

    return [
        null,               // sgd_dir_codigo (placeholder - modelo reemplaza con secuencia)
        1,                  // sgd_dir_tipo (remitente)
        0,                  // sgd_oem_codigo
        0,                  // sgd_ciu_codigo (placeholder - modelo reemplaza con código ciudadano)
        $numeroRadicado,    // radi_nume_radi
        0,                  // sgd_esp_codi
        (int)$datos['municipio'],               // muni_codi
        (int)$datos['departamento'],            // dpto_codi
        $direccion,         // sgd_dir_direccion
        $telefono,          // sgd_dir_telefono
        $correo,            // sgd_dir_mail
        0,                  // sgd_sec_codigo
        null,               // sgd_temporal_nombre
        null,               // anex_codigo
        null,               // sgd_anex_codigo
        $nombre,            // sgd_dir_nombre
        null,               // sgd_doc_fun
        $nomRemDes,         // sgd_dir_nomremdes
        1,                  // sgd_trd_codigo
        $tipoIdentificacion,// sgd_dir_tdoc
        $numeroIdent,       // sgd_dir_doc
        (int)$datos['pais'],                    // id_pais
        1,                  // id_cont
        null,               // id_tercero
        null,               // id_contacto
        null,               // departamento_id
        null,               // ciudad_id
        null,               // sender_id
        null,               // target_id
        null,               // area_sender_id
        null,               // area_target_id
        $apellidos,         // sgd_dir_apellido
        0,                  // sgd_dir_enviado
        null,               // meta_datos
        2                   // sgd_dir_tipo_sol
    ];
}

/**
 * Concatena teléfonos móvil y fijo si ambos están diligenciados.
 * Si solo uno está diligenciado, retorna ese.
 * Si ambos están vacíos, retorna cadena vacía.
 *
 * @param string $movil Teléfono móvil
 * @param string $fijo Teléfono fijo
 * @return string Teléfono concatenado o vacío
 */
function concatenarTelefonos(string $movil, string $fijo): string {
    $telefonos = array_filter([$movil, $fijo], function($t) {
        return !empty($t);
    });
    return implode(' - ', $telefonos);
}
