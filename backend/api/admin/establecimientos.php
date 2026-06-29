<?php
// API de Gestión de Establecimientos (Administrador)
// RF30: El sistema deberá permitir registrar establecimientos de salud
// RF31: El sistema deberá permitir modificar la información de los establecimientos

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../utils/Validator.php';
require_once __DIR__ . '/../../utils/QueryBuilder.php';
require_once __DIR__ . '/../../utils/helpers.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

verifyRole(['admin']);

$db = getDB();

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
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF30: Registrar establecimiento
    $data = getRequestData();
    
    Validator::requireFields($data, ['nombre', 'tipo', 'direccion']);
    
    Validator::validateInList($data['tipo'], ['posta', 'centro_salud'], 'Tipo debe ser posta o centro_salud');
    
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
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF31: Modificar establecimiento
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de establecimiento es requerido');
    }
    
    try {
        $updated = QueryBuilder::buildUpdate(
            $db, 'establecimientos', $data,
            ['nombre', 'tipo', 'direccion', 'telefono', 'email', 'activo'],
            'id', $data['id']
        );
        
        if (!$updated) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        Response::success('Establecimiento actualizado exitosamente');
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $establecimientoId = $_GET['id'] ?? null;
    
    if (!$establecimientoId) {
        Response::badRequest('ID de establecimiento es requerido');
    }
    
    try {
        QueryBuilder::softDelete($db, 'establecimientos', 'activo', 'id', $establecimientoId);
        Response::success('Establecimiento desactivado exitosamente');
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
}
?>
