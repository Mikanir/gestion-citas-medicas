<?php
// API de Agenda del Médico
// RF22: El sistema deberá permitir al médico visualizar su agenda diaria de citas
// RF23: El sistema deberá permitir consultar la información básica del paciente antes de la atención

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

$payload = verifyRole(['medico']);
$usuarioId = $payload['user_id'];

$database = new Database();
$db = $database->getConnection();

try {
    // Obtener ID del médico
    $query = "SELECT id FROM medicos WHERE usuario_id = :usuario_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuarioId);
    $stmt->execute();
    $medico = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$medico) {
        Response::notFound('Médico no encontrado');
    }
    
    $medicoId = $medico['id'];
    
    // Obtener fecha (por defecto hoy)
    $fecha = $_GET['fecha'] ?? date('Y-m-d');
    
    // RF22: Obtener agenda diaria del médico
    $query = "SELECT c.id, c.fecha, c.hora, c.estado, c.motivo, c.observaciones,
              p.id as paciente_id, p.dni as paciente_dni, p.nombres as paciente_nombres,
              p.apellidos as paciente_apellidos, p.fecha_nacimiento, p.sexo, p.telefono, p.email,
              m.nombres as medico_nombres, m.apellidos as medico_apellidos, m.cmp,
              e.nombre as establecimiento_nombre,
              esp.id as especialidad_id, esp.nombre as especialidad_nombre
              FROM citas c
              INNER JOIN pacientes p ON c.paciente_id = p.id
              INNER JOIN medicos m ON c.medico_id = m.id
              INNER JOIN establecimientos e ON c.establecimiento_id = e.id
              INNER JOIN especialidades esp ON c.especialidad_id = esp.id
              WHERE c.medico_id = :medico_id
              AND c.fecha = :fecha
              ORDER BY c.hora ASC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':medico_id', $medicoId);
    $stmt->bindParam(':fecha', $fecha);
    $stmt->execute();
    
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::success('Agenda obtenida exitosamente', $citas);
    
} catch (PDOException $e) {
    error_log('Medico agenda error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
