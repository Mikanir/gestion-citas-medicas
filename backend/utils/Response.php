<?php
// Clase de utilidad para respuestas JSON
// Sistema de Gestión de Citas Médicas

class Response {
    public static function json($status, $message, $data = null) {
        http_response_code($status);
        $response = [
            'status' => $status,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    public static function success($message, $data = null) {
        self::json(200, $message, $data);
    }
    
    public static function created($message, $data = null) {
        self::json(201, $message, $data);
    }
    
    public static function badRequest($message) {
        self::json(400, $message);
    }
    
    public static function unauthorized($message = 'No autorizado') {
        self::json(401, $message);
    }
    
    public static function forbidden($message = 'Acceso prohibido') {
        self::json(403, $message);
    }
    
    public static function notFound($message = 'Recurso no encontrado') {
        self::json(404, $message);
    }
    
    public static function error($message = 'Error interno del servidor') {
        self::json(500, $message);
    }
}
?>
