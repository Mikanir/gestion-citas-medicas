<?php
// API de Gestión de Horarios de Médicos (Administrador)
// RF35: El sistema deberá permitir asignar horarios de atención a los médicos
// RF36: El sistema deberá permitir modificar los horarios de atención de los médicos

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
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF35: Asignar horario a médico
    $data = getRequestData();
    
    Validator::requireFields($data, ['medico_id', 'establecimiento_id', 'dia_semana', 'hora_inicio', 'hora_fin']);
    Validator::validateInList(
        $data['dia_semana'],
        ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'],
        'Día de la semana inválido'
    );
    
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
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF36: Modificar horario
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de horario es requerido');
    }
    
    try {
        $updated = QueryBuilder::buildUpdate(
            $db, 'horarios', $data,
            ['dia_semana', 'hora_inicio', 'hora_fin', 'duracion_cita', 'activo'],
            'id', $data['id']
        );
        
        if (!$updated) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        Response::success('Horario actualizado exitosamente');
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $horarioId = $_GET['id'] ?? null;
    
    if (!$horarioId) {
        Response::badRequest('ID de horario es requerido');
    }
    
    try {
        QueryBuilder::softDelete($db, 'horarios', 'activo', 'id', $horarioId);
        Response::success('Horario desactivado exitosamente');
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
}
?>
