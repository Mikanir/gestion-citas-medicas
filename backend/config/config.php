<?php
// Configuración general del sistema
// Sistema de Gestión de Citas Médicas

// Configuración de la aplicación
define('APP_NAME', 'Sistema de Gestión de Citas Médicas');
define('APP_VERSION', '1.0.0');
define('API_VERSION', 'v1');

// Configuración de base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'citas_medicas');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de seguridad
define('JWT_SECRET', 'tu_clave_secreta_super_segura_cambiar_en_produccion');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 86400); // 24 horas en segundos

// Configuración de CORS
define('ALLOWED_ORIGINS', '*'); // En producción, especificar los dominios permitidos
define('ALLOWED_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('ALLOWED_HEADERS', 'Content-Type, Authorization');

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Configuración de respuesta JSON
header('Content-Type: application/json; charset=utf-8');

// Manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 0); // En producción, cambiar a 0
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
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        sendResponse(400, 'JSON inválido en el cuerpo de la solicitud: ' . json_last_error_msg());
    }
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
