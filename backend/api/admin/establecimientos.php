<?php
// API de Gestión de Establecimientos (Administrador)
// RF30: El sistema deberá permitir registrar establecimientos de salud
// RF31: El sistema deberá permitir modificar la información de los establecimientos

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
        $query = "SELECT id, nombre, tipo, direccion, telefono, email, activo, fecha_creacion 
                  FROM establecimientos 
                  ORDER BY activo DESC, tipo, nombre";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $establecimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Establecimientos obtenidos exitosamente', $establecimientos);
        
    } catch (PDOException $e) {
        error_log('Admin establecimientos error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF30: Registrar establecimiento
    $data = getRequestData();
    
    $requiredFields = ['nombre', 'tipo', 'direccion'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            Response::badRequest("El campo $field es requerido");
        }
    }
    
    if (!in_array($data['tipo'], ['posta', 'centro_salud'])) {
        Response::badRequest('Tipo debe ser posta o centro_salud');
    }
    
    try {
        $query = "INSERT INTO establecimientos (nombre, tipo, direccion, telefono, email, activo) 
                  VALUES (:nombre, :tipo, :direccion, :telefono, :email, 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nombre', $data['nombre']);
        $stmt->bindParam(':tipo', $data['tipo']);
        $stmt->bindParam(':direccion', $data['direccion']);
        $stmt->bindParam(':telefono', $data['telefono'] ?? null);
        $stmt->bindParam(':email', $data['email'] ?? null);
        $stmt->execute();
        
        $establecimientoId = $db->lastInsertId();
        
        Response::created('Establecimiento registrado exitosamente', ['id' => $establecimientoId]);
        
    } catch (PDOException $e) {
        error_log('Admin establecimientos error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF31: Modificar establecimiento
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de establecimiento es requerido');
    }
    
    try {
        $updates = [];
        $params = [];
        
        $allowedFields = ['nombre', 'tipo', 'direccion', 'telefono', 'email', 'activo'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        $query = "UPDATE establecimientos SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->bindParam(':id', $data['id']);
        
        $stmt->execute();
        
        Response::success('Establecimiento actualizado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin establecimientos error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $establecimientoId = $_GET['id'] ?? null;
    
    if (!$establecimientoId) {
        Response::badRequest('ID de establecimiento es requerido');
    }
    
    try {
        // Desactivar en lugar de eliminar
        $query = "UPDATE establecimientos SET activo = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $establecimientoId);
        $stmt->execute();
        
        Response::success('Establecimiento desactivado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin establecimientos error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
