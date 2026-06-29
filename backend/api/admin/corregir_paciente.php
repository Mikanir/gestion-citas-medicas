<?php
// API de Corrección de Datos de Identidad de Pacientes (Administrador)
// RF37: El sistema deberá permitir corregir los datos de identidad de un paciente únicamente cuando exista una solicitud justificada y previa verificación

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['PUT']);

verifyRole(['admin']);

$payload = authenticate();
$adminId = $payload['user_id'];

$data = getRequestData();

$requiredFields = ['paciente_id', 'campo_corregido', 'valor_nuevo', 'justificacion'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        Response::badRequest("El campo $field es requerido");
    }
}

$camposPermitidos = ['dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo'];
if (!in_array($data['campo_corregido'], $camposPermitidos)) {
    Response::badRequest('Campo a corregir no permitido');
}

$database = new Database();
$db = $database->getConnection();

try {
    $db->beginTransaction();
    
    // Obtener valor actual del campo
    $query = "SELECT {$data['campo_corregido']} FROM pacientes WHERE id = :paciente_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':paciente_id', $data['paciente_id']);
    $stmt->execute();
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$paciente) {
        Response::notFound('Paciente no encontrado');
    }
    
    $valorAnterior = $paciente[$data['campo_corregido']];
    
    // Validar el nuevo valor según el campo
    if ($data['campo_corregido'] === 'dni') {
        if (!preg_match('/^\d{8,20}$/', $data['valor_nuevo'])) {
            Response::badRequest('El DNI debe contener solo números y tener entre 8 y 20 dígitos');
        }
        
        // Verificar que el nuevo DNI no exista
        $query = "SELECT id FROM pacientes WHERE dni = :dni AND id != :paciente_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $data['valor_nuevo']);
        $stmt->bindParam(':paciente_id', $data['paciente_id']);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            Response::badRequest('El nuevo DNI ya está registrado');
        }
    } elseif ($data['campo_corregido'] === 'sexo') {
        if (!in_array($data['valor_nuevo'], ['M', 'F'])) {
            Response::badRequest('El sexo debe ser M o F');
        }
    } elseif ($data['campo_corregido'] === 'fecha_nacimiento') {
        if (!strtotime($data['valor_nuevo'])) {
            Response::badRequest('Formato de fecha de nacimiento inválido');
        }
    }
    
    // Actualizar el campo
    $query = "UPDATE pacientes SET {$data['campo_corregido']} = :valor_nuevo WHERE id = :paciente_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':valor_nuevo', $data['valor_nuevo']);
    $stmt->bindParam(':paciente_id', $data['paciente_id']);
    $stmt->execute();
    
    // Registrar la corrección en el log
    $query = "INSERT INTO correcciones_paciente (paciente_id, campo_corregido, valor_anterior, valor_nuevo, justificacion, admin_id) 
              VALUES (:paciente_id, :campo_corregido, :valor_anterior, :valor_nuevo, :justificacion, :admin_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':paciente_id', $data['paciente_id']);
    $stmt->bindParam(':campo_corregido', $data['campo_corregido']);
    $stmt->bindParam(':valor_anterior', $valorAnterior);
    $stmt->bindParam(':valor_nuevo', $data['valor_nuevo']);
    $stmt->bindParam(':justificacion', $data['justificacion']);
    $stmt->bindParam(':admin_id', $adminId);
    $stmt->execute();
    
    $db->commit();
    
    Response::success('Datos del paciente corregidos exitosamente');
    
} catch (PDOException $e) {
    $db->rollBack();
    error_log('Admin corregir_paciente error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
