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

// Función de verificación JWT con validación de firma
function verifyJWT($token) {
    $parts = explode('.', $token);
    
    if (count($parts) !== 3) {
        throw new Exception('Token inválido');
    }
    
    list($header, $payload, $signatureProvided) = $parts;
    
    // Verify signature
    $expectedSignature = base64UrlEncode(
        hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)
    );
    
    if (!hash_equals($expectedSignature, $signatureProvided)) {
        throw new Exception('Firma de token inválida');
    }
    
    $payloadData = json_decode(base64UrlDecode($payload), true);
    
    if (!$payloadData) {
        throw new Exception('Token inválido');
    }
    
    // Verificar expiración
    if (isset($payloadData['exp']) && $payloadData['exp'] < time()) {
        throw new Exception('Token expirado');
    }
    
    return $payloadData;
}

// Base64 URL-safe encoding/decoding
function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}

// Función para generar JWT con firma HMAC-SHA256
function generateJWT($userId, $rol) {
    $header = base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64UrlEncode(json_encode([
        'user_id' => $userId,
        'rol' => $rol,
        'iat' => time(),
        'exp' => time() + JWT_EXPIRATION
    ]));
    $signature = base64UrlEncode(
        hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)
    );
    
    return "$header.$payload.$signature";
}
?>
