<?php
// API de Login
// RF01: El sistema deberá permitir el inicio de sesión mediante usuario y contraseña
// RF02: El sistema deberá validar las credenciales antes de permitir el acceso al sistema

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['POST']);

$data = getRequestData();

if (empty($data['usuario']) || empty($data['password'])) {
    Response::badRequest('Usuario y contraseña son requeridos');
}

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT id, usuario, password, rol, activo FROM usuarios WHERE usuario = :usuario LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario', $data['usuario']);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        Response::unauthorized('Credenciales inválidas');
    }
    
    if (!$user['activo']) {
        Response::forbidden('Usuario desactivado. Contacte al administrador');
    }
    
    if (!password_verify($data['password'], $user['password'])) {
        Response::unauthorized('Credenciales inválidas');
    }
    
    // Generar token JWT
    $token = generateJWT($user['id'], $user['rol']);
    
    // Preparar datos de respuesta según el rol
    $userData = [
        'id' => $user['id'],
        'usuario' => $user['usuario'],
        'rol' => $user['rol']
    ];
    
    // Obtener información adicional según el rol
    if ($user['rol'] === 'paciente') {
        $query = "SELECT p.id, p.dni, p.nombres, p.apellidos, p.fecha_nacimiento, p.sexo, p.telefono, p.email 
                  FROM pacientes p WHERE p.usuario_id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $user['id']);
        $stmt->execute();
        $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($paciente) {
            $userData['paciente'] = $paciente;
        }
    } elseif ($user['rol'] === 'medico') {
        $query = "SELECT m.id, m.dni, m.nombres, m.apellidos, m.cmp, m.telefono, m.email 
                  FROM medicos m WHERE m.usuario_id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $user['id']);
        $stmt->execute();
        $medico = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($medico) {
            $userData['medico'] = $medico;
        }
    } elseif ($user['rol'] === 'secretaria') {
        $query = "SELECT s.id, s.dni, s.nombres, s.apellidos, s.telefono, s.email, s.establecimiento_id,
                  e.nombre as establecimiento_nombre
                  FROM secretarias s 
                  LEFT JOIN establecimientos e ON s.establecimiento_id = e.id
                  WHERE s.usuario_id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $user['id']);
        $stmt->execute();
        $secretaria = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($secretaria) {
            $userData['secretaria'] = $secretaria;
        }
    }
    
    Response::success('Login exitoso', [
        'token' => $token,
        'user' => $userData
    ]);
    
} catch (Throwable $e) {
    error_log('Login error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
