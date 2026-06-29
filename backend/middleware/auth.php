<?php
// Middleware de autenticación
// Sistema de Gestión de Citas Médicas

require_once __DIR__ . '/../config/config.php';

// Función para verificar autenticación
function authenticate() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    
    if (empty($authHeader)) {
        sendResponse(401, 'No se proporcionó token de autenticación');
    }
    
    if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        sendResponse(401, 'Formato de token inválido');
    }
    
    $token = $matches[1];
    
    try {
        $payload = verifyJWT($token);
        return $payload;
    } catch (Exception $e) {
        sendResponse(401, 'Token inválido o expirado');
    }
}

// Función para verificar rol del usuario
function verifyRole($allowedRoles) {
    $payload = authenticate();
    $userRole = $payload['rol'] ?? '';
    
    if (!in_array($userRole, $allowedRoles)) {
        sendResponse(403, 'No tienes permisos para acceder a este recurso');
    }
    
    return $payload;
}

// Función para obtener ID de usuario del token
function getUserId() {
    $payload =(authenticate());
    return $payload['user_id'] ?? null;
}

// Función para obtener rol del usuario
function getUserRole() {
    $payload = authenticate();
    return $payload['rol'] ?? null;
}

// Función simple de verificación JWT (para producción usar una librería como firebase/php-jwt)
function verifyJWT($token) {
    // Decodificar token (implementación básica)
    $parts = explode('.', $token);
    
    if (count($parts) !== 3) {
        throw new Exception('Token inválido');
    }
    
    $payload = json_decode(base64_decode($parts[1]), true);
    
    if (!$payload) {
        throw new Exception('Token inválido');
    }
    
    // Verificar expiración
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        throw new Exception('Token expirado');
    }
    
    return $payload;
}

// Función para generar JWT (implementación básica)
function generateJWT($userId, $rol) {
    $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64_encode(json_encode([
        'user_id' => $userId,
        'rol' => $rol,
        'iat' => time(),
        'exp' => time() + JWT_EXPIRATION
    ]));
    $signature = hash_hmac('sha256', "$header.$payload", JWT_SECRET, true);
    $signature = base64_encode($signature);
    
    return "$header.$payload.$signature";
}
?>
