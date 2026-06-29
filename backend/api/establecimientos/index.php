<?php
// API de Establecimientos de Salud
// RF07: El sistema deberá permitir al paciente consultar los establecimientos de salud disponibles

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['paciente', 'secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT id, nombre, tipo, direccion, telefono, email, activo 
              FROM establecimientos 
              WHERE activo = 1 
              ORDER BY tipo, nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $establecimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::success('Establecimientos obtenidos exitosamente', $establecimientos);
    
} catch (PDOException $e) {
    error_log('Establecimientos error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
