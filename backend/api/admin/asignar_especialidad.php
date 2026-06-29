<?php
// API de Asignación de Especialidades a Médicos (Administrador)
// RF34: El sistema deberá permitir asignar especialidades a los médicos

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['POST', 'DELETE']);

verifyRole(['admin']);

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Asignar especialidad a médico
    $data = getRequestData();
    
    if (empty($data['medico_id']) || empty($data['especialidad_id'])) {
        Response::badRequest('medico_id y especialidad_id son requeridos');
    }
    
    try {
        // Verificar si ya existe la asignación
        $query = "SELECT id FROM medico_especialidad 
                  WHERE medico_id = :medico_id AND especialidad_id = :especialidad_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':medico_id', $data['medico_id']);
        $stmt->bindParam(':especialidad_id', $data['especialidad_id']);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            // Si existe, reactivarla
            $query = "UPDATE medico_especialidad SET activa = 1 
                      WHERE medico_id = :medico_id AND especialidad_id = :especialidad_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':medico_id', $data['medico_id']);
            $stmt->bindParam(':especialidad_id', $data['especialidad_id']);
            $stmt->execute();
        } else {
            // Si no existe, crearla
            $query = "INSERT INTO medico_especialidad (medico_id, especialidad_id, activa) 
                      VALUES (:medico_id, :especialidad_id, 1)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':medico_id', $data['medico_id']);
            $stmt->bindParam(':especialidad_id', $data['especialidad_id']);
            $stmt->execute();
        }
        
        Response::success('Especialidad asignada exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin asignar_especialidad error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Desasignar especialidad de médico
    $medicoId = $_GET['medico_id'] ?? null;
    $especialidadId = $_GET['especialidad_id'] ?? null;
    
    if (!$medicoId || !$especialidadId) {
        Response::badRequest('medico_id y especialidad_id son requeridos');
    }
    
    try {
        // Desactivar en lugar de eliminar
        $query = "UPDATE medico_especialidad SET activa = 0 
                  WHERE medico_id = :medico_id AND especialidad_id = :especialidad_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':medico_id', $medicoId);
        $stmt->bindParam(':especialidad_id', $especialidadId);
        $stmt->execute();
        
        Response::success('Especialidad desasignada exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin asignar_especialidad error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
