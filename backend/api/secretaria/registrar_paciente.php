<?php
// API para Registrar Pacientes de Manera Presencial
// RF17: El sistema deberá permitir registrar pacientes cuando estos soliciten atención de manera presencial

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../utils/Validator.php';
require_once __DIR__ . '/../../utils/QueryBuilder.php';
require_once __DIR__ . '/../../utils/helpers.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['POST']);

error_log("Iniciando registro de paciente por secretaria");

try {
    verifyRole(['secretaria', 'admin']);
} catch (Exception $e) {
    error_log("Error en verifyRole: " . $e->getMessage());
    sendResponse(403, 'No tienes permisos para acceder a este recurso');
}

$data = getRequestData();
error_log("Datos recibidos: " . json_encode($data));

Validator::requireFields($data, ['dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo']);
Validator::validatePacienteData($data);

$db = getDB();

try {
    $db->beginTransaction();
    
    ensureDniNotExists($db, $data['dni']);
    
    // Para registro presencial, crear usuario temporal sin contraseña
    // El paciente deberá crear su cuenta más tarde
    $usuarioTemp = 'paciente_' . $data['dni'];
    
    $existingUser = QueryBuilder::findBy($db, 'usuarios', 'usuario', $usuarioTemp);
    if ($existingUser) {
        $usuarioId = $existingUser['id'];
    } else {
        $usuarioId = createUser($db, $usuarioTemp, $data['dni'], 'paciente');
    }
    
    $pacienteId = insertPaciente($db, $usuarioId, $data);
    
    $db->commit();
    
    Response::created('Paciente registrado exitosamente', [
        'paciente_id' => $pacienteId,
        'usuario_temporal' => $usuarioTemp,
        'password_temporal' => $data['dni'],
        'mensaje' => 'El paciente debe crear su cuenta en la app móvil usando sus datos'
    ]);
    
} catch (PDOException $e) {
    $db->rollBack();
    Response::error('Error en el servidor: ' . $e->getMessage());
}
?>
