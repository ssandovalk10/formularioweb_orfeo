<?php
/**
 * Endpoint dual para CAPTCHA:
 * - Con ?_CAPTCHA: sirve la imagen PNG directamente
 * - Sin parámetro: genera nuevo captcha y retorna JSON con la URL de la imagen
 *
 * @package formularioWeb/ajax
 */

// TODO: Captcha pendiente de reactivar cuando se entreguen los datos para reCAPTCHA.

// Si se solicita la imagen, incluir librería y dejar que renderice
if (isset($_GET['_CAPTCHA'])) {
    // captcha-cvp.php detecta $_GET['_CAPTCHA'] y renderiza la imagen PNG
    // include_once "../captcha/captcha-cvp.php";
    exit;
}

// Si no se solicita imagen, generar nuevo captcha
session_start();
// include_once "../captcha/captcha-cvp.php";

// Generar captcha y almacenar en sesión
// $_SESSION['captcha_formulario'] = captcha();

// Retornar URL del endpoint como JSON (con timestamp para evitar caché)
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'image_src' => 'ajax/captcha.php?_CAPTCHA&t=' . microtime()
]);
