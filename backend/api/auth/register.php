<?php
// API de Registro de Pacientes
// RF04: El sistema deberá permitir el registro de nuevos pacientes

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../utils/Validator.php';
require_once __DIR__ . '/../../utils/QueryBuilder.php';
require_once __DIR__ . '/../../utils/helpers.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['POST']);

$data = getRequestData();

Validator::requireFields($data, ['usuario', 'password', 'dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo']);
Validator::validatePacienteData($data);

$db = getDB();

try {
    $db->beginTransaction();
    
    ensureUserNotExists($db, $data['usuario']);
    ensureDniNotExists($db, $data['dni']);
    
    $usuarioId = createUser($db, $data['usuario'], $data['password'], 'paciente');
    $pacienteId = insertPaciente($db, $usuarioId, $data);
    
    $db->commit();
    
    // Generar token
    $token = generateJWT($usuarioId, 'paciente');
    
    Response::created('Registro exitoso', [
        'token' => $token,
        'user' => [
            'id' => $usuarioId,
            'usuario' => $data['usuario'],
            'rol' => 'paciente',
            'paciente' => [
                'id' => $pacienteId,
                'dni' => $data['dni'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'fecha_nacimiento' => $data['fecha_nacimiento'],
                'sexo' => $data['sexo'],
                'telefono' => $data['telefono'] ?? null,
                'email' => $data['email'] ?? null,
                'direccion' => $data['direccion'] ?? null
            ]
        ]
    ]);
    
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }
    Response::error('Error en el servidor: ' . $e->getMessage());
}
?>
