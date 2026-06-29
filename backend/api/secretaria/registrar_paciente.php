<?php
// API para Registrar Pacientes de Manera Presencial
// RF17: El sistema deberá permitir registrar pacientes cuando estos soliciten atención de manera presencial

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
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

// Validar campos requeridos
$requiredFields = ['dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        Response::badRequest("El campo $field es requerido");
    }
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
    $db->beginTransaction();
    
    // Verificar si el DNI ya existe
    $query = "SELECT id FROM pacientes WHERE dni = :dni";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':dni', $data['dni']);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        Response::badRequest('El DNI ya está registrado');
    }
    
    // Para registro presencial, crear usuario temporal sin contraseña
    // El paciente deberá crear su cuenta más tarde
    $usuarioTemp = 'paciente_' . $data['dni'];
    $passwordTemp = password_hash($data['dni'], PASSWORD_DEFAULT); // Contraseña temporal = DNI
    
    // Verificar si el usuario temporal ya existe
    $query = "SELECT id FROM usuarios WHERE usuario = :usuario";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario', $usuarioTemp);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        // Si ya existe, obtener su ID
        $query = "SELECT id FROM usuarios WHERE usuario = :usuario";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario', $usuarioTemp);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        $usuarioId = $usuario['id'];
    } else {
        // Crear nuevo usuario
        $query = "INSERT INTO usuarios (usuario, password, rol, activo) VALUES (:usuario, :password, 'paciente', 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario', $usuarioTemp);
        $stmt->bindParam(':password', $passwordTemp);
        $stmt->execute();
        
        $usuarioId = $db->lastInsertId();
    }
    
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
