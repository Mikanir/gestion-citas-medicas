<?php
// API de Perfil de Paciente
// RF05: El sistema deberá permitir al paciente actualizar su información personal
// RF06: El sistema deberá permitir al paciente consultar la información de su perfil

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'PUT']);

$payload = verifyRole(['paciente']);
$usuarioId = $payload['user_id'];

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // RF06: Consultar perfil del paciente
    try {
        $query = "SELECT p.id, p.dni, p.nombres, p.apellidos, p.fecha_nacimiento, p.sexo, 
                  p.telefono, p.email, p.direccion, p.fecha_creacion
                  FROM pacientes p 
                  WHERE p.usuario_id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuarioId);
        $stmt->execute();
        
        $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$paciente) {
            Response::notFound('Paciente no encontrado');
        }
        
        Response::success('Perfil obtenido exitosamente', $paciente);
        
    } catch (PDOException $e) {
        error_log('Perfil GET error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF05: Actualizar información personal (excepto datos de identidad)
    $data = getRequestData();
    
    // Campos permitidos para actualizar (excluyendo datos de identidad)
    $allowedFields = ['telefono', 'email', 'direccion'];
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = :$field";
            $params[$field] = $data[$field];
        }
    }
    
    if (empty($updates)) {
        Response::badRequest('No se proporcionaron campos para actualizar');
    }
    
    try {
        $query = "UPDATE pacientes SET " . implode(', ', $updates) . " WHERE usuario_id = :usuario_id";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindParam(":$key", $value);
        }
        $stmt->bindParam(':usuario_id', $usuarioId);
        
        $stmt->execute();
        
        Response::success('Perfil actualizado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Perfil PUT error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
