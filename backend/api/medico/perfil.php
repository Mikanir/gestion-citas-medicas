<?php
// API de Perfil del Médico
// RF17: El sistema deberá permitir al médico consultar su perfil

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['medico']);

$database = new Database();
$db = $database->getConnection();

try {
    $payload = authenticate();
    $userId = $payload['user_id'];
    
    $query = "SELECT m.dni, m.nombres, m.apellidos, m.cmp, m.telefono, m.email
              FROM medicos m
              WHERE m.usuario_id = :userId";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':userId', $userId);
    $stmt->execute();
    
    $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$perfil) {
        Response::notFound('Perfil no encontrado');
    }
    
    Response::success('Perfil obtenido exitosamente', $perfil);
    
} catch (PDOException $e) {
    error_log('Medico perfil error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
