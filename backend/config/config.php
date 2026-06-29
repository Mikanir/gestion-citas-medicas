<?php
// Configuración general del sistema
// Sistema de Gestión de Citas Médicas

// Configuración de la aplicación
define('APP_NAME', 'Sistema de Gestión de Citas Médicas');
define('APP_VERSION', '1.0.0');
define('API_VERSION', 'v1');

// Configuración de base de datos (leer de variables de entorno con fallback local)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'citas_medicas');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de seguridad (JWT_SECRET DEBE definirse en variables de entorno en producción)
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'fallback_dev_only_change_in_production_' . md5(__DIR__));
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 3600); // 1 hora en segundos

// Configuración de CORS (definir dominios permitidos en la variable de entorno ALLOWED_ORIGINS)
define('ALLOWED_ORIGINS', getenv('ALLOWED_ORIGINS') ?: 'http://localhost');
define('ALLOWED_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('ALLOWED_HEADERS', 'Content-Type, Authorization');

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Configuración de respuesta JSON
header('Content-Type: application/json; charset=utf-8');

// Manejo de errores - nunca exponer errores al cliente
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Función para enviar respuesta JSON
function sendResponse($status, $message, $data = null) {
    $response = [
        'status' => $status,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    http_response_code($status);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// Función para validar método HTTP
function validateMethod($allowedMethods) {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $allowedMethods)) {
        sendResponse(405, 'Método no permitido');
    }
}

// Función para obtener datos de la solicitud
function getRequestData() {
    $data = json_decode(file_get_contents('php://input'), true);
    return $data ?? [];
}

// Configuración de CORS
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGINS);
header('Access-Control-Allow-Methods: ' . ALLOWED_METHODS);
header('Access-Control-Allow-Headers: ' . ALLOWED_HEADERS);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
?>
