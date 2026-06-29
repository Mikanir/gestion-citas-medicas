<?php
// API de Gestión de Horarios de Médicos (Administrador)
// RF35: El sistema deberá permitir asignar horarios de atención a los médicos
// RF36: El sistema deberá permitir modificar los horarios de atención de los médicos

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

verifyRole(['admin']);

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $medicoId = $_GET['medico_id'] ?? null;
    
    try {
        if ($medicoId) {
            $query = "SELECT h.id, h.medico_id, h.establecimiento_id, h.dia_semana, 
                      h.hora_inicio, h.hora_fin, h.duracion_cita, h.activo,
                      e.nombre as establecimiento_nombre
                      FROM horarios h
                      INNER JOIN establecimientos e ON h.establecimiento_id = e.id
                      WHERE h.medico_id = :medico_id
                      ORDER BY FIELD(h.dia_semana, 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'), h.hora_inicio";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':medico_id', $medicoId);
        } else {
            $query = "SELECT h.id, h.medico_id, h.establecimiento_id, h.dia_semana, 
                      h.hora_inicio, h.hora_fin, h.duracion_cita, h.activo,
                      m.nombres as medico_nombres, m.apellidos as medico_apellidos,
                      e.nombre as establecimiento_nombre
                      FROM horarios h
                      INNER JOIN medicos m ON h.medico_id = m.id
                      INNER JOIN establecimientos e ON h.establecimiento_id = e.id
                      ORDER BY m.apellidos, m.nombres, h.dia_semana, h.hora_inicio";
            $stmt = $db->prepare($query);
        }
        
        $stmt->execute();
        $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Horarios obtenidos exitosamente', $horarios);
        
    } catch (PDOException $e) {
        error_log('Admin horarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF35: Asignar horario a médico
    $data = getRequestData();
    
    $requiredFields = ['medico_id', 'establecimiento_id', 'dia_semana', 'hora_inicio', 'hora_fin'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            Response::badRequest("El campo $field es requerido");
        }
    }
    
    $diasValidos = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];
    if (!in_array($data['dia_semana'], $diasValidos)) {
        Response::badRequest('Día de la semana inválido');
    }
    
    try {
        $query = "INSERT INTO horarios (medico_id, establecimiento_id, dia_semana, hora_inicio, hora_fin, duracion_cita, activo) 
                  VALUES (:medico_id, :establecimiento_id, :dia_semana, :hora_inicio, :hora_fin, :duracion_cita, 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':medico_id', $data['medico_id']);
        $stmt->bindParam(':establecimiento_id', $data['establecimiento_id']);
        $stmt->bindParam(':dia_semana', $data['dia_semana']);
        $stmt->bindParam(':hora_inicio', $data['hora_inicio']);
        $stmt->bindParam(':hora_fin', $data['hora_fin']);
        $stmt->bindParam(':duracion_cita', $data['duracion_cita'] ?? 30);
        $stmt->execute();
        
        $horarioId = $db->lastInsertId();
        
        Response::created('Horario asignado exitosamente', ['id' => $horarioId]);
        
    } catch (PDOException $e) {
        error_log('Admin horarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF36: Modificar horario
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de horario es requerido');
    }
    
    try {
        $updates = [];
        $params = [];
        
        $allowedFields = ['dia_semana', 'hora_inicio', 'hora_fin', 'duracion_cita', 'activo'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        $query = "UPDATE horarios SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindParam($key, $value);
        }
        $stmt->bindParam(':id', $data['id']);
        
        $stmt->execute();
        
        Response::success('Horario actualizado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin horarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $horarioId = $_GET['id'] ?? null;
    
    if (!$horarioId) {
        Response::badRequest('ID de horario es requerido');
    }
    
    try {
        // Desactivar en lugar de eliminar
        $query = "UPDATE horarios SET activo = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $horarioId);
        $stmt->execute();
        
        Response::success('Horario desactivado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin horarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
