<?php
// API de Gestión de Especialidades (Administrador)
// RF32: El sistema deberá permitir registrar especialidades médicas
// RF33: El sistema deberá permitir modificar las especialidades médicas

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

verifyRole(['admin']);

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $query = "SELECT id, nombre, descripcion, activa, fecha_creacion 
                  FROM especialidades 
                  ORDER BY nombre";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $especialidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Especialidades obtenidas exitosamente', $especialidades);
        
    } catch (PDOException $e) {
        error_log('Admin especialidades error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF32: Registrar especialidad
    $data = getRequestData();
    
    if (empty($data['nombre'])) {
        Response::badRequest('El campo nombre es requerido');
    }
    
    try {
        $query = "INSERT INTO especialidades (nombre, descripcion, activa) 
                  VALUES (:nombre, :descripcion, 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nombre', $data['nombre']);
        $stmt->bindParam(':descripcion', $data['descripcion'] ?? null);
        $stmt->execute();
        
        $especialidadId = $db->lastInsertId();
        
        Response::created('Especialidad registrada exitosamente', ['id' => $especialidadId]);
        
    } catch (PDOException $e) {
        error_log('Admin especialidades error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF33: Modificar especialidad
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de especialidad es requerido');
    }
    
    try {
        $updates = [];
        $params = [];
        
        $allowedFields = ['nombre', 'descripcion', 'activa'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        $query = "UPDATE especialidades SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->bindParam(':id', $data['id']);
        
        $stmt->execute();
        
        Response::success('Especialidad actualizada exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin especialidades error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $especialidadId = $_GET['id'] ?? null;
    
    if (!$especialidadId) {
        Response::badRequest('ID de especialidad es requerido');
    }
    
    try {
        // Desactivar en lugar de eliminar
        $query = "UPDATE especialidades SET activa = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $especialidadId);
        $stmt->execute();
        
        Response::success('Especialidad desactivada exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin especialidades error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
