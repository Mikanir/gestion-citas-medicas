<?php
// API de Especialidades Médicas
// RF08: El sistema deberá permitir al paciente consultar las especialidades médicas disponibles

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['paciente', 'secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT id, nombre, descripcion, activa 
              FROM especialidades 
              WHERE activa = 1 
              ORDER BY nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $especialidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::success('Especialidades obtenidas exitosamente', $especialidades);
    
} catch (PDOException $e) {
    error_log('Especialidades error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
