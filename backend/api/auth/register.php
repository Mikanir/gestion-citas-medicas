<?php
// API de Registro de Pacientes
// RF04: El sistema deberá permitir el registro de nuevos pacientes

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['POST']);

$data = getRequestData();

// Validar campos requeridos
$requiredFields = ['usuario', 'password', 'dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        Response::badRequest("El campo $field es requerido");
    }
}

// Validar longitud mínima de contraseña
if (strlen($data['password']) < 8) {
    Response::badRequest('La contraseña debe tener al menos 8 caracteres');
}

// Validar formato de DNI
if (!preg_match('/^\d{8,20}$/', $data['dni'])) {
    Response::badRequest('El DNI debe contener solo números y tener entre 8 y 20 dígitos');
}

// Validar sexo
if (!in_array($data['sexo'], ['M', 'F'])) {
    Response::badRequest('El sexo debe ser M o F');
}

// Validar fecha de nacimiento
if (!strtotime($data['fecha_nacimiento'])) {
    Response::badRequest('Formato de fecha de nacimiento inválido');
}

$database = new Database();
$db = $database->getConnection();

try {
    if (!$db) {
        Response::error('No se pudo conectar a la base de datos');
    }

    $db->beginTransaction();
    
    // Verificar si el usuario ya existe
    $query = "SELECT id FROM usuarios WHERE usuario = :usuario";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario', $data['usuario']);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        Response::badRequest('El usuario ya existe');
    }
    
    // Verificar si el DNI ya existe
    $query = "SELECT id FROM pacientes WHERE dni = :dni";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':dni', $data['dni']);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        Response::badRequest('El DNI ya está registrado');
    }
    
    // Insertar usuario
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    $query = "INSERT INTO usuarios (usuario, password, rol, activo) VALUES (:usuario, :password, 'paciente', 1)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario', $data['usuario']);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->execute();
    
    $usuarioId = $db->lastInsertId();
    
    // Insertar paciente
    $query = "INSERT INTO pacientes (usuario_id, dni, nombres, apellidos, fecha_nacimiento, sexo, telefono, email, direccion)
              VALUES (:usuario_id, :dni, :nombres, :apellidos, :fecha_nacimiento, :sexo, :telefono, :email, :direccion)";
    $stmt = $db->prepare($query);

    $dni = $data['dni'];
    $nombres = $data['nombres'];
    $apellidos = $data['apellidos'];
    $fechaNacimiento = $data['fecha_nacimiento'];
    $sexo = $data['sexo'];
    $telefono = $data['telefono'] ?? null;
    $email = $data['email'] ?? null;
    $direccion = $data['direccion'] ?? null;

    $stmt->bindParam(':usuario_id', $usuarioId);
    $stmt->bindParam(':dni', $dni);
    $stmt->bindParam(':nombres', $nombres);
    $stmt->bindParam(':apellidos', $apellidos);
    $stmt->bindParam(':fecha_nacimiento', $fechaNacimiento);
    $stmt->bindParam(':sexo', $sexo);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':direccion', $direccion);
    $stmt->execute();
    
    $pacienteId = $db->lastInsertId();
    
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
    error_log('Register error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
