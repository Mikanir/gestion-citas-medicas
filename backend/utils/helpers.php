<?php
// Funciones auxiliares compartidas
// Sistema de Gestión de Citas Médicas

/**
 * Inicializa la conexión a base de datos (reduce las 2 líneas repetidas a una).
 */
function getDB(): PDO {
    $database = new Database();
    $connection = $database->getConnection();
    if (!$connection) {
        Response::error('No se pudo conectar a la base de datos');
    }
    return $connection;
}

/**
 * Verifica que un usuario no exista por nombre de usuario.
 * Llama a Response::badRequest si ya existe.
 */
function ensureUserNotExists(PDO $db, string $usuario): void {
    if (QueryBuilder::exists($db, 'usuarios', 'usuario', $usuario)) {
        Response::badRequest('El usuario ya existe');
    }
}

/**
 * Verifica que un DNI no esté registrado en la tabla pacientes.
 * Llama a Response::badRequest si ya existe.
 */
function ensureDniNotExists(PDO $db, string $dni): void {
    if (QueryBuilder::exists($db, 'pacientes', 'dni', $dni)) {
        Response::badRequest('El DNI ya está registrado');
    }
}

/**
 * Crea un nuevo usuario y retorna su ID.
 */
function createUser(PDO $db, string $usuario, string $password, string $rol): int {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $query = "INSERT INTO usuarios (usuario, password, rol, activo) VALUES (:usuario, :password, :rol, 1)";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':usuario', $usuario);
    $stmt->bindValue(':password', $hashedPassword);
    $stmt->bindValue(':rol', $rol);
    $stmt->execute();
    return (int) $db->lastInsertId();
}

/**
 * Inserta un registro de paciente y retorna su ID.
 */
function insertPaciente(PDO $db, int $usuarioId, array $data): int {
    $query = "INSERT INTO pacientes (usuario_id, dni, nombres, apellidos, fecha_nacimiento, sexo, telefono, email, direccion)
              VALUES (:usuario_id, :dni, :nombres, :apellidos, :fecha_nacimiento, :sexo, :telefono, :email, :direccion)";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':usuario_id', $usuarioId);
    $stmt->bindValue(':dni', $data['dni']);
    $stmt->bindValue(':nombres', $data['nombres']);
    $stmt->bindValue(':apellidos', $data['apellidos']);
    $stmt->bindValue(':fecha_nacimiento', $data['fecha_nacimiento']);
    $stmt->bindValue(':sexo', $data['sexo']);
    $stmt->bindValue(':telefono', $data['telefono'] ?? null);
    $stmt->bindValue(':email', $data['email'] ?? null);
    $stmt->bindValue(':direccion', $data['direccion'] ?? null);
    $stmt->execute();
    return (int) $db->lastInsertId();
}
?>
